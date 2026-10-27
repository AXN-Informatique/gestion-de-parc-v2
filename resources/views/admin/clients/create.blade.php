@extends('layouts.admin', [
    'title' => 'Ajouter un client',
    'titlePage' => 'Ajouter un client',
])

@section('content')
    <form action="{{ route('admin.clients.store') }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.partials.form')
    </form>
@endsection
