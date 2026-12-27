<?php
namespace Tests\Feature;

use App\Domain\Ordering\OrderSettings;
use App\Models\DailyMenu;
use App\Models\MediaAsset;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\RestaurantSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Fixes from the December 2026 design review: sharing data, one ordering path, Portuguese messages and the site preview. */
class SiteReviewTest extends TestCase
{
    use RefreshDatabase;

    private function operator(): User
    {
        return User::create(['name' => 'Op', 'email' => 'op@example.test', 'password' => 'test-password', 'role' => 'operator']);
    }

    private function takeaway(): MenuCategory
    {
        $category = MenuCategory::create(['name' => 'Take away', 'slug' => 'takeaway']);
        MenuItem::create(['menu_category_id' => $category->id, 'name' => 'Frango', 'price_cents' => 1490, 'unit' => 'kg']);
        return $category;
    }

    public function test_pages_have_their_own_description_canonical_and_share_image(): void
    {
        $category = $this->takeaway();
        $item = MenuItem::create(['menu_category_id' => $category->id, 'name' => 'Bife "à casa" <b>', 'price_cents' => 900]);
        $descriptions = [];
        foreach (['/', '/menu', '/takeaway', '/o-cantinho', '/bulgaria-a-mesa', '/contactos', '/privacidade', '/menu/takeaway', '/menu/takeaway/'.$item->id] as $path) {
            $html = $this->get($path)->assertOk()->assertSee('<link rel="canonical" href="'.url($path).'">', false)->assertSee('property="og:image" content="http', false)->getContent();
            $this->assertSame(1, preg_match('/<meta name="description" content="([^"]+)">/', $html, $m), $path);
            $this->assertStringNotContainsString('<b>', $m[1]);
            $descriptions[] = $m[1];
        }
        $this->assertSame($descriptions, array_unique($descriptions));
        $this->get('/hoje')->assertSee('<link rel="canonical" href="'.url('/').'">', false);
        $this->assertFileExists(public_path('assets/partilha.jpg'));
    }

    public function test_structured_data_only_states_confirmed_facts(): void
    {
        $read = function () {
            preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $this->get('/')->getContent(), $m);
            return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
        };
        $this->assertArrayNotHasKey('telephone', $read());
        $this->assertArrayNotHasKey('openingHoursSpecification', $read());
        foreach (['phone' => '964 776 766', 'opening_hours' => 'Todos os dias, das 8h às 22h', 'address' => 'Rua </script>'] as $k => $v) RestaurantSetting::create(['key' => $k, 'value' => $v, 'public' => true]);
        app()->forgetScopedInstances();
        $data = $read();
        $this->assertSame('Restaurant', $data['@type']);
        $this->assertSame(['08:00', '22:00'], [$data['openingHoursSpecification']['opens'], $data['openingHoursSpecification']['closes']]);
        $this->assertSame('Rua </script>', $data['address']['streetAddress']);
    }

    public function test_sitemap_lists_visible_pages_and_only_production_is_indexed(): void
    {
        $category = $this->takeaway();
        $hidden = MenuItem::create(['menu_category_id' => $category->id, 'name' => 'Oculto', 'active' => false]);
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')
            ->assertSee(url('/menu/takeaway'), false)->assertDontSee('/menu/takeaway/'.$hidden->id.'<', false)->assertDontSee('operacao');
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false);
        $this->app['env'] = 'production';
        $this->get('/robots.txt')->assertSee('Sitemap: ')->assertSee('Disallow: /operacao')->assertDontSee("Disallow: /\n", false);
    }

    public function test_home_and_takeaway_offer_a_single_ordering_path(): void
    {
        $this->takeaway();
        RestaurantSetting::create(['key' => 'phone', 'value' => '964 776 766', 'public' => true]);
        $this->get('/')->assertSee('Ligar para encomendar')->assertDontSee('/encomendar"', false);
        $this->get('/takeaway')->assertSee('Ligar para encomendar')->assertDontSee('Copiar pedido')->assertSee('o preço final é o da balança');
        app(OrderSettings::class)->save(['enabled' => true, 'windows' => [['12:00', '14:00']]]);
        app()->forgetScopedInstances();
        $this->get('/')->assertSee('href="'.route('order.create').'"', false)->assertDontSee('Ligar para encomendar');
        $this->get('/takeaway')->assertSee('Encomendar online');
    }

    public function test_catalogue_can_be_searched_and_paged_in_portuguese(): void
    {
        $this->actingAs($this->operator());
        $a = MenuCategory::create(['name' => 'Peixe', 'slug' => 'peixe']);
        $b = MenuCategory::create(['name' => 'Carne', 'slug' => 'carne']);
        for ($i = 1; $i <= 31; $i++) MenuItem::create(['menu_category_id' => $a->id, 'name' => sprintf('Peixe %02d', $i)]);
        MenuItem::create(['menu_category_id' => $b->id, 'name' => 'Picanha']);

        $this->get('/operacao/carta')->assertOk()->assertSee('Seguinte')->assertSee('1 a 30 de 32')->assertDontSee('pagination.')->assertDontSee('Showing');
        $this->get('/operacao/carta?q=picanha')->assertSee('Picanha')->assertDontSee('Peixe 01');
        $this->get('/operacao/carta?categoria='.$a->id)->assertSee('categoria='.$a->id.'&amp;page=2', false)->assertDontSee('<strong>Picanha</strong>', false);
        $this->get('/operacao/carta?q=nada')->assertSee('Nenhum prato corresponde ao filtro.');
    }

    public function test_validation_messages_are_in_portuguese(): void
    {
        $this->actingAs($this->operator())->post('/operacao/carta/pratos', ['name' => '', 'price' => -1, 'active' => 1])
            ->assertSessionHasErrors(['name' => 'Preencha o campo «Nome».', 'price' => 'O campo «Preço» tem de ser pelo menos 0.']);
    }

    public function test_site_preview_is_the_real_home_page_with_the_draft(): void
    {
        $photo = MediaAsset::create(['title' => 'Foto', 'disk' => 'public', 'path' => 'o.jpg', 'web_path' => 'w.jpg', 'mime_type' => 'image/jpeg', 'sha256' => str_repeat('a', 64), 'size_bytes' => 4]);
        $this->get('/operacao/preview-site/ecra')->assertRedirect('/entrar');
        $menu = DailyMenu::create(['service_date' => today(), 'status' => 'draft', 'price_cents' => 950]);
        $menu->items()->create(['category' => 'prato', 'name' => 'Rascunho de arroz', 'position' => 0, 'available' => true, 'media_asset_id' => $photo->id]);

        $this->actingAs($this->operator())->get('/operacao/preview/site')->assertOk()->assertSee(route('operation.preview.site-screen'), false)->assertDontSee('Hoje sabe bem');
        $this->get('/operacao/preview-site/ecra')->assertOk()->assertSee('Rascunho de arroz')->assertSee('9,50')->assertSee('Hoje na Mariana')
            ->assertSee($photo->operatorUrl('web'), false)->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/')->assertDontSee('Rascunho de arroz');
    }

    public function test_menu_pages_can_be_kept_offline_but_errors_cannot(): void
    {
        $this->takeaway();
        $this->assertStringContainsString('public', $this->get('/menu/takeaway')->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $this->get('/menu/nao-existe')->headers->get('Cache-Control'));
        // Every file in the offline shell must exist: one missing file would stop the installation.
        preg_match_all("#'(/assets/[^'`$]+\.\w+)'#", file_get_contents(public_path('service-worker.js')), $m);
        foreach ($m[1] as $file) $this->assertFileExists(public_path($file));
    }
}
