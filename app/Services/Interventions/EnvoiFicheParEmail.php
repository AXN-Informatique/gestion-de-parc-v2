<?php

declare(strict_types=1);

namespace App\Services\Interventions;

use App\Mail\FicheIntervention as FicheInterventionMail;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Models\User;
use App\Models\Utilisateur;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Envoi de la fiche d'intervention par e-mail (legacy `clt_tache_mail.php`,
 * réservé aux intervenants AXN), depuis la modale
 * App\Livewire\EnvoiFicheInterventionModal.
 *
 * Deux sources de destinataires, comme le legacy : les utilisateurs actifs du
 * client (adresses issues de la base) et un champ libre au format
 * « Prénom NOM <adresse@exemple.fr> », séparé par des virgules et/ou des
 * points-virgules. Le legacy ne validait rien ; ici au moins une adresse est
 * exigée, et toute adresse mal formée bloque l'envoi plutôt que de produire un
 * envoi partiel.
 *
 * Écart assumé : l'expéditeur n'est plus une adresse librement saisie. Le mail
 * part de l'adresse applicative (`mail.from`), avec l'intervenant connecté en
 * « répondre à » et, s'il le demande, en copie cachée. Le legacy laissait écrire
 * n'importe quel `From`, ce qu'un SMTP authentifié refuse aujourd'hui.
 */
class EnvoiFicheParEmail
{
    /**
     * Séparateurs acceptés dans le champ libre (legacy `multi_explode`).
     */
    private const array SEPARATEURS = [',', ';'];

    public function __construct(
        private readonly DonneesFicheIntervention $donneesFiche,
        private readonly PdfFicheIntervention $pdfFiche,
    ) {}

    /**
     * Destinataires proposés : utilisateurs actifs du client dont l'adresse
     * e-mail est renseignée (liste déroulante du legacy).
     *
     * @return Collection<int, array{valeur: string, libelle: string}>
     */
    public function destinatairesProposes(Client $client): Collection
    {
        return $client->utilisateurs()
            ->actifs()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get()
            ->map(fn (Utilisateur $utilisateur): array => [
                'valeur' => trim($utilisateur->prenom.' '.mb_strtoupper((string) $utilisateur->nom)).' <'.$utilisateur->email.'>',
                'libelle' => mb_strtoupper((string) $utilisateur->nom).' '.$utilisateur->prenom.' — '.$utilisateur->email,
            ]);
    }

    /**
     * Objet pré-rempli du mail (legacy : raison sociale + n° de fiche + titre).
     */
    public function objetParDefaut(Client $client, DemandeIntervention $demande, ?Intervention $intervention): string
    {
        return mb_strtoupper((string) $client->raison_sociale)
            .' - Fiche d’intervention n°'.$this->numeroFiche($demande, $intervention)
            .($demande->titre ? ' ('.$demande->titre.')' : '');
    }

    /**
     * Message pré-rempli : réglage applicatif reprenant l'unique ligne de la
     * table `parametres` du legacy (Paramètres › Gestion de parc).
     */
    public function messageParDefaut(): string
    {
        return (string) settings('message_mail_envoi_fiche_intervention', '');
    }

    /**
     * Nom du PDF (legacy `fiche-intervention-<n° fiche>[-<n° CR>].pdf`).
     */
    public function nomFichierPdf(DemandeIntervention $demande, ?Intervention $intervention): string
    {
        return 'fiche-intervention-'.$this->numeroFiche($demande, $intervention).'.pdf';
    }

    /**
     * Fichiers proposés en pièces jointes : ceux du compte-rendu ciblé, ou ceux
     * de tous les comptes-rendus de la demande (legacy `clt_tache_mail.php`,
     * qui ne propose jamais les fichiers de la demande).
     *
     * @return Collection<int, Media>
     */
    public function fichiersJoignables(DemandeIntervention $demande, ?Intervention $intervention): Collection
    {
        if ($intervention instanceof Intervention) {
            return $intervention->fichiersJoints()->collect();
        }

        return $demande->interventions()
            ->orderBy('numero_sequence')
            ->get()
            ->flatMap(fn (Intervention $compteRendu): Collection => $compteRendu->fichiersJoints()->collect());
    }

    /**
     * Entrées destinataires fusionnées (liste + champ libre), nettoyées et
     * dédoublonnées.
     *
     * @param  array<int, string>  $utilisateurs
     * @return array<int, string>
     */
    public function entrees(array $utilisateurs, ?string $libres): array
    {
        $libres = str_replace(self::SEPARATEURS, ';', (string) $libres);

        $entrees = array_map(
            fn ($entree): string => trim((string) $entree),
            array_merge($utilisateurs, explode(';', $libres)),
        );

        return array_values(array_unique(array_filter($entrees, fn (string $entree): bool => $entree !== '')));
    }

