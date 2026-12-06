# TaxiTera Local Setup

## Prerequisites

- PHP 8.2+
- Composer
- MySQL 8+ or MariaDB
- Docker Engine/Desktop and Compose, or XAMPP
- Flutter stable for the Android app

## Option 1: Docker Compose

From the repository root:

```bash
docker compose up --build -d
docker compose ps
docker compose logs -f api database
```

The API is at `http://localhost:8080`. MySQL is exposed on `localhost:3307`.

Docker initializes migrations in this order:

1. `database/migrations/001_init_schema.sql`
2. `database/migrations/002_seed_data.sql`

Reset local data:

```bash
docker compose down -v
docker compose up --build -d
```

## Option 2: XAMPP or a Local PHP Server

1. Copy `backend/.env.example` to `backend/.env`.
2. Create `taxitera_db` in MySQL.
3. Import migrations in numbered order.
4. Configure `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in `backend/.env`.
5. Set a strong `JWT_SECRET`.
6. Place or configure the `backend/` application under Apache, or run:

```bash
cd backend
php -S localhost:8080 -t public
```

In both cases, protect `.env` and never commit it.

## Database Test

```bash
mysql -h 127.0.0.1 -P 3307 -u taxitera -ptaxitera_pass taxitera_db
```

```sql
SELECT COUNT(*) FROM stations;
SELECT COUNT(*) FROM routes;
SELECT COUNT(*) FROM route_stations;
SELECT COUNT(*) FROM route_points;
```

## Flutter

```bash
cd mobile
flutter pub get
flutter run
```

Configure the API base URL in the Flutter network service. The Android emulator normally reaches Docker host services through `10.0.2.2`, while a physical device uses the development machine's LAN IP.

## Admin Dashboard

Serve `admin-web/` with a static server or Apache and configure its API base URL through `admin-web/assets/js/config.js`. Do not connect the browser directly to MySQL.
