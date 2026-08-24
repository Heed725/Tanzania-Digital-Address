<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin';
    protected $description = 'Create or promote a development administrator';

    public function handle(): int
    {
        $name = $this->ask('Jina la admin');
        $email = $this->ask('Barua pepe ya admin');
        $password = $this->secret('Nywila ya admin');

        $user = User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make($password), 'role' => 'admin']
        );

        $this->info("Admin {$user->email} ametengenezwa/kusasishwa.");
        return self::SUCCESS;
    }
}