    /**
     * Erreurs de validation des destinataires (aucun destinataire, adresse
     * mal formée).
     *
     * @param  array<int, string>  $entrees
     * @return array<int, string>
     */
    public function erreursDestinataires(array $entrees): array
    {
        if ($entrees === []) {
            return ['Merci d’indiquer au moins un destinataire.'];
        }

        $erreurs = [];

        foreach ($entrees as $entree) {
            if (! filter_var($this->adresse($entree), FILTER_VALIDATE_EMAIL)) {
                $erreurs[] = 'L’adresse e-mail « '.$entree.' » n’est pas valide.';
            }
        }

        return $erreurs;
    }

    /**
     * Génère le PDF, joint les fichiers cochés, envoie le mail et historise la
     * trace d'envoi sur les comptes-rendus concernés.
     *
     * @param  array<int, string>  $entrees  destinataires validés
     * @param  array<int, int|string>  $fichiers  identifiants des fichiers cochés
     */
    public function envoyer(
        Client $client,
        DemandeIntervention $demande,
        ?Intervention $intervention,
        User $expediteur,
        array $entrees,
        string $objet,
        string $message,
        bool $copieExpediteur,
        array $fichiers,
    ): void {
        $pdf = $this->pdfFiche
            ->generer($this->donneesFiche->pour($client, $demande, $intervention, pourPdf: true, envoiEnCours: true))
            ->output();

        // Les fichiers cochés sont réduits à ceux réellement proposés : un id
        // étranger à la demande ne peut pas être joint.
        $identifiants = array_map(strval(...), $fichiers);
        $joints = $this->fichiersJoignables($demande, $intervention)
            ->filter(fn (Media $media): bool => \in_array((string) $media->getKey(), $identifiants, true));

        Mail::send(new FicheInterventionMail(
            objet: $objet,
            message: $message,
            destinataires: $this->destinatairesNormalises($entrees),
            repondreA: $expediteur,
            copieCachee: $copieExpediteur,
            pdf: $pdf,
            nomPdf: $this->nomFichierPdf($demande, $intervention),
            fichiers: $joints,
        ));

        $this->historiserEnvoi($demande, $intervention, implode(', ', $entrees));
    }

    /**
     * Destinataires prêts à l'envoi : adresse et nom d'affichage éventuel.
     *
     * @param  array<int, string>  $entrees
     * @return array<int, array{email: string, nom: string|null}>
     */
    private function destinatairesNormalises(array $entrees): array
    {
        $destinataires = [];

        foreach ($entrees as $entree) {
            $email = $this->adresse($entree);

            $destinataires[$email] = [
                'email' => $email,
                'nom' => $this->nom($entree),
            ];
        }

        return array_values($destinataires);
    }

    /**
     * Trace de l'envoi sur les comptes-rendus (legacy `date_mail` /
     * `destinataires_mail`) : le seul compte-rendu ciblé, ou tous ceux de la
     * demande quand l'envoi part de la fiche demande.
     */
    private function historiserEnvoi(DemandeIntervention $demande, ?Intervention $intervention, string $destinataires): void
    {
        $trace = [
            'date_envoi_mail' => Carbon::today(),
            'destinataires_mail' => $destinataires,
        ];

        if ($intervention instanceof Intervention) {
            $intervention->update($trace);

            return;
        }

        $demande->interventions()->get()->each(
            fn (Intervention $compteRendu) => $compteRendu->update($trace)
        );
    }

    private function numeroFiche(DemandeIntervention $demande, ?Intervention $intervention): string
    {
        return $demande->numero_ticket_client
            .($intervention instanceof Intervention ? '-'.$intervention->numero_sequence : '');
    }

    /**
     * Adresse d'une entrée « Prénom NOM <adresse> », ou l'entrée elle-même.
     */
    private function adresse(string $entree): string
    {
        return Str::contains($entree, ['<', '>']) ? trim(Str::between($entree, '<', '>')) : $entree;
    }

    /**
     * Nom d'affichage d'une entrée « Prénom NOM <adresse> », le cas échéant.
     */
    private function nom(string $entree): ?string
    {
        if (! Str::contains($entree, ['<', '>'])) {
            return null;
        }

        $nom = trim(Str::before($entree, '<'));

        return $nom !== '' ? $nom : null;
    }
}
