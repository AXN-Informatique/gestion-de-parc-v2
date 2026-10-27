<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/**
 * Placez ici les routes vers les fichiers statiques.
 *
 * Images, PDF, txt, doc etc.
 *
 * Ce groupe de routes ne charge pas tous les middlewares
 * du groupe "web", il est donc plus léger et rapide.
 */

// Glide servers
Route::middleware('cache.headers:public;max_age=2628000;etag')
    ->group(__DIR__.'/static/glide.php');
