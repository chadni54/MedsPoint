# MedsPoint

Laravel 12 API (`backend/`) and Vue 3 website (`frontend/`).

## Setup (Windows with Herd)

```powershell
.\scripts\setup.ps1
```

On a fresh clone, the first run creates `backend\.env`. Fill in the MySQL settings, create the `medspoint` database, and run it again.

## Run

- API: served by Herd at http://medspoint-api.test
- Website: `cd frontend`, then `npm run dev`, and open http://localhost:5174

- Emails: `cd backend`, then `php artisan queue:work`. Reset links are written to `storage\logs\laravel.log`.
- First Administrator: `cd backend`, then `php artisan medspoint:create-admin`

## Test

```powershell
cd backend
php artisan test
```

See [docs/architecture.md](docs/architecture.md) for the folder structure and how to add a module.

See [docs/API.md](docs/API.md) for the API documentation.
