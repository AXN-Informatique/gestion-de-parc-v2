Changelog
=========

2.0.26 (2026-09-11)
-------------------

* \#26799 - Gestion des apostrophes dans les valeurs de recherche et de connexion

2.0.25 (2025-09-12)
-------------------

* SAVA19775 - Ajout message pour les clients DEV qui ne sont plus gérés dans la gestion de parc (en fonction d'une liste d'id client) vlcaxn 12/09/2025 15:34

2.0.24 (2025-08-26)
-------------------

* \#20481 - Liste des postes : ajout colonnes site client et utilisateur(s)
* Liste des postes : changement valeur poste_actif dans l'extraction (texte au lieu de 0/1)


2.0.23 (2025-01-13)
-------------------

* \#18541 - Cryptage de la saisie des utilisateurs depuis le formulaire des postes client

2.0.22 (2025-01-08)
-------------------

* \#18281 - Extractions des postes : correction source de la colonne `Système exploitation`

2.0.21 (2024-12-16)
-------------------

* \#18281 - Extractions des postes : ajout des champs manquants présents en requête mais pas dans l’excel

2.0.20 (2024-12-09)
-------------------

* \#18281 - Extractions des postes : correction jointures processeurs


2.0.19 (2024-12-09)
-------------

* Infogérance > Contrôles
  * Mise à jour de la source de la vue v05_02 dans le fichier du dépôt
  * Mise à jour de la règle sur l'anomalie n°6 `temps d’intervention à zéro` : ne prend plus en compte le temps de trajet

2.0.18 (2024-11-27)
-------------------

* \#18281 - Extractions des postes avec plus de champs
* \#18280 - Ajout d'un champ pour saisie du code prospect dans la fiche client
* \#18281 - Extractions des postes avec plus de champs

2.0.17 (2024-11-22)
-------------------

* \#18235 - Décryptage des éléments dans l'export des postes

2.0.16 (2024-11-18)
-------------------

* \#18100 - Cryptage des données critiques : Suppression des antislashs d'échappement

2.0.15 (2024-11-06)
-------------------

* \#18033 - Résolution de la connexion client lors d'un changement de mot de passe sur la fiche client
* \#18039 - Résolution de la perte des informations détails sur ajout d'item dans les mini-listes


2.0.14 (2024-09-18)
-------------------

* \#17550 - Ne pas autocompléter le mot de passe sur les fiches contenant un champ de type password (fiche poste)
* \#17551 - Révision fonction copie de poste et son formulaire

2.0.13 (2024-08-28)
------------------

* \#17439 - Ne pas autocompléter le mot de passe sur les fiches contenant un champ de type password

2.0.12 (2024-08-21)
------------------

* \#17444 - Affichage plus large des adresses IP


2.0.11 (2024-08-20)
------------------

* \#17437 - Fiche poste : supprimer la colonne mot de passe


2.0.10 (2024-08-19)
------------------

* \#17170 - Cryptage des données critiques (ajustements)
* \#17436 - Eléments réseaux : masquer les caractéristiques dans la liste
* \#17364 - Fiche élément réseau & imprimantes : affichage intervenant est NOK


2.0.9 (2024-08-19)
------------------

* \#17170 - Cryptage des données critiques


2.0.8 (2024-06-17)
------------------

* Déploiement en production


2.0.8-RC.2 (2024-06-17)
------------------

* \#17030 - Contrôles : exclusion du client `Z PRET AXN`
* \#17029 - Contrôles : limitation à deux clients pour le contrôle des lieux lors d’intervention au bureau
* \#17029 - Contrôles : limitation dans la vue v06 aux lignes avec anomalie, création d'une vue intermédiaire v05_02
* \#16552 - Contrôles : Connexion préalable au client lors de l'affichage d'une demande à l'écran

2.0.8-RC.1 (2024-05-23)
------------------

* \#16552 - Connexion préalable au client lors de l'affichage d'une demande à l'écran
* \#16822 - Restriction des accès aux interventions et postes à ceux du client

2.0.7 (2024-05-06)
------------------

* \#16677 - Correction et mise à jour des vues de contrôles

