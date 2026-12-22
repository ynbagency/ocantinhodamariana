<?php
namespace App\Http\Controllers\Auth;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvitationController
{
    public function show(string $token): View
    {
        return view('auth.invitation', ['token' => $token, 'invitation' => $this->find($token)]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate(['password' => PasswordResetController::PASSWORD_RULES], PasswordResetController::PASSWORD_MESSAGES);
        $created = DB::transaction(function () use ($request, $token, $data) {
            $invitation = $this->find($token, lock: true);
            if (!$invitation || User::where('email', $invitation->email)->exists()) return false;
            $user = User::create(['name' => $invitation->name, 'email' => $invitation->email, 'password' => $data['password'], 'role' => $invitation->role]);
            $invitation->delete();
            AuditLog::create(['user_id' => $user->id, 'action' => 'user.invitation_accepted', 'subject_type' => User::class, 'subject_id' => $user->id, 'ip' => $request->ip(), 'context' => ['name' => $user->name]]);
            return true;
        });
        if (!$created) return redirect()->route('invitation.show', $token);
        return redirect()->route('login')->with('status', 'Conta criada. Entre com o seu email e a palavra-passe que escolheu.');
    }

    private function find(string $token, bool $lock = false): ?UserInvitation
    {
        $invitation = UserInvitation::where('token_hash', hash('sha256', $token))->when($lock, fn ($q) => $q->lockForUpdate())->first();
        if (!$invitation || $invitation->isExpired()) return null;
        // An invitation is only as good as the admin behind it.
        $inviter = User::whereKey($invitation->invited_by)->when($lock, fn ($q) => $q->lockForUpdate())->first();
        return $inviter?->isAdmin() && !$inviter->isDisabled() ? $invitation : null;
    }
}
