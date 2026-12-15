<?php

namespace Appolo\Cms\Mail\Boutique;

use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Lien pour choisir un nouveau mot de passe de l'espace pro (valable une heure). */
class MotDePasse extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ClientBoutique $client, public string $jeton) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre mot de passe '.Setting::siteName());
    }

    public function content(): Content
    {
        return new Content(markdown: 'cms::mail.boutique.mot-de-passe', with: [
            'lien' => route('espace-pro.mot-de-passe.nouveau', ['jeton' => $this->jeton, 'email' => $this->client->email]),
        ]);
    }
}
