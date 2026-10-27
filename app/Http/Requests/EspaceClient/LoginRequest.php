<?php

declare(strict_types=1);

namespace App\Http\Requests\EspaceClient;

use App\Models\Client;
use Axn\UsersAccess\Auth\LoginRateLimiter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Authentification extranet : contrairement au guard `web` (1 compte = 1
 * identifiant = 1 mot de passe), un client porte 2 couples identifiant/mot de
 * passe possibles sur la même ligne (`identifiant_connexion` et
 * `identifiant_connexion_administrateur` — fidèle au legacy `Connexion_clt()`
 * dans www/inc/connexion.php). `Auth::attempt()` ne sait vérifier qu'un seul
 * couple de colonnes à la fois : la vérification est donc faite ici à la
 * main, plutôt que via le provider Eloquent standard.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Vérifie les identifiants et connecte le client sur le guard `client`.
     *
     * Reproduit la logique de Connexion_clt() : les couples utilisateur et
     * administrateur sont contrôlés indépendamment, et un identifiant qui
     * correspondrait à plusieurs clients à la fois (l'un en compte
     * utilisateur, l'autre en compte administrateur) est traité comme une
     * erreur de configuration plutôt qu'une connexion — même message que le
     * legacy ("affecté à plusieurs clients").
     *
     * @return array{client: Client, est_administrateur: bool}
     */
    public function authenticate(LoginRateLimiter $limiter): array
    {
        if ($limiter->tooManyAttempts($this)) {
            $limiter->fireLockoutEvent($this);

            throw ValidationException::withMessages([
                'login' => trans('auth.throttle', [
                    'seconds' => $limiter->availableIn($this),
                    'minutes' => (int) ceil($limiter->availableIn($this) / 60),
                ]),
            ]);
        }

        $login = (string) $this->string('login');
        $password = (string) $this->string('password');

        /** @var list<array{client: Client, est_administrateur: bool}> $correspondances */
        $correspondances = Client::query()
            ->where('identifiant_connexion', $login)
            ->orWhere('identifiant_connexion_administrateur', $login)
            ->get()
            ->reduce(function (array $trouves, Client $client) use ($login, $password): array {
                if ($client->identifiant_connexion === $login
                    && filled($client->mot_de_passe)
                    && Hash::check($password, $client->mot_de_passe)) {
                    $trouves[] = ['client' => $client, 'est_administrateur' => false];
                }

                if ($client->identifiant_connexion_administrateur === $login
                    && filled($client->mot_de_passe_administrateur)
                    && Hash::check($password, $client->mot_de_passe_administrateur)) {
                    $trouves[] = ['client' => $client, 'est_administrateur' => true];
                }

                return $trouves;
            }, []);

        if ($correspondances === []) {
            $limiter->incrementAttempts($this);

            throw ValidationException::withMessages([
                'login' => 'Identifiant ou mot de passe invalide.',
            ]);
        }

        if (\count($correspondances) > 1) {
            throw ValidationException::withMessages([
                'login' => "Cet identifiant est associé à plusieurs clients. Contactez l'administrateur AXN.",
            ]);
        }

        $limiter->clear($this);

        Auth::guard('client')->login($correspondances[0]['client']);

        // `login()` émet Illuminate\Auth\Events\Login, sur lequel
        // axn/laravel-authentication-logs vient d'écrire la ligne de journal :
        // il ne reste qu'à y noter lequel des deux identifiants du client a
        // servi, information que le lien polymorphique vers le client ne porte
        // pas (deux comptes possibles sur la même ligne `clients`).
        $correspondances[0]['client']
            ->latestAuthentication()
            ->first()
            ?->update(['identifiant_connexion' => $login]);

        $this->session()->put('espace_client.est_administrateur', $correspondances[0]['est_administrateur']);
        $this->session()->regenerate();

        return $correspondances[0];
    }
}
