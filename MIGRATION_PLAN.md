# GymPulse — Symfony Migration — Architecture & Milestone Log

> Legacy PHP (`gym_oop`) → Symfony 7.2 + Doctrine ORM + Twig + Security + VichUploader + Chart.js
> Team of 4 · Custom admin (no EasyAdmin) · MySQL · Bootstrap 5 layered on dark theme.

---

## ✅ Confirmed Stack

| Item | Decision |
|------|----------|
| Symfony | **7.2.x** (PHP 8.3.33 available) |
| Database | **MySQL 8.4** — db `gympulse` |
| UI | **Bootstrap 5** + existing dark-theme CSS variables |
| Admin | **Custom controllers + Twig** under `/admin` (`ROLE_ADMIN`) |
| Uploads | **VichUploaderBundle** (MIME + 2MB + SmartUniqueNamer) |
| Charts | **Symfony UX Chart.js** |

---

## 🗂️ Entity Architecture — 9 Entities (`User` + 8 domain)

| # | Entity | Module | Relations |
|---|--------|--------|-----------|
| 1 | **User** | M1 | 1→N Booking, CalorieLog, Subscription |
| 2 | **Trainer** | M1 | 1→N Activity |
| 3 | **Activity** | M1 | N→1 Trainer · 1→N Schedule |
| 4 | **Schedule** | M2 | N→1 Activity · 1→N Booking |
| 5 | **Booking** | M2 | N→1 User · N→1 Schedule |
| 6 | **MembershipPlan** | M3 | 1→N Subscription |
| 7 | **Subscription** | M3 | N→1 User · N→1 MembershipPlan |
| 8 | **Food** | M4 | 1→N CalorieLog |
| 9 | **CalorieLog** | M4 | N→1 User · N→1 Food *(nullable)* |

### PHP BackedEnums
`ActivityCategory` (Cardio, Strength, Yoga, Pilates, Combat, Other) ·
`DayOfWeek` (Monday…Sunday) ·
`BookingStatus` (confirmed, cancelled) ·
`MealType` (breakfast, lunch, dinner, snack) ·
`SubscriptionStatus` (pending, active, expired, cancelled)

### Key design decisions
- **Booking uniqueness**: NO DB unique `(user_id, schedule_id)` (would break re-booking after cancellation). "One active confirmed booking per user per schedule" will be enforced in a **`BookingService`** inside a DB transaction (reactivate cancelled row or reject with capacity check).
- **Uploads**: `User.avatarFile`, `Trainer.photoFile`, `Activity.imageFile`, `MembershipPlan.imageFile` — validated `image/jpeg|png|webp`, max 2MB, `SmartUniqueNamer`.
- **CalorieLog ↔ Food**: nullable `ManyToOne` so a user can pick from the Food DB **or** type a custom meal (`foodName` is always stored).

---

## 📦 Installed Bundles
`framework-bundle`, `twig-bundle`, `security-bundle`, `form`, `validator`, `translation`,
`asset-mapper`, `ux-chartjs`, `stimulus-bundle`, `vich/uploader-bundle`,
`doctrine/orm`, `doctrine/doctrine-bundle`, `doctrine/migrations-bundle`,
`doctrine/doctrine-fixtures-bundle` (dev), `maker-bundle` (dev).

---

## ✅ Milestone 1 — Symfony Setup & DB (DONE)
- Symfony 7.2 skeleton in `gympulse/`
- `.env` → `DATABASE_URL` MySQL, `APP_SECRET` set
- Doctrine configured (`server_version: 8.0`)
- VichUploader mappings created (`config/packages/vich_uploader.yaml`)
- Upload dirs created with `.gitkeep`, ignored except placeholders
- `security.yaml` skeleton (entity provider, hasher, firewall, access_control) ready for M3

## ✅ Milestone 2 — Entities, Migration & Fixtures (DONE)
- 9 entities + 9 repositories + 5 enums generated
- Migration `Version20261207120529` created & executed
- `AppFixtures` seeds (passwords hashed via `UserPasswordHasherInterface`):
  - Users 6 (1 admin `admin@gympulse.com / Admin@123`, 5 clients `Client@123`)
  - Trainers 6 · Activities 6 · Schedules 14 · Bookings 13 (12 confirmed + 1 cancelled)
  - Foods 15 · MembershipPlans 6 (5 active) · Subscriptions 6 · CalorieLogs 33
- **`doctrine:schema:validate` → OK (mapping + DB in sync)**
- `lint:container`, `lint:yaml`, `cache:clear`, repository smoke test → all pass

---

## ✅ Milestone 3 — Auth, Security, Layouts & Error Pages (DONE)

### Pre-fixes
- **Symfony upgraded 7.2 → 7.4 LTS** (7.4.24) cleanly on PHP 8.3.
- `User::__serialize()` / `__unserialize()` exclude the non-serializable `avatarFile`
  (UploadedFile) and recreate empty collections — fixes session serialization on avatar upload.
