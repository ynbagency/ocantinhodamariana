<?php
namespace Tests\Feature;

use App\Domain\Operations\Audit;
use App\Models\AuditLog;
use App\Models\EditorialContent;
use App\Models\MediaAsset;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Category, dish and Bulgária à Mesa pages, branded errors, alt text, delete confirmation and the activity log. */
class SitePagesAndBackofficeTest extends TestCase
{
    use RefreshDatabase;

    private function media(array $extra = []): MediaAsset
    {
        return MediaAsset::create($extra + ['title' => 'Foto', 'disk' => 'public', 'path' => 'o.jpg', 'web_path' => 'w.jpg', 'mime_type' => 'image/jpeg', 'sha256' => str_repeat('a', 64), 'size_bytes' => 4]);
    }

    private function admin(): User
    {
        return User::create(['name' => 'Mariana Silva', 'email' => 'm@example.test', 'password' => 'test-password', 'role' => 'admin']);
    }

    private function operator(): User
    {
        return User::create(['name' => 'Op', 'email' => 'op@example.test', 'password' => 'test-password', 'role' => 'operator']);
    }

    public function test_category_and_dish_pages_only_show_visible_items_under_their_own_category(): void
    {
        $grill = MenuCategory::create(['name' => 'Grelhados', 'slug' => 'grelhados', 'icon' => 'grelhados', 'note' => 'Inclui sopa e café.', 'position' => 1]);
        $sweets = MenuCategory::create(['name' => 'Sobremesas', 'slug' => 'sobremesas', 'position' => 2]);
        $hidden = MenuCategory::create(['name' => 'Escondida', 'slug' => 'escondida', 'active' => false]);
        $photo = $this->media(['alt_text' => 'Picanha fatiada com arroz']);
        $picanha = MenuItem::create(['menu_category_id' => $grill->id, 'name' => 'Picanha', 'price_cents' => 1450, 'media_asset_id' => $photo->id]);
        $off = MenuItem::create(['menu_category_id' => $grill->id, 'name' => 'Fora da carta', 'active' => false]);
        $mousse = MenuItem::create(['menu_category_id' => $sweets->id, 'name' => 'Mousse']);
        MenuItem::create(['menu_category_id' => $hidden->id, 'name' => 'Segredo']);

        $this->get('/menu/grelhados')->assertOk()
            ->assertSee('Picanha')->assertSee('14,50')->assertSee('Inclui sopa e café.')
            ->assertDontSee('Fora da carta')
            ->assertSee('alt="Picanha fatiada com arroz"', false)
            ->assertSee('/menu/grelhados/'.$picanha->id, false)
            ->assertSee('/menu/sobremesas', false);

        $this->get('/menu/grelhados/'.$picanha->id)->assertOk()->assertSee('Picanha')->assertSee('Pergunte-nos antes de pedir.');
        $this->get('/menu/sobremesas/'.$picanha->id)->assertNotFound();   // wrong category: no alternative URL
        $this->get('/menu/grelhados/'.$off->id)->assertNotFound();
        $this->get('/menu/escondida')->assertNotFound();
        $this->get('/menu/nao-existe')->assertNotFound()->assertSee('Esta página não existe');
        $this->get('/menu/sobremesas/'.$mousse->id)->assertOk();

        // The carta links each section and dish to its page.
        $this->get('/menu')->assertOk()->assertSee('/menu/grelhados/'.$picanha->id, false);
    }

    public function test_bulgaria_page_shows_live_bulgaria_stories_only_and_has_an_empty_state(): void
    {
        $this->get('/bulgaria-a-mesa')->assertOk()->assertSee('Em breve');
        EditorialContent::create(['type' => 'bulgaria', 'title' => 'Banitsa', 'body' => 'Massa folhada com queijo.', 'active' => true]);
        EditorialContent::create(['type' => 'bulgaria', 'title' => 'Rascunho búlgaro', 'active' => false]);
        EditorialContent::create(['type' => 'food', 'title' => 'Picanha na TV', 'active' => true]);

        $this->get('/bulgaria-a-mesa')->assertOk()->assertSee('Banitsa')->assertSee('Massa folhada com queijo.')
            ->assertDontSee('Rascunho búlgaro')->assertDontSee('Picanha na TV')->assertDontSee('Em breve');
        $this->get('/')->assertSee('href="/bulgaria-a-mesa"', false);
    }