2.0.6 (2024-04-18)
------------------

* \#15304 - Suppression du suivi CM dans la gestion de parc

2.0.5 (2024-02-14)
------------------

* \#16034 - Interventions > modification : correction sur l'envoi de mail quand coché

2.0.4 (2024-01-22)
------------------

* \#15388 - Suppression de trace "t18_immobilisations"


2.0.3 (2024-01-11)
------------------

* \#15382 - Remplacement de la table `t99_tache` par `t95_demande_intervention`


2.0.2 (2024-01-09)
------------------

* \#15688 - Erreur sur enregistrement du t96.id_site_cm_fk quand déselection cause valeur 0


2.0.1 (2023-12-05)
------------------

* \#15548 - Correction enregistrement des compte-rendu sur du `Hors contrat`
* \#15548 - Mise en place d'un champ `hors_decompte_cm` (gestion uniquement pour identifier les contrats = `Hors contrat`) à ce stade
* \#15301 - Ajout d'une mention “Excédent facturable” dans la fiche du contrat de maintenance (ajustement)
* \#15374 - Cocher par défaut "Contrat plafonné" sur création d'un nouveau contrat
* \#15381 - Gestion des intervenant_id NULL dans le cas d'un ajout de pièce jointe par le client
* \#15381 - Ajout de champs obligatoires dans la saisie des contrats de maintenance
* \#8458 - Ajout d'un trigger pour ne pas permettre la saisie d'un identifiant en double entre le champ identifiant client et identifiant admin dans la table client
* \#15384 - Suppression de la colonne id_site_cm_fk

2.0.0 (2023-12-04)
------------------

* \#15381 - Changement de la structure de la base de données en InnoDb + contraintes étrangères
* \#15536 - Correction sur enregistrement du compte-rendu sans site précisé
* \#15537 - Correction sur enregistrement du compte-rendu en “Hors CM”

1.5.0 (2023-11-14)
------------------

* \#15301 - Ajout d'une mention “Excédent facturable” dans la fiche du contrat de maintenance

1.4.3 (2023-06-15)
------------------

* \#14223 - Ajout du système d'exploitation dans l'export des postes

1.4.2 (2023-04-06)
------------------

* \#13737 - Décochage par défaut de la case "Envoyer l'intervention par e-mail".

1.4.1 (2023-02-22)
------------------

* On ôte l'accès rapide qui n'emmenait plus nulle part.

>>>>>>> develop
1.4.0 (2023-02-22)
------------------

* \#13374 - Restriction des menus pour les clients en fonction de leur rôle
* \#13374 - Création de rôles pour restreindre l'accès aux pages
* Le javascript pour rediriger, ce n'est pas une bonne idée (en particulier si c'est pour ne pas laisser l'accès à une page).
* Tous les clients pouvaient voir toutes les procédures.
* Les liens du top-menu étaient morts.
* Ajout de la version dans un fichier dédié.


1.3.2 (2022-11-03)
------------------

* \#9946 - correction sur le curseur de la recherche par défaut sur ouverture d'un select2


1.3.1 (2022-11-03)
------------------

* \#12879 - convertion de la durée de garantie en mois pour les postes

1.3.0 (2022-08-18)
------------------

* Mise à jour du siège social
* Correction du décalage de l'affichage du bas de page pour les nouvelles demandes d'intervention

1.2.0 (2022-05-16)
------------------

* \#11764 : Saisie des heures à 3 chiffres

1.1.5 (2021-11-12)
------------------

* \#9103 : stockage des vues pour analyse incohérence par extraction manuelle

1.1.4 (2021-10-28)
------------------

* Fiche complète (ajustement)


1.1.3 (2021-10-21)
------------------

* \#10009 : Sur effacement des heures et minutes, le total de l'intervention ne peut se calculer
* \#10280 : Poste complet dans le cas d'une VM
* \#10010 : Fiche complète même si date d'achat et durée de garantie non renseignée
* \#10256 : Export des heures avec détails ligne intervenants et trajet


1.1.2 (2021-06-23)
------------------

* \#9889 : Impossible d'enregistrer un contrat client


  1.1.1 (2021-06-21)
