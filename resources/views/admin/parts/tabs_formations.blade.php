<nav class="tabs" aria-label="Formations et filières">
    <a href="{{ route('admin.formations.index') }}"{!! ($tab ?? 'formations') === 'formations' ? ' aria-current="page"' : '' !!}>Formations</a>
    <a href="{{ route('admin.filieres.index') }}"{!! ($tab ?? 'formations') === 'filieres' ? ' aria-current="page"' : '' !!}>Filières</a>
</nav>
