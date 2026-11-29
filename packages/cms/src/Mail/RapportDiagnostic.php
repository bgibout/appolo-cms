<?php

namespace Appolo\Cms\Mail;

use Appolo\Cms\Models\Diagnostic;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Integrations;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Rapport du diagnostic offert, envoyé au visiteur ; une réponse arrive à l'équipe (premier destinataire des demandes). */
class RapportDiagnostic extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Diagnostic $diagnostic) {}

    public function envelope(): Envelope
    {
        $equipe = Integrations::destinataires()[0] ?? null;

        return new Envelope(
            replyTo: $equipe ? [new Address($equipe, Setting::siteName())] : [],
            subject: 'Diagnostic de '.$this->diagnostic->site().' : '.$this->diagnostic->score.'/100',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'cms::mail.diagnostic');
    }
}
