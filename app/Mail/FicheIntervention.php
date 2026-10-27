<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Envoi d'une fiche d'intervention à un client (legacy `clt_tache_mail.php`,
 * qui s'appuyait sur la classe maison `class/email.class.php`).
 *
 * Mailable standard : l'objet et le corps du message sont saisis par
 * l'intervenant dans le formulaire d'envoi (corps pré-rempli par le réglage
 * applicatif « Message du mail d'envoi de la fiche d'intervention »), le PDF de
 * la fiche est toujours joint, les fichiers joints des comptes-rendus le sont
 * selon les cases cochées.
 *
 * L'expéditeur reste l'adresse applicative : le legacy envoyait avec l'adresse
 * de l'intervenant en `From`, ce qu'un SMTP authentifié refuse. L'intervenant
 * est donc porté en « répondre à », et en copie cachée s'il l'a demandé.
 */
class FicheIntervention extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<int, array{email: string, nom: string|null}>  $destinataires
     * @param  Collection<int, Media>  $fichiers
     */
    public function __construct(
        public string $objet,
        public string $message,
        public array $destinataires,
        public ?User $repondreA,
        public bool $copieCachee,
        public string $pdf,
        public string $nomPdf,
        public Collection $fichiers,
    ) {}

    public function envelope(): Envelope
    {
        $adresseIntervenant = $this->repondreA?->email
            ? [new Address($this->repondreA->email, $this->repondreA->name)]
            : [];

        return new Envelope(
            from: new Address(config('mail.from.address'), config('app.name')),
            to: array_map(
                fn (array $destinataire): Address => new Address($destinataire['email'], $destinataire['nom']),
                $this->destinataires,
            ),
            bcc: $this->copieCachee ? $adresseIntervenant : [],
            replyTo: $adresseIntervenant,
            subject: $this->objet,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.fiche-intervention',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $attachments = [
            Attachment::fromData(fn (): string => $this->pdf, $this->nomPdf)
                ->withMime('application/pdf'),
        ];

        foreach ($this->fichiers as $fichier) {
            $attachments[] = Attachment::fromPath($fichier->getPath())
                ->as($fichier->file_name)
                ->withMime($fichier->mime_type);
        }

        return $attachments;
    }
}
