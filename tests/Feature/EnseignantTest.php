<?php

use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Evaluation;
use App\Models\HistoriqueAction;
use App\Models\Module;
use App\Models\Note;
use App\Models\Notification;
use App\Models\ReclamationNote;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;

// Same approach as DashboardsTest: migrated database, rolled back afterwards.
uses(DatabaseTransactions::class);

beforeEach(function () {
    if (User::count() === 0) {
        config(['hashing.bcrypt.rounds' => 10]);
        Hash::forgetDrivers();
        $this->seed(DatabaseSeeder::class);
    }
    $this->admin   = User::where('login', 'admin')->firstOrFail();
    $this->student = User::where('login', 'etudiant')->firstOrFail();
    $this->prof    = User::where('login', 'prof')->firstOrFail();

    // the seeded teacher teaches INF101/INF102/IA101/MAT101 only
    $this->own     = Evaluation::whereHas('module', fn ($q) => $q->where('code', 'INF101'))->where('type', 'Examen final')->firstOrFail();
    $this->foreign = Evaluation::whereHas('module', fn ($q) => $q->where('code', 'MAT102'))->where('type', 'Examen final')->firstOrFail();
});

it('keeps guests and other roles out of the teacher area', function () {
    $this->get('/enseignant/dashboard')->assertRedirect('/login');
    $this->actingAs($this->student)->get('/enseignant/dashboard')->assertForbidden();
    $this->actingAs($this->admin)->get('/enseignant/dashboard')->assertForbidden();
    $this->actingAs($this->prof)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($this->prof)->get('/etudiant/dashboard')->assertForbidden();
});

it('renders every teacher page', function (string $uri) {
    $this->actingAs($this->prof)->get($uri)->assertOk();
})->with([
    '/enseignant/dashboard', '/enseignant/modules', '/enseignant/seances', '/enseignant/notes',
    '/enseignant/reclamations', '/enseignant/reclamations?statut=EN_ATTENTE',
    '/enseignant/annonces', '/enseignant/notifications',
]);

it('lists only the modules the teacher teaches', function () {
    $this->actingAs($this->prof)->get('/enseignant/modules')
        ->assertOk()->assertSee('INF101')->assertSee('MAT101')->assertDontSee('MAT102');
});

it('refuses grade sheets of modules taught by someone else', function () {
    $a = $this->actingAs($this->prof);
    $a->get("/enseignant/notes/examens/{$this->foreign->id}")->assertForbidden();
    $a->post("/enseignant/notes/examens/{$this->foreign->id}", ['session' => 'NORMALE', 'notes' => [1 => '10']])->assertForbidden();
    expect(Note::where('evaluation_id', $this->foreign->id)->count())->toBe(0);
});

it('enters grades with the same rules as the admin sheet', function () {
    $a   = $this->actingAs($this->prof);
    $etu = Etudiant::where('cne', 'CNE0000001')->firstOrFail();
    $uri = "/enseignant/notes/examens/{$this->own->id}";

    $a->get($uri)->assertOk()->assertSee('CNE0000001');

    // out of range: 422, nothing changes (seeded grade is 15)
    $a->post($uri, ['session' => 'NORMALE', 'notes' => [$etu->id => '25']])->assertStatus(422)->assertSee('Note entre 0 et 20');
    expect(Note::where('evaluation_id', $this->own->id)->where('etudiant_id', $etu->id)->value('valeur'))->toBe(15.0);

    // decimal comma accepted, audit trail written
    $a->post($uri, ['session' => 'NORMALE', 'notes' => [$etu->id => '14,5']])
        ->assertRedirect("$uri?session=NORMALE")->assertSessionHas('success');
    expect(Note::where('evaluation_id', $this->own->id)->where('etudiant_id', $etu->id)->value('valeur'))->toBe(14.5);
    expect(HistoriqueAction::where('user_id', $this->prof->id)->where('action', 'like', 'Saisie des notes%')->exists())->toBeTrue();

    // an empty field never erases a grade
    $a->post($uri, ['session' => 'NORMALE', 'notes' => [$etu->id => '']]);
    expect(Note::where('evaluation_id', $this->own->id)->where('etudiant_id', $etu->id)->value('valeur'))->toBe(14.5);

    // second session is stored separately
    $a->post($uri, ['session' => 'RATTRAPAGE', 'notes' => [$etu->id => '12']]);
    expect(Note::where('evaluation_id', $this->own->id)->where('session', 'RATTRAPAGE')->value('valeur'))->toBe(12.0);
});

it('shows only claims on the teacher\'s own modules', function () {
    $etu = Etudiant::where('cne', 'CNE0000001')->firstOrFail();
    ReclamationNote::create([
        'etudiant_id' => $etu->id, 'evaluation_id' => $this->foreign->id,
        'motif' => 'Réclamation sur un module d\'un autre enseignant', 'statut' => ReclamationNote::STATUT_EN_ATTENTE,
    ]);

    $this->actingAs($this->prof)->get('/enseignant/reclamations')
        ->assertOk()->assertSee('CNE0000001')->assertDontSee('un autre enseignant');
});

it('marks teacher notifications as read, only his own', function () {
    $mine  = Notification::create(['user_id' => $this->prof->id, 'message' => 'Pour le prof']);
    $other = Notification::create(['user_id' => $this->student->id, 'message' => 'Pour l\'étudiant']);
    $a = $this->actingAs($this->prof);

    $a->put("/enseignant/notifications/{$other->id}/read")->assertRedirect();
    expect($other->fresh()->lu)->toBeFalse();

    $a->put("/enseignant/notifications/{$mine->id}/read")->assertRedirect();
    expect($mine->fresh()->lu)->toBeTrue();

    $a->put('/enseignant/notifications/read-all')->assertRedirect();
    expect($this->prof->unreadNotificationsCount())->toBe(0);
});

it('forbids a prof account that has no teacher profile', function () {
    $u = User::createWithRole('prof.sans.profil', 'sp@test.com', 'secret123', 'prof');
    $u->update(['actif' => true]);   // new accounts start inactive
    $this->actingAs($u)->get('/enseignant/dashboard')->assertForbidden();
});
