<?php

namespace Appolo\Cms\Mail\Boutique;

use Appolo\Cms\Boutique\Invitation;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Integrations;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Réponse à une demande de compte pro : compte ouvert (lien de connexion) ou refusé (motif de la gestion). */
class CompteDecide extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ClientBoutique $client) {}

    public function envelope(): Envelope
    {
        $equipe = Integrations::destinataires()[0] ?? null;

        return new Envelope(
            replyTo: $equipe ? [new Address($equipe, Setting::siteName())] : [],
            subject: $this->client->estPro() ? 'Votre compte pro '.Setting::siteName().($this->client->estRepris() ? ' sur notre nouvelle boutique' : ' est ouvert') : 'Votre demande de compte pro '.Setting::siteName(),
        );
    }

    public function content(): Content
    {
        // Compte repris de l'ancienne boutique : lien pour choisir (ou changer) son mot de passe.
        $invitation = $this->client->estPro() && $this->client->estRepris() ? Invitation::lien($this->client) : null;

        return new Content(markdown: 'cms::mail.boutique.compte-decide', with: ['invitation' => $invitation, 'motDePasse' => filled($this->client->getAuthPassword())]);
    }
}
