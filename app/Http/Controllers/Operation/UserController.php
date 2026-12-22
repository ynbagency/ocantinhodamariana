<?php
namespace App\Http\Controllers\Operation;

use App\Domain\Accounts\TwoFactor;
use App\Domain\Operations\Audit;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\ResetPasswordLink;
use App\Notifications\UserInvited;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Accounts, for admins only. Accounts are deactivated, never deleted, so the activity log keeps its author.
 * Nobody can change their own access here, which also guarantees that one active admin always remains.
 */
class UserController
{
    public function index(): View
    {
        return view('operation.users', [
            'users' => User::orderByRaw('disabled_at is not null')->orderBy('name')->get(),
            'invitations' => UserInvitation::with('inviter')->latest('id')->get(),
        ]);
    }

    public function invite(Request $request, Audit $audit): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(
            ['name' => 'required|string|max:120', 'email' => 'required|email|max:255|unique:users,email', 'role' => 'required|in:'.implode(',', array_keys(User::ROLES))],
            ['name.*' => 'Escreva o nome da pessoa.', 'email.unique' => 'Já existe uma conta com este email.', 'email.*' => 'Escreva um email válido.', 'role.*' => 'Escolha um papel.'],
        );
        $token = Str::random(64);
        // A new invitation to the same address replaces the previous link.
        $invitation = UserInvitation::updateOrCreate(['email' => $data['email']], [
            'name' => $data['name'], 'role' => $data['role'], 'token_hash' => hash('sha256', $token),
            'invited_by' => $request->user()->id, 'expires_at' => now()->addHours(UserInvitation::VALID_HOURS),
        ]);
        $audit->write('user.invited', $invitation, ['name' => $invitation->name], $request);
        Notification::route('mail', $invitation->email)->notify(new UserInvited($token, $invitation->role, $request->user()->name));
        return redirect()->route('operation.users')->with('link', ['title' => 'Convite de '.$invitation->name, 'url' => UserInvited::url($token), 'validity' => UserInvitation::VALID_HOURS.' horas']);
    }

    public function cancelInvitation(Request $request, UserInvitation $invitation, Audit $audit): RedirectResponse
    {
        $audit->write('user.invitation_cancelled', $invitation, ['name' => $invitation->name], $request);
        $invitation->delete();
        return redirect()->route('operation.users')->with('status', 'Convite cancelado. A ligação deixou de funcionar.');
    }

    public function role(Request $request, User $user, Audit $audit): RedirectResponse
    {
        $data = $request->validate(['role' => 'required|in:'.implode(',', array_keys(User::ROLES))], ['role.*' => 'Escolha um papel.']);
        $this->change($request, $user, function (User $user) use ($data, $request, $audit) {
            if ($user->role === $data['role']) return;
            if ($user->isAdmin()) $this->revokeIssuedLinks($user);
            $user->update(['role' => $data['role']]);
            $audit->write('user.role_changed', $user, ['name' => $user->name, 'role' => $data['role']], $request);
        });
        return redirect()->route('operation.users')->with('status', $user->name.' tem agora o papel '.User::ROLES[$data['role']].'.');
    }

    public function toggle(Request $request, User $user, Audit $audit): RedirectResponse
    {
        $user = $this->change($request, $user, function (User $user) use ($request, $audit) {
            $disable = !$user->isDisabled();
            $user->forceFill(['disabled_at' => $disable ? now() : null, 'remember_token' => Str::random(60)])->save();
            if ($disable) {
                Password::deleteToken($user);
                if ($user->isAdmin()) $this->revokeIssuedLinks($user);
            }
            $audit->write($disable ? 'user.disabled' : 'user.enabled', $user, ['name' => $user->name], $request);
        });
        return redirect()->route('operation.users')->with('status', $user->isDisabled() ? $user->name.' ficou sem acesso.' : $user->name.' voltou a ter acesso.');
    }

    /** For someone who lost the phone and the recovery codes. */
    public function resetTwoFactor(Request $request, User $user, TwoFactor $twoFactor, Audit $audit): RedirectResponse
    {
        $this->change($request, $user, function (User $user) use ($request, $twoFactor, $audit) {
            $twoFactor->disable($user);
            $audit->write('user.two_factor_reset', $user, ['name' => $user->name], $request);
        });
        return redirect()->route('operation.users')->with('status', 'A verificação em dois passos de '.$user->name.' foi desligada.');
    }

    /** Recovery link to hand over in person when email is not available. */
    public function resetLink(Request $request, User $user, Audit $audit): RedirectResponse
    {
        $url = null;
        $this->change($request, $user, function (User $user) use ($request, $audit, &$url) {
            if ($user->isDisabled()) throw ValidationException::withMessages(['user' => 'Esta conta está desativada.']);
            $url = ResetPasswordLink::url($user->email, Password::createToken($user));
            $audit->write('user.reset_link_created', $user, ['name' => $user->name], $request);
        });
        return redirect()->route('operation.users')->with('link', ['title' => 'Nova palavra-passe de '.$user->name, 'url' => $url, 'validity' => config('auth.passwords.users.expire').' minutos']);
    }

    /**
     * Someone losing admin rights may have kept links they created: an invitation would let them back in,
     * a recovery link would open another account. Recovery links have no author, so all pending ones go (they last an hour).
     */
    private function revokeIssuedLinks(User $admin): void
    {
        UserInvitation::where('invited_by', $admin->id)->delete();
        DB::table(config('auth.passwords.users.table'))->delete();
    }

    private function change(Request $request, User $user, \Closure $callback): User
    {
        return DB::transaction(function () use ($request, $user, $callback) {
            // Locking both rows in a fixed order stops two admins from removing each other at the same time.
            $rows = User::whereIn('id', [$request->user()->id, $user->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $rows[$request->user()->id];
            abort_unless($actor->isAdmin() && !$actor->isDisabled(), 403);
            if ($actor->id === $user->id) throw ValidationException::withMessages(['user' => 'Não pode alterar o seu próprio acesso aqui. Use «A minha conta» ou peça a outro administrador.']);
            $callback($rows[$user->id]);
            return $rows[$user->id];
        });
    }
}