- Added `User::$isActive` (default `true`) + migration `Version20261207121553` (backfills existing rows).

### Security layer
- `security.yaml`: `form_login` (`app_login`, CSRF on), `login_throttling` (5 / 15 min),
  POST logout with CSRF, `user_checker: App\Security\UserChecker`, remember-me, access_control.
- `App\Security\UserChecker` throws `CustomUserMessageAccountStatusException` for disabled accounts.
- `App\EventSubscriber\SecurityHeadersSubscriber`: `X-Frame-Options: DENY`,
  `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.
- Installed `symfony/rate-limiter` (required by login_throttling) and `symfony/asset`.

### Controllers & forms
- `SecurityController` (`/login`, `/logout`) — redirects logged-in users.
- `RegistrationController` + `RegistrationFormType` (strong password regex, unique email, hashed, ROLE_USER).
- `ProfileController` (`/profile`, `/profile/edit`, `/profile/password`) with managed-user re-fetch,
  avatar upload via Vich, and `#[UserPassword]` current-password check.
- `HomeController` (`/`) hero landing.
- `App\Controller\Admin\DashboardController` stub (`/admin`, `app_admin_dashboard`) for RBAC + Module 4 stats.

### UI
- `templates/base.html.twig` — responsive Bootstrap 5 navbar, cart badge placeholder,
  profile/admin links, POST CSRF logout, flash messages, footer.
- `templates/admin/base_admin.html.twig` — collapsible sidebar (Dashboard + 8 CRUDs + Users), top bar.
- `templates/bundles/TwigBundle/Exception/error{403,404,500}.html.twig` — styled error pages.
- `assets/styles/app.css` — dark theme layered over Bootstrap 5.

### Verification (all green)
- `lint:container`, `lint:yaml` (17 files), `lint:twig` (12 files), `doctrine:schema:validate` → OK.
- Functional smoke test (`tests/smoke_milestone3.php`): **29/29 passed** — security headers,
  `/admin` RBAC (anon→login, user→403, admin→200), registration, disabled-user blocking,
  profile avatar upload without serialization error, password change, CSRF logout.
- Extra checks (`tests/check_extra.php`): admin navbar link + custom 404 in prod → **4/4 passed**.

---

## 🌿 Suggested Atomic Git Commits

**Milestone 1**
```
chore(setup): initialize Symfony 7.2 app with MySQL, Doctrine, Security, VichUploader & Chart.js

- Scaffold Symfony 7.2 skeleton under gympulse/
- Configure .env DATABASE_URL for MySQL 8 (gympulse) + APP_SECRET
- Install orm, migrations, fixtures, security, form, validator, twig,
  asset-mapper, ux-chartjs, vich/uploader-bundle
- Add VichUploader mappings (user_avatar, trainer_photo, activity_image, membership_image)
- Create public/uploads dirs with .gitkeep and gitignore rules
```

**Milestone 2**
```
feat(domain): add 9 Doctrine entities, enums, repositories, migration & fixtures

- Entities: User, Trainer, Activity, Schedule, Booking, MembershipPlan,
  Subscription, Food, CalorieLog (9 total = User + 8 domain)
- Enums: ActivityCategory, DayOfWeek, BookingStatus, MealType, SubscriptionStatus
- Assert validations + VichUploadable file fields (2MB, jpeg/png/webp)
- Repositories with parameterized QueryBuilder (search, filters, aggregates)
- Booking uniqueness intentionally handled in BookingService (no DB unique)
- Initial migration Version20261207120529 executed
- AppFixtures: 6 users (hashed pwd), 6 trainers, 6 activities, 14 schedules,
  13 bookings, 15 foods, 6 plans, 6 subscriptions, 33 calorie logs
- doctrine:schema:validate OK
```

**Milestone 3**
```
feat(auth): add authentication, profile, RBAC, security headers, layouts & error pages

- Upgrade Symfony 7.2 -> 7.4 LTS (7.4.24) on PHP 8.3
- User: add isActive flag (+ migration) and session-safe __serialize/__unserialize
  so the Vich avatar UploadedFile is never serialized into the session
- Security: form_login (CSRF), login_throttling 5/15min, POST logout with CSRF,
  custom UserChecker blocking disabled accounts, access_control for /admin + /profile
- Controllers/forms: SecurityController, RegistrationController + RegistrationFormType,
  ProfileController (view/edit/avatar/change password with UserPassword constraint),
  HomeController, admin DashboardController stub
- SecurityHeadersSubscriber: X-Frame-Options, X-Content-Type-Options, Referrer-Policy
- Shared responsive UI: base.html.twig (front) + admin/base_admin.html.twig (sidebar)
  + dark-theme Bootstrap 5 CSS
- Custom error pages: error403/error404/error500
- Install symfony/rate-limiter + symfony/asset
- Verified: lint:container/yaml/twig, schema:validate, 29/29 functional smoke checks
```
