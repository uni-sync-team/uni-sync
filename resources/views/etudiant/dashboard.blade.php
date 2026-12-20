<h1>{{ $pageTitle }}</h1>
<p class="muted">Bienvenue, {{ $etudiant->prenom . ' ' . $etudiant->nom }} (CNE : {{ $etudiant->cne }})</p>

<div class="stats">
    <div class="stat">
        <strong>{{ (int) $counters['inscriptions'] }}</strong>
        <span><a href="{{ route('etudiant.notes') }}">Inscriptions</a></span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['notes'] }}</strong>
        <span><a href="{{ route('etudiant.notes') }}">Notes</a></span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['demandes'] }}</strong>
        <span>Demandes en attente</span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['reclamations'] }}</strong>
        <span><a href="{{ route('etudiant.reclamations') }}">Réclamations en attente</a></span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['annonces'] }}</strong>
        <span>Annonces actives</span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['notifications'] }}</strong>
        <span>Notifications non lues</span>
    </div>
</div>

<h2>Prochaines séances</h2>
@if (empty($seances))
    <p class="muted">Aucune séance à venir.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Module</th><th>Salle</th><th>Enseignant</th></tr></thead>
        <tbody>
            @foreach ($seances as $s)
                <tr>
                    <td>{{ $s['dateDebut'] }}</td>
                    <td>{{ $s['module'] }}</td>
                    <td>{{ $s['salle'] }}</td>
                    <td>{{ $s['enseignantPrenom'] . ' ' . $s['enseignantNom'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

<h2>Dernières notes</h2>
@if (empty($notes))
    <p class="muted">Aucune note pour le moment.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Module</th><th>Évaluation</th><th>Note</th></tr></thead>
        <tbody>
            @foreach ($notes as $n)
                <tr>
                    <td>{{ $n['dateEvaluation'] ?? '—' }}</td>
                    <td>{{ $n['module'] }}</td>
                    <td>{{ $n['type'] }}</td>
                    <td>{{ $n['valeur'] === null ? '—' : $n['valeur'] . ' / ' . $n['bareme'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif