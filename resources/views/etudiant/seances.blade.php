<h1>{{ $pageTitle }}</h1>

@if (empty($seancesByWeek))
    <p class="muted">Aucune séance programmée pour le moment.</p>
@else
    @foreach ($seancesByWeek as $weekStart => $semaine)
        <h2>Semaine du {{ \Carbon\Carbon::parse($weekStart)->locale('fr_FR')->isoFormat('D MMMM YYYY') }}</h2>
        <div class="tbl-wrap"><table class="tbl">
            <thead><tr><th>Jour</th><th>Horaire</th><th>Module</th><th>Type</th><th>Salle</th><th>Enseignant</th></tr></thead>
            <tbody>
                @foreach ($semaine as $s)
                    <tr>
                        <td>{{ $s['jour'] }} {{ $s['dateJour'] }}</td>
                        <td>{{ $s['dateDebut'] }} – {{ $s['dateFin'] }}</td>
                        <td>{{ $s['moduleCode'] }} – {{ $s['module'] }}</td>
                        <td>{{ $s['type'] }}</td>
                        <td>{{ $s['salle'] }}</td>
                        <td>{{ $s['enseignantPrenom'] . ' ' . $s['enseignantNom'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endforeach
@endif