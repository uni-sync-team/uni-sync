<?php

use App\Models\AnneeUniversitaire;
use App\Models\DemandeAdministrative;
use App\Models\Departement;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\HistoriqueAction;
use App\Models\Module;
use App\Models\Notification;
use App\Models\Publication;
use App\Models\ReclamationNote;
use App\Models\ResultatSemestre;
use App\Models\Salle;
use App\Models\Seance;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;

// Runs against a migrated database and rolls everything back afterwards.
// If the database is empty the demo seeders run inside the transaction.
uses(DatabaseTransactions::class);

beforeEach(function () {
    if (User::count() === 0) {
        // the seeder stores a cost-10 bcrypt hash; phpunit.xml sets 4 rounds, which Laravel would reject
        config(['hashing.bcrypt.rounds' => 10]);
        Hash::forgetDrivers();
        $this->seed(DatabaseSeeder::class);
    }
    $this->admin   = User::where('login', 'admin')->firstOrFail();
    $this->student = User::where('login', 'etudiant')->firstOrFail();
});

/* ------------------------------------------------------------ access */

it('keeps guests and other roles out of the admin area', function () {
    $this->get('/admin/dashboard')->assertRedirect('/login');
    $this->actingAs($this->student)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($this->admin)->get('/etudiant/dashboard')->assertForbidden();
});

/* ------------------------------------------------------------ pages render */

it('renders every admin list and form page', function (string $uri) {
    $this->actingAs($this->admin)->get($uri)->assertOk();
})->with([
    '/admin/dashboard', '/admin/utilisateurs', '/admin/utilisateurs/nouveau',
    '/admin/etudiants', '/admin/etudiants/nouveau',
    '/admin/enseignants', '/admin/enseignants/nouveau',
    '/admin/departements', '/admin/departements/nouveau',
    '/admin/formations', '/admin/formations/nouveau', '/admin/filieres', '/admin/filieres/nouveau',
    '/admin/salles', '/admin/salles/nouveau', '/admin/annees', '/admin/annees/nouveau',
    '/admin/seances', '/admin/seances/nouveau', '/admin/examens', '/admin/examens/nouveau',
    '/admin/resultats', '/admin/demandes', '/admin/reclamations',
    '/admin/annonces', '/admin/annonces/nouveau',
    '/admin/notifications', '/admin/notifications/nouveau', '/admin/historique',
]);

it('renders the edit pages of existing records', function () {
    $a = $this->actingAs($this->admin);
    foreach ([
        '/admin/utilisateurs/' . $this->student->id . '/modifier',
        '/admin/utilisateurs/' . $this->admin->id . '/modifier',
        '/admin/etudiants/' . Etudiant::first()->id . '/modifier',
        '/admin/enseignants/' . Enseignant::first()->id . '/modifier',
        '/admin/departements/' . Departement::first()->id . '/modifier',
        '/admin/salles/' . Salle::first()->id . '/modifier',
        '/admin/seances/' . Seance::first()->id . '/modifier',
        '/admin/examens/' . Evaluation::first()->id . '/modifier',
        '/admin/examens/' . Evaluation::first()->id . '/modifier',
        '/admin/annonces/' . Publication::first()->id . '/modifier',
        '/admin/resultats/examens/' . Evaluation::first()->id,
        '/admin/resultats/examens/' . Evaluation::first()->id . '?session=RATTRAPAGE',
    ] as $uri) {
        $a->get($uri)->assertOk();
    }
    $f = \App\Models\Formation::first();
    $a->get('/admin/formations/' . $f->id . '/modifier')->assertOk();
    $a->get('/admin/filieres/' . $f->filiere_id . '/modifier')->assertOk();
    $a->get('/admin/formations?filiere=' . $f->filiere_id)->assertOk();
    $a->get('/admin/resultats?semestre=' . $f->semestres()->first()->id)->assertOk();
});

