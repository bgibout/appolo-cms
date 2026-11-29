<?php

namespace Appolo\Cms\Mail;

use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** E-mail de secours à l'équipe, quand APPOLO Gestion n'a pas pris la demande. */
class DemandeRecue extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Demande $demande) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->demande->email, $this->demande->nomComplet())],
            subject: ($this->demande->type === 'devis' ? 'Devis ' : 'Démo ').Setting::siteName().' : '.$this->demande->societe,
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'cms::mail.demande');
    }
}
