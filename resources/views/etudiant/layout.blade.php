<?php
$title  = ($pageTitle ?? 'Espace Étudiant') . ' – UniSync';
$styles = ['/css/admin.css'];
?>

@extends('layouts.app')

@push('styles')
    @foreach ($styles as $css)
        <link rel="stylesheet" href="{{ $css }}">
    @endforeach
@endpush

@section('content')
<div class="admin">
    <aside class="side">
        <a class="logo" href="{{ route('home') }}"><i aria-hidden="true"></i>UniSync</a>

        @if ($etudiant)
            <p class="who">{{ $etudiant->cne }}</p>
        @endif

        <nav aria-label="Espace étudiant">
            <ul>
                @foreach ($sections as [$key, $label, $href])
                    <li>
                        @if ($href && $href !== '#')
                            <a href="{{ route($href) }}"
                                {{ $key === ($active ?? '') ? ' aria-current="page"' : '' }}>
                                {{ $label }}
                            </a>
                        @else
                            <span class="soon">{{ $label }} <small>bientôt</small></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button class="btn" type="submit">Se déconnecter</button>
        </form>
    </aside>

    <main id="principal" class="main">
        @if (session('success'))
            <p class="flash success" role="status">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="flash error" role="status">{{ session('error') }}</p>
        @endif
        @error('general')
            <p class="flash error" role="alert">{{ $message }}</p>
        @enderror

        @include('etudiant.' . $content)
    </main>
</div>
@endsection