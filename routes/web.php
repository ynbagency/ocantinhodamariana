<?php
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DailyMenuController;
use App\Http\Controllers\OperationController;
use App\Http\Controllers\Operation\AuditController;
use App\Http\Controllers\Operation\EditorialController;
use App\Http\Controllers\Operation\LoyaltyController;
use App\Http\Controllers\Operation\MediaController;
use App\Http\Controllers\Operation\MenuCatalogueController;
use App\Http\Controllers\Operation\RestaurantSettingsController;
use App\Http\Controllers\Operation\SocialController;
use App\Http\Controllers\SocialImageController;
use App\Http\Controllers\Operation\ScreenController;
use App\Http\Controllers\PublicMediaController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');
Route::get('/media/{asset}/{variant}', PublicMediaController::class)->name('media.public');
Route::get('/redes/{publication}/post.jpg', SocialImageController::class)->whereNumber('publication')->name('social.image');

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/hoje', [PublicSiteController::class, 'home'])->name('today');
Route::get('/menu', [PublicSiteController::class, 'menu'])->name('public.menu');
Route::get('/menu/{slug}', [PublicSiteController::class, 'categoryPage'])->where('slug', '[a-z0-9-]+')->name('public.category');
Route::get('/menu/{slug}/{item}', [PublicSiteController::class, 'dish'])->where('slug', '[a-z0-9-]+')->whereNumber('item')->name('public.dish');
Route::get('/bulgaria-a-mesa', [PublicSiteController::class, 'bulgaria'])->name('public.bulgaria');
Route::get('/o-cantinho',[PublicSiteController::class, 'story'])->name('public.story');
Route::get('/takeaway', [PublicSiteController::class, 'takeaway'])->name('public.takeaway');
Route::get('/contactos', [PublicSiteController::class, 'contacts'])->name('public.contacts');
Route::get('/fidelizacao', [PublicSiteController::class, 'loyalty'])->name('public.loyalty');
Route::get('/privacidade', [PublicSiteController::class, 'privacy'])->name('public.privacy');

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'create'])->name('login');
    Route::post('/entrar', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('/sair', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'operator'])->prefix('operacao')->name('operation.')->group(function () {
    Route::get('/', [OperationController::class, 'dashboard'])->name('dashboard');
    Route::get('/preview/{channel}', [OperationController::class, 'preview'])->name('preview');
    // Raw TV page (same renderer as the Raspberry Pi bundle), shown scaled inside the preview iframe.
    Route::get('/preview-tv/ecra', [OperationController::class, 'previewTvScreen'])->name('preview.tv-screen');

    // Daily menu (?data=YYYY-MM-DD prepares a future day)
    Route::get('/pratos-de-hoje', [DailyMenuController::class, 'edit'])->name('edit');
    Route::post('/pratos-de-hoje', [DailyMenuController::class, 'store'])->name('store');
    Route::post('/pratos-de-hoje/publicar', [DailyMenuController::class, 'publish'])->name('publish');
    Route::post('/pratos-de-hoje/copiar-ontem', [DailyMenuController::class, 'copyYesterday'])->name('copy-yesterday');
    Route::post('/pratos-de-hoje/agendar', [DailyMenuController::class, 'schedule'])->name('schedule');
    Route::post('/pratos-de-hoje/cancelar-agendamento', [DailyMenuController::class, 'cancelSchedule'])->name('cancel-schedule');
    Route::post('/pratos-de-hoje/disponibilidade', [DailyMenuController::class, 'availability'])->name('availability');

    // Social delivery (Facebook / Instagram)
    Route::post('/redes/{publication}/enviar', [SocialController::class, 'publishVersion'])->name('social.publish');
    Route::post('/redes/{publication}/{channel}/repetir', [SocialController::class, 'retry'])->whereIn('channel', ['facebook', 'instagram'])->name('social.retry');
    Route::post('/redes/{publication}/{channel}/confirmar', [SocialController::class, 'confirm'])->whereIn('channel', ['facebook', 'instagram'])->name('social.confirm');

    // Carta
    Route::get('/carta', [MenuCatalogueController::class, 'index'])->name('catalogue');
    Route::post('/carta/categorias', [MenuCatalogueController::class, 'category'])->name('catalogue.category');
    Route::post('/carta/categorias/{category}', [MenuCatalogueController::class, 'updateCategory'])->name('catalogue.category.update');
    Route::get('/carta/novo', [MenuCatalogueController::class, 'create'])->name('catalogue.create');
    Route::post('/carta/pratos', [MenuCatalogueController::class, 'store'])->name('catalogue.store');
    Route::get('/carta/pratos/{item}', [MenuCatalogueController::class, 'edit'])->name('catalogue.edit');
    Route::post('/carta/pratos/{item}', [MenuCatalogueController::class, 'update'])->name('catalogue.update');

    // TV editorial content
    Route::get('/conteudos', [EditorialController::class, 'index'])->name('editorial');
    Route::post('/conteudos', [EditorialController::class, 'store'])->name('editorial.store');
    Route::get('/conteudos/{content}', [EditorialController::class, 'edit'])->name('editorial.edit');
    Route::post('/conteudos/{content}', [EditorialController::class, 'update'])->name('editorial.update');
    Route::post('/conteudos/{content}/toggle', [EditorialController::class, 'toggle'])->name('editorial.toggle');
    Route::get('/conteudos/{content}/apagar', [EditorialController::class, 'confirmDestroy'])->name('editorial.delete');
    Route::post('/conteudos/{content}/apagar', [EditorialController::class, 'destroy'])->name('editorial.destroy');

    // Photos
    Route::get('/fotografias', [MediaController::class, 'index'])->name('media');
    Route::post('/fotografias', [MediaController::class, 'store'])->name('media.store');
    Route::get('/fotografias/{asset}/ver/{variant}', [MediaController::class, 'show'])->whereIn('variant', ['thumb', 'web', 'signage'])->name('media.show');
    Route::post('/fotografias/{asset}/foco', [MediaController::class, 'updateFocus'])->name('media.focus');
    Route::get('/fotografias/{asset}/apagar', [MediaController::class, 'confirmDestroy'])->name('media.delete');
    Route::post('/fotografias/{asset}/apagar', [MediaController::class, 'destroy'])->name('media.destroy');

    // Loyalty — counter operations
    Route::get('/fidelizacao', [LoyaltyController::class, 'index'])->name('loyalty');
    Route::post('/fidelizacao/clientes', [LoyaltyController::class, 'customer'])->name('loyalty.customer');
    Route::post('/fidelizacao/contas/{account}/ganhar', [LoyaltyController::class, 'earn'])->name('loyalty.earn');
    Route::post('/fidelizacao/contas/{account}/resgatar', [LoyaltyController::class, 'redeem'])->name('loyalty.redeem');

    // Owner/admin only: restaurant facts, reward rules and balance corrections.
    Route::middleware('admin')->group(function () {
        Route::get('/definicoes', [RestaurantSettingsController::class, 'edit'])->name('settings');
        Route::post('/definicoes', [RestaurantSettingsController::class, 'update'])->name('settings.update');
        Route::post('/fidelizacao/recompensas', [LoyaltyController::class, 'reward'])->name('loyalty.reward');
        Route::post('/fidelizacao/recompensas/{reward}/toggle', [LoyaltyController::class, 'toggleReward'])->name('loyalty.reward.toggle');
        Route::post('/fidelizacao/contas/{account}/corrigir', [LoyaltyController::class, 'adjust'])->name('loyalty.adjust');

        // Audit trail (read-only).
        Route::get('/atividade', [AuditController::class, 'index'])->name('audit');

        // Screens (technical): register, token rotation, health detail.
        Route::get('/ecras', [ScreenController::class, 'index'])->name('screens');
        Route::post('/ecras', [ScreenController::class, 'store'])->name('screens.store');
        Route::get('/ecras/{screen}', [ScreenController::class, 'show'])->name('screens.show');
        Route::post('/ecras/{screen}/codigo', [ScreenController::class, 'rotate'])->name('screens.rotate');
        Route::post('/ecras/{screen}/ativar', [ScreenController::class, 'toggle'])->name('screens.toggle');
    });
});
