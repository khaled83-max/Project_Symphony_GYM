# GymPulse - Symfony Migration Plan

## 📋 Phase 1: Legacy Codebase Audit Summary

### Existing Database Schema (6 tables + User)
| Table | Purpose | Key Fields |
|-------|---------|------------|
| `users` | Authentication & roles | id, name, email, password, role (user/admin), avatar |
| `activities` | Classes/Workouts | id, title, description, category, duration_min, calories_burn, max_spots, trainer, **image** |
| `schedules` | Weekly time slots | id, activity_id, day_of_week, start_time, end_time, room |
| `bookings` | User class reservations | id, user_id, schedule_id, booked_at, status (confirmed/cancelled) |
| `calorie_log` | User food diary | id, user_id, food_name, calories, protein_g, carbs_g, fat_g, meal_type, logged_date |
| `foods` | Admin food database | id, name, calories, protein_g, carbs_g, fat_g, serving_g, category |

### Current Features
**Front Office (User):**
- Auth: Registration, Login, Logout
- Dashboard: Stats, upcoming bookings, calorie summary
- Activities: Browse all, filter by category
- Schedule: Weekly timetable view
- Bookings: Book/cancel classes, view history
- Calorie Tracker: Log meals, search food DB, macro summary (7-day charts)

**Back Office (Admin):**
- Dashboard: Stats cards, recent bookings, top classes (bar charts)
- Activities: Full CRUD with modal forms
- Schedules: CRUD (create/delete, list with activity join)
- Bookings: List all with user/class details
- Users: List all, delete (not self)
- Nutrition/Foods: CRUD for food database

### Tech Stack
- Custom MVC (Controllers, Models, Views)
- PDO Singleton Database
- Custom Session + Flash messages
- Plain PHP templates with layout includes
- Custom CSS (CSS Variables, responsive, dark theme)
- Vanilla JS for modals, AJAX, toast notifications

---

## 🏗️ Phase 2: Proposed Symfony Entity Architecture

### Entity Diagram (7 Entities including User)

```
┌─────────────┐       ┌──────────────┐       ┌─────────────┐
│    User     │       │  Activity    │       │  Schedule   │
├─────────────┤       ├──────────────┤       ├─────────────┤
│ id (PK)     │       │ id (PK)      │       │ id (PK)     │
│ email       │       │ title        │       │ activity_id │
│ password    │◄──────│ description  │       │ day_of_week │
│ roles       │       │ category     │       │ start_time  │
│ name        │       │ durationMin  │       │ end_time    │
│ avatar      │       │ caloriesBurn │       │ room        │
│ createdAt   │       │ maxSpots     │       │ createdAt   │
└─────────────┘       │ trainer      │       └──────┬──────┘
                      │ imagePath    │              │
                      │ createdAt    │              │
                      └──────┬───────┘              │
                             │                      │
                    ┌────────┴────────┐             │
                    │                 │             │
              ┌─────▼─────┐    ┌──────▼──────┐      │
              │ Booking   │    │CalorieLog   │      │
              ├───────────┤    ├─────────────┤      │
              │ id (PK)   │    │ id (PK)     │      │
              │ user_id   │    │ user_id     │      │
              │ schedule_│    │ foodName    │      │
              │ bookedAt  │    │ calories    │      │
              │ status    │    │ protein/carbs│     │
              └───────────┘    │ fat         │      │
                               │ mealType    │      │
                               │ loggedDate  │      │
                               └─────────────┘      │
                                                      │
                               ┌─────────────────────┘
                               │
                       ┌───────▼───────┐
                       │    Food       │
                       ├───────────────┤
                       │ id (PK)       │
                       │ name          │
                       │ calories      │
                       │ protein/carbs │
                       │ fat           │
                       │ servingG      │
                       │ category      │
                       └───────────────┘
```

### Entity Details with Symfony Annotations/Attributes

#### 1. User (extends `UserInterface`, `PasswordAuthenticatedUserInterface`)
- **Fields**: id, email, roles (JSON), password, name, avatar, createdAt
- **Relations**: OneToMany → Booking, CalorieLog
- **Security**: Email unique, password hashed, roles: `ROLE_USER`, `ROLE_ADMIN`

#### 2. Activity
- **Fields**: id, title, description, category (enum: Cardio, Strength, Yoga, Pilates, Combat, Other), durationMin, caloriesBurn, maxSpots, trainer, imagePath, createdAt
- **Relations**: OneToMany → Schedule, OneToMany → Booking (via Schedule)
- **Validation**: Title required, durationMin > 0, maxSpots > 0, imagePath nullable

#### 3. Schedule
- **Fields**: id, activity (ManyToOne), dayOfWeek (enum: Monday..Sunday), startTime, endTime, room, createdAt
- **Relations**: ManyToOne → Activity, OneToMany → Booking
- **Validation**: Unique constraint on (activity, dayOfWeek, startTime), endTime > startTime

