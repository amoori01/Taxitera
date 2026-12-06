# TaxiTera Development Environment

This guide starts the local development environment. The API implements the draft v1 endpoints in [the API contract](api-contract.md). The feature scope and the contract's open decisions still require team review before they are treated as final.

## Prerequisites

- Docker Engine/Desktop with Docker Compose, or PHP 8.2+ and MySQL 8+/MariaDB
- Flutter stable with Android SDK/emulator for the commuter app
- Composer for backend dependency work
- PHP for serving the static admin starter locally

## Start the API and database with Docker

From the repository root:

```bash
docker compose up --build -d
docker compose ps
```

- API health: `http://localhost:8080/api/health`
- MySQL: `127.0.0.1:3307`, database `taxitera_db`, user `taxitera`, password `taxitera_pass`

The database image applies `database/migrations/001_init_schema.sql` and `002_seed_data.sql` when it initializes an empty data volume. Editing those files does not change a database volume that already exists. The `docker compose down -v` command deletes local database data; use it only when you intend to reset that data.

## Run the PHP API without Docker

```bash
cp backend/.env.example backend/.env
cd backend
composer install
php -S localhost:8080 -t public public/index.php
```

The front controller loads `backend/.env` for local PHP use. Shell, Apache, and Docker environment variables take precedence. Create the database and import the numbered SQL files before implementing database-backed endpoints.

## Run the Android starter

```bash
cd mobile
flutter pub get
flutter run
```

The default API base URL is `http://10.0.2.2:8080/api` for the Android emulator. On a physical device, pass the development machine's LAN address:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8080/api
```

`mobile/lib/core/network/api_config.dart` exposes the value to client code. Android cleartext HTTP is enabled for debug builds only.

## Run the admin-web starter

```bash
cd admin-web
cp assets/js/config.example.js assets/js/config.js
php -S localhost:5500
```

The starter checks the public API health endpoint. Local CORS is configured for port `5500`. The browser must call the API; never connect it directly to MySQL.

## Next team-owned decisions

- Agree which PDF features are in the first delivery and which remain optional.
- Confirm field names, authentication, and request/response behavior in the shared API contract.
- Assign the agreed implementation tasks across the mobile, admin, and backend workstreams.