it('renders every student page', function (string $uri) {
    $this->actingAs($this->student)->get($uri)->assertOk();
})->with(['/etudiant/dashboard', '/etudiant/notes', '/etudiant/resultats', '/etudiant/reclamations', '/etudiant/reclamations/nouvelle']);

/* ------------------------------------------------------------ simple CRUD */

it('creates and updates departments, rooms and academic years', function () {
    $a = $this->actingAs($this->admin);

    $a->post('/admin/departements', ['nom' => 'Physique', 'description' => 'Dept test'])
        ->assertRedirect('/admin/departements')->assertSessionHas('success');
    $dep = Departement::where('nom', 'Physique')->firstOrFail();
    $a->put("/admin/departements/{$dep->id}", ['nom' => 'Physique appliquée'])->assertRedirect('/admin/departements');
    expect($dep->fresh()->nom)->toBe('Physique appliquée');
    $a->post('/admin/departements', ['nom' => ''])->assertSessionHasErrors('nom');

    $a->post('/admin/salles', ['nom' => 'Z-99', 'capacite' => 40, 'type_salle' => 'Laboratoire'])->assertRedirect('/admin/salles');
    $a->post('/admin/salles', ['nom' => 'Z-98', 'capacite' => 0])->assertSessionHasErrors('capacite');
    $a->post('/admin/salles', ['nom' => 'Z-97', 'capacite' => 10, 'type_salle' => 'Piscine'])->assertSessionHasErrors('type_salle');

    $a->post('/admin/annees', ['libelle' => '2099-2100', 'date_debut' => '2099-09-01', 'date_fin' => '2100-07-01'])->assertRedirect('/admin/annees');
    expect(AnneeUniversitaire::where('libelle', '2099-2100')->exists())->toBeTrue();
    $a->post('/admin/annees', ['libelle' => 'X', 'date_debut' => '2099-09-01', 'date_fin' => '2099-08-01'])->assertSessionHasErrors('date_fin');
});

it('creates formations, filières and semesters', function () {
    $a   = $this->actingAs($this->admin);
    $dep = Departement::first();

    $a->post('/admin/filieres', ['departement_id' => $dep->id, 'nom' => 'Filière test'])->assertRedirect('/admin/filieres');
    $fil = \App\Models\Filiere::where('nom', 'Filière test')->firstOrFail();

    $a->post('/admin/formations', ['filiere_id' => $fil->id, 'intitule' => 'Formation test', 'niveau' => 'Master', 'duree' => 2])
        ->assertRedirect('/admin/formations');
    $f = \App\Models\Formation::where('intitule', 'Formation test')->firstOrFail();

    $a->post("/admin/formations/{$f->id}/semestres", ['numero' => 1])->assertRedirect("/admin/formations/{$f->id}/modifier");
    expect($f->semestres()->first()->libelle)->toBe('Semestre 1');
    $a->post("/admin/formations/{$f->id}/semestres", ['numero' => 1])->assertSessionHasErrors('numero');
    $a->post('/admin/formations', ['filiere_id' => $fil->id, 'intitule' => 'Y', 'duree' => 99])->assertSessionHasErrors('duree');
});

/* ------------------------------------------------------------ people */

