# TaxiTera Feature Agreement — Proposal for Review

> **Status: Draft only.** This proposal is based on `TaxiTera_Team_and_Technical_Plan.pdf` and `TaxiTera MVP Plan.pdf`. It is not the team's approved feature agreement. Confirm or change the open decisions at the end before implementation scope is frozen.

## 1. Product goal

Help Addis Ababa commuters find transport stations, routes, ordered stops, and fares in ETB through an Android app. Administrators maintain the shared station and route information through a web dashboard. The MVP uses stored station and route coordinates; it does not track vehicles live.

## 2. Proposed MVP scope

### Commuter Android app

- Register and log in with full name, Ethiopian phone number (`+2519XXXXXXXX`), and password; provide logout.
- Home map with active station markers and a destination search entry.
- Search destinations and show relevant station/route choices; support recent destinations if the team confirms that behavior.
- Show nearby stations and available public transport options.
- Show route details: transport type, start and end stations, ordered stops, ETB fare, and route information.
- Draw a route polyline when ordered route coordinates are available.
- Save and unsave routes; list saved routes in the Saved section.
- Provide Profile and Settings for name, phone, language, and notification preference. The consolidated MVP plan also includes a profile photo; confirm whether that remains in the first release.
- Provide English and Amharic Help & Guide content.
- Use four main destinations: Home, Explore, Saved, and Profile.
- Handle loading, empty, validation, success, API-error, and offline states without crashing. The consolidated plan calls for a local offline-cache fallback; confirm which data must be available offline.

### Admin web dashboard

- Admin login and role-protected management access.
- Overview counts for stations, routes, and registered users.
- Create, view, edit, and deactivate stations, including names, descriptions, station type, and coordinates.
- Create and edit transport types.
- Create, view, edit, and deactivate routes with transport type, start/end stations, fare, and description.
- Assign and reorder route stops.
- Add, edit, and reorder route map points used by the mobile polyline.
- Manage bilingual Help & Guide content.

### Shared PHP API and MySQL database

- PHP 8.2+ REST API using PDO and MySQL/InnoDB with `utf8mb4`.
- Authentication, password hashing, and role checks; commuters cannot access admin operations.
- Core data: users, stations, transport types, routes, ordered route stops, ordered route points, saved routes, and help guides.
- Preserve English/Amharic fields where needed by the screens.
- Validate Ethiopian phone numbers, non-negative fares, coordinate ranges, unique stop/point order, and unique user/route saves.
- Replace route, stop, and point data transactionally where a combined change must remain consistent.
- Deactivate records referenced by other records instead of hard-deleting them.

## 3. Proposed API areas

The endpoint names below follow the PDFs as a starting point. They do not yet define approved request bodies, response schemas, error codes, or token lifetime.

| Area | Proposed operations |
|---|---|
| Authentication and profile | `POST /api/auth/register`, `/login`, `/logout`; `GET` and `PUT /api/profile` |
| Public stations and types | `GET /api/stations`, `/api/stations/{id}`, `/api/transport-types` |
| Public routes | `GET /api/routes`, `/api/routes/{id}`, `/api/routes/{id}/stops`, `/api/routes/{id}/points` |
| Saved routes | `GET` and `POST /api/saved-routes`; `DELETE /api/saved-routes/{routeId}` |
| Help content | `GET /api/help-guides`; admin create/update operations |
| Admin management | Admin-only station, transport-type, route, route-stop, route-point, and dashboard-count operations |

## 4. Proposed non-goals for this release

- Live vehicle GPS tracking and real-time arrival/ETA predictions.
- In-app turn-by-turn navigation or voice guidance.
- Digital fare payments.
- Crowd/queue reporting.
- Push fare-change alerts, audit logs, and CSV route import.
- External Google Maps walking directions are optional, not a release requirement.
- Admin user deactivation and notifications/announcements are optional unless the team promotes them into the agreed scope.

## 5. Proposed acceptance checks

- A commuter can register, log in, find a route, read its stops and fare, and save/unsave it.
- The admin can maintain the station, transport type, route, stop-order, and route-point data used by the commuter app.
- Public clients see only active records; admin-only operations reject non-admin users.
- Invalid phone numbers, negative fares, invalid coordinates, duplicate save attempts, and duplicate ordering are rejected with usable errors.
- A route without map points still has usable route details; it simply has no polyline.
- Both clients distinguish loading, empty, validation, error, and success states.
- Mobile and admin show the same saved route, station, and fare values from the shared API.
- The full commuter journey works on an Android device or emulator before release.

## 6. Proposed delivery and ownership

The consolidated plan proposes four two-week epics over eight weeks: foundation/design; authentication and stations; routes and map paths; saved routes, profile/help, integration, and release. The team plan assigns backend/database/API to Person 1, admin shell to Person 2, admin management features to Person 3, mobile shell/auth/Home to Person 4, and Explore/route details/Saved/Profile/Help to Person 5. Confirm the schedule and assignments against the team's actual availability.

## 7. Differences between the PDFs and open decisions

The consolidated MVP plan is more explicit about what is core versus optional. It treats Help & Guide as core, while notifications/announcements and admin user deactivation are optional. The earlier team/technical plan lists those management areas as possible dashboard features. This proposal follows the consolidated plan and leaves those items optional.

Please confirm or revise these points before calling the agreement final:

1. Is the consolidated MVP scope above the agreed first release?
2. Should profile photo and offline cache be included in the first release, and what exactly must work offline?
3. Are notifications/announcements and admin user deactivation excluded from the first release?
4. What source and process will the team use to verify Addis Ababa route, stop, and fare data?
5. What token expiry and logout/revocation behavior should the API use? The PDFs specify JWT authentication but not these details.
6. What request/response JSON shape and error format should be frozen in `docs/api-contract.md`?
7. Are the eight-week schedule and five-person ownership assignments still accurate?
