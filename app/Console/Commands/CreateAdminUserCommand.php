<?php

namespace App\Console\Commands;

use App\Models\AdminUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUserCommand extends Command
{
    protected $signature   = 'admin:create {--name= : Nom complet} {--email= : Email} {--password= : Mot de passe}';
    protected $description = 'Créer un utilisateur super-admin pour le panel d\'administration';

    public function handle(): int
    {
        $name     = $this->option('name')     ?? $this->ask('Nom complet');
        $email    = $this->option('email')    ?? $this->ask('Email');
        $password = $this->option('password') ?? $this->secret('Mot de passe');

        if (AdminUser::on('master')->where('email', $email)->exists()) {
            $this->error("Un admin avec l'email {$email} existe déjà.");
            return self::FAILURE;
        }

        AdminUser::on('master')->create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make($password),
        ]);

        $this->info("Admin créé : {$name} <{$email}>");

        return self::SUCCESS;
    }
}
