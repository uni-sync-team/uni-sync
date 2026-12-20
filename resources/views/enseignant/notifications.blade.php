<h1>{{ $pageTitle }}</h1>

<div class="bar">
    <div></div>

    <form action="{{ route('enseignant.notifications.markAllRead') }}" method="POST">
        @csrf
        @method('PUT')

        <button class="btn" type="submit">
            Tout marquer comme lu
        </button>
    </form>
</div>

@if ($notifications->isEmpty())
    <p class="muted">Aucune notification.</p>
@else
    <ul class="notifs">
        @foreach ($notifications as $n)
            <li class="{{ $n->lu ? '' : 'unread' }}">
                <div>{{ $n->message }}</div>
                <div class="muted" style="font-size: .85rem; margin-top: 4px;">{{ $n->date_creation->format('d/m/Y H:i') }}</div>
                @if (!$n->lu)
                    <form action="{{ route('enseignant.notifications.markRead', $n) }}" method="post" style="display: inline;">
                        @csrf
                        @method('PUT')
                        <button class="btn light" type="submit" style="margin-top: 8px; font-size: .85rem;">Marquer comme lue</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>

    {{ $notifications->links() }}
@endif
