# UniSync

**UniSync** is a university management platform for a faculty: it brings the administration, teachers and students together in a single web app. Admins manage people, programmes, timetables and exams; teachers follow their modules and enter grades; students consult their grades, results, timetable and file requests and claims.

> Built by the **Uni-Sync Team**. The interface is in French.

---

## Feature

### Administration (`/admin`)
- Users, students and teachers (accounts + roles, activate / deactivate)
- Departments, filières, formations and semesters
- Rooms, academic years, timetable sessions (**room and teacher conflict detection**)
- Exams, grade entry and **automatic semester results** (weighted averages, pass threshold 10/20)
- Administrative requests and grade claims (accept / reject, with student notification)
- Announcements, notifications (to a user, a role or everyone) and a read-only **audit log**

### Teacher space (`/enseignant`)
- Dashboard: modules, sessions of the week, exams waiting for grades, pending claims
- **My modules** (derived from the teacher's sessions) with the number of enrolled students
- Weekly timetable
- **Grade entry** per exam and session (normale / rattrapage): decimal comma, 0 to scale validation, an empty field never erases a grade, every save is audited
- Read-only list of grade claims on the teacher's own modules
- Announcements and notifications

### Student space (`/etudiant`)
- Dashboard, grades, semester results, timetable
- File grade claims and follow their status
- Administrative requests, announcements, notifications

### Security
- Role-based access (`admin`, `prof`, `etudiant`) with a `role:` middleware
- Deactivated accounts are logged out on their next request
- Login throttling (5 attempts per minute), session regeneration, hashed passwords
- A teacher can only open grade sheets of modules they teach (403 otherwise)

---

## Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Database | MariaDB 11 |
| Frontend | Blade, Vite, Tailwind CSS 4 |
| Tests | Pest 5 |
| Tooling | Docker Compose, GitHub Actions CI |

---

## Getting started

### Prerequisites
- [Docker](https://docs.docker.com/get-docker/) with Docker Compose
- Git

### Installation

```bash
git clone https://github.com/uni-sync-team/Uni-Sync.git Uni-Sync
cd Uni-Sync
cp .env.example .env

docker compose up -d --build
```

The app container generates the app key if needed and runs the migrations on startup. Then load the demo data:

```bash
docker compose exec app php artisan db:seed --force
```

| Service | URL / port |
|---|---|
| Application | http://localhost:8000 |
| Vite dev server | http://localhost:5173 |
| MariaDB (from your host) | `127.0.0.1:3307` |

### Demo accounts

| Role | Login | Lands on |
|---|---|---|
| Administrator | `admin` | `/admin` |
| Teacher | `prof` | `/enseignant` |
| Student | `etudiant` | `/etudiant` |

> The password is set by the seeder (`database/seeders/UserSeeder.php`). These are **demo accounts for development only**: never deploy them.

To reset a password:

```bash
docker compose exec app php artisan tinker --execute="
\$u = App\Models\User::where('login', 'prof')->first();
\$u->password = 'your-new-password';   // hashed automatically by the model cast
\$u->save();
"
```

---

## Tests

The test suite runs against the Docker database and rolls back after each test. Run it **inside the app container**, pointing at the `db` service:

```bash
docker compose exec -e DB_HOST=db -e DB_PORT=3306 app vendor/bin/pest
```

Run a single file:

```bash
docker compose exec -e DB_HOST=db -e DB_PORT=3306 app vendor/bin/pest tests/Feature/EnseignantTest.php
```

If the dev dependencies are missing, run `docker compose exec app composer install` first.

---

## Project structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          # admin screens (CRUD, results, audit...)
│   │   ├── Enseignant/     # teacher space
│   │   ├── Etudiant/       # student space
│   │   └── Auth/           # login / logout
│   └── Middleware/EnsureRole.php
├── Models/                 # Eloquent models (User, Etudiant, Enseignant, Module, Evaluation, Note...)
└── Services/               # Audit log, Notifier
database/
├── migrations/             # full academic schema
└── seeders/                # roles, catalogue, demo accounts, demo academic data
resources/views/
├── admin/  enseignant/  etudiant/   # one layout + one view per page
routes/web.php              # all routes, grouped by role
tests/Feature/              # Pest feature tests
```

### Data model (overview)

```
Département → Filière → Formation → Semestre → Module → Évaluation → Note ← Étudiant
                                                  ↑
Enseignant ──── Séance ───────────────────────────┘ (module, salle, date)
Étudiant → Inscription (formation, année) → modules
Étudiant → Réclamation (note) · Demande administrative · Résultat de semestre
User ↔ Role · Notification · Historique d'actions · Publication (annonces)
```

A teacher's modules are the ones they have at least one session in.

---

## Routes at a glance

| Area | Prefix | Middleware |
|---|---|---|
| Public home, login | `/`, `/login` | `guest` for login |
| Administration | `/admin/...` | `auth`, `active`, `role:admin` |
| Teacher | `/enseignant/...` | `auth`, `active`, `role:prof` |
| Student | `/etudiant/...` | `auth`, `active`, `role:etudiant` |

List them with `docker compose exec app php artisan route:list`.

---

## Useful commands

```bash
docker compose up -d                         # start everything
docker compose down                          # stop (data is kept)
docker compose exec app php artisan migrate --force
docker compose exec app php artisan migrate:fresh --seed --force   # wipes the dev database
docker compose exec app php artisan optimize:clear
docker compose logs -f app
```

> **Bind mount tip:** the project folder is mounted into the containers. If you delete or replace the project folder while Docker is running, run `docker compose down && docker compose up -d` so the mount points to the new folder.

---

## Roadmap

- [x] Administration dashboard
- [x] Student dashboard
- [x] Teacher dashboard
- [ ] Teacher-side decision on grade claims
- [ ] CSV / PDF export of grade sheets and timetables
- [ ] Student enrolment self-service

---

## Contributing

1. Create a branch: `git checkout -b feature/my-feature`
2. Make your changes and add tests
3. Run the test suite (see above)
4. Open a pull request against `main` (the CI runs the tests)

---

## Team

**Uni-Sync-Team**

