# MediCare Clinic – Build Phases

Phase 0 is done. Phases 1–9 are the remaining work. Each phase is one short session.
We stop after every phase and wait for approval before starting the next one.
When converting a design page to PHP, keep its Tailwind markup and only replace sample data with PHP/DB output.

## Phase 0 – Groundwork (DONE)
- [x] CLAUDE.md, docs/FEATURES.md
- [x] database/schema.sql, config/db.php
- [x] includes/functions.php, includes/auth.php
- [x] Static HTML design in `design/`

## Phase 1 – Setup, shared layout, Home
- [x] Import schema.sql in XAMPP, confirm DB connection works
- [x] `includes/header.php` (nav, mobile menu, settings-based clinic info)
- [x] `includes/footer.php`
- [x] `assets/js/main.js` (mobile menu toggle), `assets/css/custom.css`
- [x] `index.php` (stats, departments, doctors, services from DB)
- [x] `includes/doctor-card.php` (reused by doctors page in Phase 2)

## Phase 2 – Public info pages
- [x] `about.php`, `faq.php`
- [x] `services.php` (category filter)
- [x] `departments.php`
- [x] `doctors.php` (department filter, name search)
- [x] `doctor-profile.php` (schedule display, Book button)
- [x] `contact.php` (saves message, notifies admins)
- [x] `includes/page-hero.php` (shared blue title banner)

## Phase 3 – Authentication + user layout
- [x] `register.php`, `login.php`, `logout.php` (mobile number only, role redirect)
- [x] `assets/js/register.js` (form check; server checks too)
- [x] `user/includes/` (sidebar, bell icon with unread count)
- [x] Basic `user/dashboard.php` (welcome + counts; next appointment and recent table come in Phase 5)

## Phase 4 – Booking flow (core feature)
- [x] `book-appointment.php` (guest and user, Myself / Someone else, 5-booking limit)
- [x] `get-slots.php` (JSON endpoint) + `assets/js/book-appointment.js`
- [x] `booking-success.php` (booking code + clinic phone)
- [x] Admin notified on new booking (done inside `create_appointment()`)

## Phase 5 – User panel
- [x] Dashboard counts, next appointment, recent appointments
- [x] `user/my-appointments.php` (status filter, details, cancel + admin notification)
- [x] `user/notifications.php` (mark as read, mark all as read)
- [x] `user/profile.php` (edit details, change password)
- [x] `time_ago()` helper in `includes/functions.php`

## Phase 6 – Admin core
- [x] `admin/includes/` (sidebar, header, footer)
- [x] `admin/dashboard.php`
- [x] `admin/appointments.php` (filters, confirm / complete / cancel with user notification, delete)
- [x] `admin/appointment-add.php` (phone / walk-in)
- [x] `admin/notifications.php`
- [x] Shared `includes/notification-list.php` + `handle_notification_post()` (user and admin pages use the same code)

## Phase 7 – Admin catalog
- [x] `admin/departments.php` (CRUD)
- [x] `admin/services.php` (CRUD)
- [x] `admin/doctors.php` + `doctor-form.php` (CRUD, photo upload, activate / deactivate)
- [x] `admin/doctor-schedule.php` (days, times, slot minutes)
- [x] `upload_doctor_photo()` and `delete_doctor_photo()` helpers in `includes/functions.php`

## Phase 8 – Admin people and settings
- [x] `admin/users.php` (create user/admin by mobile, edit, role, activate / deactivate, reset password)
- [x] `admin/user-history.php` (appointment history of one user)
- [x] `admin/messages.php` (mark as read, delete)
- [x] `admin/reports.php` (date range, doctor, status, totals, by doctor, print button)
- [x] `admin/settings.php` (clinic info + booking rules, used site-wide)
- [x] `admin/profile.php` (own name and password)
- [x] Print button handler in `assets/js/main.js`

## Phase 9 – Polish and testing
- [x] Test every booking rule (limit, double-booking, past dates, days ahead, working days, cancelled slots, inactive doctor)
- [x] Test with JS disabled and with bad input (hostile POST / GET sweep, HTML escaping)
- [x] Mobile layout pass (390 px screenshots of public, user and admin pages)
- [x] Readability pass (`post_value()` helpers, `functions.php` split, no clever code)
- [x] README with XAMPP setup steps and demo logins
- [x] Fixes found while testing: booking race condition (lock), MySQL time zone, missing `QUERY_STRING` on `php -S`
