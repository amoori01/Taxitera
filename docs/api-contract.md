# TaxiTera API Contract v1

Frozen for Android and Admin Web development. Any incompatible field or route change requires an API review and migration.

## Base and conventions

- Base URL: `/api`
- JSON requests and responses use `Content-Type: application/json`
- Successful responses use `2xx`; errors use:

```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Human-readable error",
    "fields": { "phone": "Phone is required" }
  }
}
```

- Success shape:

```json
{
  "success": true,
  "data": {},
  "meta": {}
}
```

- Pagination query parameters: `page`, `limit` (default 20, maximum 100).
- Coordinates are decimal latitude/longitude values.
- Fares are JSON numbers in ETB, for example `17.50`.
- Phones must match `+2519XXXXXXXX`.
- IDs are positive integers.
- Admin mutations deactivate records instead of deleting active references.

## Authentication

`POST /api/auth/register`, `POST /api/auth/login`, and public reads do not require authentication.

All protected requests require:

```http
Authorization: Bearer <jwt>
Content-Type: application/json
```

JWT claims: `sub` (user ID), `role` (`commuter` or `admin`), `iat`, `exp`.

### POST /api/auth/register

Request:

```json
{
  "full_name": "Demo Commuter",
  "phone": "+251911000002",
  "password": "Taxi123!",
  "language_pref": "en"
}
```

Response `201`:

```json
{
  "success": true,
  "data": {
    "token": "<jwt>",
    "user": {
      "user_id": 2,
      "full_name": "Demo Commuter",
      "phone": "+251911000002",
      "role": "commuter",
      "profile_image": null,
      "language_pref": "en",
      "notifications_enabled": true,
      "is_active": true
    }
  }
}
```

### POST /api/auth/login

```json
{
  "phone": "+251911000001",
  "password": "Admin123!"
}
```

Response `200`: same `token` and `user` shape as register.

### POST /api/auth/logout

Protected for all roles. Invalidate the client token and return `204` with no body.

## Profile

### GET /api/profile

Protected commuter/admin. Response contains the current user without `password_hash`.

### PUT /api/profile

```json
{
  "full_name": "Updated Name",
  "phone": "+251911000002",
  "profile_image": "https://example.com/profile.jpg",
  "language_pref": "am",
  "notifications_enabled": false
}
```

## Stations

### GET /api/stations

Public. Query: `search`, `latitude`, `longitude`, `radius_km`, `page`, `limit`.

```json
{
  "success": true,
  "data": [
    {
      "station_id": 1,
      "station_name": "Piazza",
      "station_name_am": "ፒያሳ",
      "description": "City center transport hub",
      "description_am": "የከተማ መሃል ትራንስፖርት ማዕከል",
      "latitude": 9.0388000,
      "longitude": 38.7523000,
      "station_type": "hub",
      "is_active": true
    }
  ],
  "meta": { "page": 1, "limit": 20, "total": 12 }
}
```

### GET /api/stations/{id}

Public. Returns one station object or `404 NOT_FOUND`.

### GET /api/transport-types

Public. Returns active transport types:

```json
{
  "type_id": 1,
  "type_name": "Minibus Taxi",
  "type_name_am": "ሚኒባስ ታክሲ",
  "description": "Shared city minibus taxi",
  "is_active": true
}
```

### Admin stations

- `POST /api/admin/stations`: admin only
- `PUT /api/admin/stations/{id}`: admin only
- `PATCH /api/admin/stations/{id}`: admin only

Create/update payload:

```json
{
  "station_name": "Piazza",
  "station_name_am": "ፒያሳ",
  "description": "City center transport hub",
  "description_am": "የከተማ መሃል ትራንስፖርት ማዕከል",
  "latitude": 9.0388000,
  "longitude": 38.7523000,
  "station_type": "hub",
  "is_active": true
}
```

### Transport types admin endpoints

- `GET /api/admin/transport-types`
- `POST /api/admin/transport-types`
- `PUT /api/admin/transport-types/{id}`
- `PATCH /api/admin/transport-types/{id}`

```json
{
  "type_name": "Minibus Taxi",
  "type_name_am": "ሚኒባስ ታክሲ",
  "description": "Shared city minibus taxi",
  "description_am": "የከተማ ሚኒባስ ታክሲ",
  "is_active": true
}
```

## Routes

### GET /api/routes

Public. Query: `search`, `start_station_id`, `end_station_id`, `type_id`, `page`, `limit`.

