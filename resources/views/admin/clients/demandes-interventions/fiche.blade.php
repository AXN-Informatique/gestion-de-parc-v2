{{-- Fiche d'intervention : demande + compte(s)-rendu(s).

     Gabarit unique, partagé par l'impression navigateur et le rendu PDF
     (barryvdh/laravel-dompdf, via App\Services\Interventions\PdfFicheIntervention)
     — le legacy en entretenait trois quasi identiques (`clt_tache_print.php`,
     `clt_tache_print_html.php`, `clt_tache_pdf.php`).

     Document autonome (pas d'`@extends`) : il est rendu hors du layout
     d'administration, et dompdf n'exécute ni JavaScript ni feuille de style
     externe. Mise en page en tableaux, pas en flexbox, pour la même raison ;
     dompdf ne connaît que les graisses normal et bold.

     Identité AXN : bandeau bleu #008ab3, liseré orange #f48120, police Figtree
     (resources/fonts/figtree, lue sur disque par dompdf, copiée dans
     public/assets/fonts par Mix pour l’impression navigateur). La numérotation des
     pages du PDF est posée par PdfFicheIntervention. --}}
@php
    $numeroFiche = $demande->numero_ticket_client
        .($intervention !== null ? '-'.$intervention->numero_sequence : '');

    $fichiersDemande = $demande->fichiersJoints();

    $police = fn (string $fichier): string => $pourPdf
        ? resource_path('fonts/figtree/'.$fichier)
        : asset('assets/fonts/figtree/'.$fichier);

    // Logo AXN passé en blanc pour le bandeau ; sa largeur fixe (150px) est
    // retirée, sans quoi elle l'emporte sur celle du CSS dans dompdf.
    $logoBlanc = 'data:image/svg+xml;base64,'.base64_encode((string) preg_replace(
        '/\s(width|height)="[^"]*"/',
        '',
        str_ireplace(['#f48120', '#929497', '#008ab3'], '#ffffff', (string) file_get_contents(public_path('images/logo.svg'))),
        2,
    ));

    $libellePiecesJointes = fn ($fichiers): string => $fichiers->isEmpty()
        ? 'Pièce jointe'
        : $fichiers->count().' '.\Illuminate\Support\Str::plural('pièce', $fichiers->count()).' '.\Illuminate\Support\Str::plural('jointe', $fichiers->count());
@endphp
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <title>Fiche d’intervention n° {{ $numeroFiche }} — {{ $client->raison_sociale }}</title>
    <style>
        @font-face {
            font-family: 'Figtree';
            font-weight: normal;
            src: url('{{ $police('Figtree-400.ttf') }}') format('truetype');
        }

        @font-face {
            font-family: 'Figtree';
            font-weight: bold;
            src: url('{{ $police('Figtree-800.ttf') }}') format('truetype');
        }

        @page {
            margin: 0 0 20mm 0;
        }

        body {
            font-family: 'Figtree', "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            line-height: 1.45;
            color: #1d2a31;
            margin: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .bandeau {
            background: #008ab3;
            color: #fff;
        }

        .bandeau td {
            padding: 9mm 14mm 7mm 14mm;
            vertical-align: bottom;
        }

        .bandeau .logo {
            width: 30mm;
        }

        .bandeau .extranet {
            font-size: 8pt;
            color: #d6eef5;
        }

        .bandeau .type {
            font-size: 10pt;
            font-weight: bold;
            color: #d6eef5;
        }

        .bandeau .numero {
            font-size: 26pt;
            font-weight: bold;
            line-height: 1;
        }

        .liseret {
            height: 1.4mm;
            background: #f48120;
        }

        .page {
            padding: 0 14mm;
        }

        .resume {
            margin: 6mm 0 7mm 0;
        }

        .resume td {
            vertical-align: top;
            padding-right: 4mm;
        }

        .etiquette {
            font-size: 7.5pt;
            font-weight: bold;
            color: #5d6b73;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .valeur {
            font-size: 10pt;
            font-weight: bold;
            margin-top: 1mm;
        }

        .pastille {
            display: inline-block;
            margin-top: 1mm;
            padding: 1mm 3mm;
            border-radius: 3mm;
            background: #fde9d6;
            color: #8f4307;
            font-weight: bold;
            font-size: 9pt;
        }

        .grille td {
            padding: 1.8mm 0;
            border-bottom: 0.2mm solid #e1e7ea;
            vertical-align: top;
        }

        .grille .l {
            width: 24%;
            color: #5d6b73;
        }

        .grille .v {
            width: 26%;
            font-weight: bold;
            padding-right: 4mm;
        }

        .coche {
            color: #008ab3;
            font-weight: bold;
        }

        .encadre {
            background: #eef6f9;
            border-radius: 2.5mm;
            padding: 4mm 5mm;
            margin: 5mm 0;
        }

        .cr {
            margin-top: 8mm;
            page-break-inside: avoid;
        }

        .cr-tete td {
            background: #f2f5f6;
            padding: 2.5mm 4mm;
            vertical-align: middle;
        }

        .cr-tete .titre {
            font-weight: bold;
            color: #00708f;
        }

        .cr-tete .temps {
            text-align: right;
            white-space: nowrap;
        }

        .cr-tete .temps .valeur-temps {
            font-size: 12pt;
            font-weight: bold;
        }

        .cr-tete .temps .detail {
            font-size: 8pt;
            color: #5d6b73;
        }

        .cr .grille .l,
        .cr .grille .v {
            padding-left: 4mm;
        }

        .cr .encadre {
            margin: 3mm 0;
        }

        .pied {
            position: fixed;
            bottom: -14mm;
            left: 14mm;
            right: 14mm;
            font-size: 7.5pt;
            color: #5d6b73;
            border-top: 0.2mm solid #d3dbdf;
            padding-top: 2mm;
        }

        .barre-actions {
            padding: 4mm 14mm;
        }

        {{-- dompdf applique les règles « screen » : celles-ci sont réservées à
             l'affichage navigateur. --}}
        @unless ($pourPdf)
            body {
                max-width: 210mm;
                margin: 0 auto;
            }

            @media screen {
                .pied {
                    position: static;
                    margin: 10mm 14mm 6mm 14mm;
                }
            }

            @media print {
                .barre-actions {
                    display: none;
                }
            }
        @endunless
    </style>
</head>

<body>
    @unless ($pourPdf)
        <div class="barre-actions">
            <button type="button" onclick="window.print();">Imprimer cette fiche</button>
        </div>
    @endunless

    {{-- Pied : dompdf le répète sur chaque page s'il précède le contenu ; à
         l'écran, il vient après. --}}
    @if ($pourPdf)
        @include('admin.clients.demandes-interventions.partials.fiche-pied')
    @endif

    <table class="bandeau">
        <tr>
            <td>
                <img class="logo" src="{{ $logoBlanc }}" alt="AXN Informatique" />
            </td>
            <td style="text-align: right;">
                <div class="extranet">Extranet de gestion de parc — {{ config('app.name') }}</div>
                <div class="type">Demande d’intervention</div>
                <div class="numero">N° {{ $demande->numero_ticket_client }}</div>
            </td>
        </tr>
    </table>
    <div class="liseret"></div>

    <div class="page">
        <table class="resume">
            <tr>
                <td style="width: 50%;">
                    <div class="etiquette">Client</div>
                    <div class="valeur">{{ $client->raison_sociale }}</div>
                </td>
                <td style="width: 25%;">
                    <div class="etiquette">Date de demande</div>
                    <div class="valeur">{{ $demande->date_demande?->format('d/m/Y') ?: '—' }}</div>
                </td>
                <td style="width: 25%;">
                    <div class="etiquette">État</div>
                    <div class="pastille">{{ $demande->etat?->libelle ?: '—' }}</div>
                </td>
            </tr>
        </table>

        <table class="grille">
            <tr>
                <td class="l">Titre</td>
                <td class="v" colspan="3">{{ $demande->titre ?: '—' }}</td>
            </tr>
            <tr>
                <td class="l">Matériel concerné</td>
                <td class="v" colspan="3">
                    @if ($demande->elementable)
                        <span class="coche">✔</span>
                        {{ $libelleTypeElement ?: 'Élément' }} :
                        {{ $demande->elementable->nom ?? $demande->elementable->libelle ?? '—' }}
                        @if ($demande->elementable instanceof \App\Models\Poste && $demande->elementable->utilisateurs->isNotEmpty())
                            ({{ $demande->elementable->utilisateurs->map(fn ($utilisateur) => $utilisateur->nomComplet())->implode(' ; ') }})
                        @endif
                    @else
                        <span class="coche">✔</span> Parc en général
                    @endif
                </td>
            </tr>
            <tr>
                <td class="l">Site géographique</td>
                <td class="v">{{ $demande->site_geographique ?: '—' }}</td>
                <td class="l">Service</td>
                <td class="v">{{ $demande->service?->nom ?: '—' }}</td>
            </tr>
            <tr>
                <td class="l">Demandeur</td>
                <td class="v">{{ $demande->nom_demandeur ?: '—' }}</td>
                <td class="l">Demandeur AXN</td>
                <td class="v">{{ $demande->demandeur_axn ?: '—' }}</td>
            </tr>
            <tr>
                <td class="l">Lieu d’intervention</td>
                <td class="v">{{ $demande->lieu_intervention ?: '—' }}</td>
                <td class="l">Problème</td>
                <td class="v">
                    @if ($demande->objet)
                        <span class="coche">✔</span> {{ $demande->objet }}
                    @else
                        —
                    @endif
                </td>
            </tr>
        </table>

        <div class="encadre">@nltobr($demande->description)</div>

        <table class="grille">
            <tr>
                <td class="l">{{ $libellePiecesJointes($fichiersDemande) }}</td>
                <td class="v">
                    @forelse ($fichiersDemande as $fichier)
                        {{ $fichier->file_name }}
                        @if ($fichier->getCustomProperty('titre'))
                            ({{ $fichier->getCustomProperty('titre') }})
                        @endif
                        <br />
                    @empty
                        Aucune pièce jointe.
                    @endforelse
                </td>
            </tr>
            <tr>
                <td class="l">Envoi au client</td>
                <td class="v">
                    @if ($envoiEnCours)
                        Fiche envoyée par e-mail le {{ now()->format('d/m/Y') }}.
                    @elseif ($dateEnvoiMail)
                        Fiche envoyée par e-mail le
                        {{ \Illuminate\Support\Carbon::parse($dateEnvoiMail)->format('d/m/Y') }}.
                    @else
                        Fiche jamais envoyée par e-mail.
                    @endif
                </td>
            </tr>
        </table>

        @foreach ($interventions as $compteRendu)
            @php
                $fichiersCompteRendu = $compteRendu->fichiersJoints();

                $sousSujets = collect([
                    'Installation' => $compteRendu->est_installation,
                    'Maintenance' => $compteRendu->est_maintenance,
                    'Formation' => $compteRendu->est_formation,
                ])->filter()->keys();
            @endphp

            <div class="cr">
                <table class="cr-tete">
                    <tr>
                        <td class="titre">
                            Compte-rendu d’intervention n° {{ $demande->numero_ticket_client }} — {{ $compteRendu->numero_sequence }}
                        </td>
                        <td class="temps">
                            <div class="detail">Temps passé</div>
                            <div class="valeur-temps">{{ duree_heures_minutes($compteRendu->dureeTotaleMinutes()) }}</div>
                            <div class="detail">dont {{ duree_heures_minutes($compteRendu->duree_trajet_minutes) }} de trajet</div>
                        </td>
                    </tr>
                </table>

                <table class="grille">
                    <tr>
                        <td class="l">Date d’intervention</td>
                        <td class="v">{{ $compteRendu->date_realisation?->format('d/m/Y') ?: '—' }}</td>
                        <td class="l">N° d’affaire</td>
                        <td class="v">{{ $demande->numero_affaire ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="l">Intervenant(s)</td>
                        <td class="v" colspan="3">
                            @forelse ($compteRendu->intervenants as $ligne)
                                {{ $ligne->intervenant?->name ?: 'Intervenant non repris' }}<br />
                            @empty
                                —
                            @endforelse
                        </td>
                    </tr>
                </table>

                <div class="encadre">@nltobr($compteRendu->compte_rendu)</div>

                <table class="grille">
                    <tr>
                        <td class="l">Sujet de l’intervention</td>
                        <td class="v">
                            @if ($compteRendu->sujet)
                                <span class="coche">✔</span> {{ $compteRendu->sujet }}
                                @if ($compteRendu->clientLogiciel?->logiciel)
                                    : {{ $compteRendu->clientLogiciel->logiciel->nom }}
                                @endif
                            @endif
                            @foreach ($sousSujets as $sousSujet)
                                <span class="coche">✔</span> {{ $sousSujet }}
                            @endforeach
                            @if (! $compteRendu->sujet && $sousSujets->isEmpty())
                                —
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="l">Pièce(s) de vente</td>
                        <td class="v">{{ $compteRendu->pieces_vendues ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="l">{{ $libellePiecesJointes($fichiersCompteRendu) }}</td>
                        <td class="v">
                            @forelse ($fichiersCompteRendu as $fichier)
                                {{ $fichier->file_name }}
                                @if ($fichier->getCustomProperty('titre'))
                                    ({{ $fichier->getCustomProperty('titre') }})
                                @endif
                                <br />
                            @empty
                                Aucune pièce jointe.
                            @endforelse
                        </td>
                    </tr>
                </table>
            </div><!-- .cr -->
        @endforeach
    </div><!-- .page -->

    @unless ($pourPdf)
        @include('admin.clients.demandes-interventions.partials.fiche-pied')
    @endunless
</body>

</html>
