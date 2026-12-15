<?php

namespace Appolo\Cms\Mail\Boutique;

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
            subject: $this->client->estPro() ? 'Votre compte pro '.Setting::siteName().' est ouvert' : 'Votre demande de compte pro '.Setting::siteName(),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'cms::mail.boutique.compte-decide');
    }
}
