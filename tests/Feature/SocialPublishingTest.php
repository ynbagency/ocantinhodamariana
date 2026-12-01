<?php
namespace Tests\Feature;

use App\Domain\Publishing\PublishDailyMenu;
use App\Domain\Publishing\SetPublishedAvailability;
use App\Domain\Social\BuildSocialCaption;
use App\Jobs\PublishSocialChannel;
use App\Models\DailyMenu;
use App\Models\OperationalEvent;
use App\Models\Publication;
use App\Models\PublicationAttempt;
use App\Models\RestaurantSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** Social delivery. Never talks to Meta: every Graph call is faked (MASTER_SPEC: no live accounts in tests). */
class SocialPublishingTest extends TestCase
{
    use RefreshDatabase;

    private const GRAPH = 'https://graph.facebook.com/v25.0/';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Sleep::fake();
        Http::preventStrayRequests();
        config([
            'app.url' => 'https://cantinho.test',
            'services.meta' => [
                'enabled' => true, 'graph_version' => 'v25.0', 'page_id' => 'PAGE1',
                'instagram_business_id' => 'IG1', 'access_token' => 'secret-token', 'timeout' => 30,
            ],
        ]);
        RestaurantSetting::create(['key' => 'phone', 'value' => '964 776 766']);
    }

    private function publish(): Publication
    {
        $menu = DailyMenu::firstOrCreate(['service_date' => today()->toDateString()], ['price_cents' => 950]);
        if (!$menu->items()->exists()) {
            $menu->items()->create(['category' => 'sopa', 'name' => 'Sopa de legumes', 'position' => 0, 'available' => true]);
            $menu->items()->create(['category' => 'prato', 'name' => 'Bacalhau à Brás', 'position' => 1, 'available' => true]);
        }
        return app(PublishDailyMenu::class)->execute($menu);
    }

    private function attemptStatus(Publication $p, string $channel): ?string
    {
        return PublicationAttempt::where('publication_id', $p->id)->where('channel', $channel)->value('status');
    }

    private function runJob(Publication $p, string $channel): void
    {
        (new PublishSocialChannel($p->id, $channel))->handle();
    }

    public function test_only_the_first_publication_of_the_day_is_queued_for_social(): void
    {
        Queue::fake();
        $first = $this->publish();
        $this->assertSame('queued', $this->attemptStatus($first, 'facebook'));
        $this->assertSame('queued', $this->attemptStatus($first, 'instagram'));
        Queue::assertPushed(PublishSocialChannel::class, 2);

        // Marking a dish as sold out creates version 2: it must not post again.
        $second = app(SetPublishedAvailability::class)->execute($first->version, 1, false);
        $this->assertSame('skipped', $this->attemptStatus($second, 'facebook'));
        $this->assertSame('skipped', $this->attemptStatus($second, 'instagram'));
        Queue::assertPushed(PublishSocialChannel::class, 2);
    }

    public function test_channel_without_its_id_or_https_is_not_configured(): void
    {
        Queue::fake();
        config(['services.meta.instagram_business_id' => null]);
        $p = $this->publish();
        $this->assertSame('queued', $this->attemptStatus($p, 'facebook'));
        $this->assertSame('not_configured', $this->attemptStatus($p, 'instagram'));

        config(['app.url' => 'http://cantinho.test']);
        $this->artisan('cantinho:readiness')->expectsOutputToContain('APP_URL tem de ser https://');
    }

    public function test_facebook_posts_photo_by_url_with_caption_and_stores_the_post_id(): void
    {
        Queue::fake();
        $p = $this->publish();
        Http::fake([self::GRAPH.'PAGE1/photos' => Http::response(['id' => 'PH1', 'post_id' => 'PAGE1_POST9'])]);

        $this->runJob($p, 'facebook');

        $attempt = PublicationAttempt::where('publication_id', $p->id)->where('channel', 'facebook')->first();
        $this->assertSame('published', $attempt->status);
        $this->assertSame('PAGE1_POST9', $attempt->external_id);
        Http::assertSent(function (Request $r) use ($p) {
            return $r->url() === self::GRAPH.'PAGE1/photos'
                && $r['url'] === 'https://cantinho.test/redes/'.$p->id.'/post.jpg'
                && str_contains($r['caption'], 'Bacalhau à Brás')
                && $r->hasHeader('Authorization', 'Bearer secret-token')
                && !isset($r['access_token']);
        });
        Storage::disk('local')->assertExists("social/daily-menu-{$p->id}-v1.jpg");
    }

    public function test_facebook_lost_response_is_unconfirmed_and_never_retried_automatically(): void
    {
        Queue::fake();
        $p = $this->publish();
        $calls = 0;
        Http::fake(function () use (&$calls) { $calls++; throw new ConnectionException('cURL error 28: timed out (secret-token)'); });

        $this->runJob($p, 'facebook'); // no exception: nothing for the queue to retry

        $attempt = PublicationAttempt::where('publication_id', $p->id)->where('channel', 'facebook')->first();
        $this->assertSame('unconfirmed', $attempt->status);
        $this->assertStringNotContainsString('secret-token', $attempt->error);
        $this->assertTrue(OperationalEvent::where('type', 'social_publish_unconfirmed')->whereNull('resolved_at')->exists());

        // A second run (e.g. a stray duplicate job) does nothing.
        $this->runJob($p, 'facebook');
        $this->assertSame(1, $calls);
    }

    public function test_facebook_run_killed_mid_send_becomes_unconfirmed(): void
    {
        Queue::fake();
        $p = $this->publish();
        PublicationAttempt::where('publication_id', $p->id)->where('channel', 'facebook')->update(['status' => 'publishing']);
        Http::fake();

        $this->runJob($p, 'facebook');

        $this->assertSame('unconfirmed', $this->attemptStatus($p, 'facebook'));
        Http::assertNothingSent();
    }

    public function test_rate_limit_is_transient_and_rethrown_for_the_queue_to_retry(): void
    {
        Queue::fake();
        $p = $this->publish();
        Http::fake([self::GRAPH.'*' => Http::response(['error' => ['code' => 4, 'message' => 'Application request limit reached']], 400)]);

        try { $this->runJob($p, 'facebook'); $this->fail('Transient error should be rethrown.'); }
        catch (\App\Domain\Social\SocialPublishException $e) { $this->assertSame('transient', $e->kind); }

        $this->assertSame('queued', $this->attemptStatus($p, 'facebook'));
    }

    public function test_invalid_token_fails_permanently_with_an_alert(): void
    {
        Queue::fake();
        $p = $this->publish();
        Http::fake([self::GRAPH.'*' => Http::response(['error' => ['code' => 190, 'message' => 'Invalid OAuth access token']], 400)]);

        $this->runJob($p, 'facebook');

        $this->assertSame('failed', $this->attemptStatus($p, 'facebook'));
        $this->assertTrue(OperationalEvent::where('type', 'social_publish_failed')->whereNull('resolved_at')->exists());
    }

    public function test_instagram_creates_container_waits_and_publishes(): void
    {
        Queue::fake();
        $p = $this->publish();
        Http::fake([
            self::GRAPH.'IG1/media' => Http::response(['id' => 'C1']),
            self::GRAPH.'C1*' => Http::sequence()->push(['status_code' => 'IN_PROGRESS'])->push(['status_code' => 'FINISHED']),
            self::GRAPH.'IG1/media_publish' => Http::response(['id' => 'M1']),
        ]);

        $this->runJob($p, 'instagram');

        $attempt = PublicationAttempt::where('publication_id', $p->id)->where('channel', 'instagram')->first();
        $this->assertSame(['published', 'M1', 'C1'], [$attempt->status, $attempt->external_id, $attempt->container_id]);
        Http::assertSent(fn (Request $r) => $r->url() === self::GRAPH.'IG1/media' && $r['image_url'] === 'https://cantinho.test/redes/'.$p->id.'/post.jpg');
        Http::assertSent(fn (Request $r) => $r->url() === self::GRAPH.'IG1/media_publish' && $r['creation_id'] === 'C1');
    }

    public function test_instagram_retry_reuses_container_and_detects_an_earlier_publish(): void
    {
        Queue::fake();
        $p = $this->publish();
        PublicationAttempt::where('publication_id', $p->id)->where('channel', 'instagram')->update(['container_id' => 'C7']);
        Http::fake([self::GRAPH.'C7*' => Http::response(['status_code' => 'PUBLISHED'])]);

        $this->runJob($p, 'instagram');

        $this->assertSame('published', $this->attemptStatus($p, 'instagram'));
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/media'));
    }

    public function test_operator_retry_confirm_and_send_later_version(): void
    {
        Queue::fake();
        $operator = User::create(['name' => 'Op', 'email' => 'op@example.test', 'password' => 'test-password', 'role' => 'operator']);
        $this->actingAs($operator);
        $first = $this->publish();

        // Published attempts cannot be "retried".
        PublicationAttempt::where('publication_id', $first->id)->where('channel', 'facebook')->update(['status' => 'published']);
        $this->post(route('operation.social.retry', [$first, 'facebook']))->assertSessionHas('error');

        PublicationAttempt::where('publication_id', $first->id)->where('channel', 'instagram')->update(['status' => 'unconfirmed']);
        $this->post(route('operation.social.confirm', [$first, 'instagram']))->assertSessionHas('success');
        $this->assertSame('published', $this->attemptStatus($first, 'instagram'));

        PublicationAttempt::where('publication_id', $first->id)->where('channel', 'facebook')->update(['status' => 'failed']);
        $this->post(route('operation.social.retry', [$first, 'facebook']))->assertSessionHas('success');
        $this->assertSame('queued', $this->attemptStatus($first, 'facebook'));

        $second = app(SetPublishedAvailability::class)->execute($first->version, 1, false);
        $this->post(route('operation.social.publish', $first))->assertSessionHas('error'); // not the latest
        $this->post(route('operation.social.publish', $second))->assertSessionHas('success');
        $this->assertSame('queued', $this->attemptStatus($second, 'facebook'));
        $this->post(route('operation.social.publish', $second))->assertSessionHas('error'); // only once

        $this->assertDatabaseHas('audit_logs', ['action' => 'social.version-sent']);
    }

    public function test_old_menus_cannot_be_sent(): void
    {
        Queue::fake();
        $operator = User::create(['name' => 'Op', 'email' => 'op@example.test', 'password' => 'test-password', 'role' => 'operator']);
        $p = $this->publish();
        PublicationAttempt::where('publication_id', $p->id)->where('channel', 'facebook')->update(['status' => 'failed']);
        $this->travel(1)->days();
        $this->actingAs($operator)->post(route('operation.social.retry', [$p, 'facebook']))->assertStatus(422);
    }

    public function test_post_image_is_public_jpeg_and_caption_only_uses_known_facts(): void
    {
        Queue::fake();
        $p = $this->publish();

        $response = $this->get('/redes/'.$p->id.'/post.jpg')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        [$w, $h] = getimagesizefromstring($response->getContent());
        $this->assertSame([1080, 1350], [$w, $h]);
        $this->get('/redes/'.$p->id.'/post.jpg?download=1')->assertHeader('Content-Disposition');

        $caption = app(BuildSocialCaption::class)->execute($p);
        $this->assertStringContainsString('Sopa: Sopa de legumes', $caption);
        $this->assertStringContainsString('• Bacalhau à Brás', $caption);
        $this->assertStringContainsString('Menu do dia: 9,50 €', $caption);
        $this->assertStringContainsString('Take away: 964 776 766', $caption);
        $this->assertStringNotContainsString('bebida', $caption); // no invented inclusions
    }

    public function test_daily_menu_page_offers_manual_fallback(): void
    {
        Queue::fake();
        config(['services.meta.enabled' => false]);
        $operator = User::create(['name' => 'Op', 'email' => 'op@example.test', 'password' => 'test-password', 'role' => 'operator']);
        $p = $this->publish();

        $this->actingAs($operator)->get('/operacao/pratos-de-hoje')->assertOk()
            ->assertSee('Publicar à mão')->assertSee('Copiar texto')->assertSee('Descarregar imagem')
            ->assertSee('/redes/'.$p->id.'/post.jpg', false)->assertSee('Não configurado');
    }
}
