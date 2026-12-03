# MediCare Clinic – Doctor Appointment System

A **training project** for students: a diagnostic center website with online doctor appointments,
a patient panel and an admin panel.

Everything is kept simple on purpose: plain PHP (no classes, no framework), `mysqli` procedural
functions, Tailwind CSS from a CDN and a little vanilla JavaScript. If you can read a `foreach`,
you can read every file in this project.

## What it can do

- **Public site:** home, about, departments, doctors (search + filter), doctor profile with weekly
  schedule, services (filter by category), contact form, FAQ.
- **Booking:** guests and registered users book a doctor, pick a free time slot (loaded with
  JavaScript `fetch`), and get a booking code like `MC-001` (the number restarts every day).
  The person booking is not always the patient ("Myself" / "Someone else").
- **Rules:** maximum 5 active appointments per booker, no double booking, no past dates, only on
  the doctor's working days, slot length set per doctor (default 10 minutes).
- **User panel:** dashboard, my appointments (cancel), notifications, profile.
- **Admin panel:** dashboard, appointments (confirm / complete / cancel / delete / add by phone),
  doctors with photo upload, schedules, departments, services, users, messages, reports with
  print, settings, notifications.
- **Login uses the mobile number only.** There is no email anywhere, and no email or SMS sending.
  Notifications are saved in the database and shown with a bell icon.

Full list: [docs/FEATURES.md](docs/FEATURES.md) · Build plan: [docs/PHASES.md](docs/PHASES.md)

## Requirements

- XAMPP or Laragon (Apache + MySQL/MariaDB + PHP 8 or newer)
- An internet connection when you open the site (Tailwind, the Inter font and the IcoFont icons
  are loaded from a CDN, so there is nothing to install)

## Setup (XAMPP)

1. **Copy the project** into XAMPP's web folder so it is at `C:\xampp\htdocs\doctor-appointment\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. **Import the database.** Open <http://localhost/phpmyadmin>, click **Import**, choose
   [database/schema.sql](database/schema.sql) and press **Go**.
   This creates the database `medicare_db` with all tables and sample data
   (it drops and re-creates `medicare_db`, so importing again resets everything).
4. **Set the database login.** Copy [.env.example](.env.example) to `.env` and edit it.
   XAMPP's `root` user normally has an **empty password**, so leave `DB_PASS=` empty if yours is empty.
   (`.env` is ignored by git, so your password is never committed.)
5. Open <http://localhost/doctor-appointment/>

> **No XAMPP?** You can also run PHP's built-in server from the project folder:
> `php -S localhost:8000` and open <http://localhost:8000/>.

### Demo logins

| Role  | Mobile number | Password   |
|-------|---------------|------------|
| Admin | `01700000000` | `password` |
| User  | `01800000001` (Rahim Uddin) | `password` |
| User  | `01800000002` (Salma Akter) | `password` |

Change the admin password from **Admin panel → My Profile** before using the project for real.

The sample appointments are created relative to the day you import the database, so the dashboard
always has "upcoming" data. If the sample dates look old, import `schema.sql` again.

## Folder structure

```
doctor-appointment/
├── config/db.php              database connection ($conn) and time zone
├── database/schema.sql        tables + sample data
├── includes/                  shared by public and user pages
│   ├── functions.php          helpers: e(), post_value(), db_*(), get_setting(), flash messages ...
│   ├── appointment-functions.php   free slots, booking limit, saving an appointment
│   ├── auth.php               require_login(), require_user(), require_admin()
│   ├── header.php / footer.php     public layout
│   └── doctor-card.php, page-hero.php, notification-list.php   small repeated parts
├── assets/                    css/custom.css, js/ (one small file per feature), images/doctors/
├── user/                      patient panel (login required) + user/includes/ layout
├── admin/                     admin panel (admin role required) + admin/includes/ layout
├── design/                    the static HTML design (reference only, no PHP)
├── docs/                      FEATURES.md, PHASES.md
└── index.php, doctors.php, book-appointment.php, login.php ...   public pages (one page = one file)
```

## How the code is organised (read this first)

- **One page = one PHP file.** The logic (handle the form, ask the database) is at the top and the
  HTML is at the bottom.
- **Database:** every query goes through `db_select_all()`, `db_select_one()`, `db_execute()` or
  `db_insert()` in `includes/functions.php`. They use prepared statements (`?` placeholders).
- **Form input:** read it with `post_value('name')`, `post_password('password')` and
  `get_value('search')` – never `$_POST[...]` directly. They return `''` for a missing field.
- **Output:** print any user text with `e($text)` so HTML is escaped.
- **Settings:** clinic name, phone, opening hours and the booking rules live in the `settings` table
  and are read with `get_setting('key')`. Nothing is hard-coded in the pages.
- **After a successful form:** `set_flash(...)` then `redirect(...)`, so refreshing the page does
  not send the form twice.
- **Icons:** IcoFont, for example `<i class="icofont-heart-beat"></i>`
  (all names: <https://icofont.com/icons>). No emoji as icons.

## Troubleshooting

| Problem | Fix |
|---|---|
| "Database connection failed" | MySQL is not running, or the password in `.env` is wrong. |
| Pages look unstyled / icons are empty boxes | The CDN files could not load. Check your internet connection. |
| Photo upload says it cannot save | Make sure PHP can write to `assets/images/doctors/` (the folder is created automatically). |
| Wrong time or date on bookings | The time zone is set in `config/db.php` (`Asia/Dhaka`). Change it there. |

## Things this training project does NOT do (on purpose)

Online payment, email or SMS, video calls, prescriptions, report uploads, multiple languages,
fine-grained admin permissions, CSRF tokens, rate limiting. If you put a project like this on the
internet, block direct web access to `config/`, `includes/` and `database/`, use HTTPS, and add
those protections.
