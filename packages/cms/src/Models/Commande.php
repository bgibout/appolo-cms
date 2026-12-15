<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Commande passée sur le site (panier ou borne avec abonnement). Le numéro sert d'identifiant dans la gestion ;
 * l'état ne passe à « payée » que sur la foi de la gestion (retour relu, webhook order.created), jamais du navigateur.
 */
class Commande extends Model
{
    use MassPrunable;

    public const PANIER = 'panier';

    public const ABONNEMENT = 'abonnement';

    public const A_PAYER = 'a_payer';

    public const PAYEE = 'payee';

    public const EXPIREE = 'expiree';

    public const STATUTS = [self::A_PAYER => 'À payer', self::PAYEE => 'Payée', self::EXPIREE => 'Abandonnée'];

    protected $table = 'boutique_commandes';

    protected $fillable = ['type', 'client_id', 'email', 'nom', 'lignes', 'montant_ttc', 'statut', 'reference', 'payee_at', 'confirmee_at'];

    protected function casts(): array
    {
        return ['lignes' => 'array', 'montant_ttc' => 'decimal:2', 'payee_at' => 'datetime', 'confirmee_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Commande $commande) {
            $commande->numero ??= 'W'.now()->format('ymd').'-'.Str::upper(Str::random(8));
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientBoutique::class, 'client_id');
    }

    public function estPayee(): bool
    {
        return $this->statut === self::PAYEE;
    }

    /** Commandes jamais payées : effacées après 30 jours (données du visiteur). */
    public function prunable(): Builder
    {
        return static::query()->where('statut', '!=', self::PAYEE)->where('created_at', '<', now()->subDays(30));
    }
}
