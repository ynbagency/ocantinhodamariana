<?php
namespace Tests\Feature;

use App\Domain\Publishing\PublishDailyMenu;
use App\Models\Customer;
use App\Models\DailyMenu;
use App\Models\EditorialContent;
use App\Models\LoyaltyAccount;
use App\Models\MediaAsset;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Publication;
use App\Models\RestaurantSetting;
use App\Models\Reward;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Regression tests for docs/AUDIT_2026-11-29.md remediation. */
class RemediationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'operator'): User
    {
        return User::create(['name' => ucfirst($role), 'email' => uniqid().'@example.test', 'password' => 'test-password', 'role' => $role]);
    }

    private function device(): array
    {
        $screen = Screen::create(['device_id' => 'd8fe60d9-fdbe-4a74-b931-879d0f732705', 'name' => 'TV', 'token_hash' => hash('sha256', 'device-secret'), 'enabled' => true]);
        return [$screen, ['Authorization' => 'Bearer device-secret', 'X-Device-ID' => $screen->device_id]];
    }

    /** A real JPEG carrying an EXIF block with a GPS marker string. */
    private function jpegWithExif(int $w = 64, int $h = 48): string
    {
        $img = imagecreatetruecolor($w, $h);
        ob_start(); imagejpeg($img); $jpeg = ob_get_clean();
        $payload = "Exif\0\0".'GPS-SECRET-LOCATION';
        $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;
        return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
    }

    // ---- Media ----

    public function test_upload_keeps_original_private_and_derivatives_without_metadata(): void
    {
        Storage::fake('public'); Storage::fake('local');
        $this->actingAs($this->user());
        $file = UploadedFile::fake()->createWithContent('dish.jpg', $this->jpegWithExif());
        $this->post('/operacao/fotografias', ['image' => $file])->assertSessionHasNoErrors();

        $asset = MediaAsset::firstOrFail();
        Storage::disk('local')->assertExists($asset->path);
        Storage::disk('public')->assertMissing($asset->path);
        $this->assertStringContainsString('GPS-SECRET-LOCATION', Storage::disk('local')->get($asset->path));
        foreach (MediaAsset::VARIANTS as $variant) {
            $bytes = Storage::disk('public')->get($asset->preferredPath($variant));
            $this->assertStringNotContainsString('GPS-SECRET-LOCATION', $bytes, $variant);
        }
    }

    public function test_upload_rejects_images_over_the_pixel_limit(): void
    {
        Storage::fake('public'); Storage::fake('local');
        $this->actingAs($this->user());
        // Header-only PNG declaring 10000x10000: rejected before any decode.
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', 10000, 10000)."\x08\x02\x00\x00\x00".pack('N', 0);
        $this->post('/operacao/fotografias', ['image' => UploadedFile::fake()->createWithContent('big.png', $png)])
            ->assertSessionHasErrors('image');
        $this->assertSame(0, MediaAsset::count());
    }

    public function test_public_media_requires_published_or_active_reference(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('d/web.jpg', 'jpeg');
        $asset = MediaAsset::create(['disk' => 'public', 'path' => 'o.jpg', 'web_path' => 'd/web.jpg', 'mime_type' => 'image/jpeg', 'sha256' => str_repeat('a', 64), 'size_bytes' => 4]);

        $this->get("/media/{$asset->id}/web")->assertNotFound();               // unused: private
        $content = EditorialContent::create(['type' => 'food', 'title' => 'x', 'media_asset_id' => $asset->id, 'duration_seconds' => 12, 'weight' => 1, 'active' => false]);
        $this->get("/media/{$asset->id}/web")->assertNotFound();               // inactive: private
        $content->update(['active' => true]);
        $this->get("/media/{$asset->id}/web")->assertOk();

        $this->get("/operacao/fotografias/{$asset->id}/ver/web")->assertRedirect('/entrar');
        $this->actingAs($this->user());
        $content->update(['active' => false]);
        $this->get("/operacao/fotografias/{$asset->id}/ver/web")->assertOk();
    }

    public function test_media_in_use_cannot_be_deleted(): void
    {
        Storage::fake('public'); Storage::fake('local');
        $this->actingAs($this->user());
        $asset = MediaAsset::create(['disk' => 'public', 'path' => 'o.jpg', 'web_path' => 'w.jpg', 'mime_type' => 'image/jpeg', 'sha256' => str_repeat('a', 64), 'size_bytes' => 1]);
        EditorialContent::create(['type' => 'food', 'title' => 'x', 'media_asset_id' => $asset->id, 'duration_seconds' => 12, 'weight' => 1, 'active' => true]);
        $this->post("/operacao/fotografias/{$asset->id}/apagar")->assertSessionHasErrors('media');
        EditorialContent::query()->delete();
        $this->post("/operacao/fotografias/{$asset->id}/apagar")->assertSessionHasNoErrors();
        $this->assertModelMissing($asset);
    }

    // ---- Loyalty ----

    public function test_customer_requires_explicit_consent_and_unique_contact(): void
    {
        $operator = $this->user();
        $this->actingAs($operator);
        $this->post('/operacao/fidelizacao/clientes', ['name' => 'Ana', 'phone' => '910000000'])->assertSessionHasErrors('consent');
        $this->assertSame(0, Customer::count());

        $this->post('/operacao/fidelizacao/clientes', ['name' => 'Ana', 'phone' => '910000000', 'consent' => '1'])->assertSessionHasNoErrors();
        $customer = Customer::firstOrFail();
        $this->assertNotNull($customer->consented_at);
        $this->assertSame(\App\Domain\Loyalty\Consent::VERSION, $customer->consent_version);
        $this->assertSame($operator->id, $customer->consent_recorded_by);
        $this->assertNotNull($customer->loyaltyAccount);

        $this->post('/operacao/fidelizacao/clientes', ['name' => 'Outra', 'phone' => '910000000', 'consent' => '1'])->assertSessionHasErrors('phone');
        $this->post('/operacao/fidelizacao/clientes', ['name' => 'Sem contacto', 'consent' => '1'])->assertSessionHasErrors(['phone', 'email']);
        $this->assertSame(1, Customer::count());
    }

    public function test_operator_redeems_reward_and_only_admin_adjusts_or_manages_rewards(): void
    {
        $account = Customer::create(['name' => 'Rui', 'phone' => '1', 'consented_at' => now()])->loyaltyAccount()->create(['active' => true]);
        $account->transactions()->create(['type' => 'earn', 'units' => 5]);
        $reward = Reward::create(['name' => 'Café', 'cost_units' => 5, 'active' => true]);

        $this->actingAs($this->user());
        $this->post("/operacao/fidelizacao/contas/{$account->id}/resgatar", ['reward_id' => $reward->id])->assertSessionHasNoErrors();
        $this->assertSame(0, $account->balance());
        $this->assertDatabaseHas('reward_redemptions', ['loyalty_account_id' => $account->id, 'status' => 'used']);
        $this->post("/operacao/fidelizacao/contas/{$account->id}/resgatar", ['reward_id' => $reward->id])->assertSessionHasErrors('reward');

        $this->post("/operacao/fidelizacao/contas/{$account->id}/corrigir", ['units' => 3, 'reason' => 'x'])->assertForbidden();
        $this->post('/operacao/fidelizacao/recompensas', ['name' => 'Sopa', 'cost_units' => 3])->assertForbidden();

        $this->actingAs($this->user('admin'));
        $this->post("/operacao/fidelizacao/contas/{$account->id}/corrigir", ['units' => -1, 'reason' => 'erro'])->assertSessionHasErrors('units');
        $this->post("/operacao/fidelizacao/contas/{$account->id}/corrigir", ['units' => 2, 'reason' => 'visita esquecida'])->assertSessionHasNoErrors();
        $this->assertSame(2, $account->balance());
        $this->assertDatabaseHas('audit_logs', ['action' => 'loyalty.adjusted']);
    }

    // ---- Settings / legal ----

    public function test_settings_are_admin_only_and_maps_url_must_be_https(): void
    {
        $this->actingAs($this->user());
        $this->post('/operacao/definicoes', ['name' => 'X'])->assertForbidden();
        $this->get('/operacao')->assertDontSee(route('operation.settings'), false);

        $this->actingAs($this->user('admin'));
        $this->post('/operacao/definicoes', ['name' => 'X', 'maps_url' => 'javascript:alert(1)'])->assertSessionHasErrors('maps_url');
        $this->post('/operacao/definicoes', ['name' => 'X', 'maps_url' => 'http://maps.example'])->assertSessionHasErrors('maps_url');
        $this->post('/operacao/definicoes', ['name' => 'X', 'nif' => '12345'])->assertSessionHasErrors('nif');
        $this->post('/operacao/definicoes', ['name' => 'X', 'maps_url' => 'https://maps.example/x', 'legal_name' => 'Cantinho Lda', 'nif' => '509999999', 'privacy_email' => 'privacidade@example.test'])->assertSessionHasNoErrors();
        $this->get('/privacidade')->assertOk()->assertSee('Cantinho Lda, NIF 509999999')->assertSee('privacidade@example.test');
    }

    public function test_public_footer_has_legal_links_and_no_third_party_fonts(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('href="/privacidade"', $html);
        $this->assertStringContainsString('livroreclamacoes.pt', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->get('/privacidade')->assertOk()->assertSee('por confirmar');
    }

    // ---- Signage API ----

    public function test_signage_api_is_stateless_and_rate_limited(): void
    {
        [$screen, $headers] = $this->device();
        $response = $this->getJson('/api/signage/manifest/'.$screen->device_id, $headers)->assertOk();
        $this->assertEmpty($response->headers->getCookies(), 'device API must not start sessions');
        $this->postJson('/api/signage/heartbeat/'.$screen->device_id, ['pinned_version' => 'bundle-old'], $headers)->assertOk();
        $this->assertSame('bundle-old', $screen->fresh()->meta['pinned_version']);

        for ($i = 0; $i < 118; $i++) $this->getJson('/api/signage/manifest/'.$screen->device_id, $headers);
        $this->getJson('/api/signage/manifest/'.$screen->device_id, $headers)->assertStatus(429);
    }

    public function test_release_endpoint_serves_only_the_current_publication(): void
    {
        [, $headers] = $this->device();
        $menu = DailyMenu::create(['service_date' => today()]);
        $menu->items()->create(['category' => 'prato', 'name' => 'A', 'position' => 0, 'available' => true]);
        $first = app(PublishDailyMenu::class)->execute($menu);
        $second = app(PublishDailyMenu::class)->execute($menu);
        $this->get('/api/signage/release/'.$first->id, $headers)->assertNotFound();
        $this->get('/api/signage/release/'.$second->id, $headers)->assertOk();
    }

    public function test_create_screen_command_prints_token_once_and_stores_hash(): void
    {
        $this->artisan('cantinho:create-screen', ['name' => 'Sala'])->assertSuccessful();
        $screen = Screen::firstOrFail();
        $this->assertSame(64, strlen($screen->token_hash));
        $this->assertTrue($screen->enabled);
        $this->artisan('cantinho:create-screen', ['name' => 'x', '--rotate' => $screen->device_id])->assertSuccessful();
        $this->assertNotSame($screen->token_hash, $screen->fresh()->token_hash);
        $this->assertSame(1, Screen::count());
    }

    public function test_prune_removes_only_stale_blobs(): void
    {
        Storage::fake('local');
        $old = 'signage/blobs/'.str_repeat('a', 64); $fresh = 'signage/blobs/'.str_repeat('b', 64);
        Storage::disk('local')->put($old, 'x'); Storage::disk('local')->put($fresh, 'y');
        touch(Storage::disk('local')->path($old), now()->subDays(30)->getTimestamp());
        $this->artisan('cantinho:prune-signage-blobs', ['--days' => 14])->assertSuccessful();
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($fresh);
    }

    // ---- Publishing ----

    public function test_social_channels_are_explicitly_not_configured_or_queued(): void
    {
        $menu = DailyMenu::create(['service_date' => today()]);
        $menu->items()->create(['category' => 'prato', 'name' => 'A', 'position' => 0, 'available' => true]);
        $p = app(PublishDailyMenu::class)->execute($menu);
        $this->assertSame(['not_configured'], $p->attempts->whereIn('channel', ['facebook', 'instagram'])->pluck('status')->unique()->values()->all());

        Queue::fake();
        config(['services.meta.enabled' => true]);
        $p2 = app(PublishDailyMenu::class)->execute($menu);
        $this->assertSame(['queued'], $p2->attempts->whereIn('channel', ['facebook', 'instagram'])->pluck('status')->unique()->values()->all());
        Queue::assertPushed(\App\Jobs\PublishSocialChannel::class, 2);
    }

    public function test_future_day_is_prepared_then_published_by_its_schedule(): void
    {
        $this->actingAs($this->user());
        $day = today()->addDays(2)->toDateString();
        $this->post('/operacao/pratos-de-hoje', ['data' => $day, 'dish1' => 'Bacalhau', 'intent' => 'publish'])->assertSessionHasErrors('publish');
        $this->post('/operacao/pratos-de-hoje', ['data' => $day, 'dish1' => 'Bacalhau', 'intent' => 'draft'])->assertRedirect('/operacao/pratos-de-hoje?data='.$day);
        $this->post('/operacao/pratos-de-hoje', ['data' => today()->addDays(30)->toDateString(), 'dish1' => 'X'])->assertSessionHasErrors('data');

        $this->post('/operacao/pratos-de-hoje/agendar', ['data' => $day, 'scheduled_at' => today()->addDay()->setTime(11, 0)->format('Y-m-d H:i')])->assertSessionHasErrors('scheduled_at');
        $this->post('/operacao/pratos-de-hoje/agendar', ['data' => $day, 'scheduled_at' => today()->addDays(2)->setTime(11, 0)->format('Y-m-d H:i')])->assertSessionHasNoErrors();
        $this->get('/operacao/pratos-de-hoje?data='.$day)->assertOk()->assertSee('Bacalhau');
        $this->assertSame(0, Publication::count());

        $this->travelTo(today()->addDays(2)->setTime(11, 1));
        $this->artisan('cantinho:publish-scheduled')->assertSuccessful();
        $this->assertSame('Bacalhau', Publication::firstOrFail()->payload['items'][0]['name']);
        $this->get('/')->assertSee('Bacalhau');
    }

    // ---- Catalogue / editorial ----

    public function test_new_category_gets_unique_slug_and_editorial_can_be_edited_and_deleted(): void
    {
        $this->actingAs($this->user());
        $this->post('/operacao/carta/categorias', ['name' => 'Sopas do Dia', 'kind' => 'soup', 'position' => 1]);
        $this->post('/operacao/carta/categorias', ['name' => 'Sopas do dia', 'kind' => 'soup', 'position' => 2]);
        $this->assertSame(['sopas-do-dia', 'sopas-do-dia-2'], MenuCategory::orderBy('id')->pluck('slug')->all());

        $this->post('/operacao/conteudos', ['type' => 'food', 'title' => 'Antes', 'duration_seconds' => 12, 'weight' => 5, 'active' => 1]);
        $content = EditorialContent::firstOrFail();
        $this->get('/operacao/conteudos/'.$content->id)->assertOk()->assertSee('Antes');
        $this->post('/operacao/conteudos/'.$content->id, ['type' => 'bulgaria', 'title' => 'Depois', 'duration_seconds' => 12, 'weight' => 5])->assertRedirect('/operacao/conteudos');
        $this->assertSame('Depois', $content->fresh()->title);
        $this->assertFalse($content->fresh()->active);
        $this->post('/operacao/conteudos/'.$content->id.'/apagar');
        $this->assertModelMissing($content);
        $this->assertDatabaseHas('audit_logs', ['action' => 'editorial.deleted']);
    }

    public function test_readiness_reports_missing_restaurant_facts(): void
    {
        $this->artisan('cantinho:readiness')->expectsOutputToContain('[FAIL] restaurant facts confirmed')->assertFailed();
    }

    public function test_bootstrap_seeder_never_resets_an_existing_admin_password(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'boot@example.test', 'password' => 'original-password', 'role' => 'admin']);
        putenv('BOOTSTRAP_ADMIN_EMAIL=boot@example.test'); putenv('BOOTSTRAP_ADMIN_PASSWORD=another-password');
        try { $this->seed(\Database\Seeders\ProductionBootstrapSeeder::class); }
        finally { putenv('BOOTSTRAP_ADMIN_EMAIL'); putenv('BOOTSTRAP_ADMIN_PASSWORD'); }
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('original-password', $admin->fresh()->password));
    }
}
