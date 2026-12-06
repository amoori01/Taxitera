# TaxiTera

TaxiTera is an MVP project for helping Addis Ababa commuters find transport stations, routes, stops, and fares. The planned product has an Android app for commuters and a web dashboard for administrators, backed by a shared PHP API and MySQL database. Live vehicle tracking is outside the MVP scope.

## Project status

The repository contains the development environment, database migrations and seed data, a PHP API implementation, and starter clients. The mobile and admin clients are not yet connected to the product API. The API and feature agreement are still proposals based on the project PDFs; the team must review the open decisions before treating the v1 contract as frozen.

## Technology and layout

| Area | Technology | Repository path |
|---|---|---|
| Commuter app | Flutter and Dart (Android) | `mobile/` |
| Admin dashboard | HTML, CSS, vanilla JavaScript | `admin-web/` |
| API | PHP 8.2+, PDO, bearer JWT authentication | `backend/` |
| Database | MySQL 8.4, InnoDB, `utf8mb4` | `database/migrations/` |
| Project documentation | API, feature proposal, setup, design, and QA notes | `docs/` |

The API entry point is `backend/public/index.php`; the API routes are currently implemented in `backend/src/Api.php`. Database initialization runs the numbered SQL files in order.

## Start the backend locally

### Docker Compose

Requirements: Docker Engine or Docker Desktop with Docker Compose.

From the repository root, run:

```bash
docker compose up --build -d
docker compose ps
```

The API is available at `http://localhost:8080/api`, and the MySQL port is `3307`. Check API and database startup with:

```bash
curl http://localhost:8080/api/health
docker compose logs -f api database
```

On the first start, MySQL applies `database/migrations/001_init_schema.sql` and `002_seed_data.sql`. The database keeps its data in a Docker volume; editing migrations does not rerun them on an existing volume. To reset the local database, `docker compose down -v` removes that volume and its data.

### Native PHP and MySQL

You need PHP 8.2 with PDO MySQL enabled, MySQL 8 or MariaDB, and Composer for the PHP development dependencies.

1. Copy `backend/.env.example` to `backend/.env` and set the database connection values.
2. Create the `taxitera_db` database and run the two SQL migrations in order.
3. From `backend/`, install dependencies and start PHP's development server:

```bash
cd backend
composer install
php -S localhost:8080 -t public public/index.php
```

See [the setup guide](docs/setup-guide.md) for client setup and device-specific API URLs.

## Run the starter clients

### Android app

```bash
cd mobile
flutter pub get
flutter run
```

The Android emulator uses `http://10.0.2.2:8080/api` as its API base URL. To use a physical Android device, set the development computer's LAN address:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8080/api
```

### Admin web starter

Start the backend first, then serve the static dashboard:

```bash
cd admin-web
cp assets/js/config.example.js assets/js/config.js
php -S localhost:5500
```

Open `http://localhost:5500`. The current page checks API health; admin workflows have not been connected yet. The browser communicates with the API and should never connect directly to MySQL.

## API and feature scope

The API proposal covers authentication and profiles, public station and route data, ordered stops and map points, saved routes, help guides, and administrator operations. See the [API contract proposal](docs/api-contract.md) for request/response formats, authorization rules, and decisions awaiting team confirmation. [The OpenAPI file](docs/openapi.yaml) provides an endpoint overview.

The [feature agreement proposal](docs/feature-agreement-proposal.md) maps the PDFs into proposed MVP scope and lists decisions the team should settle. In particular, the PDFs leave some features optional and do not fully specify token revocation or every response shape.

## Team ownership

- **Person 1:** project coordination, API and database, authentication/authorization, integration.
- **Person 2:** admin web lead and shared dashboard structure.
- **Person 3:** admin management pages and related QA.
- **Person 4:** mobile lead, app structure, navigation, and integration.
- **Person 5:** mobile feature screens and reusable widgets.
- **Shared:** review and contribute to the project documentation.

Use a `feat/`, `fix/`, `docs/`, or `chore/` branch and submit changes through a pull request, as described in [CONTRIBUTING.md](CONTRIBUTING.md).

## Project documents

- [Setup guide](docs/setup-guide.md)
- [Feature agreement proposal](docs/feature-agreement-proposal.md)
- [API contract proposal](docs/api-contract.md)
- [OpenAPI overview](docs/openapi.yaml)
- [Design tokens](docs/design-tokens.md)
- [Test checklist](docs/test-checklist.md)
- [Database notes](database/notes.md)

## MVP boundary

The MVP uses stored station and route coordinates to display route paths. It does not require live vehicle GPS or arrival-time predictions. External Google Maps walking directions are optional.
