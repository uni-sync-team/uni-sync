<h1>{{ $pageTitle }}</h1>

@if (empty($notes))
    <p class="muted">Aucune note pour le moment.</p>
@else
    <div class="tbl-wrap"><table class="tbl">
        <thead>
            <tr>
                <th>Date</th>
                <th>Module</th>
                <th>Évaluation</th>
                <th>Type</th>
                <th>Bareme</th>
                <th>Note</th>
                @if (!empty($reclamables))
                    <th>Action</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($notes as $note)
                <tr>
                    <td>{{ $note->evaluation?->date_evaluation?->format('Y-m-d') ?? '—' }}</td>
                    <td>{{ $note->evaluation?->module?->intitule ?? '—' }}</td>
                    <td>{{ $note->evaluation?->type ?? '—' }}</td>
                    <td>{{ $note->evaluation?->bareme ?? 20 }}</td>
                    <td>{{ $note->valeur !== null ? $note->valeur . ' / ' . ($note->evaluation?->bareme ?? 20) : '—' }}</td>
                    @if (!empty($reclamables) && isset($reclamables[$note->evaluation_id]))
                        <td>
                            <a href="{{ route('etudiant.reclamations.create', ['evaluation' => $note->evaluation_id]) }}"
                               class="btn small">Réclamer</a>
                        </td>
                    @else
                        <td>—</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif