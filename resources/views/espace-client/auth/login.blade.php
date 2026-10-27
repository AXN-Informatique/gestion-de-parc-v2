{{--
    Connexion au portail client.

    Cette page reste sur `layouts.auth` (thème d'authentification AXN, carte
    centrée) et **pas** sur le nouveau `layouts.espace-client` : ce dernier
    n'existe que pour les écrans authentifiés — sa barre de navigation affiche la
    raison sociale du client connecté et un bouton de déconnexion, qui n'ont
    aucun sens avant la connexion. Les deux layouts partagent de toute façon le
    même build Bootstrap 5.
--}}
@extends('layouts.auth', [
    'title' => 'Espace client',
    'message' => 'Connexion réservée aux clients AXN.',
])

@section('content')
    <div class="auth-login-content-wrapper">
        @error('login')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        <form action="{{ route('espace-client.login.store') }}" method="post">
            @csrf
            <div class="mb-3">
                <input type="text" name="login" id="login" class="form-control"
                    aria-label="Identifiant" required placeholder="Identifiant"
                    value="{{ old('login') }}" autofocus>
            </div>
            <div class="mb-3">
                <input type="password" name="password" id="password" class="form-control"
                    aria-label="Mot de passe" required placeholder="Mot de passe" autocomplete="current-password">
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success">Connexion</button>
            </div>
        </form>
    </div>
@endsection