it('manages student accounts', function () {
    $a = $this->actingAs($this->admin);

    $payload = [
        'login' => 'new.student', 'email' => 'new.student@test.com', 'password' => 'secret123',
        'prenom' => 'Amine', 'nom' => 'El Idrissi', 'cne' => 'k123456789',
        'date_naissance' => '2003-05-14', 'telephone' => '06 12 34 56 78',
    ];
    $a->post('/admin/etudiants', $payload)->assertRedirect('/admin/etudiants')->assertSessionHas('success');

    $e = Etudiant::where('cne', 'K123456789')->firstOrFail();
    expect($e->telephone)->toBe('0612345678')
        ->and($e->user->hasRole('etudiant'))->toBeTrue()
        ->and($e->actif)->toBeTrue();

    // duplicate CNE / login are rejected with field errors
    $a->post('/admin/etudiants', $payload)->assertSessionHasErrors(['login', 'email', 'cne']);
    $a->post('/admin/etudiants', array_merge($payload, ['login' => 'x.y', 'email' => 'x@y.com', 'cne' => 'abc', 'telephone' => '123']))
        ->assertSessionHasErrors(['cne', 'telephone']);

    // update + deactivate
    $a->put("/admin/etudiants/{$e->id}", ['prenom' => 'Amina', 'nom' => 'El Idrissi', 'cne' => 'K123456789'])
        ->assertRedirect('/admin/etudiants');
    expect($e->fresh()->prenom)->toBe('Amina')->and($e->fresh()->actif)->toBeFalse();   // checkbox absent => inactive

    $a->get('/admin/etudiants?q=K1234')->assertOk()->assertSee('El Idrissi');
});

it('manages teacher accounts', function () {
    $a = $this->actingAs($this->admin);

    $a->post('/admin/enseignants', [
        'login' => 'prof.new', 'email' => 'prof.new@test.com', 'password' => 'secret123',
        'prenom' => 'Sara', 'nom' => 'Benali', 'departement_id' => Departement::first()->id, 'grade' => 'Vacataire',
    ])->assertRedirect('/admin/enseignants');

    $e = Enseignant::where('nom', 'Benali')->firstOrFail();
    expect($e->user->hasRole('prof'))->toBeTrue();

    $a->put("/admin/enseignants/{$e->id}", [
        'prenom' => 'Sara', 'nom' => 'Benali', 'departement_id' => Departement::first()->id, 'actif' => '1',
    ])->assertRedirect('/admin/enseignants');
    $a->post('/admin/enseignants', ['prenom' => 'A1', 'nom' => '', 'departement_id' => 999999])
        ->assertSessionHasErrors(['prenom', 'nom', 'departement_id', 'login']);
});

it('manages user accounts and protects the admin from locking themselves out', function () {
    $a = $this->actingAs($this->admin);

    $a->post('/admin/utilisateurs', ['login' => 'tmp.user', 'email' => 'tmp@test.com', 'password' => 'secret123', 'role' => 'prof'])
        ->assertRedirect('/admin/utilisateurs');
    $u = User::where('login', 'tmp.user')->firstOrFail();
    expect($u->primaryRole())->toBe('prof');

    $a->put("/admin/utilisateurs/{$u->id}", ['email' => 'tmp@test.com', 'role' => 'etudiant'])->assertRedirect('/admin/utilisateurs');
    expect($u->fresh()->primaryRole())->toBe('etudiant')->and($u->fresh()->actif)->toBeFalse();

    // editing myself: role and active flag are forced to stay
    $a->put("/admin/utilisateurs/{$this->admin->id}", ['email' => $this->admin->email, 'role' => 'etudiant'])
        ->assertRedirect('/admin/utilisateurs');
    expect($this->admin->fresh()->primaryRole())->toBe('admin')->and($this->admin->fresh()->actif)->toBeTrue();

    $a->post('/admin/utilisateurs', ['login' => 'a', 'email' => 'bad', 'password' => '1', 'role' => 'nope'])
        ->assertSessionHasErrors(['login', 'email', 'password', 'role']);
});

/* ------------------------------------------------------------ academic */

