# Livewire Audio Track

A Laravel application for managing audio equipment inventory and deliveries. The admin interface is built with Livewire and includes management pages for users, item categories, items, kits, clients, client locations, and dispatches.

## Requirements

- PHP 8.3 or later with the extensions required by Laravel
- Composer
- Node.js and npm

The default local database configuration uses SQLite.

## Local setup

Run these commands from the project directory:

```bash
composer install
if [ ! -f .env ]; then cp .env.example .env; fi
touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed
npm install
```

The setup keeps an existing `.env` file. For the default SQLite setup, check that `DB_CONNECTION=sqlite` is set.

Start the application and its development processes:

```bash
composer run dev
```

Open the local URL printed by the development server (usually `http://localhost:8000`). To build frontend assets without the development server, run:

```bash
npm run build
```

## Sign in locally

Public registration is not enabled. The main seeder creates a verified local account so you can sign in after `php artisan migrate --seed`:

- Email: `ravnsborg@gmail.com`
- Password: `admin`

These are development-only credentials. Running the seeder resets this account's password to `admin`; do not use these credentials outside a local environment.

## Driver deliveries

Drivers sign in at `/driver/login` with their existing user account. An active driver profile must be assigned to that account in the Users page. Driver accounts are redirected to the separate driver portal and cannot access staff dashboard, management, or settings pages. The portal lists only that driver's deliveries scheduled for today and lets the driver move a dispatch from Staged to In Transit to Delivered. Staff continue to mark deliveries Completed. Location links open Google Maps in a new tab.

The demo driver created by the seeders can sign in with `dylan.brody@example.test` / `admin`. These are development-only credentials; do not use them outside a local environment.

## Demo data

The main seeder creates sample categories, kits, items, clients, client locations, a driver, and a dispatch:

```bash
php artisan db:seed
```

To rebuild the database and seed it again (this deletes existing data):

```bash
php artisan migrate:fresh --seed
```

## Tests

Run the Pest test suite with:

```bash
php artisan test
```

## Main routes

Staff management pages require an authenticated, verified non-driver account.

| Page | Path |
| --- | --- |
| Dashboard | `/dashboard` |
| Driver login | `/driver/login` |
| Driver deliveries | `/driver` |
| Users | `/users` |
| Item categories | `/categories` |
| Items | `/items` |
| Kits | `/kits` |
| Clients | `/clients` |
| Client locations | `/client-locations` |
| Dispatches | `/dispatches` |
