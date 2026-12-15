<?php

namespace Appolo\Cms\Mail\Boutique;

use Appolo\Cms\Models\Commande;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Integrations;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Confirmation d'une commande payée (panier) ou d'un abonnement souscrit (borne). */
class CommandeConfirmee extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Commande $commande) {}

    public function envelope(): Envelope
    {
        $equipe = Integrations::destinataires()[0] ?? null;

        return new Envelope(
            replyTo: $equipe ? [new Address($equipe, Setting::siteName())] : [],
            subject: ($this->commande->type === Commande::ABONNEMENT ? 'Votre abonnement ' : 'Votre commande ').Setting::siteName().' '.$this->commande->numero,
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'cms::mail.boutique.commande');
    }
}
