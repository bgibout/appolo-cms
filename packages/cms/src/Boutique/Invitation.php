<?php

namespace Appolo\Cms\Boutique;

use Appolo\Cms\Mail\Boutique\CompteDecide;
use Appolo\Cms\Models\ClientBoutique;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

/**
 * Compte repris de l'ancienne boutique : lien pour choisir son mot de passe, valable deux semaines (courtier
 * « boutique-invitation », table à part des liens « mot de passe oublié »), joint à l'e-mail « compte ouvert ».
 */
class Invitation
{
    public static function lien(ClientBoutique $client): string
    {
        $jeton = Password::broker('boutique-invitation')->createToken($client);

        return route('espace-pro.mot-de-passe.nouveau', ['jeton' => $jeton, 'email' => $client->email, 'invitation' => 1]);
    }

    /** Envoie (ou renvoie) l'e-mail « compte ouvert » avec le lien, à un compte validé. */
    public static function envoyer(ClientBoutique $client): bool
    {
        if (! $client->estPro()) {
            return false;
        }
        Mail::to($client->email)->send(new CompteDecide($client));
        $client->forceFill(['invite_at' => now()])->save();

        return true;
    }
}