```json
{
  "route_id": 1,
  "route_name": "Piazza - Bole",
  "route_name_am": "ፒያሳ - ቦሌ",
  "type": { "type_id": 1, "type_name": "Minibus Taxi", "type_name_am": "ሚኒባስ ታክሲ" },
  "start_station": { "station_id": 1, "station_name": "Piazza", "station_name_am": "ፒያሳ" },
  "end_station": { "station_id": 5, "station_name": "Bole", "station_name_am": "ቦሌ" },
  "fare": 17.50,
  "description": "City route via Arat Kilo and Mexico",
  "description_am": "በአራት ኪሎና ሜክሲኮ የሚያልፍ የከተማ መስመር",
  "is_active": true
}
```

### GET /api/routes/{id}

Public. Returns route object; include `stops` and `points` when available.

### GET /api/routes/{id}/stops

Public. Ordered array:

```json
[
  { "stop_order": 1, "station_id": 1, "station_name": "Piazza", "station_name_am": "ፒያሳ" },
  { "stop_order": 2, "station_id": 2, "station_name": "Arat Kilo", "station_name_am": "4ኛ ኪሎ" }
]
```

### GET /api/routes/{id}/points

Public. Ordered array:

```json
[
  { "point_order": 1, "latitude": 9.0388000, "longitude": 38.7523000 }
]
```

### Admin route management

- `POST /api/admin/routes`
- `PUT /api/admin/routes/{id}`
- `PATCH /api/admin/routes/{id}`

```json
{
  "type_id": 1,
  "start_station_id": 1,
  "end_station_id": 5,
  "route_name": "Piazza - Bole",
  "route_name_am": "ፒያሳ - ቦሌ",
  "fare": 17.50,
  "description": "City route via Arat Kilo and Mexico",
  "description_am": "በአራት ኪሎና ሜክሲኮ የሚያልፍ የከተማ መስመር",
  "is_active": true
}
```

Route stop mutations must use transactions:

- `PUT /api/admin/routes/{id}/stops` replaces all stops.

```json
{
  "stops": [
    { "station_id": 1, "stop_order": 1 },
    { "station_id": 2, "stop_order": 2 }
  ]
}
```

Route point mutations:

- `PUT /api/admin/routes/{id}/points` replaces all points.

```json
{
  "points": [
    { "latitude": 9.0388000, "longitude": 38.7523000, "point_order": 1 }
  ]
}
```

## Saved routes

All saved-route endpoints require commuter authentication. Admin users receive `403 FORBIDDEN`.

- `GET /api/saved-routes` returns only the authenticated user's saved routes.
- `POST /api/saved-routes` saves a route.
- `DELETE /api/saved-routes/{routeId}` removes a route from the user's saved list.

POST payload:

```json
{
  "route_id": 1
}
```

Duplicate save returns `409 CONFLICT`.

## Help guides

### GET /api/help-guides

Public, active guides ordered by `display_order`.

### Admin help guide management

- `GET /api/admin/help-guides`
- `POST /api/admin/help-guides`
- `PUT /api/admin/help-guides/{id}`
- `PATCH /api/admin/help-guides/{id}`

```json
{
  "title": "Find a route",
  "title_am": "መስመር ፈልግ",
  "content": "Search for a destination and open route details.",
  "content_am": "መድረሻ ፈልግ እና የመስመር ዝርዝርን ክፈት።",
  "display_order": 1,
  "is_active": true
}
```

## Notifications (optional in MVP UI)

- `GET /api/notifications`: protected; returns global broadcasts and the authenticated user's notifications.
- `GET /api/admin/notifications`: admin only.
- `POST /api/admin/notifications`: admin only.
- `PATCH /api/admin/notifications/{id}`: admin only.

```json
{
  "user_id": null,
  "title": "Welcome to TaxiTera",
  "title_am": "እንኳን ወደ ታክሲተራ በደህና መጡ",
  "message": "Route and fare information is available.",
  "message_am": "የመስመር እና የዋጋ መረጃ ይገኛል።"
}
```

`user_id: null` creates a global notification. Targeted notifications require an existing user ID.

## Admin users

- `GET /api/admin/users`: admin only, paginated.
- `GET /api/admin/users/{id}`: admin only.
- `PATCH /api/admin/users/{id}`: admin only.

```json
{
  "is_active": false,
  "role": "commuter"
}
```

Role changes are audit-sensitive and should be restricted to the final admin workflow.

## Role permissions

| Role | Public data | Own profile/saves | Admin routes |
|---|---|---|---|
| Anonymous | Stations, types, routes, stops, points, help guides | No | 403 |
| Commuter | All public data | GET/PUT own profile; own saved routes | 403 |
| Admin | All public data | Own profile | Full `/api/admin/*` access |

## Status codes

| Code | Meaning |
|---|---|
| `400` | Malformed or invalid payload |
| `401` | Missing, expired, or invalid JWT |
| `403` | Authenticated but not permitted |
| `404` | Resource not found |
| `409` | Duplicate saved route or other uniqueness conflict |
| `422` | Validation failed |
| `500` | Internal server error |
