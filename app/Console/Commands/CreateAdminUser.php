<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * The only way to create an administrator account. Public registration always creates clients.
 *
 * The password is requested interactively and never accepted as an argument,
 * so it does not end up in shell history or process listings.
 */
#[Signature('app:create-admin {--name= : Full name} {--email= : Email address}')]
#[Description('Create a verified administrator account (two-factor setup is required at first sign-in)')]
class CreateAdminUser extends Command
{
    public function handle(): int
    {
        $name = $this->option('name') ?: text(label: 'Full name', required: true);
        $email = Str::lower((string) ($this->option('email') ?: text(label: 'Email address', required: true)));
        $password = password(label: 'Password', required: true, hint: 'At least 10 characters, including letters and numbers.');
        $confirmation = password(label: 'Confirm password', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
                'password' => ['required', Password::default(), 'confirmed'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password): User {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole(UserRole::Admin->value);

            return $user;
        });

        $this->components->info("Administrator {$user->email} created. Two-factor authentication must be set up at first sign-in.");

        return self::SUCCESS;
    }
}
