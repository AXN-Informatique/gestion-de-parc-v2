<?php

declare(strict_types=1);

use App\Rules\FichierJointAutorise;
use Illuminate\Http\UploadedFile;

/**
 * Applique la règle seule et renvoie le message d'échec, ou null si le fichier passe.
 */
function erreurFichierJoint(UploadedFile $fichier): ?string
{
    $erreur = null;

    (new FichierJointAutorise)->validate('fichier', $fichier, function (string $message) use (&$erreur): void {
        $erreur = $message;
    });

    return $erreur;
}

it('accepte les documents et les fichiers de configuration d’équipements', function (string $nom, string $contenu): void {
    expect(erreurFichierJoint(UploadedFile::fake()->createWithContent($nom, $contenu)))->toBeNull();
})->with([
    'pdf' => ['devis.pdf', "%PDF-1.4\n%%EOF"],
    'cfg' => ['routeur.cfg', "hostname R1\ninterface Gi0/0\n"],
    'conf' => ['switch.conf', "vlan 10\n"],
    'bin' => ['firmware.bin', "\x00\x01\x02\x03"],
    'texte' => ['journal.txt', "Erreur 42\n"],
    'script poste' => ['installation.ps1', "Write-Host 'ok'\n"],
]);

it('refuse les pages web, SVG et scripts serveur', function (string $nom, string $contenu): void {
    expect(erreurFichierJoint(UploadedFile::fake()->createWithContent($nom, $contenu)))->not->toBeNull();
})->with([
    'html' => ['page.html', '<html><body>x</body></html>'],
    'HTM en majuscules' => ['PAGE.HTM', '<html><body>x</body></html>'],
    'svg' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'],
    'php' => ['shell.php', '<?php echo 1;'],
    'phtml' => ['vue.phtml', '<?php echo 1;'],
    'htaccess' => ['.htaccess', 'Options +ExecCGI'],
]);

it('refuse une page HTML renommée en .txt, d’après son contenu', function (): void {
    // Vrai fichier temporaire : un faux UploadedFile déduit son type du nom, pas du contenu.
    $chemin = tempnam(sys_get_temp_dir(), 'pj');
    file_put_contents($chemin, "<!DOCTYPE html>\n<html><head><script>alert(1)</script></head><body></body></html>");

    try {
        expect(erreurFichierJoint(new UploadedFile($chemin, 'notes.txt', test: true)))->not->toBeNull();
    } finally {
        unlink($chemin);
    }
});

it('ne valide que les fichiers téléversés', function (): void {

    $erreur = null;
    (new FichierJointAutorise)->validate('fichier', 'page.html', function () use (&$erreur): void {
        $erreur = 'échec';
    });

    expect($erreur)->toBeNull();
});
