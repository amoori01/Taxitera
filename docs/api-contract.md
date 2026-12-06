# TaxiTera API v1 contract — proposal for team confirmation

This document turns the endpoint list in the TaxiTera PDFs into implementable request and response shapes. The product scope remains subject to the team's review of [the feature agreement proposal](feature-agreement-proposal.md). Once approved, this file is the client-facing source of truth for v1. The API is rooted at `/api`.

## Conventions

- JSON request and response bodies use UTF-8 and `Content-Type: application/json`.
- Successful resource responses use `{ "data": ... }`; list responses use `{ "data": [...], "meta": { "count": 1 } }`.
- Errors use `{ "error": { "code": "validation_error", "message": "...", "details": { "field": "reason" } } }`.
- IDs are positive integers. Fares are decimal ETB values, serialized as strings with two decimal places.
- Public reads return active records only. Admin writes require an admin bearer token.
- Authenticated routes require `Authorization: Bearer <JWT>`. Proposed token lifetime is 8 hours. Logout invalidates the client session; v1 tokens otherwise expire naturally.
- Phone numbers use `+2519XXXXXXXX`. Passwords are sent over HTTPS in deployed environments and are stored only as password hashes.
- Pagination for list endpoints is `?page=1&per_page=20` (maximum 100). Responses include `meta.page`, `meta.per_page`, and `meta.total`.

## Authentication and profile

### `POST /auth/register`

Request: `{ "full_name": "Sara Alemu", "phone": "+251911234567", "password": "..." }`.
Returns `201` with a commuter user and bearer token. Registration never accepts a role.

### `POST /auth/login`

Request: `{ "phone": "+251911234567", "password": "..." }`.
Returns `200` with `{ "data": { "token": "...", "token_type": "Bearer", "expires_in": 28800, "user": { "user_id": 1, "full_name": "...", "phone": "...", "role": "commuter", "profile_image": null, "language_pref": "en", "notifications_enabled": true } } }`.
Invalid credentials return `401 invalid_credentials` without revealing which field failed.

### `POST /auth/logout`

Authenticated. Returns `204`. The client must discard its token. (Server-side revocation is not specified in the PDFs; decide whether it is needed before production.)

### `GET /profile`, `PUT /profile`

Authenticated. `GET` returns the current user's public profile. `PUT` accepts any supplied subset of `full_name`, `phone`, `profile_image`, `language_pref` (`en` or `am`), and `notifications_enabled`; returns the updated profile. `role`, `password_hash`, and account status are never client-editable.

## Public catalogue

### `GET /stations`, `GET /stations/{id}`

List supports `page`, `per_page`, and optional `q` name search. A station is `{ "station_id": 1, "station_name": "Piazza", "station_name_am": "...", "description": "...", "description_am": "...", "latitude": 9.0388, "longitude": 38.7523, "station_type": "hub" }`. Detail for inactive/nonexistent station returns `404`.

### `GET /transport-types`

Returns active types: `type_id`, `type_name`, `type_name_am`, `description`, and `description_am`.

### `GET /routes`, `GET /routes/{id}`

List accepts `page`, `per_page`, optional `q`, and optional `from_station_id`, `to_station_id`, `type_id`. A route includes `route_id`, `route_name`, `route_name_am`, `fare`, `description`, `description_am`, `transport_type`, `start_station`, and `end_station`. Detail may include embedded ordered `stops` and `points`.

### `GET /routes/{id}/stops`, `GET /routes/{id}/points`

Returns ordered arrays. Stops contain `stop_order` and the station object; points contain `point_order`, `latitude`, and `longitude`. Missing route returns `404`; a route without points returns an empty array.

### `GET /help-guides`

Returns active guides ordered by `display_order`, with English and Amharic title/content fields.

## Saved routes and notifications

### `GET /saved-routes`, `POST /saved-routes`, `DELETE /saved-routes/{routeId}`

Authenticated commuter. `POST` accepts `{ "route_id": 1 }`; duplicate saves return `409 already_saved`. `GET` returns saved route data and `saved_at`. `DELETE` is idempotent and returns `204`. A user can only see or remove their own saves.

### `GET /notifications`

Authenticated. Returns global notifications (`user_id` null) and notifications targeted to the current user, newest first. Notifications/announcements are optional in the MVP and can be omitted if the team removes them from the agreed scope.

## Admin operations

Every `/admin/*` operation requires an admin token; commuter tokens receive `403 forbidden`.

- `GET /admin/dashboard`: counts for active stations, active routes, and active users.
- `GET /admin/stations`; `POST /admin/stations`; `GET /admin/stations/{id}`; `PUT /admin/stations/{id}`; `PATCH /admin/stations/{id}`. PATCH accepts `{ "is_active": false }`; station writes validate coordinate ranges.
- `GET /admin/transport-types`; `POST /admin/transport-types`; `PUT /admin/transport-types/{id}`; `PATCH /admin/transport-types/{id}`.
- `GET /admin/routes`; `POST /admin/routes`; `GET /admin/routes/{id}`; `PUT /admin/routes/{id}`; `PATCH /admin/routes/{id}`. Route create/update accepts route fields plus optional full replacement arrays `stops: [{ "station_id": 1, "stop_order": 1 }]` and `points: [{ "latitude": 9.03, "longitude": 38.76, "point_order": 1 }]`. Changes to the route and included stops/points are one transaction. Omitted arrays are unchanged on PUT; supplied arrays replace that collection atomically.
- `GET /admin/help-guides`; `POST /admin/help-guides`; `PUT /admin/help-guides/{id}`; `PATCH /admin/help-guides/{id}`.
- `POST /admin/notifications` creates a global announcement with `{ "title": "...", "title_am": "...", "message": "...", "message_am": "..." }`.
- `GET /admin/users`; `PATCH /admin/users/{id}` supports deactivation only. User deactivation is optional in the MVP.

Stations, routes, and transport types are deactivated instead of deleted. Invalid data returns `422 validation_error`; duplicate unique values return `409 conflict`; missing records return `404 not_found`.

## Error status codes

`400` malformed JSON; `401` missing/invalid/expired token or invalid login; `403` insufficient role; `404` missing route/resource; `409` uniqueness or duplicate save conflict; `422` field validation; `500` unexpected server error. Error responses must not include SQL, stack traces, secrets, or password hashes.

## Decisions for team sign-off

1. Confirm the feature scope and optional features in the feature agreement draft.
2. Confirm 8-hour stateless JWT behavior (logout is client-side only) or require token revocation.
3. Confirm whether notifications and admin user deactivation ship in MVP.
4. Confirm route-list filter and pagination needs before client integration.
5. Confirm whether route `PUT` replaces the supplied stops/points arrays; the proposal above makes each supplied array a full replacement.
