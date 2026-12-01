# MediCare Clinic – Doctor Appointment System

A **training project** for students. A diagnostic center website with an online doctor appointment system and an admin panel.

**Golden rule: keep everything simple and readable.** Students must be able to understand every file. If there are two ways to do something, pick the easier one to read.

## Tech Stack

| Layer      | Choice                                                  |
|------------|---------------------------------------------------------|
| Markup     | HTML5                                                   |
| Styling    | Tailwind CSS via CDN (`<script src="https://cdn.tailwindcss.com">`), no build step |
| Icons      | IcoFont via CDN (`<i class="icofont-heart-beat"></i>`, names at https://icofont.com/icons). **No emoji as icons.** Department icons are stored as class names in `departments.icon` |
| Scripting  | Vanilla JavaScript (no jQuery, no frameworks, no npm)   |
| Backend    | Raw PHP, **procedural only – no classes/OOP**           |
| Database   | MySQL/MariaDB using `mysqli` **procedural** functions (not PDO, since PDO is OOP) |
| Server     | XAMPP / Laragon (Apache + MySQL + PHP 8)                |

## Coding Rules

### PHP
- Procedural only: functions, `include`/`require`, arrays. **No classes, namespaces, traits, interfaces, Composer, or frameworks.**
- Use `mysqli_*` procedural functions. Put repeated DB logic in small helper functions in `includes/functions.php` (e.g. `db_select_all()`, `db_select_one()`, `db_execute()`).
- Use prepared statements through those helpers – one place, easy to explain. Don't over-engineer security (no CSRF tokens, rate limiting, etc.), but always: `password_hash()` / `password_verify()` for passwords, and `htmlspecialchars()` (via an `e()` helper) when printing user data.
- **Read form input only with `post_value('name')`, `post_password('password')`, `get_value('search')`** (in `includes/functions.php`), never `$_POST[...]` / `$_GET[...]` directly. They return `''` when a field is missing or is not plain text, so a hand-made request can't cause warnings or crashes.
- **New appointments are always saved through `create_appointment()`** (`includes/appointment-functions.php`). It takes a MySQL lock so two visitors can't book the same slot or get the same booking code at the same moment.
- Sessions for login: `$_SESSION['user_id']`, `$_SESSION['role']` (`user` or `admin`).
- **Authentication uses the mobile number only** (login, register, admin-created users). There is no email field anywhere in the system, and no email sending.
- **Notifications are database-based** (`notifications` table + a bell icon). A helper `add_notification()` lives in `includes/functions.php`.
- **Settings are dynamic**: clinic info and booking rules are read from the `settings` table with a helper `get_setting('key')`. Never hard-code clinic name/phone/address in pages.
- **Booker is not always the patient.** An appointment stores both the booker (`user_id` or guest `contact_mobile`) and the patient (`patient_name`, age, gender, `relation`). Max **5 active** (Pending/Confirmed, today or later) appointments per booker, read from setting `max_active_appointments`.
- Registered users can cancel their own pending/confirmed appointments; guests cannot (admin does it by phone request).
- **Booking code** format `MC-001`: 3-digit serial that restarts at 001 every day.
- **Time slots are flexible**: slot length (minutes) is stored per doctor schedule; default 10.
- One page = one PHP file. Logic at the top (handle form POST, query data), HTML at the bottom.
- Shared layout via `includes/header.php` and `includes/footer.php`. Admin panel has its own `admin/includes/` layout (sidebar).
- Use `if / else`, `foreach`, `while`. Avoid ternary chains, closures, `array_map` one-liners, and other clever tricks.
- Redirect after a successful POST (`header('Location: ...'); exit;`) and show a flash message via session.

### JavaScript
- Plain JS in `assets/js/`. Use `document.getElementById`, `querySelector`, `addEventListener`, `fetch`.
- No modules, no bundlers, no ES-class syntax. Simple functions with clear names.
- Use JS only where it helps: form validation, loading time slots with `fetch`, confirm-before-delete, mobile menu toggle, simple filters.
- The server must still work if JS validation is bypassed (basic PHP validation too).

### HTML / Tailwind
- Use Tailwind utility classes directly. No custom CSS unless unavoidable (`assets/css/custom.css`).
- Mobile-first, responsive. Keep one consistent color theme (medical blue/teal).
- Semantic tags (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`).

### Naming & Style
- Files: `kebab-case.php` (`book-appointment.php`). Functions/variables: `snake_case`. DB tables: plural `snake_case`; columns: `snake_case`.
- 4-space indentation. Short comments explaining **why/what** in plain English – assume the reader is a beginner.
- Keep files short. If a page grows past ~200 lines, move repeated parts to `includes/`.

## Project Structure

```
doctor-appointment/
├── CLAUDE.md
├── docs/                  # FEATURES.md, schema notes
├── database/
│   └── schema.sql         # tables + sample data
├── config/
│   └── db.php             # DB connection ($conn)
├── includes/              # shared by public + user pages
│   ├── header.php
│   ├── footer.php
│   ├── functions.php      # db helpers, e(), post_value(), flash messages, redirect()
│   ├── appointment-functions.php   # free slots, booking limit, create_appointment()
│   ├── auth.php           # require_login(), require_admin()
│   └── doctor-card.php, page-hero.php, notification-list.php   # small repeated parts
├── assets/
│   ├── css/custom.css
│   ├── js/                # one small JS file per feature
│   └── images/
├── index.php              # public pages live in the root
├── about.php, services.php, doctors.php, contact.php ...
├── book-appointment.php   # works for guests AND logged-in users
├── login.php, register.php, logout.php
├── user/                  # visitor/patient panel (login required)
└── admin/                 # admin panel (admin role required)
    └── includes/          # admin header/sidebar/footer
```

## Two Panels

1. **User panel** (`/user/`) – registered visitors: dashboard, my appointments, notifications, profile.
2. **Admin panel** (`/admin/`) – clinic staff: manage doctors, schedules, departments, services, appointments, users, messages, reports, settings.

Guests (no account) can browse the site and book an appointment by entering name and mobile number. Guests **cannot track or cancel** a booking; they phone the clinic and the admin handles it. Admin can create other users/admins by mobile number.

## Working Agreement

- Work in phases and **wait for approval between phases**: 1) instructions → 2) features list → 3) DB schema → **4) static HTML design in `design/` (no PHP; approve the look first)** → 5) public site in PHP → 6) auth + user panel → 7) admin panel → 8) polish/testing. When converting a design page to PHP, keep its Tailwind markup and only replace sample data with PHP/DB output.
- Don't add features outside `docs/FEATURES.md` without asking.
- Don't add libraries or tools beyond the stack above.
- Prefer small, working increments; each page should run on its own in XAMPP at `http://localhost/doctor-appointment/`.
- Use placeholder/sample data and free images (or gradient/icon placeholders) – no real patient data.