------------------

* \#9768 : Si pas de modèle (type) pour le poste, mettre en place l'astérisque comme si l'écran est requis
* \##9780 : Possibilité de créer un poste "fiche complète" sans site et sans service


1.1.0 (2021-06-08)
------------------

* \#9331 : AXN15392 - saisie d'une demande : mettre la valeur par défaut sur "poste"
* \#9335 : AXN15392 - précharger le nom du poste dans l'ajout d'un protocole
* \#9330 : AXN15392 - mise en place de select2 sur la fiche de demande et de compte-rendu
* \#9333 : AXN15392 - ajout de la gestion “Telecom”
* \#9334 : AXN15392 - identification des fiches de poste incomplètes
* \#9226 : Blocage sur la création d'un client dans la gestion de parc


1.0.9 (2020-12-22)
------------------

* Mise en production*

1.0.9-RC.1 (2020-12-22)
------------------

* \#8457 : Supprimer en-tête répété dans l'export heures client


1.0.8 (2020-10-23)
------------------

* Mise en production
 
1.0.8-RC.1 (2020-10-23)
------------------

* \#8530 : Ajout champ `commentaires` réservé AXN dans la fiche imprimante
* \#8530 : Renommage du champ commentaires dans la table des immobilisations
* \#8530 : Ajout champ `commentaires` réservé AXN dans la fiche logiciels client 
* \#8524 : Suppression de résidus immobilisations dans les fiches client

1.0.7 (2020-10-21)
------------------

* Mise en production

1.0.7-RC.1 (2020-10-21)
------------------

* \#8524 : Suppression des blocs immobilisations en saisie des fiches client

1.0.6 (2020-08-31)
------------------

* \#8195 : Unicité sur les logins clients
* \#6178 : Ajouter “objet” dans le compte-rendu 

1.0.5 (2020-07-03)
------------------

* \#7361 - Extraire les postes tout client confondu (réservé AXN)


1.0.4 (2020-06-30)
------------------

* \#7734 - Logs des connexions client


1.0.3 (2020-05-27)
------------------

* \#7787 - Correction activation/désactivation d'un client dans la fiche 
* Suppression de la colonne mot de passe dans la liste des intervenants 
* Mise à jour des logos AXN
* Révision page de maintenance 

1.0.2 (2020-05-19)
------------------

* \#7753 - Mise en page du pied de page cassée

1.0.1 (2020-05-19)
------------------

* \#7754 - Ajouter un lien vers une page changelog
* \#6216 - Ajouter des champs dans l'export CSV des postes
* \#7752 - Ajouter le numéro de version

03/03/2020
----------

* \#7334 - correction affichage description de la demande dans le PDF

16/09/2019
----------

* \#6216 - ajout de 3 champs dans l'export CSV des postes clients

23/08/2018
----------

  -- Tri par défaut de la liste des éléments réseaux
* Tri par libellé (et non id) pour retrouver plus facilement les éléments selon le site (car libellé contient le site à défaut d’avoir une saisie du site)

26/02/2018
----------

  -- rm #3504 Affichage des refus par le client
* Case refus dans la liste des demandes selon l'état de validation par le client

05/02/2018
----------

  -- Liste des éléments réseaux
* Affichage des éléments inactifs selon la classe Inactif
* Mise en place d'un order by dans la liste (actif, id)

08/01/2018
----------

> -- Nommage du fichier de suivi
* Le fichier PDF est nommé avec nom du client, contrat et mois par défaut


13/10/2017
----------

> -- Liste des postes par logiciels client
> http://parc.axn.fr/clt_logiciel.php?id_client_logiciel=
 
* Distinction de la liste des postes en deux :
  * Une liste des postes **actifs**
  * Une liste des postes **inactifs**
* Ajout d'un **lien vers le poste** (nouvel onglet) depuis cet écran  

> -- Nombre de postes par logiciels client
> http://parc.axn.fr/clt_logiciel.php

* Dans la liste des logiciels clients, distinction en deux colonnes du nombre de postes :
  * Une colonne des postes **actifs**
  * Une colonne des postes **inactifs**
