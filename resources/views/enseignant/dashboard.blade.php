<h1>{{ $pageTitle }}</h1>
<p class="muted">Bienvenue, {{ $enseignant->prenom . ' ' . $enseignant->nom }}@if ($enseignant->grade) ({{ $enseignant->grade }})@endif</p>

<div class="stats">
    <div class="stat">
        <strong>{{ (int) $counters['modules'] }}</strong>
        <span><a href="{{ route('enseignant.modules') }}">Modules enseignés</a></span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['semaine'] }}</strong>
        <span><a href="{{ route('enseignant.seances') }}">Séances cette semaine</a></span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['a_noter'] }}</strong>
        <span><a href="{{ route('enseignant.notes') }}">Évaluations sans notes</a></span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['reclamations'] }}</strong>
        <span><a href="{{ route('enseignant.reclamations', ['statut' => 'EN_ATTENTE']) }}">Réclamations en attente</a></span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['annonces'] }}</strong>
        <span><a href="{{ route('enseignant.annonces') }}">Annonces actives</a></span>
    </div>
    <div class="stat">
        <strong>{{ (int) $counters['notifications'] }}</strong>
        <span><a href="{{ route('enseignant.notifications') }}">Notifications non lues</a></span>
    </div>
</div>

<h2>Prochaines séances</h2>
@if ($seances->isEmpty())
    <p class="muted">Aucune séance à venir.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Horaire</th><th>Module</th><th>Type</th><th>Salle</th></tr></thead>
        <tbody>
            @foreach ($seances as $s)
                <tr>
                    <td>{{ $s->date_debut->format('d/m/Y') }}</td>
                    <td>{{ $s->date_debut->format('H:i') }} – {{ $s->date_fin->format('H:i') }}</td>
                    <td>{{ $s->module->code }} – {{ $s->module->intitule }}</td>
                    <td>{{ $s->type_seance ?? '—' }}</td>
                    <td>{{ $s->salle->nom }}</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif

<h2>Évaluations à noter</h2>
@if ($aNoter->isEmpty())
    <p class="muted">Aucune évaluation passée en attente de notes.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Date</th><th>Module</th><th>Évaluation</th><th></th></tr></thead>
        <tbody>
            @foreach ($aNoter as $e)
                <tr>
                    <td>{{ $e->date_evaluation->format('d/m/Y') }}</td>
                    <td>{{ $e->module->code }} – {{ $e->module->intitule }}</td>
                    <td>{{ $e->type }}</td>
                    <td><a class="btn light" href="{{ route('enseignant.notes.feuille', $e) }}">Saisir les notes</a></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
