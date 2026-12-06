# TaxiTera

TaxiTera is an Addis Ababa public transit route and fare-finder MVP. It provides nearby stations, ordered route stops, ETB fares, route polylines, saved routes, help guides, and bilingual English/Amharic content through a Flutter Android app and a vanilla JavaScript admin dashboard.

## Project Structure

```text
backend/                  PHP 8.2 REST API
  public/index.php        API front controller
  src/                    controllers, services, repositories, middleware, and validators
admin-web/                HTML/CSS/vanilla JavaScript dashboard
mobile/                   Flutter Android application
database/migrations/      Sequential MySQL schema and seed migrations
docs/                     API, setup, design, and testing documentation
.github/                  CI and GitHub templates
```

## Technology

- Mobile: Flutter/Dart and OpenStreetMap through `flutter_map`
- Admin: HTML, CSS, and vanilla JavaScript
- Backend: PHP 8.2+, PDO, JWT authentication, and RBAC
- Database: MySQL 8+ or MariaDB with InnoDB and `utf8mb4`
- Local development: Docker Compose or XAMPP

## Quick Start with Docker

Requirements: Docker Desktop or Docker Engine, Docker Compose.

```bash
docker compose up --build -d
docker compose logs -f
```

Services:

- API: http://localhost:8080
- MySQL: `localhost:3307`
- Database name: `taxitera_db`
- Database user: `taxitera`
- Database password: `taxitera_pass`

The Docker database initializes the files in `database/migrations/` automatically. For a clean database rebuild:

```bash
docker compose down -v
docker compose up --build -d
```

## Local Setup without Docker

1. Copy `backend/.env.example` to `backend/.env`.
2. Create a MySQL database named `taxitera_db`.
3. Run `001_init_schema.sql`, then `002_seed_data.sql` in order.
4. Install PHP dependencies with Composer.
5. Run the API with XAMPP or PHP's local server.

See [docs/setup-guide.md](docs/setup-guide.md) for detailed instructions.

The mobile and admin clients are technical starters. The PHP API implements the proposed v1 contract in `docs/api-contract.md`; the feature scope and listed contract decisions still need team sign-off before client integration is treated as final.

## Team Ownership

- Person 1: `backend/` and `database/`
- Persons 2 and 3: `admin-web/`
- Persons 4 and 5: `mobile/`
- Shared: `docs/`

All implementation branches must use `feat/`, `fix/`, `docs/`, or `chore/` prefixes and merge through a pull request.

## Project References

- [Feature agreement proposal (draft for team review)](docs/feature-agreement-proposal.md)
- [API contract](docs/api-contract.md)
- [OpenAPI overview](docs/openapi.yaml)
- [Design tokens](docs/design-tokens.md)
- [Setup guide](docs/setup-guide.md)
- [Test checklist](docs/test-checklist.md)

## MVP Boundary

Live vehicle GPS is not required. Route coordinates are stored in MySQL and rendered as OpenStreetMap polylines. External Google Maps walking directions are optional.