it('creates sessions and rejects room / teacher conflicts', function () {
    $a   = $this->actingAs($this->admin);
    $ens = Enseignant::first();
    $mod = Module::first();
    $room = Salle::create(['nom' => 'T-1', 'capacite' => 30]);
    $room2 = Salle::create(['nom' => 'T-2', 'capacite' => 30]);

    $base = ['module_id' => $mod->id, 'enseignant_id' => $ens->id, 'salle_id' => $room->id, 'type_seance' => 'TD',
        'date_debut' => '2099-03-02T09:00', 'date_fin' => '2099-03-02T11:00'];

    $a->post('/admin/seances', $base)->assertRedirect('/admin/seances');
    $s = Seance::where('salle_id', $room->id)->firstOrFail();

    // same room, overlapping slot
    $a->post('/admin/seances', array_merge($base, ['date_debut' => '2099-03-02T10:00', 'date_fin' => '2099-03-02T12:00', 'enseignant_id' => Enseignant::where('id', '<>', $ens->id)->value('id') ?? $ens->id]))
        ->assertSessionHasErrors($ens->id === Enseignant::where('id', '<>', $ens->id)->value('id') ? 'enseignant_id' : 'salle_id');
    // same teacher, other room, overlapping slot
    $a->post('/admin/seances', array_merge($base, ['salle_id' => $room2->id, 'date_debut' => '2099-03-02T10:00', 'date_fin' => '2099-03-02T12:00']))
        ->assertSessionHasErrors('enseignant_id');
    // ends before it starts / spans two days
    $a->post('/admin/seances', array_merge($base, ['salle_id' => $room2->id, 'date_fin' => '2099-03-02T08:00']))->assertSessionHasErrors('date_fin');
    $a->post('/admin/seances', array_merge($base, ['salle_id' => $room2->id, 'date_debut' => '2099-03-05T09:00', 'date_fin' => '2099-03-06T10:00']))
        ->assertSessionHasErrors('date_fin');

    // editing a session does not conflict with itself
    $a->put("/admin/seances/{$s->id}", array_merge($base, ['date_fin' => '2099-03-02T11:30']))->assertRedirect('/admin/seances');
    $a->get('/admin/seances?module_id=' . $mod->id . '&du=2099-03-01&au=2099-03-31')->assertOk()->assertSee('T-1');

    $a->delete("/admin/seances/{$s->id}")->assertRedirect('/admin/seances');
    expect(Seance::find($s->id))->toBeNull();
});

it('manages exams, grade entry and semester results', function () {
    $a   = $this->actingAs($this->admin);
    $mod = Module::first();

    $a->post('/admin/examens', ['module_id' => $mod->id, 'type' => 'Examen final', 'date_evaluation' => '2099-06-01', 'bareme' => '20', 'coefficient' => '2,5'])
        ->assertRedirect('/admin/examens');
    $ex = Evaluation::where('module_id', $mod->id)->where('coefficient', 2.5)->firstOrFail();

    $a->post('/admin/examens', ['module_id' => $mod->id, 'type' => 'Nope', 'bareme' => '0', 'coefficient' => 'abc'])
        ->assertSessionHasErrors(['type', 'bareme', 'coefficient']);

    // grade sheet: only validated enrolments are listed
    $sheet = $a->get("/admin/resultats/examens/{$ex->id}")->assertOk();
    $etu   = Etudiant::where('cne', 'CNE0000001')->firstOrFail();

    // out-of-range grade is rejected (422, nothing saved)
    $a->post("/admin/resultats/examens/{$ex->id}", ['session' => 'NORMALE', 'notes' => [$etu->id => '25']])
        ->assertStatus(422)->assertSee('Note entre 0 et 20');
    expect(\App\Models\Note::where('evaluation_id', $ex->id)->count())->toBe(0);

    // valid grade with a decimal comma
    $a->post("/admin/resultats/examens/{$ex->id}", ['session' => 'NORMALE', 'notes' => [$etu->id => '14,5']])
        ->assertRedirect("/admin/resultats/examens/{$ex->id}?session=NORMALE");
    expect(\App\Models\Note::where('evaluation_id', $ex->id)->where('etudiant_id', $etu->id)->value('valeur'))->toBe(14.5);

    // an empty field never erases an existing grade
    $a->post("/admin/resultats/examens/{$ex->id}", ['session' => 'NORMALE', 'notes' => [$etu->id => '']]);
    expect(\App\Models\Note::where('evaluation_id', $ex->id)->where('etudiant_id', $etu->id)->value('valeur'))->toBe(14.5);

    // scale is locked once grades exist, and so is deletion
    $a->put("/admin/examens/{$ex->id}", ['module_id' => $mod->id, 'type' => 'Examen final', 'bareme' => '40', 'coefficient' => '2.5'])
        ->assertSessionHasErrors('bareme');
    $a->delete("/admin/examens/{$ex->id}")->assertSessionHas('error');
    expect(Evaluation::find($ex->id))->not->toBeNull();

    // semester results
    $sem = $mod->semestre;
    $a->post('/admin/resultats/calculer', ['semestre_id' => $sem->id])->assertRedirect("/admin/resultats?semestre={$sem->id}");
    expect(ResultatSemestre::where('semestre_id', $sem->id)->where('etudiant_id', $etu->id)->exists())->toBeTrue();
    $a->get("/admin/resultats?semestre={$sem->id}")->assertOk()->assertSee('CNE0000001');

    // an exam without grades can be deleted
    $free = Evaluation::create(['module_id' => $mod->id, 'type' => 'TP', 'bareme' => 20, 'coefficient' => 1]);
    $a->delete("/admin/examens/{$free->id}")->assertSessionHas('success');
    expect(Evaluation::find($free->id))->toBeNull();
});

