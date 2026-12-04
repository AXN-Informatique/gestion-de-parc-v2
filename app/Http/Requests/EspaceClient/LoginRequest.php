<?php

declare(strict_types=1);

namespace App\Http\Requests\EspaceClient;

use App\Models\Client;
use Axn\UsersAccess\Auth\LoginRateLimiter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Authentification extranet : un client porte 2 couples identifiant/mot de passe sur la même ligne (`identifiant_connexion` et `identifiant_connexion_administrateur`, legacy `Connexion_clt()` dans www/inc/connexion.php). `Auth::attempt()` ne vérifie qu'un couple de colonnes : la vérification est faite ici à la main.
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
     * Reproduit Connexion_clt() : couples utilisateur et administrateur contrôlés indépendamment ; un identifiant correspondant à plusieurs clients
     * est une erreur de configuration, avec le message legacy (« affecté à plusieurs clients »).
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
                // Mots de passe chiffrés (cast `encrypted`, cf. App\Models\Client) :
                // comparaison en temps constant de la valeur déchiffrée.
                if ($client->identifiant_connexion === $login
                    && filled($client->mot_de_passe)
                    && hash_equals($client->mot_de_passe, $password)) {
                    $trouves[] = ['client' => $client, 'est_administrateur' => false];
                }

                if ($client->identifiant_connexion_administrateur === $login
                    && filled($client->mot_de_passe_administrateur)
                    && hash_equals($client->mot_de_passe_administrateur, $password)) {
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

        // `login()` émet Login, sur lequel axn/laravel-authentication-logs vient d'écrire le journal : il reste à y noter
        // lequel des deux identifiants a servi (le lien polymorphique vers le client ne le porte pas).
        $correspondances[0]['client']
            ->latestAuthentication()
            ->first()
            ?->update(['identifiant_connexion' => $login]);

        $this->session()->put('espace_client.est_administrateur', $correspondances[0]['est_administrateur']);
        $this->session()->regenerate();

        return $correspondances[0];
    }
}
