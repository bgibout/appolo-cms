<?php

namespace Appolo\Cms\Boutique;

use Appolo\Cms\Mail\Boutique\CommandeConfirmee;
use Appolo\Cms\Models\Commande;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Recopie l'état du paiement donné par la gestion (retour du client relu, webhook order.created) ; à la première
 * confirmation du paiement, e-mail au client, une seule fois.
 */
class Confirmation
{
    /** @param  array<string, mixed>  $etat  état de la gestion (status, amount_ttc, order) */
    public static function appliquer(Commande $commande, array $etat): Commande
    {
        $statut = match ((string) ($etat['status'] ?? '')) {
            'completed' => Commande::PAYEE,
            'expired' => Commande::EXPIREE,
            default => null,
        };
        $envoyer = false;
        DB::transaction(function () use ($commande, $etat, $statut, &$envoyer) {
            $commande = Commande::query()->lockForUpdate()->find($commande->id);
            if ($statut && ! $commande->estPayee()) {
                $commande->statut = $statut;
                $commande->payee_at = $statut === Commande::PAYEE ? now() : null;
            }
            if (filled($etat['amount_ttc'] ?? null)) {
                $commande->montant_ttc = $etat['amount_ttc'];
            }
            if (filled($etat['order']['reference'] ?? null)) {
                $commande->reference = $etat['order']['reference'];
            }
            if ($commande->estPayee() && ! $commande->confirmee_at) {
                $commande->confirmee_at = now();
                $envoyer = true;
            }
            $commande->save();
        });
        $commande->refresh();
        if ($envoyer) {
            rescue(fn () => Mail::to($commande->email)->send(new CommandeConfirmee($commande)));
        }

        return $commande;
    }
}
