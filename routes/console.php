<?php

use Illuminate\Support\Facades\Schedule;

// Eventuelle planification de demande de changement de mot de passe aux utilisateurs
Schedule::allUsersMustChangePassword();

// Purge de la table de réinitialisation de mot de passe
Schedule::clearResetPasswordTable();

// Purge des logs d'identification
Schedule::purgeAuthenticationLogs();

// Purge des notifications utilisateur
Schedule::pruneUserNotifications()->everySixHours();

// Récupération des informations de l'application
Schedule::retrievingApplicationInformations();

// Envoi des informations de l'application
Schedule::sendApplicationInformations();
