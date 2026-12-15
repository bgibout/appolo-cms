<?php

namespace Appolo\Cms\Models;

use Appolo\Cms\Mail\Boutique\MotDePasse;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as PeutChangerSonMotDePasse;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Compte pro de la boutique (garde `boutique`, espace /espace-pro). L'état suit la décision d'APPOLO Gestion
 * (webhook account.accepted / account.refused, relu au besoin) ; seuls les comptes validés voient les prix pros.
 */
class ClientBoutique extends Authenticatable implements PeutChangerSonMotDePasse
{
    use CanResetPassword;

    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public const REFUSED = 'refused';

    public const STATUTS = [self::PENDING => 'À valider', self::ACCEPTED => 'Validé', self::REFUSED => 'Refusé'];

    protected $table = 'boutique_clients';

    protected $fillable = ['email', 'password', 'societe', 'siret', 'prenom', 'nom', 'telephone', 'activite', 'message', 'statut', 'note', 'decide_at', 'verifie_at', 'connecte_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'repris_at' => 'datetime', 'invite_at' => 'datetime', 'decide_at' => 'datetime', 'verifie_at' => 'datetime', 'connecte_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (ClientBoutique $client) {
            $client->cle ??= (string) Str::uuid();
            $client->email = mb_strtolower(trim($client->email));
        });
    }

    public function estPro(): bool
    {
        return $this->statut === self::ACCEPTED;
    }

    /** Compte venu de l'ancienne boutique, à inviter à choisir son mot de passe. */
    public function estRepris(): bool
    {
        return $this->repris_at !== null;
    }

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom) ?: $this->societe;
    }

    public function sendPasswordResetNotification($token): void
    {
        Mail::to($this->email)->send(new MotDePasse($this, $token));
    }
}