/* ------------------------------------------------------------ decisions & communication */

it('decides administrative requests and notifies the student', function () {
    $a = $this->actingAs($this->admin);
    $d = DemandeAdministrative::where('statut', DemandeAdministrative::STATUT_EN_ATTENTE)->firstOrFail();
    $before = Notification::where('user_id', $d->etudiant->user_id)->count();

    $a->post("/admin/demandes/{$d->id}/traiter")->assertRedirect('/admin/demandes')->assertSessionHas('success');
    expect($d->fresh()->statut)->toBe(DemandeAdministrative::STATUT_TRAITEE)
        ->and($d->fresh()->administrateur_id)->toBe($this->admin->administrateur->id)
        ->and(Notification::where('user_id', $d->etudiant->user_id)->count())->toBe($before + 1);

    // a decision is final
    $a->post("/admin/demandes/{$d->id}/refuser")->assertSessionHas('error');
    expect($d->fresh()->statut)->toBe(DemandeAdministrative::STATUT_TRAITEE);

    $a->get('/admin/demandes?statut=TRAITEE&q=Test')->assertOk();
});

it('decides grade claims and notifies the student', function () {
    $a = $this->actingAs($this->admin);
    $r = ReclamationNote::where('statut', ReclamationNote::STATUT_EN_ATTENTE)->firstOrFail();

    $a->post("/admin/reclamations/{$r->id}/accepter")->assertRedirect('/admin/reclamations')->assertSessionHas('success');
    expect($r->fresh()->statut)->toBe(ReclamationNote::STATUT_ACCEPTEE);
    expect(Notification::where('user_id', $r->etudiant->user_id)->where('message', 'like', '%réclamation%acceptée%')->exists())->toBeTrue();

    $a->post("/admin/reclamations/{$r->id}/rejeter")->assertSessionHas('error');
    $a->get('/admin/reclamations?statut=ACCEPTEE&q=CNE')->assertOk();
});

it('manages announcements', function () {
    $a = $this->actingAs($this->admin);

    $a->post('/admin/annonces', ['titre' => 'Rentrée', 'contenu' => 'Bienvenue', 'date_publication' => '2099-09-01', 'actif' => '1'])
        ->assertRedirect('/admin/annonces');
    $p = Publication::where('titre', 'Rentrée')->firstOrFail();
    expect($p->actif)->toBeTrue()->and($p->administrateur_id)->toBe($this->admin->administrateur->id);

    $a->post('/admin/annonces', ['titre' => 'Bad', 'contenu' => 'x', 'date_publication' => '2099-09-10', 'date_expiration' => '2099-09-01'])
        ->assertSessionHasErrors('date_expiration');

    $a->put("/admin/annonces/{$p->id}", ['titre' => 'Rentrée 2', 'contenu' => 'Bienvenue', 'date_publication' => '2099-09-01'])
        ->assertRedirect('/admin/annonces');
    expect($p->fresh()->actif)->toBeFalse();

    $a->delete("/admin/annonces/{$p->id}")->assertRedirect('/admin/annonces');
    expect(Publication::find($p->id))->toBeNull();
});

