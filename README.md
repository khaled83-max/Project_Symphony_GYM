# GymPulse

GymPulse is a gym management web application built with Symfony 7.4 LTS. Members use one site to find classes, book a seat, buy a membership and track calories. Staff run the whole gym from an admin back office.

It replaces separate spreadsheets and booking tools with one system that enforces the rules itself: classes cannot be overbooked, prices are always calculated on the server, and members can only reach their own data.

- [Features](#features)
- [Tech stack and architecture](#tech-stack-and-architecture)
- [Security](#security)
- [Installation](#installation)
- [Testing and quality checks](#testing-and-quality-checks)
- [Demo accounts](#demo-accounts)
- [Team and contributions](#team-and-contributions)

## Features

| Module | Front office | Admin back office |
|---|---|---|
| **Accounts** | Registration, login with "remember me", profile with avatar, password change | Search users, enable or disable accounts, change roles, delete |
| **1. Activities and trainers** | Activity catalogue filtered by keyword, category, trainer and duration; trainer directory | Create, edit and delete activities and trainers, with image upload |
| **2. Schedule and bookings** | Weekly schedule with filters, one-click booking, cancellation, booking history | Manage time slots and bookings, with capacity checks |
| **3. Memberships** | Plan catalogue, cart, checkout, subscription history and cancellation | Manage plans and subscriptions; prices are set from the plan |
| **4. Nutrition and statistics** | Daily calorie and macro tracker with a 7-day chart, searchable food list | Manage foods and calorie logs; dashboard with key figures and charts |

Checkout records a subscription. It does not process a real payment.

## Tech stack and architecture

| Layer | Technology |
|---|---|
| Backend | PHP 8.3 (8.2 minimum), Symfony 7.4 LTS |
| Database | MySQL 8, Doctrine ORM 3, Doctrine Migrations |
| Interface | Twig, Bootstrap 5, AssetMapper (no Node.js build) |
| Charts | Symfony UX Chart.js |
| Uploads | VichUploaderBundle |

```text
├── gympulse/                 Symfony application
│   ├── assets/               JavaScript and styles
│   ├── config/               Framework, security and upload configuration
│   ├── migrations/           Database migrations
│   ├── public/uploads/       Uploaded images (not committed)
│   ├── src/
│   │   ├── Controller/       Front office, Front/ and Admin/
│   │   ├── Entity/, Enum/    9 entities and 5 enums
│   │   ├── EventSubscriber/  HTTP security headers
│   │   ├── Form/             Form types and validation
│   │   ├── Repository/       Doctrine queries
│   │   ├── Security/         User checker, CSP nonce, voters
│   │   └── Service/          Booking, cart, subscription, calorie and statistics logic
│   ├── templates/            Twig templates, including the error pages
│   └── tests/                Smoke and security suites
├── gym_oop/                  Original PHP version, for reference only
├── MIGRATION_PLAN.md         Migration history
└── SECURITY.md               Security audit
```

Controllers stay thin: they check access and CSRF tokens, then call a service. Business rules such as capacity and prices live in `src/Service/`.

## Security

| Control | Implementation |
|---|---|
| Access control (RBAC) | `ROLE_USER` and `ROLE_ADMIN`, enforced by URL rules and controller attributes |
| Data ownership (IDOR) | Voters for bookings, subscriptions and calorie entries |
| CSRF | Tokens on every state-changing form |
| XSS | Twig auto-escaping and a nonce-based Content Security Policy |
| SQL injection | Doctrine queries with bound parameters |
| Uploads | File content checked (JPEG, PNG, WebP), 2 MB limit, generated names |
| Login | Hashed passwords, throttling after 5 failures, immediate lockout of disabled accounts |
| HTTP headers | CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS |

[SECURITY.md](SECURITY.md) has the threat model, the 12 issues found and fixed, the remaining risks and the production checklist.

## Installation

### Requirements

- PHP 8.2 or later (8.3 recommended) with `bcmath`, `ctype`, `fileinfo`, `iconv`, `intl`, `mbstring`, `pdo_mysql` and `xml`
- Composer 2
- MySQL 8

### Setup

```bash
git clone https://github.com/khaled83-max/Project_Symphony_GYM.git
cd Project_Symphony_GYM/gympulse
composer install
```

Create `gympulse/.env.local` with your database credentials. Git ignores this file.

```dotenv
DATABASE_URL="mysql://root:@127.0.0.1:3306/gympulse?serverVersion=8.0&charset=utf8mb4"
```

Create the database and load the demo data. **Loading fixtures erases existing data.**

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

Start the server and open <http://127.0.0.1:8000>:

```bash
php -S 127.0.0.1:8000 -t public bin/router.php
```

`bin/router.php` is needed: without it, PHP's built-in server returns 404 for the styles and scripts. If you have the Symfony CLI, `symfony server:start` also works.

After pulling changes, run `composer install`, the migrations command, and `php bin/console cache:clear --env=prod`. The last one matters because the production cache used by `check_extra.php` is not rebuilt automatically.

## Testing and quality checks

Run everything from `gympulse/`.

### Prepare the test database (once)

The suites use a separate database, `gympulse_test`. `check_extra.php` also reads the main database, so load its fixtures too.

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/console doctrine:fixtures:load --env=test --no-interaction
```

### Linters and schema

```bash
php bin/console lint:container
php bin/console lint:yaml config --parse-tags
php bin/console lint:twig templates
php bin/console doctrine:schema:validate
```

### Test suites

| Command | Covers | Checks |
|---|---|---:|
| `php tests/smoke_milestone3.php` | Accounts, access control, uploads | 29 |
| `php tests/smoke_module1.php` | Activities and trainers | 81 |
| `php tests/smoke_module2.php` | Schedule and bookings | 42 |
| `php tests/smoke_module3.php` | Memberships, cart, subscriptions | 69 |
| `php tests/smoke_module4.php` | Nutrition and dashboard | 87 |
| **Module suites** | | **308** |
| `php tests/smoke_security.php` | Security regression suite | 104 |
| `php tests/check_extra.php` | Production error pages | 6 |

Each suite exits with a non-zero code if a check fails.

## Demo accounts

> **Local development only.** These accounts come from `src/DataFixtures/AppFixtures.php` and their passwords are public. Never load the fixtures on a public server.

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@gympulse.com` | `Admin@123` |
| Member | `khaled@example.com` | `Client@123` |
| Member | `amira@example.com` | `Client@123` |
| Member | `yassine@example.com` | `Client@123` |
| Member | `sofia@example.com` | `Client@123` |
| Member | `mehdi@example.com` | `Client@123` |

`khaled@example.com` has the most data: bookings, an active subscription and a week of calorie entries. To list the accounts in your database:

```bash
php bin/console dbal:run-sql "SELECT id, name, email, roles, is_active FROM users"
```

## Team and contributions

| Member | Ownership |
|---|---|
| **Khaled Ben Hmida** ([@khaled83-max](https://github.com/khaled83-max)) | Project setup, accounts and authentication, **Module 1** (activities and trainers), Module 4 calorie service and food management, interface polish |
| **Hilmi Ouelhazi** ([@xDU00](https://github.com/xDU00)) | **Module 2** (schedule and bookings), Module 4 calorie tracker and calorie log management, **security audit**, security test suite and documentation |
| **Haythem Ben Souissi** (`haythembensouissi`) | **Module 3** (memberships, cart and subscriptions), Module 4 statistics dashboard and navigation |
