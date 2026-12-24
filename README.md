# GymPulse — Health & Fitness Platform (Symfony 7.4 LTS)

**GymPulse** is a modern, full-stack Health & Fitness web application migrated from a legacy OOP PHP codebase (`gym_oop/`) to **Symfony 7.4 LTS** (`gympulse/`). It provides a responsive dark-themed Front Office for members and a custom Role-Based Access Control (RBAC) Back Office for administrators.

---

## Tech Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.2+ (tested on PHP 8.3), Symfony 7.4 LTS |
| **ORM & Database** | Doctrine ORM 3.8, Doctrine Migrations, MySQL 8.x |
| **Templating & UI** | Twig, Bootstrap 5 (dark theme), Symfony AssetMapper |
| **Security** | Symfony Security (`form_login`, CSRF, `login_throttling`, `UserChecker`) |
| **File Uploads** | VichUploaderBundle (`SmartUniqueNamer`, MIME & 2 MB size validation) |
| **Charts** | Symfony UX Chart.js |

---

## Repository Structure

```text
Projet_Symphony_Gym/
├── gympulse/              # Main Symfony 7.4 LTS application
│   ├── assets/            # Stylesheets & AssetMapper assets
│   ├── config/            # Packages, routes, security & VichUploader configs
│   ├── migrations/        # Doctrine database migrations
│   ├── public/uploads/    # Uploaded images (activities, avatars, memberships, trainers)
│   ├── src/
│   │   ├── Controller/    # Front Office & Custom Admin controllers
│   │   ├── DataFixtures/  # Seed data (AppFixtures)
│   │   ├── Entity/        # 9 Doctrine entities
│   │   ├── Enum/          # 5 PHP BackedEnums
│   │   ├── Form/          # Symfony Form types
│   │   ├── Repository/    # Doctrine repositories & QueryBuilder filters
│   │   └── Security/      # UserChecker & security listeners
│   ├── templates/         # Front, Admin & custom 403/404/500 Twig templates
│   └── tests/             # Functional & security smoke test scripts
├── gym_oop/               # Legacy PHP codebase (reference)
├── MIGRATION_PLAN.md      # Architecture & milestone log
└── README.md
```

---

## Domain Model (9 Entities + 5 Enums)

- **Users & Access:** `User` (1→N `Booking`, `CalorieLog`, `Subscription`)
- **Module 1 (Catalog & Coaching):** `Trainer` (1→N `Activity`), `Activity` (N→1 `Trainer`, 1→N `Schedule`)
- **Module 2 (Scheduling & Bookings):** `Schedule` (N→1 `Activity`, 1→N `Booking`), `Booking` (N→1 `User`, N→1 `Schedule`)
- **Module 3 (Memberships):** `MembershipPlan` (1→N `Subscription`), `Subscription` (N→1 `User`, N→1 `MembershipPlan`)
- **Module 4 (Nutrition):** `Food` (1→N `CalorieLog`), `CalorieLog` (N→1 `User`, nullable N→1 `Food`)

**PHP BackedEnums:** `ActivityCategory`, `DayOfWeek`, `BookingStatus`, `MealType`, `SubscriptionStatus`.

---

## Implemented Features & Roadmap

### Completed (Milestones 1–3 + Module 1)
- **Authentication & Account Management:** Registration (`/register`), Login (`/login`), CSRF-protected Logout (`/logout`), Profile view/edit with avatar upload (`/profile`, `/profile/edit`), and Password change (`/profile/password`).
- **Front Office (Module 1):** Home landing page (`/`), Activity catalog with dynamic QueryBuilder filtering by keyword, category, trainer, and max duration (`/activities`, `/activities/{id}`), and Trainer directory & detail pages (`/trainers`, `/trainers/{id}`).
- **Custom Admin Dashboard (`/admin`):**
  - Strict `ROLE_ADMIN` access control.
  - **User Management (`/admin/users`):** Search/filter, enable/disable accounts, role toggling, and delete with self-modification guards.
  - **Trainer CRUD (`/admin/trainers`):** Full CRUD with VichUploader photo upload and safe-delete protection when linked activities exist.
  - **Activity CRUD (`/admin/activities`):** Full CRUD with required VichUploader image upload and validation.
- **Security & Error Handling:** Session-backed CSRF protection, login rate limiting (5 attempts / 15 min), disabled-account blocking via `UserChecker`, security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`), and custom `403`, `404`, and `500` error pages.

### Upcoming (Modules 2–4 & Analytics)
- **Module 2:** Schedule & Booking workflow (capacity checks, booking history).
- **Module 3:** Membership plans, cart/checkout, and subscription management.
- **Module 4:** Food database, personal calorie tracker, and Admin Chart.js analytics dashboard.

---

## Local Setup

### Prerequisites
- PHP 8.2+ with `pdo_mysql`, `ctype`, `iconv`, `fileinfo` extensions
- Composer
- MySQL 8.x

### Installation

```bash
cd gympulse

# 1. Install PHP dependencies
composer install

# 2. Configure database connection in .env (or .env.local)
# DATABASE_URL="mysql://root:@127.0.0.1:3306/gympulse?serverVersion=8.0&charset=utf8mb4"

# 3. Create database & run migrations
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction

# 4. Load demo fixtures
php bin/console doctrine:fixtures:load --no-interaction

# 5. Start the local web server
php -S 127.0.0.1:8000 -t public
```

Then open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser.

---

## Demo Credentials

Seeded via `AppFixtures`:

| Role | Email | Password |
|---|---|---|
| **Admin (`ROLE_ADMIN`)** | `admin@gympulse.com` | `Admin@123` |
| **Client (`ROLE_USER`)** | `khaled@example.com` | `Client@123` |
| **Client (`ROLE_USER`)** | `amira@example.com` | `Client@123` |
| **Client (`ROLE_USER`)** | `yassine@example.com` | `Client@123` |
| **Client (`ROLE_USER`)** | `sofia@example.com` | `Client@123` |
| **Client (`ROLE_USER`)** | `mehdi@example.com` | `Client@123` |

---

## Verification & Smoke Tests

Run from inside `gympulse/`:

```bash
# Container, YAML, Twig & Schema validation
php bin/console lint:container
php bin/console lint:yaml config --parse-tags
php bin/console lint:twig templates
php bin/console doctrine:schema:validate

# Functional & security smoke suites
php tests/smoke_milestone3.php
php tests/check_extra.php
php tests/smoke_module1.php
```
