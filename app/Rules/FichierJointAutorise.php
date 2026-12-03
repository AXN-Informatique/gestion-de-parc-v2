<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Refuse les fichiers joints qu'un navigateur ou un serveur web exécuterait.
 *
 * Liste noire et non liste blanche : comme le legacy, les fichiers joints
 * (procédures, comptes-rendus, demandes) acceptent les fichiers de
 * configuration d'équipements (.cfg, .conf, .bin, .dat, .dcf…), dont les
 * extensions sont trop variées pour être énumérées.
 *
 * L'extension déclarée et celle déduite du contenu sont toutes deux vérifiées :
 * une page HTML renommée en .txt est refusée.
 */
final class FichierJointAutorise implements ValidationRule
{
    /** Taille maximale d'un fichier joint, en kilo-octets (20 Mo). */
    public const int TAILLE_MAX_KO = 20480;

    /** @var list<string> */
    public const array EXTENSIONS_INTERDITES = [
        // Rendues ou exécutées par le navigateur
        'htm', 'html', 'xhtml', 'xht', 'shtml', 'mht', 'mhtml', 'svg', 'svgz', 'js', 'mjs', 'hta', 'swf',
        // Exécutées par un serveur web
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phps', 'phar',
        'asp', 'aspx', 'jsp', 'cgi', 'htaccess',
    ];

    /**
     * Règles complètes d'un champ de fichier joint.
     *
     * @param  'required'|'nullable'|'sometimes'  $presence
     * @return list<mixed>
     */
    public static function regles(string $presence): array
    {
        return [$presence, 'file', 'max:'.self::TAILLE_MAX_KO, new self];
    }

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $extensions = array_filter([
            mb_strtolower($value->getClientOriginalExtension()),
            mb_strtolower((string) $value->guessExtension()),
        ]);

        // Un fichier sans extension mais nommé « .htaccess » n'a que son nom.
        $nom = mb_strtolower($value->getClientOriginalName());

        if (array_intersect($extensions, self::EXTENSIONS_INTERDITES) !== [] || $nom === '.htaccess') {
            $fail('Le :attribute est d’un type interdit (page web, script serveur ou SVG).');
        }
    }
}
