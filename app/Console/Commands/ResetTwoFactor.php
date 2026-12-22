<?php
namespace App\Console\Commands;

use App\Domain\Accounts\TwoFactor;
use App\Domain\Operations\Audit;
use App\Models\User;
use Illuminate\Console\Command;

class ResetTwoFactor extends Command
{
    protected $signature = 'cantinho:reset-two-factor {email}';
    protected $description = 'Switch off two-factor login for an account (last resort when the only admin is locked out).';

    public function handle(TwoFactor $twoFactor, Audit $audit): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (!$user) { $this->error('Não existe uma conta com este email.'); return self::FAILURE; }
        $twoFactor->disable($user);
        $audit->write('user.two_factor_reset', $user, ['name' => $user->name]);
        $this->info('Verificação em dois passos desligada para '.$user->email.'.');
        return self::SUCCESS;
    }
}
