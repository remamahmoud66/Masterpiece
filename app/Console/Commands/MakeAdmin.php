<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * The live site starts with no accounts at all (the demo accounts are only seeded on a test machine).
 * The owner creates their own admin, with a password only they know:
 *   php artisan salla:make-admin owner@your-domain.jo
 * Run it again with the same e-mail to reset that admin's password.
 */
class MakeAdmin extends Command
{
    protected $signature = 'salla:make-admin {email : The admin e-mail} {--name=Salla Admin : The name shown in the dashboard}';

    protected $description = 'Create the shop owner\'s admin account (or reset its password)';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $password = (string) $this->secret('Password (at least 10 characters, letters and numbers)');
        $confirm = (string) $this->secret('Type the password again');

        $check = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            ['email' => 'required|email:rfc|max:120', 'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()]],
        );
        if ($check->fails()) {
            foreach ($check->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $user->name ?: $this->option('name'),
            'password' => $password,
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->info(($user->wasRecentlyCreated ? 'Admin created: ' : 'Admin updated: ') . $email);

        return self::SUCCESS;
    }
}
