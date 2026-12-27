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
        // $crud = ['index', 'create', 'store', 'edit', 'update'];

        // Route::resource('utilisateurs', UserController::class)->only($crud)->parameters(['utilisateurs' => 'utilisateur']);
        // Route::resource('etudiants', StudentController::class)->only($crud)->parameters(['etudiants' => 'etudiant']);
        // Route::resource('enseignants', EnseignantController::class)->only($crud)->parameters(['enseignants' => 'enseignant']);
        // Route::resource('departements', DepartementController::class)->only($crud)->parameters(['departements' => 'departement']);
        // Route::resource('salles', SalleController::class)->only($crud)->parameters(['salles' => 'salle']);
        // Route::resource('annees', AnneeController::class)->only($crud)->parameters(['annees' => 'annee']);
        // Route::resource('filieres', FiliereController::class)->only($crud)->parameters(['filieres' => 'filiere']);
        // Route::resource('formations', FormationController::class)->only($crud)->parameters(['formations' => 'formation']);
        // Route::post('formations/{formation}/semestres', [FormationController::class, 'storeSemestre'])->name('formations.semestres.store');

        // Route::resource('seances', SeanceController::class)->only([...$crud, 'destroy'])->parameters(['seances' => 'seance']);
        // Route::resource('examens', ExamenController::class)->only([...$crud, 'destroy'])->parameters(['examens' => 'examen']);
        // Route::resource('annonces', AnnonceController::class)->only([...$crud, 'destroy'])->parameters(['annonces' => 'annonce']);


        // Paste these inside your existing route group (replaces the $crud block).

        // Utilisateurs
        Route::get('utilisateurs', [UserController::class, 'index'])->name('utilisateurs.index');
        Route::get('utilisateurs/create', [UserController::class, 'create'])->name('utilisateurs.create');
        Route::post('utilisateurs', [UserController::class, 'store'])->name('utilisateurs.store');
        Route::get('utilisateurs/{utilisateur}/edit', [UserController::class, 'edit'])->name('utilisateurs.edit');
        Route::put('utilisateurs/{utilisateur}', [UserController::class, 'update'])->name('utilisateurs.update');

        // Étudiants
        Route::get('etudiants', [StudentController::class, 'index'])->name('etudiants.index');
        Route::get('etudiants/create', [StudentController::class, 'create'])->name('etudiants.create');
        Route::post('etudiants', [StudentController::class, 'store'])->name('etudiants.store');
        Route::get('etudiants/{etudiant}/edit', [StudentController::class, 'edit'])->name('etudiants.edit');
        Route::put('etudiants/{etudiant}', [StudentController::class, 'update'])->name('etudiants.update');

        // Enseignants
        Route::get('enseignants', [EnseignantController::class, 'index'])->name('enseignants.index');
        Route::get('enseignants/create', [EnseignantController::class, 'create'])->name('enseignants.create');
        Route::post('enseignants', [EnseignantController::class, 'store'])->name('enseignants.store');
        Route::get('enseignants/{enseignant}/edit', [EnseignantController::class, 'edit'])->name('enseignants.edit');
        Route::put('enseignants/{enseignant}', [EnseignantController::class, 'update'])->name('enseignants.update');

        // Départements
        Route::get('departements', [DepartementController::class, 'index'])->name('departements.index');
        Route::get('departements/create', [DepartementController::class, 'create'])->name('departements.create');
        Route::post('departements', [DepartementController::class, 'store'])->name('departements.store');
        Route::get('departements/{departement}/edit', [DepartementController::class, 'edit'])->name('departements.edit');
        Route::put('departements/{departement}', [DepartementController::class, 'update'])->name('departements.update');

        // Salles
        Route::get('salles', [SalleController::class, 'index'])->name('salles.index');
        Route::get('salles/create', [SalleController::class, 'create'])->name('salles.create');
        Route::post('salles', [SalleController::class, 'store'])->name('salles.store');
        Route::get('salles/{salle}/edit', [SalleController::class, 'edit'])->name('salles.edit');
        Route::put('salles/{salle}', [SalleController::class, 'update'])->name('salles.update');

        // Années
        Route::get('annees', [AnneeController::class, 'index'])->name('annees.index');
        Route::get('annees/create', [AnneeController::class, 'create'])->name('annees.create');
        Route::post('annees', [AnneeController::class, 'store'])->name('annees.store');
        Route::get('annees/{annee}/edit', [AnneeController::class, 'edit'])->name('annees.edit');
        Route::put('annees/{annee}', [AnneeController::class, 'update'])->name('annees.update');

        // Filières
        Route::get('filieres', [FiliereController::class, 'index'])->name('filieres.index');
        Route::get('filieres/create', [FiliereController::class, 'create'])->name('filieres.create');
        Route::post('filieres', [FiliereController::class, 'store'])->name('filieres.store');
        Route::get('filieres/{filiere}/edit', [FiliereController::class, 'edit'])->name('filieres.edit');
        Route::put('filieres/{filiere}', [FiliereController::class, 'update'])->name('filieres.update');

        // Formations
        Route::get('formations', [FormationController::class, 'index'])->name('formations.index');
        Route::get('formations/create', [FormationController::class, 'create'])->name('formations.create');
        Route::post('formations', [FormationController::class, 'store'])->name('formations.store');
        Route::get('formations/{formation}/edit', [FormationController::class, 'edit'])->name('formations.edit');
        Route::put('formations/{formation}', [FormationController::class, 'update'])->name('formations.update');
        Route::post('formations/{formation}/semestres', [FormationController::class, 'storeSemestre'])->name('formations.semestres.store');

        // Séances
        Route::get('seances', [SeanceController::class, 'index'])->name('seances.index');
        Route::get('seances/create', [SeanceController::class, 'create'])->name('seances.create');
        Route::post('seances', [SeanceController::class, 'store'])->name('seances.store');
        Route::get('seances/{seance}/edit', [SeanceController::class, 'edit'])->name('seances.edit');
        Route::put('seances/{seance}', [SeanceController::class, 'update'])->name('seances.update');
        Route::delete('seances/{seance}', [SeanceController::class, 'destroy'])->name('seances.destroy');

        // Examens
        Route::get('examens', [ExamenController::class, 'index'])->name('examens.index');
        Route::get('examens/create', [ExamenController::class, 'create'])->name('examens.create');
        Route::post('examens', [ExamenController::class, 'store'])->name('examens.store');
        Route::get('examens/{examen}/edit', [ExamenController::class, 'edit'])->name('examens.edit');
        Route::put('examens/{examen}', [ExamenController::class, 'update'])->name('examens.update');
        Route::delete('examens/{examen}', [ExamenController::class, 'destroy'])->name('examens.destroy');

        // Annonces
        Route::get('annonces', [AnnonceController::class, 'index'])->name('annonces.index');
        Route::get('annonces/create', [AnnonceController::class, 'create'])->name('annonces.create');
        Route::post('annonces', [AnnonceController::class, 'store'])->name('annonces.store');
        Route::get('annonces/{annonce}/edit', [AnnonceController::class, 'edit'])->name('annonces.edit');
        Route::put('annonces/{annonce}', [AnnonceController::class, 'update'])->name('annonces.update');
        Route::delete('annonces/{annonce}', [AnnonceController::class, 'destroy'])->name('annonces.destroy');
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

        // // Notifications (send / list / delete) and the read-only audit log
        // Route::resource('notifications', NotificationController::class)
        //     ->only(['index', 'create', 'store', 'destroy'])->parameters(['notifications' => 'notification']);
        Route::get('historique', [HistoriqueController::class, 'index'])->name('historique.index');
        Route::get('notifications', [ NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/create', [ NotificationController::class, 'create'])->name('notifications.create');
        Route::post('notifications/store', [ NotificationController::class, 'store'])->name('notifications.store');
        Route::delete('notifications/{notification}', [ NotificationController::class, 'destroy'])->name('notifications.destroy');
        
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
