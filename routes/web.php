<?php
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DailyMenuController;
use App\Http\Controllers\OperationController;
use App\Http\Controllers\Operation\AccountController;
use App\Http\Controllers\Operation\AuditController;
use App\Http\Controllers\Operation\EditorialController;
use App\Http\Controllers\Operation\LoyaltyController;
use App\Http\Controllers\Operation\MediaController;
use App\Http\Controllers\Operation\MenuCatalogueController;
use App\Http\Controllers\Operation\OrderController as OperationOrderController;
use App\Http\Controllers\Operation\RestaurantSettingsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Operation\SocialController;
use App\Http\Controllers\SocialImageController;
use App\Http\Controllers\Operation\ScreenController;
use App\Http\Controllers\Operation\UserController;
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

Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PublicSiteController::class, 'robots'])->name('robots');

// Take-away orders (404 until an admin enables them)
Route::get('/encomendar', [OrderController::class, 'create'])->name('order.create');
Route::post('/encomendar', [OrderController::class, 'store'])->middleware('throttle:orders')->name('order.store');
Route::get('/encomenda/{token}', [OrderController::class, 'show'])->name('order.show');
Route::post('/encomenda/{token}/cancelar', [OrderController::class, 'cancel'])->name('order.cancel');

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'create'])->name('login');
    Route::post('/entrar', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/entrar/codigo', [LoginController::class, 'challenge'])->name('login.two-factor');
    Route::post('/entrar/codigo', [LoginController::class, 'verify'])->middleware('throttle:two-factor')->name('login.two-factor.verify');

    Route::get('/recuperar', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/recuperar', [PasswordResetController::class, 'send'])->middleware('throttle:account-link')->name('password.email');
    Route::get('/palavra-passe/nova/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/palavra-passe/nova', [PasswordResetController::class, 'update'])->middleware('throttle:account-link')->name('password.update');

    Route::get('/convite/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('/convite/{token}', [InvitationController::class, 'accept'])->middleware('throttle:account-link')->name('invitation.accept');
});
Route::post('/sair', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'auth.session', 'operator'])->prefix('operacao')->name('operation.')->group(function () {
    Route::get('/', [OperationController::class, 'dashboard'])->name('dashboard');
    Route::get('/preview/{channel}', [OperationController::class, 'preview'])->name('preview');
    // Raw TV page (same renderer as the Raspberry Pi bundle), shown scaled inside the preview iframe.
    Route::get('/preview-tv/ecra', [OperationController::class, 'previewTvScreen'])->name('preview.tv-screen');

    // Home page with the current draft, shown inside the site preview iframe.
    Route::get('/preview-site/ecra', [OperationController::class, 'previewSiteScreen'])->name('preview.site-screen');

    // Own account: password and two-factor login
    Route::get('/conta', [AccountController::class, 'show'])->name('account');
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/conta/palavra-passe', [AccountController::class, 'password'])->name('account.password');
        Route::post('/conta/dois-passos', [AccountController::class, 'startTwoFactor'])->name('account.two-factor.start');
        Route::post('/conta/dois-passos/confirmar', [AccountController::class, 'confirmTwoFactor'])->name('account.two-factor.confirm');
        Route::post('/conta/dois-passos/codigos', [AccountController::class, 'recoveryCodes'])->name('account.recovery-codes');
        Route::post('/conta/dois-passos/desligar', [AccountController::class, 'disableTwoFactor'])->name('account.two-factor.disable');
    });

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

    // Take-away orders
    Route::get('/encomendas', [OperationOrderController::class, 'index'])->name('orders');
    Route::get('/encomendas/estado', [OperationOrderController::class, 'poll'])->name('orders.poll');
    Route::post('/encomendas/presenca', [OperationOrderController::class, 'presence'])->name('orders.presence');
    Route::get('/encomendas/horarios', [OperationOrderController::class, 'settings'])->name('orders.settings');
    Route::post('/encomendas/pausa', [OperationOrderController::class, 'pause'])->name('orders.pause');
    Route::post('/encomendas/artigos/{item}/esgotado', [OperationOrderController::class, 'soldOut'])->name('orders.sold-out');
    Route::post('/encomendas/{order}/estado', [OperationOrderController::class, 'move'])->whereNumber('order')->name('orders.move');
    Route::post('/encomendas/{order}/rejeitar', [OperationOrderController::class, 'reject'])->whereNumber('order')->name('orders.reject');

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

        Route::post('/encomendas/horarios', [OperationOrderController::class, 'updateSettings'])->name('orders.settings.update');

        // Accounts and invitations.
        Route::get('/utilizadores', [UserController::class, 'index'])->name('users');
        Route::post('/utilizadores/convites', [UserController::class, 'invite'])->name('users.invite');
        Route::post('/utilizadores/convites/{invitation}/cancelar', [UserController::class, 'cancelInvitation'])->name('users.invitation.cancel');
        Route::post('/utilizadores/{user}/papel', [UserController::class, 'role'])->name('users.role');
        Route::post('/utilizadores/{user}/acesso', [UserController::class, 'toggle'])->name('users.toggle');
        Route::post('/utilizadores/{user}/dois-passos', [UserController::class, 'resetTwoFactor'])->name('users.two-factor');
        Route::post('/utilizadores/{user}/recuperacao', [UserController::class, 'resetLink'])->name('users.reset-link');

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
