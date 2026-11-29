<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Models\User;
use Filament\Facades\Filament;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Crée (ou retrouve) un compte administrateur et donne le lien pour choisir son mot de passe. Utilisée par
 * l'installateur ; le lien part aussi par e-mail si l'envoi est configuré.
 */
class Administrateur extends Command
{
    protected $signature = 'cms:administrateur {email} {--nom= : nom affiché}';

    protected $description = 'Crée un administrateur et affiche le lien pour choisir son mot de passe';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Adresse e-mail invalide : $email");

            return self::FAILURE;
        }
        $user = User::query()->firstOrNew(['email' => $email]);
        $nouveau = ! $user->exists;
        $user->forceFill(['name' => $this->option('nom') ?: ($user->name ?: Str::before($email, '@')), 'role' => 'admin']);
        if ($nouveau) {
            $user->password = Str::random(40); // inconnu de tous : le lien ci-dessous sert à choisir le vrai
        }
        $user->save();

        $lien = Filament::getPanel('admin')->getResetPasswordUrl(Password::broker()->createToken($user), $user);
        $this->info(($nouveau ? 'Administrateur créé' : 'Compte passé administrateur').' : '.$email);
        $this->line('Lien pour choisir le mot de passe (valable '.config('auth.passwords.users.expire').' min) :');
        $this->line($lien);

        return self::SUCCESS;
    }
}
