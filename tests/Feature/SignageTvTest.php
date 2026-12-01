<?php
namespace Tests\Feature;

use App\Domain\Publishing\PublishDailyMenu;
use App\Jobs\EvaluateScreenHealth;
use App\Models\DailyMenu;
use App\Models\OperationalEvent;
use App\Models\RestaurantSetting;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** TV in direção A: branded bundle, offline-safe fallback, stale detection and screen management. */
class SignageTvTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        RestaurantSetting::create(['key' => 'phone', 'value' => '964 776 766', 'public' => true]);
        RestaurantSetting::create(['key' => 'opening_hours', 'value' => 'Todos os dias, das 8h às 22h', 'public' => true]);
    }

    private function device(): array
    {
        $screen = Screen::create(['device_id' => 'tv-sala', 'name' => 'Sala', 'token_hash' => hash('sha256', 'secret'), 'enabled' => true]);
        return [$screen, ['Authorization' => 'Bearer secret', 'X-Device-ID' => $screen->device_id]];
    }

    private function publish(): void
    {
        $menu = DailyMenu::create(['service_date' => today(), 'price_cents' => 950]);
        $menu->items()->create(['category' => 'sopa', 'name' => 'Sopa de legumes', 'position' => 0, 'available' => true]);
        $menu->items()->create(['category' => 'prato', 'name' => 'Bacalhau à Brás', 'position' => 1, 'available' => true]);
        $menu->items()->create(['category' => 'prato', 'name' => 'Prato esgotado', 'position' => 2, 'available' => false]);
        app(PublishDailyMenu::class)->execute($menu);
    }

    private function bundleHtml(array $manifest, array $headers): string
    {
        $index = collect($manifest['assets'])->firstWhere('path', 'index.html');
        return $this->get($index['url'], $headers)->assertOk()->getContent();
    }

    public function test_published_menu_renders_today_panel_with_brand_assets(): void
    {
        [, $headers] = $this->device();
        $this->publish();
        $manifest = $this->getJson('/api/signage/manifest/tv-sala', $headers)->assertOk()->json();

        $this->assertSame('today', $manifest['layout']);
        $paths = collect($manifest['assets'])->pluck('path');
        foreach (['fonts/LemonSmash-Regular.otf', 'fonts/MonaSans-Regular.ttf', 'img/logo-white.png', 'img/take_away.svg'] as $p) {
            $this->assertTrue($paths->contains($p), "bundle sem $p");
        }
        $html = $this->bundleHtml($manifest, $headers);
        $this->assertStringContainsString('Sopa de legumes', $html);
        $this->assertStringContainsString('Bacalhau à Brás', $html);
        $this->assertStringNotContainsString('Prato esgotado', $html);
        $this->assertStringContainsString('9,50', $html);
        $this->assertStringContainsString("964\u{00A0}776\u{00A0}766", $html);
        $this->assertStringContainsString('data-date="'.today()->toDateString().'"', $html);
        // Relative paths only: the Pi serves the bundle from its local cache.
        $this->assertStringContainsString('url("fonts/LemonSmash-Regular.otf")', $html);
        $this->assertStringNotContainsString('http', preg_replace('#<script>.*</script>#s', '', $html));
    }

    public function test_no_menu_ships_a_branded_fallback_bundle_not_an_empty_release(): void
    {
        [, $headers] = $this->device();
        $manifest = $this->getJson('/api/signage/manifest/tv-sala', $headers)->assertOk()->json();

        $this->assertSame('fallback', $manifest['layout']);
        $this->assertStringStartsWith('bundle-', $manifest['version']);
        $html = $this->bundleHtml($manifest, $headers);
        $this->assertStringContainsString('Pergunte-nos pelos pratos de hoje', $html);
        $this->assertStringContainsString('Todos os dias, das 8h às 22h', $html);
    }

    public function test_screen_that_keeps_old_content_becomes_stale_and_raises_alert(): void
    {
        [$screen, $headers] = $this->device();
        $this->publish();
        $expected = $this->getJson('/api/signage/manifest/tv-sala', $headers)->json('version');
        $this->assertSame($expected, $screen->fresh()->meta['expected_version']);

        $this->postJson('/api/signage/heartbeat/tv-sala', ['content_version' => 'bundle-old', 'last_sync' => time()], $headers)->assertOk();
        $this->assertSame('online', $screen->fresh()->health()); // still inside the download grace period

        $this->travel(Screen::STALE_AFTER_SECONDS + 60)->seconds();
        $this->postJson('/api/signage/heartbeat/tv-sala', ['content_version' => 'bundle-old', 'last_sync' => time()], $headers)->assertOk();
        $this->assertSame('stale', $screen->fresh()->health());
        (new EvaluateScreenHealth)->handle();
        $this->assertTrue(OperationalEvent::where('type', 'screen_stale')->whereNull('resolved_at')->exists());

        $this->postJson('/api/signage/heartbeat/tv-sala', ['content_version' => $expected, 'last_sync' => time()], $headers)->assertOk();
        $this->assertSame('online', $screen->fresh()->health());
        (new EvaluateScreenHealth)->handle();
        $this->assertFalse(OperationalEvent::where('type', 'screen_stale')->whereNull('resolved_at')->exists());
    }

    public function test_heartbeat_stores_optional_telemetry_and_rejects_bad_values(): void
    {
        [$screen, $headers] = $this->device();
        $this->postJson('/api/signage/heartbeat/tv-sala', ['hostname' => 'cantinho-tv-01', 'ip' => '192.168.1.37', 'disk_free_mb' => 11800, 'temperature_c' => 52.4, 'uptime_s' => 3600], $headers)->assertOk();
        $t = $screen->fresh()->meta['telemetry'];
        $this->assertSame('cantinho-tv-01', $t['hostname']);
        $this->assertSame(11800, $t['disk_free_mb']);
        $this->postJson('/api/signage/heartbeat/tv-sala', ['ip' => 'not-an-ip'], $headers)->assertUnprocessable();
    }

    public function test_only_admins_manage_screens_and_token_is_shown_once(): void
    {
        $this->actingAs(User::create(['name' => 'Op', 'email' => 'op@example.test', 'password' => 'test-password', 'role' => 'operator']));
        $this->get('/operacao/ecras')->assertForbidden();
        $this->post('/operacao/ecras', ['name' => 'Sala'])->assertForbidden();

        $this->actingAs(User::create(['name' => 'Mariana', 'email' => 'm@example.test', 'password' => 'test-password', 'role' => 'admin']));
        $this->get('/operacao/ecras')->assertOk()->assertSee('Registar ecrã');
        $response = $this->post('/operacao/ecras', ['name' => 'Sala principal']);
        $screen = Screen::where('name', 'Sala principal')->firstOrFail();
        $response->assertRedirect('/operacao/ecras/'.$screen->id)->assertSessionHas('device_config');
        $config = json_decode(session('device_config'), true);
        $this->assertSame($screen->device_id, $config['device_id']);
        $this->assertSame($screen->token_hash, hash('sha256', $config['device_token']));
        $this->assertStringNotContainsString($config['device_token'], (string) json_encode($screen->fresh()->toArray()));

        // The token works for the device API until it is rotated.
        $headers = ['Authorization' => 'Bearer '.$config['device_token'], 'X-Device-ID' => $screen->device_id];
        $this->getJson('/api/signage/manifest/'.$screen->device_id, $headers)->assertOk();
        $this->post('/operacao/ecras/'.$screen->id.'/codigo')->assertSessionHas('device_config');
        $this->getJson('/api/signage/manifest/'.$screen->device_id, $headers)->assertUnauthorized();

        $this->post('/operacao/ecras/'.$screen->id.'/ativar');
        $this->assertFalse($screen->fresh()->enabled);
        $this->get('/operacao/ecras/'.$screen->id)->assertOk()->assertSee('Ativar ecrã')->assertDontSee('device_token');
    }

    public function test_operator_tv_preview_uses_the_same_renderer_with_draft(): void
    {
        $this->actingAs(User::create(['name' => 'Op', 'email' => 'op@example.test', 'password' => 'test-password', 'role' => 'operator']));
        $menu = DailyMenu::create(['service_date' => today(), 'price_cents' => 950]);
        $menu->items()->create(['category' => 'prato', 'name' => 'Rascunho de frango', 'position' => 0, 'available' => true]);
        $this->get('/operacao/preview/tv')->assertOk()->assertSee('/operacao/preview-tv/ecra');
        $this->get('/operacao/preview-tv/ecra')->assertOk()
            ->assertSee('Rascunho de frango')->assertSee('/assets/Fonts/LemonSmash-Regular.otf', false);
    }
}
