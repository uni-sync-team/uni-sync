<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AnneeController;
use App\Http\Controllers\Admin\AnnonceController;
use App\Http\Controllers\Admin\DemandeController;
use App\Http\Controllers\Admin\DepartementController;
use App\Http\Controllers\Admin\EnseignantController;
use App\Http\Controllers\Admin\ExamenController;
use App\Http\Controllers\Admin\FiliereController;
use App\Http\Controllers\Admin\FormationController;
use App\Http\Controllers\Admin\HistoriqueController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ReclamationController;
use App\Http\Controllers\Admin\ResultatController;
use App\Http\Controllers\Admin\SalleController;
use App\Http\Controllers\Admin\SeanceController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Enseignant\EnseignantController as ProfController;
use App\Http\Controllers\Etudiant\EtudiantController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
// Only for visitors who are not logged in (a logged-in user is sent away from /login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    // max 5 attempts per minute, against password guessing
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

// Only for logged-in users
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Admin routes
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        // CRUD screens: /admin/<section>, /nouveau, /{id}/modifier (verbs set in AppServiceProvider)
        $crud = ['index', 'create', 'store', 'edit', 'update'];

        Route::resource('utilisateurs', UserController::class)->only($crud)->parameters(['utilisateurs' => 'utilisateur']);
        Route::resource('etudiants', StudentController::class)->only($crud)->parameters(['etudiants' => 'etudiant']);
        Route::resource('enseignants', EnseignantController::class)->only($crud)->parameters(['enseignants' => 'enseignant']);
        Route::resource('departements', DepartementController::class)->only($crud)->parameters(['departements' => 'departement']);
        Route::resource('salles', SalleController::class)->only($crud)->parameters(['salles' => 'salle']);
        Route::resource('annees', AnneeController::class)->only($crud)->parameters(['annees' => 'annee']);
        Route::resource('filieres', FiliereController::class)->only($crud)->parameters(['filieres' => 'filiere']);
        Route::resource('formations', FormationController::class)->only($crud)->parameters(['formations' => 'formation']);
        Route::post('formations/{formation}/semestres', [FormationController::class, 'storeSemestre'])->name('formations.semestres.store');

        Route::resource('seances', SeanceController::class)->only([...$crud, 'destroy'])->parameters(['seances' => 'seance']);
        Route::resource('examens', ExamenController::class)->only([...$crud, 'destroy'])->parameters(['examens' => 'examen']);
        Route::resource('annonces', AnnonceController::class)->only([...$crud, 'destroy'])->parameters(['annonces' => 'annonce']);

        // Résultats: semester results + grade entry per examen
        Route::get('resultats', [ResultatController::class, 'index'])->name('resultats.index');
        Route::post('resultats/calculer', [ResultatController::class, 'calculer'])->name('resultats.calculer');
        Route::get('resultats/examens/{examen}', [ResultatController::class, 'notes'])->name('resultats.notes');
        Route::post('resultats/examens/{examen}', [ResultatController::class, 'saveNotes'])->name('resultats.notes.save');

        // Demandes administratives / réclamations: list + decision
        Route::get('demandes', [DemandeController::class, 'index'])->name('demandes.index');
        Route::post('demandes/{demande}/traiter', [DemandeController::class, 'traiter'])->name('demandes.traiter');
        Route::post('demandes/{demande}/refuser', [DemandeController::class, 'refuser'])->name('demandes.refuser');
        Route::get('reclamations', [ReclamationController::class, 'index'])->name('reclamations.index');
        Route::post('reclamations/{reclamation}/accepter', [ReclamationController::class, 'accepter'])->name('reclamations.accepter');
        Route::post('reclamations/{reclamation}/rejeter', [ReclamationController::class, 'rejeter'])->name('reclamations.rejeter');

        // Notifications (send / list / delete) and the read-only audit log
        Route::resource('notifications', NotificationController::class)
            ->only(['index', 'create', 'store', 'destroy'])->parameters(['notifications' => 'notification']);
        Route::get('historique', [HistoriqueController::class, 'index'])->name('historique.index');
    });

    // Enseignant routes (role name in the database is 'prof')
    Route::middleware('role:prof')->prefix('enseignant')->name('enseignant.')->group(function () {
        Route::get('/', [ProfController::class, 'dashboard'])->name('dashboard');
        Route::get('/modules', [ProfController::class, 'modules'])->name('modules');
        Route::get('/seances', [ProfController::class, 'seances'])->name('seances');
        Route::get('/notes', [ProfController::class, 'notes'])->name('notes');
        Route::get('/notes/examens/{examen}', [ProfController::class, 'feuille'])->name('notes.feuille');
        Route::post('/notes/examens/{examen}', [ProfController::class, 'saveFeuille'])->name('notes.feuille.save');
        Route::get('/reclamations', [ProfController::class, 'reclamations'])->name('reclamations');
        Route::get('/annonces', [ProfController::class, 'annonces'])->name('annonces');
        Route::get('/notifications', [ProfController::class, 'notifications'])->name('notifications');
        Route::put('/notifications/read-all', [ProfController::class, 'markAllNotificationsRead'])->name('notifications.markAllRead');
        Route::put('/notifications/{notification}/read', [ProfController::class, 'markNotificationRead'])->name('notifications.markRead');
    });

    // Etudiant routes
    Route::middleware('role:etudiant')->prefix('etudiant')->name('etudiant.')->group(function () {
        Route::get('/', [EtudiantController::class, 'dashboard'])->name('dashboard');
        Route::get('/notes', [EtudiantController::class, 'notes'])->name('notes');
        Route::get('/resultats', [EtudiantController::class, 'resultats'])->name('resultats');
        Route::get('/reclamations', [EtudiantController::class, 'reclamations'])->name('reclamations');
        Route::get('/reclamations/nouvelle', [EtudiantController::class, 'nouvelleReclamation'])->name('reclamations.create');
        Route::post('/reclamations', [EtudiantController::class, 'deposerReclamation'])->name('reclamations.store');
        Route::get('/seances', [EtudiantController::class, 'seances'])->name('seances');
        Route::get('/demandes', [EtudiantController::class, 'demandes'])->name('demandes');
        Route::get('/annonces', [EtudiantController::class, 'annonces'])->name('annonces');
        Route::get('/notifications', [EtudiantController::class, 'notifications'])->name('notifications');
        Route::put('/notifications/{notification}/read', [EtudiantController::class, 'markNotificationRead'])->name('notifications.markRead');
        Route::put('/notifications/read-all', [EtudiantController::class, 'markAllNotificationsRead'])->name('notifications.markAllRead');
    });
});
