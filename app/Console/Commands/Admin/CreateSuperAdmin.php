<?php

namespace App\Console\Commands\Admin;

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

#[Signature('admin:create-super-admin {--name=} {--email=}')]
#[Description('Create the initial Super Admin account.')]
class CreateSuperAdmin extends Command
{
    public function handle(): int
    {
        if (Admin::query()->exists()) {
            $this->error('An admin account already exists. The bootstrap command is disabled.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?? $this->ask('Name')));
        $email = mb_strtolower(trim((string) ($this->option('email') ?? $this->ask('Email'))));
        $password = (string) $this->secret('Password');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $superAdminRole = Role::query()->where('slug', 'super-admin')->first();

        if (! $superAdminRole) {
            $this->error('Run "php artisan db:seed" before creating the first Super Admin.');

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $email, $password, $superAdminRole): void {
                $admin = Admin::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'is_active' => true,
                ]);

                $admin->roles()->attach($superAdminRole);
            });
        } catch (QueryException $exception) {
            report($exception);
            $this->error('The Super Admin account could not be created.');

            return self::FAILURE;
        }

        $this->info('Super Admin account created.');

        return self::SUCCESS;
    }
}
