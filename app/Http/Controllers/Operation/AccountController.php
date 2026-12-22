<?php
namespace App\Http\Controllers\Operation;

use App\Domain\Accounts\TwoFactor;
use App\Domain\Operations\Audit;
use App\Http\Controllers\Auth\PasswordResetController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** The signed-in person's own password and second step. Every change asks for the current password. */
class AccountController
{
    public function show(Request $request, TwoFactor $twoFactor): View
    {
        $user = $request->user();
        $pending = !$user->hasTwoFactor() && filled($user->two_factor_secret);
        return view('operation.account', [
            'user' => $user, 'pending' => $pending,
            'qr' => $pending ? $twoFactor->qrDataUri($user) : null,
            'uri' => $pending ? $twoFactor->uri($user) : null,
        ]);
    }

    public function password(Request $request, Audit $audit): RedirectResponse
    {
        $this->confirmPassword($request);
        $data = $request->validate(['password' => PasswordResetController::PASSWORD_RULES], PasswordResetController::PASSWORD_MESSAGES);
        $request->user()->forceFill(['password' => $data['password']])->save();
        Auth::logoutOtherDevices($data['password']); // refreshes this device's cookie; the others lose access
        $audit->write('account.password_changed', $request->user(), [], $request);
        return back()->with('status', 'Palavra-passe alterada. As sessões noutros dispositivos terminaram.');
    }

    public function startTwoFactor(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $this->confirmPassword($request);
        // Never replace a working second step by accident: it has to be switched off first.
        if (!$request->user()->hasTwoFactor()) $twoFactor->start($request->user());
        return redirect()->route('operation.account');
    }

    public function confirmTwoFactor(Request $request, TwoFactor $twoFactor, Audit $audit): RedirectResponse
    {
        abort_if($request->user()->hasTwoFactor(), 409);
        $data = $request->validate(['code' => 'required|string|max:10'], ['code.*' => 'Escreva o código de 6 dígitos.']);
        $codes = $twoFactor->confirm($request->user(), $data['code']);
        if ($codes === null) return back()->withErrors(['code' => 'Código errado. Escreva o código que aparece agora na aplicação.']);
        $audit->write('account.two_factor_enabled', $request->user(), [], $request);
        return redirect()->route('operation.account')->with('recovery_codes', $codes);
    }

    public function recoveryCodes(Request $request, TwoFactor $twoFactor, Audit $audit): RedirectResponse
    {
        $this->confirmPassword($request);
        abort_unless($request->user()->hasTwoFactor(), 409);
        $codes = $twoFactor->regenerateRecoveryCodes($request->user());
        $audit->write('account.recovery_codes_regenerated', $request->user(), [], $request);
        return redirect()->route('operation.account')->with('recovery_codes', $codes);
    }

    public function disableTwoFactor(Request $request, TwoFactor $twoFactor, Audit $audit): RedirectResponse
    {
        $this->confirmPassword($request);
        $wasOn = $request->user()->hasTwoFactor();
        $twoFactor->disable($request->user());
        if ($wasOn) $audit->write('account.two_factor_disabled', $request->user(), [], $request);
        return redirect()->route('operation.account')->with('status', $wasOn ? 'Verificação em dois passos desligada.' : 'Configuração cancelada.');
    }

    private function confirmPassword(Request $request): void
    {
        $request->validate(['current_password' => 'required|string|current_password'], ['current_password.*' => 'A palavra-passe atual não está certa.']);
    }
}
