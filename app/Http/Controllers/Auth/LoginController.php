<?php
namespace App\Http\Controllers\Auth;

use App\Domain\Accounts\TwoFactor;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController
{
    /** Session key of a login that passed the password but still needs the second step. */
    public const PENDING = 'login.two_factor';
    private const PENDING_MINUTES = 10;

    public function create() { return view('auth.login'); }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(
            ['email' => 'required|email', 'password' => 'required|string'],
            ['email.*' => 'Escreva um email válido.', 'password.*' => 'Escreva a palavra-passe.'],
        );
        $valid = Auth::validate($credentials);
        $user = Auth::getLastAttempted();
        // A deactivated account gets the same answer as a wrong password.
        if (!$valid || !$user instanceof User || $user->isDisabled()) {
            return back()->withErrors(['email' => 'Email ou palavra-passe incorretos.'])->onlyInput('email');
        }
        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put(self::PENDING, ['id' => $user->id, 'remember' => $request->boolean('remember'), 'until' => now()->addMinutes(self::PENDING_MINUTES)->getTimestamp()]);
            return redirect()->route('login.two-factor');
        }
        return $this->complete($request, $user, $request->boolean('remember'));
    }

    public function challenge(Request $request)
    {
        return $this->pendingUser($request) ? view('auth.two-factor') : redirect()->route('login');
    }

    public function verify(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (!$user) return redirect()->route('login')->withErrors(['email' => 'O tempo para confirmar acabou. Entre outra vez.']);

        $data = $request->validate(['code' => 'required|string|max:40'], ['code.*' => 'Escreva o código.']);
        if (!$twoFactor->verifyCode($user, $data['code']) && !$twoFactor->useRecoveryCode($user, $data['code'])) {
            return back()->withErrors(['code' => 'Código errado ou expirado. Escreva o código que aparece agora na aplicação.']);
        }
        return $this->complete($request, $user, (bool) $request->session()->get(self::PENDING.'.remember'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    private function complete(Request $request, User $user, bool $remember): RedirectResponse
    {
        $request->session()->forget(self::PENDING);
        Auth::login($user, $remember);
        $request->session()->regenerate();
        User::whereKey($user->id)->update(['last_login_at' => now()]);
        return redirect()->intended(route('operation.dashboard'));
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::PENDING);
        if (!is_array($pending) || $pending['until'] < now()->getTimestamp()) {
            $request->session()->forget(self::PENDING);
            return null;
        }
        $user = User::find($pending['id']);
        return $user && !$user->isDisabled() && $user->hasTwoFactor() ? $user : null;
    }
}
