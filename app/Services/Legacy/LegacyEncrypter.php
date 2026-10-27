<?php

declare(strict_types=1);

namespace App\Services\Legacy;

use RuntimeException;

/**
 * Port du chiffrement legacy gestion-de-parc (`www/encrypter/Encrypter.php`) :
 * AES-256-CBC + HMAC-SHA256, `base64(iv . hmac . cipherTextRaw)`.
 *
 * Utilisé UNIQUEMENT par les commandes d'import de données, pour déchiffrer les
 * valeurs stockées côté legacy avant de les rebasculer soit en bcrypt (mots de
 * passe d'authentification réelle, via le cast Eloquent `'hashed'`), soit en
 * chiffrement `encrypted` Laravel (champs annuaire consultables en clair par le
 * support). Jamais utilisé en dehors d'un contexte d'import : ce n'est pas le
 * mécanisme de chiffrement de l'application cible.
 *
 * Clés lues depuis `config('services.legacy_encrypter')` (`LEGACY_ENCRYPTER_*`
 * dans `.env`, jamais committées — voir `.env.example`).
 */
final readonly class LegacyEncrypter
{
    public function __construct(
        private string $firstKey,
        private string $secondKey,
        private string $cipher,
        private string $hmacAlgo,
    ) {}

    public static function fromConfig(): self
    {
        $firstKey = (string) config('services.legacy_encrypter.first_key');
        $secondKey = (string) config('services.legacy_encrypter.second_key');

        if ($firstKey === '' || $secondKey === '') {
            throw new RuntimeException(
                'LEGACY_ENCRYPTER_FIRST_KEY / LEGACY_ENCRYPTER_SECOND_KEY absentes du .env — '
                .'copier les valeurs depuis gestion-de-parc/www/encrypter/config.php avant de lancer un import.',
            );
        }

        return new self(
            base64_decode($firstKey),
            base64_decode($secondKey),
            (string) config('services.legacy_encrypter.cipher'),
            (string) config('services.legacy_encrypter.hmac_algo'),
        );
    }

    /**
     * Déchiffre une valeur stockée par l'Encrypter legacy. Retourne `null` pour
     * une valeur vide (l'Encrypter legacy fait de même — voir le ticket #18033
     * référencé dans son code).
     *
     * @throws RuntimeException si la valeur n'est pas déchiffrable (base64 invalide,
     *                          cipher/clé incorrect, ou HMAC ne correspondant pas —
     *                          donnée corrompue ou mauvaise clé de déchiffrement)
     */
    public function decrypt(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $raw = base64_decode($value, true);

        if ($raw === false) {
            throw new RuntimeException("Valeur non base64 valide pour le déchiffrement legacy : {$value}");
        }

        $ivLength = openssl_cipher_iv_length($this->cipher);

        if ($ivLength === false) {
            throw new RuntimeException("Cipher inconnu d'OpenSSL : {$this->cipher}");
        }

        $iv = substr($raw, 0, $ivLength);
        $hmac = substr($raw, $ivLength, 32);
        $cipherTextRaw = substr($raw, $ivLength + 32);

        $plainText = openssl_decrypt($cipherTextRaw, $this->cipher, $this->firstKey, OPENSSL_RAW_DATA, $iv);

        if ($plainText === false) {
            throw new RuntimeException('Échec du déchiffrement legacy (clé ou cipher incorrect).');
        }

        $expectedHmac = hash_hmac($this->hmacAlgo, $cipherTextRaw, $this->secondKey, true);

        if (! hash_equals($expectedHmac, $hmac)) {
            throw new RuntimeException('HMAC invalide : donnée legacy potentiellement corrompue ou mauvaise clé.');
        }

        return $plainText;
    }
}
