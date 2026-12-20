<h1>{{ $pageTitle }}</h1>

<div class="stats">
    @foreach ([
        'utilisateurs'  => ['Utilisateurs',  route('admin.utilisateurs.index')],
        'etudiants'     => ['Étudiants',     route('admin.etudiants.index')],
        'enseignants'   => ['Enseignants',   route('admin.enseignants.index')],
        'demandes'      => ['Demandes en attente',  route('admin.demandes.index', ['statut' => 'EN_ATTENTE'])],
        'reclamations'  => ['Réclamations en attente', route('admin.reclamations.index', ['statut' => 'EN_ATTENTE'])],
        'annonces'      => ['Annonces actives', route('admin.annonces.index')],
    ] as $key => [$label, $href])
        <div class="stat">
            <strong>{{ (int) $counters[$key] }}</strong>
            <span>
                @if ($href && $href !== '#')
                    <a href="{{ $href }}">{{ $label }}</a>
                @else
                    {{ $label }}
                @endif
            </span>
        </div>
    @endforeach
</div>

<h2>Dernières actions</h2>
@if (empty($actions))
    <p>Aucune action enregistrée pour le moment.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th></tr></thead>
        <tbody>
            @foreach ($actions as $a)
                <tr>
                    <td>{{ $a['dateAction'] ?? '' }}</td>
                    <td>{{ $a['login'] ?? '' }}</td>
                    <td>{{ $a['action'] ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif