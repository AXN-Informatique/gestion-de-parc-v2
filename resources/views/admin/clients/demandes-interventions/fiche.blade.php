{{-- Fiche d'intervention : demande + compte(s)-rendu(s).

     Gabarit unique, partagé par l'impression navigateur et le rendu PDF
     (barryvdh/laravel-dompdf) — le legacy en entretenait trois quasi identiques
     (`clt_tache_print.php`, `clt_tache_print_html.php`, `clt_tache_pdf.php`).

     Document autonome (pas d'`@extends`) : il est rendu hors du layout
     d'administration, et dompdf n'exécute ni JavaScript ni feuille de style
     externe. Mise en page en tableaux, pas en flexbox, pour la même raison. --}}
@php
    $numeroFiche = $demande->numero_ticket_client
        .($intervention !== null ? '-'.$intervention->numero_sequence : '');

    $fichiersDemande = $demande->fichiersJoints();
@endphp
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <title>Fiche d’intervention n° {{ $numeroFiche }} — {{ $client->raison_sociale }}</title>
    <style>
        @page {
            margin: 18mm 12mm 22mm 12mm;
        }

        body {
            font-family: "DejaVu Sans", Verdana, Arial, sans-serif;
            font-size: 10px;
            color: #000;
            margin: 0;
        }

        h1 {
            font-size: 13px;
            color: #000080;
            background-color: #f3f3ef;
            border: solid 1px #e0ad37;
            text-align: center;
            text-transform: uppercase;
            padding: 5px;
            margin: 0 0 6px 0;
        }

        .entete {
            color: grey;
            border-bottom: solid 1px #e0ad37;
            padding-bottom: 4px;
            margin-bottom: 10px;
        }

        .entete strong {
            color: #000080;
        }

        .bloc {
            border: solid 1px #e0ad37;
            border-top: none;
            margin-bottom: 14px;
        }

        table.lignes {
            width: 100%;
            border-collapse: collapse;
        }

        table.lignes th,
        table.lignes td {
            border-bottom: solid 1px #e0ad37;
            padding: 4px 6px;
            text-align: left;
            vertical-align: top;
        }

        table.lignes th {
            width: 20%;
            font-weight: bold;
            white-space: nowrap;
        }

        .texte-long {
            padding: 6px;
            border-bottom: solid 1px #e0ad37;
        }

        .etat {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
        }

        .coche {
            color: #000080;
            font-weight: bold;
        }

        .temps {
            text-align: center;
        }

        .temps .valeur {
            font-size: 14px;
            font-weight: bold;
        }

        .temps .detail {
            font-size: 9px;
        }

        .pied {
            color: grey;
            font-size: 9px;
            border-top: solid 1px #e0ad37;
            padding-top: 4px;
        }

        .barre-actions {
            margin-bottom: 12px;
        }

        @media print {
            .barre-actions {
                display: none;
            }
        }

        @if ($pourPdf)
            .pied {
                position: fixed;
                bottom: -16mm;
                left: 0;
                right: 0;
            }

            .pied .pagination:after {
                content: counter(page) "/" counter(pages);
            }
        @endif
    </style>
</head>

<body>
    @unless ($pourPdf)
        <div class="barre-actions">
            <button type="button" onclick="window.print();">Imprimer cette fiche</button>
        </div>
    @endunless

    <div class="entete">
        <strong>Extranet de gestion de parc</strong> — {{ config('app.name') }}
    </div>

    <h1>Demande d’intervention n° {{ $demande->numero_ticket_client }} — {{ $client->raison_sociale }}</h1>

    <div class="bloc">
        <table class="lignes">
            <tr>
                <th>Titre</th>
                <td colspan="3">{{ $demande->titre ?: '—' }}</td>
            </tr>
            <tr>
                <th>Matériel concerné</th>
                <td colspan="3">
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
                <th>Date de demande</th>
                <td>{{ $demande->date_demande?->format('d/m/Y') ?: '—' }}</td>
                <th>Site géographique</th>
                <td>{{ $demande->site_geographique ?: '—' }}</td>
            </tr>
            <tr>
                <th>Service</th>
                <td>{{ $demande->service?->nom ?: '—' }}</td>
                <th>Lieu d’intervention</th>
                <td>{{ $demande->lieu_intervention ?: '—' }}</td>
            </tr>
            <tr>
                <th>Demandeur</th>
                <td>{{ $demande->nom_demandeur ?: '—' }}</td>
                <th>Demandeur AXN</th>
                <td>{{ $demande->demandeur_axn ?: '—' }}</td>
            </tr>
            <tr>
                <th>Problème</th>
                <td colspan="3">
                    @if ($demande->objet)
                        <span class="coche">✔</span> {{ $demande->objet }}
                    @else
                        —
                    @endif
                </td>
            </tr>
        </table>

        <div class="texte-long">@nltobr($demande->description)</div>

        <table class="lignes">
            <tr>
                <th>État</th>
                <td class="etat">{{ $demande->etat?->libelle ?: '—' }}</td>
            </tr>
            <tr>
                <th>
                    @if ($fichiersDemande->isEmpty())
                        Pièce jointe
                    @else
                        {{ $fichiersDemande->count() }}
                        {{ \Illuminate\Support\Str::plural('pièce', $fichiersDemande->count()) }}
                        {{ \Illuminate\Support\Str::plural('jointe', $fichiersDemande->count()) }}
                    @endif
                </th>
                <td>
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
                <th>Envoi au client</th>
                <td>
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
    </div><!-- .bloc -->

    @foreach ($interventions as $compteRendu)
        @php
            $fichiersCompteRendu = $compteRendu->fichiersJoints();

            $sousSujets = collect([
                'Installation' => $compteRendu->est_installation,
                'Maintenance' => $compteRendu->est_maintenance,
                'Formation' => $compteRendu->est_formation,
            ])->filter()->keys();
        @endphp

        <h1>
            Compte-rendu d’intervention n° {{ $demande->numero_ticket_client }} — {{ $compteRendu->numero_sequence }}
        </h1>

        <div class="bloc">
            <table class="lignes">
                <tr>
                    <th>Date d’intervention</th>
                    <td>{{ $compteRendu->date_realisation?->format('d/m/Y') ?: '—' }}</td>
                    <th>N° d’affaire</th>
                    <td>{{ $demande->numero_affaire ?: '—' }}</td>
                </tr>
                <tr>
                    <th>Intervenant(s)</th>
                    <td colspan="3">
                        @forelse ($compteRendu->intervenants as $ligne)
                            {{ $ligne->intervenant?->name ?: 'Intervenant non repris' }}<br />
                        @empty
                            —
                        @endforelse
                    </td>
                </tr>
            </table>

            <div class="texte-long">@nltobr($compteRendu->compte_rendu)</div>

            <table class="lignes">
                <tr>
                    <th>Sujet de l’intervention</th>
                    <td colspan="3">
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
                    <th>Pièce(s) de vente</th>
                    <td colspan="3">{{ $compteRendu->pieces_vendues ?: '—' }}</td>
                </tr>
                <tr>
                    <th>
                        @if ($fichiersCompteRendu->isEmpty())
                            Pièce jointe
                        @else
                            {{ $fichiersCompteRendu->count() }}
                            {{ \Illuminate\Support\Str::plural('pièce', $fichiersCompteRendu->count()) }}
                            {{ \Illuminate\Support\Str::plural('jointe', $fichiersCompteRendu->count()) }}
                        @endif
                    </th>
                    <td colspan="3">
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
                <tr>
                    <th>Temps passé</th>
                    <td colspan="3" class="temps">
                        <span class="valeur">{{ duree_heures_minutes($compteRendu->dureeTotaleMinutes()) }}</span><br />
                        <span class="detail">dont {{ duree_heures_minutes($compteRendu->duree_trajet_minutes) }} de
                            trajet</span>
                    </td>
                </tr>
            </table>
        </div><!-- .bloc -->
    @endforeach

    <div class="pied">
        {{ settings('raison_sociale') ?: config('app.name') }}
        @if (settings('adresse'))
            — {{ settings('adresse') }} {{ settings('code_postal') }} {{ settings('ville') }}
        @endif
        @if (settings('telephone'))
            — {{ settings('telephone') }}
        @endif
        @if (settings('email'))
            — {{ settings('email') }}
        @endif
        @if ($pourPdf)
            <span class="pagination" style="float: right;"></span>
        @endif
    </div>
</body>

</html>