#### 4. Booking
- **Fields**: id, user (ManyToOne), schedule (ManyToOne), bookedAt, status (enum: confirmed, cancelled)
- **Relations**: ManyToOne → User, ManyToOne → Schedule
- **Validation**: Unique constraint on (user, schedule) where status=confirmed, capacity check via Schedule→Activity→maxSpots

#### 5. CalorieLog
- **Fields**: id, user (ManyToOne), foodName, calories, protein, carbs, fat, mealType (enum: breakfast, lunch, dinner, snack), loggedDate, createdAt
- **Relations**: ManyToOne → User
- **Validation**: calories > 0, macros >= 0, loggedDate not future

#### 6. Food (Admin-managed reference database)
- **Fields**: id, name, calories, protein, carbs, fat, servingG, category
- **Validation**: Name unique, calories > 0, macros >= 0, servingG > 0

---

## 🚀 Migration Milestones

### Milestone 1: Symfony Setup & Database Configuration
- Create Symfony 7.x project (or 6.4 LTS)
- Configure `.env` for MySQL/PostgreSQL
- Install core bundles: `doctrine`, `security`, `twig`, `form`, `validator`, `ux-chartjs`, `vich-uploader-bundle`
- Set up Doctrine ORM configuration
- Create initial migration from entities

### Milestone 2: Entities, Migrations & Fixtures
- Generate all 7 Entity classes with attributes
- Create Doctrine migrations
- Write DataFixtures for demo data (matching legacy seed data)
- Run migrations + fixtures, verify schema

### Milestone 3: Authentication & Security Setup
- Configure `security.yaml`: firewalls, access_control, password hashers
- Implement `RegistrationFormType`, `LoginFormAuthenticator`
- Create `RegistrationController`, `SecurityController`
- Add email verification (optional but recommended)
- Set up `ROLE_ADMIN` protection for `/admin` routes

### Milestone 4: Front Office Features
- **Home/Dashboard**: User dashboard with stats, upcoming bookings, calorie ring chart
- **Activities**: List with category filter, search, pagination
- **Schedule**: Weekly timetable grid (Mon-Sun columns)
- **Booking Flow**: Book from schedule (AJAX or form), capacity validation, cancel
- **Booking History**: Paginated list with status badges
- **Calorie Tracker**: 
  - Daily log form (search Foods via AJAX)
  - Macro summary cards + Chart.js 7-day trends
  - Meal-type grouping

### Milestone 5: Admin Dashboard (Custom Controllers - Team=4 > 2)
- **Dashboard**: Stats cards, Chart.js charts (bookings trend, top activities, user growth)
- **Activities CRUD**: 
  - List with search/filter/pagination
  - Create/Edit forms with **VichUploaderBundle** for image upload (MIME validation, max 2MB, slugged filename)
  - Delete with confirmation
- **Schedules CRUD**: 
  - List grouped by day
  - Create modal (select Activity, day, time, room)
  - Delete
- **Bookings Management**: 
  - List all with filters (date, status, activity)
  - Update status (confirmed/cancelled), delete
- **Users Management**: 
  - List with role badge, active bookings count
  - Toggle enable/disable, delete (not self), promote to admin
- **Foods CRUD**: Full CRUD for nutrition database

### Milestone 6: Security Audit & Production Polish
- **XSS**: Verify Twig auto-escaping, sanitize rich text (if any)
- **SQL Injection**: Audit all repositories for parameterized queries only
- **CSRF**: Ensure all forms + delete buttons have CSRF tokens
- **Validation**: Server-side `#[Assert\...]` on all entities/DTOs + HTML5 client-side
- **File Upload Security**: VichUploader config (mime types, size, namer)
- **Responsive UI**: Bootstrap 5 or Tailwind (adapt existing dark theme CSS)
- **Error Pages**: Custom 404, 403, 500 templates
- **Production Config**: `.env.prod`, `APP_SECRET`, cache warmup, asset mapping

---

## 📦 Required Symfony Bundles

```bash
composer require symfony/framework-bundle symfony/twig-bundle symfony/orm-pack \
    symfony/security-bundle symfony/form symfony/validator symfony/translation \
    doctrine/doctrine-fixtures-bundle --dev \
    symfony/ux-chartjs vich/uploader-bundle
```

---

## 🎯 Next Steps

**Please confirm:**
1. **Symfony Version**: 6.4 LTS or 7.x? (I recommend 7.x for latest features)
2. **Database**: MySQL (existing) or PostgreSQL?
3. **CSS Framework**: Keep custom CSS + adapt to Symfony AssetMapper, or migrate to Bootstrap 5 / Tailwind CSS?
4. **Admin Approach**: Custom controllers confirmed (team=4 > 2), not EasyAdminBundle
5. **Image Upload**: Use `VichUploaderBundle` for Activity images (required by spec)

Once confirmed, I'll start with **Milestone 1** and create the Symfony project structure with all entities.