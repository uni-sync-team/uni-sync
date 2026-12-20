<h1>{{ $pageTitle }}</h1>

@if ($annonces->isEmpty())
    <p class="muted">Aucune annonce pour le moment.</p>
@else
    @foreach ($annonces as $a)
        <details class="panel" style="margin-bottom: 16px;">
            <summary>
                <strong>{{ $a->titre }}</strong>
                <span class="muted"> — publiée le {{ $a->date_publication->format('d/m/Y') }}</span>
                @if ($a->date_expiration)
                    <span class="muted"> — expire le {{ $a->date_expiration->format('d/m/Y') }}</span>
                @endif
            </summary>
            <div style="margin-top: 12px; white-space: pre-wrap;">{{ $a->contenu }}</div>
            <div class="muted" style="margin-top: 8px; font-size: .9rem;">
                Publiée par {{ $a->administrateur ? $a->administrateur->prenom . ' ' . $a->administrateur->nom : 'l\'administration' }}
            </div>
        </details>
    @endforeach
@endif