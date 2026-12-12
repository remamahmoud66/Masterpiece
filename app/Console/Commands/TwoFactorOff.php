<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * An admin who lost their phone cannot pass the second step. The owner, on the server, turns it off for them:
 *   php artisan salla:two-factor-off admin@your-domain.jo
 * They sign in with the password and can turn it on again with the new phone (/admin/security).
 */
class TwoFactorOff extends Command
{
    protected $signature = 'salla:two-factor-off {email : The account e-mail}';

    protected $description = 'Turn off two-step sign-in for one account (lost phone)';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower(trim($this->argument('email'))))->first();
        if (! $user) {
            $this->error('No account with that e-mail.');

            return self::FAILURE;
        }

        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->info('Two-step sign-in is off for ' . $user->email . '.');

        return self::SUCCESS;
    }
}
