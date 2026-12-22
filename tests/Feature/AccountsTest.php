<?php
namespace Tests\Feature;

use App\Domain\Accounts\TwoFactor;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\ResetPasswordLink;
use App\Notifications\UserInvited;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Invitations, access changes, password recovery and two-factor login. */
class AccountsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'uma-palavra-passe-boa';
    private const NEW_PASSWORD = 'outra-palavra-passe-boa';

    private function user(string $email = 'op@example.test', string $role = 'operator'): User
    {
        return User::create(['name' => 'Pessoa '.$email, 'email' => $email, 'password' => self::PASSWORD, 'role' => $role])->fresh();
    }

    private function admin(): User { return $this->user('admin@example.test', 'admin'); }

    /** @return list<string> recovery codes */
    private function enableTwoFactor(User $user): array
    {
        $service = app(TwoFactor::class);
        $service->start($user);
        $codes = $service->confirm($user, $this->code($user));
        $user->forceFill(['two_factor_last_step' => null])->save(); // let the test use the current code again
        return $codes;
    }

    private function code(User $user): string { return app(Google2FA::class)->getCurrentOtp($user->fresh()->two_factor_secret); }

    private function login(string $email = 'op@example.test', string $password = self::PASSWORD)
    {
        return $this->post('/entrar', ['email' => $email, 'password' => $password]);
    }

    public function test_only_admins_manage_accounts(): void
    {
        $operator = $this->user(); $admin = $this->admin();
        $this->get('/operacao/utilizadores')->assertRedirect('/entrar');
        $this->actingAs($operator)->get('/operacao/utilizadores')->assertForbidden();
        $this->actingAs($operator)->post('/operacao/utilizadores/convites', ['name' => 'X', 'email' => 'x@example.test', 'role' => 'admin'])->assertForbidden();
        $this->actingAs($operator)->post("/operacao/utilizadores/{$admin->id}/acesso")->assertForbidden();
        $this->actingAs($operator)->post("/operacao/utilizadores/{$operator->id}/papel", ['role' => 'admin'])->assertForbidden();
        $this->assertSame(0, UserInvitation::count());
        $this->assertSame('operator', $operator->fresh()->role);
        $this->actingAs($admin)->get('/operacao/utilizadores')->assertOk()->assertSee('op@example.test');
    }

    public function test_invitation_creates_the_account_once_and_only_on_acceptance(): void
    {
        Notification::fake();
        $response = $this->actingAs($this->admin())->post('/operacao/utilizadores/convites', ['name' => 'Ana', 'email' => ' Ana@Example.test ', 'role' => 'operator'])->assertRedirect('/operacao/utilizadores');
        $token = null;
        Notification::assertSentOnDemand(UserInvited::class, function ($n, $_, $to) use (&$token) { $token = $n->token; return $to->routes['mail'] === 'ana@example.test'; });
        $this->assertStringEndsWith('/convite/'.$token, $response->getSession()->get('link')['url']);
        $this->assertSame(hash('sha256', $token), UserInvitation::sole()->token_hash);
        $this->assertDatabaseMissing('users', ['email' => 'ana@example.test']);
        $this->post('/sair');

        $this->get('/convite/'.$token)->assertOk()->assertSee('Ana')->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/convite/'.$token, ['password' => 'curta', 'password_confirmation' => 'curta'])->assertSessionHasErrors('password');
        // A role in the request is ignored: the invitation decides.
        $this->post('/convite/'.$token, ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD, 'role' => 'admin'])->assertRedirect('/entrar');
        $this->assertSame('operator', User::where('email', 'ana@example.test')->sole()->role);
        $this->get('/convite/'.$token)->assertSee('Convite sem efeito');
        $this->login('ana@example.test')->assertRedirect('/operacao');
    }

    public function test_expired_replaced_and_cancelled_invitations_do_not_work(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $invite = function (string $email) use ($admin) {
            $url = $this->actingAs($admin)->post('/operacao/utilizadores/convites', ['name' => 'Ana', 'email' => $email, 'role' => 'operator'])->getSession()->get('link')['url'];
            $this->post('/sair');
            return basename($url);
        };
        $first = $invite('a@example.test'); $second = $invite('a@example.test'); $cancelled = $invite('b@example.test');
        $this->actingAs($admin)->post('/operacao/utilizadores/convites/'.UserInvitation::where('email', 'b@example.test')->value('id').'/cancelar')->assertRedirect();
        $this->post('/sair');
        $try = fn (string $t) => $this->post('/convite/'.$t, ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD]);
        $try($first); $try($cancelled);
        $this->assertSame(1, User::count());
        $this->travel(UserInvitation::VALID_HOURS + 1)->hours();
        $try($second);
        $this->assertSame(1, User::count());
    }

    public function test_links_created_by_an_admin_die_with_their_admin_rights(): void
    {
        Notification::fake();
        $admin = $this->admin(); $victim = $this->user();
        foreach (['acesso' => [], 'papel' => ['role' => 'operator']] as $path => $data) {
            $leaving = $this->user("sai-{$path}@example.test", 'admin');
            $invite = $this->actingAs($leaving)->post('/operacao/utilizadores/convites', ['name' => 'X', 'email' => "volta-{$path}@example.test", 'role' => 'admin'])->getSession()->get('link')['url'];
            $reset = $this->actingAs($leaving)->post("/operacao/utilizadores/{$victim->id}/recuperacao")->getSession()->get('link')['url'];
            $this->actingAs($admin)->post("/operacao/utilizadores/{$leaving->id}/{$path}", $data)->assertSessionHasNoErrors();
            $this->assertSame(0, UserInvitation::count());
            $this->post('/sair');
            $new = ['password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD];
            $this->post('/convite/'.basename($invite), $new);
            $this->assertDatabaseMissing('users', ['email' => "volta-{$path}@example.test"]);
            $this->post('/palavra-passe/nova', $new + ['email' => $victim->email, 'token' => basename(parse_url($reset, PHP_URL_PATH))])->assertSessionHasErrors('email');
        }
    }

    public function test_invitation_is_refused_when_the_inviter_is_no_longer_an_active_admin(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $token = basename($this->actingAs($admin)->post('/operacao/utilizadores/convites', ['name' => 'X', 'email' => 'x@example.test', 'role' => 'admin'])->getSession()->get('link')['url']);
        $this->post('/sair');
        $admin->forceFill(['disabled_at' => now()])->save(); // changed outside the page, e.g. in the database
        $this->get('/convite/'.$token)->assertSee('Convite sem efeito');
        $this->post('/convite/'.$token, ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD]);
        $this->assertSame(1, User::count());
    }

    public function test_existing_accounts_cannot_be_invited(): void
    {
        $this->user();
        $this->actingAs($this->admin())->post('/operacao/utilizadores/convites', ['name' => 'X', 'email' => 'OP@example.test', 'role' => 'operator'])->assertSessionHasErrors('email');
    }

    public function test_deactivated_accounts_lose_open_sessions_and_cannot_return(): void
    {
        $operator = $this->user(); $admin = $this->admin();
        $this->login()->assertRedirect('/operacao');
        $this->get('/operacao')->assertOk();
        $operator->forceFill(['disabled_at' => now()])->save();
        $this->app['auth']->forgetGuards();
        $this->get('/operacao')->assertRedirect('/entrar');
        $this->assertGuest();
        $this->login()->assertSessionHasErrors(['email' => 'Email ou palavra-passe incorretos.']);
        $this->assertGuest();

        Notification::fake();
        $this->post('/recuperar', ['email' => $operator->email])->assertSessionHas('sent');
        Notification::assertNothingSent();

        $this->actingAs($admin)->post("/operacao/utilizadores/{$operator->id}/acesso")->assertRedirect();
        $this->assertFalse($operator->fresh()->isDisabled());
    }

    public function test_admins_cannot_change_their_own_access(): void
    {
        $admin = $this->admin();
        foreach (['papel' => ['role' => 'operator'], 'acesso' => [], 'dois-passos' => [], 'recuperacao' => []] as $path => $data) {
            $this->actingAs($admin)->post("/operacao/utilizadores/{$admin->id}/{$path}", $data)->assertSessionHasErrors('user');
        }
        $this->assertTrue($admin->fresh()->isAdmin()); $this->assertFalse($admin->fresh()->isDisabled());
    }

    public function test_password_recovery_is_neutral_single_use_and_expires(): void
    {
        Notification::fake();
        $user = $this->user();
        $this->post('/recuperar', ['email' => 'ninguem@example.test'])->assertRedirect('/recuperar')->assertSessionHas('sent')->assertSessionHasNoErrors();
        Notification::assertNothingSent();
        $this->post('/recuperar', ['email' => $user->email])->assertRedirect('/recuperar')->assertSessionHas('sent');
        $token = null;
        Notification::assertSentTo($user, ResetPasswordLink::class, function ($n) use (&$token) { $token = $n->token; return true; });
        $this->assertNotSame($token, DB::table('password_reset_tokens')->value('token'));

        $data = ['token' => $token, 'email' => $user->email, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD];
        $this->get("/palavra-passe/nova/{$token}?email={$user->email}")->assertOk();
        $this->post('/palavra-passe/nova', $data)->assertRedirect('/entrar');
        $this->post('/palavra-passe/nova', $data)->assertSessionHasErrors('email');
        $this->login($user->email)->assertSessionHasErrors();
        $this->login($user->email, self::NEW_PASSWORD)->assertRedirect('/operacao');
    }

    public function test_recovery_links_expire(): void
    {
        $user = $this->user();
        $token = app('auth.password.broker')->createToken($user);
        $this->travel(61)->minutes();
        $this->post('/palavra-passe/nova', ['token' => $token, 'email' => $user->email, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])->assertSessionHasErrors('email');
    }

    public function test_links_use_app_url_and_not_the_request_host(): void
    {
        config(['app.url' => 'https://cantinho.test']);
        $this->assertStringStartsWith('https://cantinho.test/palavra-passe/nova/abc', ResetPasswordLink::url('a@example.test', 'abc'));
        $this->assertSame('https://cantinho.test/convite/abc', UserInvited::url('abc'));
        $this->assertStringContainsString('https://cantinho.test/convite/abc', (string) (new UserInvited('abc', 'operator', 'Mariana'))->toMail(new \stdClass)->render());
    }

    public function test_changing_the_password_needs_the_current_one_and_ends_other_sessions(): void
    {
        $user = $this->user();
        $this->login(); $this->get('/operacao')->assertOk();
        $this->post('/operacao/conta/palavra-passe', ['current_password' => 'errada', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])->assertSessionHasErrors('current_password');
        $this->post('/operacao/conta/palavra-passe', ['current_password' => self::PASSWORD, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])->assertSessionHasNoErrors();
        $this->get('/operacao')->assertOk(); // this device stays signed in

        $user->fresh()->forceFill(['password' => 'mudada-noutro-dispositivo'])->save();
        $this->app['auth']->forgetGuards();
        $this->get('/operacao')->assertRedirect('/entrar');
    }

    public function test_two_factor_setup_requires_password_and_a_valid_code(): void
    {
        $user = $this->user();
        $this->actingAs($user)->post('/operacao/conta/dois-passos', ['current_password' => 'errada'])->assertSessionHasErrors('current_password');
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->actingAs($user)->post('/operacao/conta/dois-passos', ['current_password' => self::PASSWORD])->assertRedirect('/operacao/conta');
        $this->assertFalse($user->fresh()->hasTwoFactor()); // unconfirmed secrets never lock anyone out
        $this->actingAs($user->fresh())->get('/operacao/conta')->assertOk()->assertSee('data:image/svg+xml;base64,', false);
        $this->actingAs($user->fresh())->post('/operacao/conta/dois-passos/confirmar', ['code' => 'abcdef'])->assertSessionHasErrors('code');
        $response = $this->actingAs($user->fresh())->post('/operacao/conta/dois-passos/confirmar', ['code' => $this->code($user)])->assertSessionHasNoErrors();
        $codes = $response->getSession()->get('recovery_codes');
        $this->assertCount(8, array_unique($codes));
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $raw = DB::table('users')->where('id', $user->id)->first();
        $this->assertStringNotContainsString($user->fresh()->two_factor_secret, $raw->two_factor_secret);
        $this->assertNotContains($codes[0], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_login_waits_for_the_second_step_and_rejects_replayed_codes(): void
    {
        $user = $this->user(); $this->enableTwoFactor($user);
        $this->login()->assertRedirect('/entrar/codigo');
        $this->assertGuest();
        $this->get('/operacao')->assertRedirect('/entrar');
        $this->get('/entrar/codigo')->assertOk();
        $this->post('/entrar/codigo', ['code' => 'abcdef'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $code = $this->code($user);
        $this->post('/entrar/codigo', ['code' => $code])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->post('/sair');
        $this->login();
        $this->post('/entrar/codigo', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_second_step_needs_a_recent_password_and_limits_guesses(): void
    {
        $user = $this->user(); $this->enableTwoFactor($user);
        $this->get('/entrar/codigo')->assertRedirect('/entrar');
        $this->post('/entrar/codigo', ['code' => $this->code($user)])->assertRedirect('/entrar');
        $this->assertGuest();
        $this->login();
        for ($i = 0; $i < 5; $i++) $this->post('/entrar/codigo', ['code' => 'abcdef'])->assertSessionHasErrors('code');
        $this->post('/entrar/codigo', ['code' => $this->code($user)])->assertTooManyRequests();
        $this->travel(11)->minutes();
        $this->post('/entrar/codigo', ['code' => $this->code($user)])->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_recovery_codes_work_once(): void
    {
        $user = $this->user(); $codes = $this->enableTwoFactor($user);
        $this->login(); $this->post('/entrar/codigo', ['code' => strtoupper($codes[0])]);
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);
        $this->post('/sair');
        $this->login(); $this->post('/entrar/codigo', ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_password_recovery_does_not_bypass_the_second_step(): void
    {
        $user = $this->user(); $this->enableTwoFactor($user);
        $token = app('auth.password.broker')->createToken($user);
        $this->post('/palavra-passe/nova', ['token' => $token, 'email' => $user->email, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD]);
        $this->assertGuest();
        $this->login($user->email, self::NEW_PASSWORD)->assertRedirect('/entrar/codigo');
    }

    public function test_admin_helps_a_locked_out_person_and_every_step_is_logged(): void
    {
        $user = $this->user(); $this->enableTwoFactor($user); $admin = $this->admin();
        $url = $this->actingAs($admin)->post("/operacao/utilizadores/{$user->id}/recuperacao")->getSession()->get('link')['url'];
        $this->assertStringContainsString('/palavra-passe/nova/', $url);
        $this->actingAs($admin)->post("/operacao/utilizadores/{$user->id}/dois-passos")->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->hasTwoFactor());
        $this->actingAs($admin)->post("/operacao/utilizadores/{$user->id}/papel", ['role' => 'admin'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/operacao/utilizadores/{$user->id}/acesso");
        $this->assertEqualsCanonicalizing(
            ['user.reset_link_created', 'user.two_factor_reset', 'user.role_changed', 'user.disabled'],
            AuditLog::where('action', 'like', 'user.%')->pluck('action')->all(),
        );
        $this->assertStringNotContainsString(basename(parse_url($url, PHP_URL_PATH)), AuditLog::all()->toJson());
        $this->actingAs($admin)->get('/operacao/atividade?area=administracao')->assertOk()->assertSee('desativou uma conta');
    }

    public function test_console_can_switch_off_two_factor_for_a_locked_out_admin(): void
    {
        $admin = $this->admin(); $this->enableTwoFactor($admin);
        $this->artisan('cantinho:reset-two-factor', ['email' => 'nao@example.test'])->assertFailed();
        $this->artisan('cantinho:reset-two-factor', ['email' => $admin->email])->assertSuccessful();
        $this->assertFalse($admin->fresh()->hasTwoFactor());
    }
}
