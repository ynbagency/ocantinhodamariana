<?php
namespace App\Http\Controllers\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController
{
    public const PASSWORD_RULES = 'required|string|min:12|max:72|confirmed';
    public const PASSWORD_MESSAGES = [
        'password.required' => 'Escolha uma palavra-passe.', 'password.string' => 'Escolha uma palavra-passe.',
        'password.min' => 'A palavra-passe tem de ter pelo menos 12 caracteres.',
        'password.max' => 'A palavra-passe não pode ter mais de 72 caracteres.',
        'password.confirmed' => 'As palavras-passe não coincidem.',
    ];

    public function request(): View { return view('auth.forgot-password'); }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255'], ['email.*' => 'Escreva um email válido.']);
        Password::sendResetLink(['email' => $data['email'], $this->activeOnly()]);
        // Same answer whether or not the account exists.
        return redirect()->route('password.request')->with('sent', true);
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['token' => 'required|string', 'email' => 'required|email', 'password' => self::PASSWORD_RULES],
            self::PASSWORD_MESSAGES + ['email.*' => 'A ligação não está completa. Peça uma nova.', 'token.*' => 'A ligação não está completa. Peça uma nova.'],
        );
        $status = Password::reset(['email' => $data['email'], 'password' => $data['password'], 'token' => $data['token'], $this->activeOnly()], function (User $user, string $password) use ($request) {
            // Open sessions end through the auth.session middleware; the new token ends "keep me signed in".
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            AuditLog::create(['user_id' => $user->id, 'action' => 'account.password_reset', 'subject_type' => User::class, 'subject_id' => $user->id, 'ip' => $request->ip(), 'context' => []]);
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'A ligação expirou ou já foi usada. Peça uma nova.']);
        }
        return redirect()->route('login')->with('status', 'Palavra-passe alterada. Já pode entrar.');
    }

    private function activeOnly(): \Closure { return fn ($query) => $query->whereNull('disabled_at'); }
}
