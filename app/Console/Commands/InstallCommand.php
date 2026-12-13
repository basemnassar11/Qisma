<?php

namespace App\Console\Commands;

use App\Ledger\Ledger;
use App\Models\Member;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('qisma:install')]
#[Description('Create the first admin user and their Member (100% default split)')]
class InstallCommand extends Command
{
    public function handle(): int
    {
        if (User::where('is_admin', true)->exists()) {
            $this->components->error('Qisma is already installed: an admin exists.');

            return self::FAILURE;
        }

        $input = [
            'name' => $this->ask('Your name'),
            'email' => $this->ask('Email address'),
            'password' => $this->secret('Password'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::default()],
        ]);

        if ($validator->fails()) {
            collect($validator->errors()->all())->each(fn (string $error) => $this->components->error($error));

            return self::FAILURE;
        }

        DB::transaction(function () use ($input) {
            $user = new User($input);
            $user->forceFill(['is_admin' => true, 'email_verified_at' => now()])->save();

            Member::create(['name' => $user->name, 'user_id' => $user->id, 'default_bps' => Ledger::FULL_BPS]);
        });

        $this->components->info('Admin created. You can now log in.');

        return self::SUCCESS;
    }
}