it('sends and deletes notifications', function () {
    $a = $this->actingAs($this->admin);

    $a->post('/admin/notifications', ['cible' => 'utilisateur', 'login' => 'etudiant', 'message' => 'Bonjour'])
        ->assertRedirect('/admin/notifications');
    $n = Notification::where('user_id', $this->student->id)->where('message', 'Bonjour')->firstOrFail();

    $a->post('/admin/notifications', ['cible' => 'utilisateur', 'login' => 'inconnu', 'message' => 'x'])->assertSessionHasErrors('login');
    $a->post('/admin/notifications', ['cible' => 'role', 'message' => 'x'])->assertSessionHasErrors('role');
    $a->post('/admin/notifications', ['cible' => 'role', 'role' => 'prof', 'message' => 'Aux profs'])->assertRedirect('/admin/notifications');
    expect(Notification::where('message', 'Aux profs')->count())->toBe(User::where('actif', true)->whereHas('roles', fn ($q) => $q->where('nom', 'prof'))->count());

    $a->get('/admin/notifications?statut=non_lu&q=Bonjour')->assertOk()->assertSee('Bonjour');
    $a->delete("/admin/notifications/{$n->id}")->assertRedirect('/admin/notifications');
    expect(Notification::find($n->id))->toBeNull();
});

it('records admin actions in the read-only audit log', function () {
    $a = $this->actingAs($this->admin);
    $a->post('/admin/departements', ['nom' => 'Audit dept'])->assertRedirect();

    expect(HistoriqueAction::where('user_id', $this->admin->id)->where('action', 'Création du département Audit dept')->exists())->toBeTrue();
    $a->get('/admin/historique?login=admin&q=Audit&du=2000-01-01&au=2099-12-31')->assertOk()->assertSee('Audit dept');
    $a->get('/admin/historique?du=not-a-date')->assertOk();
    $a->post('/admin/historique')->assertStatus(405);
});

/* ------------------------------------------------------------ student space */

it('lets a student file a claim and keeps the typed text on error', function () {
    $s    = $this->actingAs($this->student);
    $etu  = $this->student->etudiant;
    $note = $etu->notes()->whereNotNull('valeur')->get()
        ->first(fn ($n) => ! ReclamationNote::hasPending($etu->id, $n->evaluation_id));
    expect($note)->not->toBeNull();

    // too short: back to the form with the error and the old input (used to crash with a 500)
    $s->from('/etudiant/reclamations/nouvelle')
        ->post('/etudiant/reclamations', ['idEvaluation' => $note->evaluation_id, 'motif' => 'court'])
        ->assertRedirect('/etudiant/reclamations/nouvelle')->assertSessionHasErrors('motif');
    $s->get('/etudiant/reclamations/nouvelle')->assertOk()->assertSee('court');

    $s->post('/etudiant/reclamations', ['idEvaluation' => $note->evaluation_id, 'motif' => 'Je pense que ma note est erronée.'])
        ->assertRedirect('/etudiant/reclamations')->assertSessionHas('success');
    expect(ReclamationNote::hasPending($etu->id, $note->evaluation_id))->toBeTrue();
    expect(HistoriqueAction::where('user_id', $this->student->id)->where('action', "Dépôt d'une réclamation")->exists())->toBeTrue();

    // a second claim on the same evaluation is refused
    $s->post('/etudiant/reclamations', ['idEvaluation' => $note->evaluation_id, 'motif' => 'Encore une fois, vérifiez.'])
        ->assertSessionHasErrors('idEvaluation');
});
