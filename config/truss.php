<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Configuration de Truss (albertoarena/laravel-truss)
|--------------------------------------------------------------------------
|
| Seules les valeurs qui diffèrent du package sont reprises ici : le reste
| (« enabled », « route_prefix », « cache », « connections »…) continue de
| venir de vendor/albertoarena/laravel-truss/config/truss.php, fusionné au
| premier niveau par mergeConfigFrom().
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Middlewares
    |--------------------------------------------------------------------------
    |
    | Le package n'applique que « web » par défaut, ce qui laisse ses routes
    | accessibles aux invités en local (son middleware Authorize ne consulte la
    | gate « viewTruss » que hors local). On y ajoute « axn-auth » pour rester
    | cohérent avec la convention de l'application : toute route authentifiée
    | passe par ce groupe, jamais par « auth » seul.
    |
    | Le middleware Authorize du package est toujours ajouté après cette pile
    | et ne peut pas être désactivé : la gate « viewTruss » (définie dans
    | AppServiceProvider sur le super-administrateur) reste le second rideau.
    |
    */

    'middleware' => ['web', 'axn-auth'],

];
