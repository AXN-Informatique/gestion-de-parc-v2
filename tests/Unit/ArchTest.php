<?php

declare(strict_types=1);
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\View\Component;

/*
|--------------------------------------------------------------------------
| Tests d'architecture
|--------------------------------------------------------------------------
|
| Verrouillent les conventions de code du starter. Ils sont rapides et ne
| touchent ni la base ni le réseau.
|
*/

arch('aucun débogage oublié')
    ->expect(['dd', 'ddd', 'dump', 'var_dump', 'print_r', 'ray', 'die', 'exit'])
    ->not->toBeUsed();

arch('typage strict partout')
    ->expect('App')
    ->toUseStrictTypes();

arch('les contrôleurs sont suffixés « Controller »')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller')
    // Les dossiers Concerns regroupent des traits partagés entre contrôleurs.
    ->ignoring('App\Http\Controllers\EspaceClient\Concerns');

arch('les form requests étendent FormRequest')
    ->expect('App\Http\Requests')
    ->toExtend(FormRequest::class);

arch('les middlewares exposent un handle()')
    ->expect('App\Http\Middleware')
    ->toHaveMethod('handle');

arch('les modèles étendent Eloquent')
    ->expect('App\Models')
    ->toExtend(Model::class)
    // App\Models\Concerns regroupe les traits partagés entre modèles, pas des modèles.
    ->ignoring('App\Models\Concerns');

arch('les commandes étendent la commande Artisan')
    ->expect('App\Console\Commands')
    ->toExtend(Command::class);

arch('les composants de vue étendent Component')
    ->expect('App\View\Components')
    ->toExtend(Component::class);

arch('les modèles ne sont pas utilisés dans les vues via des façades de requête')
    ->expect('App\Models')
    ->not->toBeUsedIn('App\Http\Middleware');

arch('les préréglages de sécurité de Laravel')
    ->preset()
    ->security()
    ->ignoring(['array_rand', 'md5']);

arch('les modèles passent par App\Models\Concerns\Authorable, pas par le trait du package')
    ->expect('App\Models')
    ->not->toUse('Axn\EloquentAuthorable\AuthorableTrait')
    ->ignoring('App\Models\Concerns\Authorable');
