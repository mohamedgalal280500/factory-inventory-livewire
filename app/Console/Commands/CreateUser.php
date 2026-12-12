<?php

namespace App\Console\Commands;

use App\Actions\Fortify\PasswordValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateUser extends Command
{
    use PasswordValidationRules;

    protected $signature = 'user:create {name} {email} {--manager : Give the user the manager role instead of operator}';

    protected $description = 'Create a user account';

    public function handle(): int
    {
        $input = [
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'password' => $this->secret('Password'),
            'password_confirmation' => $this->secret('Repeat the password'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = $this->option('manager') ? UserRole::Manager : UserRole::Operator;

        User::query()->forceCreate([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'role' => $role,
        ]);

        $this->info("{$role->label()} {$input['email']} created.");

        return self::SUCCESS;
    }
}
