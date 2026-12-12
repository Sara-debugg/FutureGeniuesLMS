<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lms:create-admin {email} {--name=Administrator}')]
#[Description('Create an administrator with a securely entered password')]
class CreateAdministrator extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
            $this->error('Provide a valid unused email. Existing accounts are never overwritten.');

            return self::FAILURE;
        }
        $password = $this->secret('Choose a password (at least 12 characters)');
        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Password must contain at least 12 characters.');

            return self::FAILURE;
        }
        User::create(['email' => $email, 'name' => $this->option('name'), 'password' => $password, 'role' => 'admin', 'is_active' => true]);
        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
