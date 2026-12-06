# TaxiTera Contribution Guide

## 1. Branch & Commit Workflow

Create work from an up-to-date `main` branch:

```bash
git switch main
git pull --ff-only origin main
git switch -c feat/short-description
```

Direct pushes to `main` are prohibited. All work must happen on a feature, fix, docs, or chore branch and merge through a pull request.

### Branch Prefixes

- `feat/` — new feature or screen (for example, `feat/station-crud-api`, `feat/home-map-ui`)
- `fix/` — bug fix (for example, `fix/route-fare-validation`)
- `docs/` — documentation or API contract updates (for example, `docs/api-contract-v1`)
- `chore/` — setup, CI, or configuration changes (for example, `chore/php-lint-ci`)

## 2. Commit Convention

We follow the Conventional Commits format:

```text
<type>(<layer>/<scope>): <subject>

[optional body]

[optional footer]
```

Every commit must include a layer prefix to identify the part of the TaxiTera codebase changed.

| Layer | Scope |
|---|---|
| `be` | PHP API and MySQL changes in `backend/` and `database/` |
| `admin-fe` | Admin dashboard changes in `admin-web/` |
| `mobile-fe` | Android app changes in `mobile/` |
| `docs` | Shared documentation in `docs/`, README, or API contracts |
| `ci` | GitHub Actions and repository automation in `.github/` |

Examples of complete scopes include `be/routes`, `admin-fe/stations`, `mobile-fe/profile`, `docs/api-contract`, and `ci/workflow`.

When a commit intentionally changes multiple layers, split it where practical. For a necessary combined commit, use `be+mobile-fe/<scope>`.

### Commit Types

| Type | Description |
|---|---|
| `feat` | New feature |
| `fix` | Bug fix |
| `refactor` | Code refactoring |
| `test` | Test additions or updates |
| `docs` | Documentation changes |
| `chore` | Maintenance or dependency updates |
| `ci` | CI/CD changes |
| `build` | Build system changes |

### Examples

```bash
# Backend feature
git commit -m "feat(be/routes): add ordered route stops endpoint"

# Backend bug fix with body and issue reference
git commit -m "fix(be/routes): reject negative route fare values

Route fare validation was accepting negative decimal values.
Reject all fares below zero at the service and database levels.

Fixes: #42"

# Admin feature
git commit -m "feat(admin-fe/stations): add station activation controls"

# Mobile feature
git commit -m "feat(mobile-fe/profile): add notification settings"

# Breaking backend API change
git commit -m "feat(be/api)!: change authentication response format

BREAKING CHANGE: Login now returns user and token inside data.

Refs: #42"
```

### Rules

1. Use imperative mood: `add feature`, not `added feature`.
2. Always include a layer prefix in the scope: `be/`, `admin-fe/`, `mobile-fe/`, `docs/`, or `ci/`.
3. Keep the subject line under 72 characters.
4. Do not add a period to the end of the subject line.
5. Separate the subject, body, and footer with blank lines.
6. Reference GitHub issues in the footer when applicable, for example `Fixes: #42` or `Refs: #42`.

## 3. Folder Ownership

- `backend/` and `database/` — Person 1, Backend & Database Lead
- `admin-web/` — Person 2, Admin Shell/Auth, and Person 3, Admin CRUD & QA Data
- `mobile/` — Person 4, Mobile Shell/Map/Auth/Device QA, and Person 5, Explore/Route Detail/Saved/Profile
- `docs/` — Shared; update it before changing shared API fields or design tokens

Workstream leads coordinate API field names and integration before merging dependent work.

## 4. Pull Request & CI Workflow

1. Push the feature branch:

```bash
git push -u origin <your-branch-name>
```

2. Open a pull request targeting `main` on GitHub and complete the PR checklist.
3. Wait for **TaxiTera PR Checks** to pass:
   - No `.env` or secret files committed
   - PHP syntax (`php -l`) and PHPUnit tests pass
   - Flutter `analyze` and `test` pass
4. Request review from the repository maintainer. The PR may merge only after CI is green and at least one approval is given.

Database and API changes require review by the backend lead. Admin/mobile changes require review by the relevant workstream lead.

## 5. Definition of Done (Every PR)

- [ ] Loading, empty, error, and input-validation states are handled.
- [ ] No hardcoded API URLs, passwords, or JWT secrets.
- [ ] Tested locally:
  - Backend with XAMPP or Docker
  - Admin web in Chrome or a browser
  - Mobile on an Android device or emulator
- [ ] Shared API fields or design tokens are updated in `docs/`.
- [ ] The PR template and test evidence are complete.

## Local Validation

```bash
docker compose up --build -d
docker compose ps
docker compose exec api php -l public/index.php
```

Backend and database tests:

```bash
cd backend
composer install
vendor/bin/phpunit
```

Flutter checks:

```bash
cd mobile
flutter pub get
flutter analyze
flutter test
```

Do not commit `.env`, credentials, API keys, database dumps, build output, or secrets.