    public function test_error_pages_are_branded_and_survive_a_broken_database(): void
    {
        Route::get('/__falha', fn () => abort(500));
        // The restaurant facts come from the database: when it is down they throw, and the page must still render.
        $this->app->instance(\App\Domain\Restaurant\RestaurantFacts::class, new class extends \App\Domain\Restaurant\RestaurantFacts {
            public function all(): array { throw new \RuntimeException('database unavailable'); }
        });

        $this->get('/__falha')->assertStatus(500)->assertSee('Algo correu mal do nosso lado')->assertSee('/brand.css', false);
    }

    public function test_photo_description_is_saved_and_validated(): void
    {
        $this->actingAs($this->operator());
        $asset = $this->media();
        $this->post('/operacao/fotografias/'.$asset->id.'/foco', ['focal_x' => .3, 'focal_y' => .6, 'alt_text' => '  Bacalhau à Brás num prato branco  '])->assertSessionHasNoErrors();
        $this->assertSame('Bacalhau à Brás num prato branco', $asset->fresh()->alt_text);
        $this->post('/operacao/fotografias/'.$asset->id.'/foco', ['focal_x' => .3, 'focal_y' => .6, 'alt_text' => str_repeat('x', 161)])->assertSessionHasErrors('alt_text');
        $this->post('/operacao/fotografias/'.$asset->id.'/foco', ['focal_x' => .3, 'focal_y' => .6, 'alt_text' => ''])->assertSessionHasNoErrors();
        $this->assertNull($asset->fresh()->alt_text);
    }

    public function test_deleting_asks_for_confirmation_first(): void
    {
        $this->actingAs($this->operator());
        $content = EditorialContent::create(['type' => 'bulgaria', 'title' => 'Banitsa', 'active' => true]);
        $this->get('/operacao/conteudos/'.$content->id)->assertSee('/operacao/conteudos/'.$content->id.'/apagar', false)
            ->assertDontSee('<form method="post" action="'.url('/operacao/conteudos/'.$content->id.'/apagar').'"', false);
        $this->get('/operacao/conteudos/'.$content->id.'/apagar')->assertOk()->assertSee('Apagar «Banitsa»?')->assertSee('Bulgária à Mesa');
        $this->assertNotNull($content->fresh());
        $this->post('/operacao/conteudos/'.$content->id.'/apagar')->assertRedirect('/operacao/conteudos');
        $this->assertNull($content->fresh());

        // A photo in use cannot be deleted: the confirmation page explains why and offers no delete button.
        $used = $this->media();
        $category = MenuCategory::create(['name' => 'Grelhados', 'slug' => 'grelhados']);
        MenuItem::create(['menu_category_id' => $category->id, 'name' => 'Picanha', 'media_asset_id' => $used->id]);
        $this->get('/operacao/fotografias/'.$used->id.'/apagar')->assertOk()->assertSee('Esta fotografia está a ser usada')->assertDontSee('Apagar fotografia</button>', false);
        $free = $this->media(['title' => 'Livre']);
        $this->get('/operacao/fotografias/'.$free->id.'/apagar')->assertOk()->assertSee('Apagar fotografia</button>', false);
    }

    public function test_activity_log_is_admin_only_readable_and_filterable(): void
    {
        $this->actingAs($this->operator());
        $this->get('/operacao/atividade')->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin);
        $audit = app(Audit::class);
        $audit->write('editorial.deleted', null, ['id' => 9, 'title' => 'Banitsa']);
        $audit->write('loyalty.earned', null, ['units' => 1]);
        AuditLog::create(['action' => 'daily-menu.published', 'context' => ['version' => 3]]);

        $this->get('/operacao/atividade')->assertOk()
            ->assertSee('Mariana Silva')->assertSee('apagou um conteúdo da TV')->assertSee('«Banitsa»')
            ->assertSee('registou uma visita')->assertSee('+1 visita')
            ->assertSee('Sistema')->assertSee('publicou os pratos do dia')
            ->assertSee('não pode ser editado nem apagado');
        $this->get('/operacao/atividade?area=clientes')->assertOk()->assertSee('registou uma visita')->assertDontSee('apagou um conteúdo da TV');
        $this->get('/operacao/atividade?area=inventada')->assertSessionHasErrors('area');

        // Admin navigation reaches it; operators do not see the link.
        $this->get('/operacao')->assertSee(route('operation.audit'), false);
    }

    public function test_operator_navigation_hides_admin_pages(): void
    {
        $this->actingAs($this->operator());
        $this->get('/operacao')->assertOk()
            ->assertDontSee(route('operation.audit'), false)
            ->assertDontSee(route('operation.screens'), false)
            ->assertDontSee(route('operation.settings'), false)
            ->assertSee(route('operation.media'), false);
    }
}
