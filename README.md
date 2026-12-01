# Livewire Audio Track

A Laravel application for managing audio equipment inventory and deliveries. The Livewire staff interface includes management pages for users, item categories, items, kits, clients, client locations, and dispatches, alongside a dedicated driver portal for managing daily deliveries.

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

- Email: `admin@audiotrack.com`
- Password: `admin`

These are development-only credentials. Running the seeder resets this account's password to `admin`; do not use these credentials outside a local environment.

## Staff dashboard

The staff dashboard at `/dashboard` gives an at-a-glance view of total kits, kits in transit, kits pending cleaning, and today's dispatches. Dispatches are shown with their client location, kit, driver, status, and queue position.

![Staff dashboard showing kit summaries and today's dispatches](docs/screenshots/dashboard_portal.png)

## Driver portal

The driver portal at `/driver` has a focused layout for the day's assigned deliveries. Each delivery shows its client location, assigned kit, status, and scheduled time. Drivers can open the location in Google Maps and update the status to In Transit or Delivered; status changes are recorded in dispatch history, and the last-updated time is shown.

![Driver portal showing today's deliveries and status controls](docs/screenshots/driver_portal.png)

All users sign in through `/login`. After authentication, users with an active driver profile are sent to `/driver`; other users are sent to `/dashboard`. Drivers cannot access staff management or settings pages.

The demo driver created by the seeders can sign in with `joedriver@audiotrack.com` / `admin`. These are development-only credentials; do not use them outside a local environment.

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
