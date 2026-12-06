# TaxiTera Test Checklist

## Database

- [ ] `001_init_schema.sql` creates all core tables in an empty MySQL 8 database.
- [ ] `002_seed_data.sql` creates repeatable demo data without overwriting user changes.
- [ ] Phone values match `+2519XXXXXXXX`.
- [ ] Fare values reject negative values.
- [ ] Station and route-point coordinates are valid.
- [ ] Route stop and point orders are unique within a route.
- [ ] Saved routes are unique by user and route.
- [ ] Referenced stations/routes are not hard-deleted.

## Authentication and Authorization

- [ ] Registration normalizes and validates Ethiopian phones.
- [ ] Passwords use PHP password hashing.
- [ ] Login returns a JWT for the correct role.
- [ ] Commuters cannot access `/api/admin/*` endpoints.
- [ ] Deactivated users cannot authenticate.
- [ ] Logout and expired-token behavior are handled.

## Admin Web

- [ ] Admin can log in and view dashboard counts.
- [ ] Stations can be listed, created, edited, and deactivated.
- [ ] Transport types can be listed and edited.
- [ ] Routes show fare, vehicle type, start, and end stations.
- [ ] Route stops and polyline points preserve sequential ordering.
- [ ] Help guides and optional notifications can be managed.
- [ ] Forms handle loading, validation, API error, and success states.

## Mobile App

- [ ] Registration and login work on Android.
- [ ] Home map displays active station markers.
- [ ] Destination search returns relevant stations/routes.
- [ ] Nearby station list is readable and usable.
- [ ] Route detail shows vehicle type, fare, and ordered stops.
- [ ] Route polyline renders when points exist.
- [ ] Save and unsave operations update Saved once per route.
- [ ] Profile updates name, phone, language, and notification preference.
- [ ] Help guides render English and Amharic content.
- [ ] Bottom navigation preserves the Home, Explore, Saved, and Profile flow.

## Integration

- [ ] Admin and mobile receive the same station, route, and fare values.
- [ ] API payloads match `docs/api-contract.md`.
- [ ] Network failures do not crash either client.
- [ ] CI secret, PHP, PHPUnit, Flutter analyze, and Flutter test checks pass.
