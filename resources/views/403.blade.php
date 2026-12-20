@extends(‘layouts.app’)

@section(‘title’, ‘Accès refusé – UniSync’)

@section(‘content’)
  <main class="login-page" id="principal">
    <div class="form-card">
      <h1>Accès refusé</h1>
      <p class="aide">Votre rôle ne vous permet pas d’ouvrir cette page.</p>
      <a class="btn" href="{{ route(‘home’) }}">Retour à l’accueil</a>
    </div>
  </main>
@endsection
