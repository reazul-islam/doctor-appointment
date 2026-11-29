# MediCare Clinic – Features List (v2, updated with your feedback)

## 1. Public Website (everyone)

| Page | Features |
|------|----------|
| **Home** | Hero banner with "Book Appointment" button, quick stats, featured departments, featured doctors, services preview, why choose us, testimonials, contact strip |
| **About Us** | Clinic story, mission/vision, opening hours (from Settings) |
| **Services / Diagnostic Tests** | List of services (X-Ray, ECG, Blood Test, Ultrasound, etc.) with description and price; filter by category |
| **Departments** | Departments (Cardiology, Neurology, Pediatrics...) and their doctors |
| **Doctors** | Doctor list with photo, specialty, qualification, fee; filter by department; search by name |
| **Doctor Profile** | Details, bio, available days/times, "Book Appointment" button |
| **Contact Us** | Address, phone, map placeholder, contact form (name, mobile, message → saved to DB) |
| **FAQ** | Simple static page |

Removed: Gallery / News.

## 2. Appointment Booking (Guest + Registered)

- **Book Appointment page**
  1. Choose department → doctor
  2. Choose date → available time slots load with JS `fetch` (booked slots are disabled)
  3. **Booking for:** "Myself" or "Someone else" (relation: father, mother, child, spouse, other)
  4. **Patient info:** name, age, gender, reason/symptoms
  5. **Contact mobile** (the person the clinic will call; for "Myself" it is the user's own mobile)
  6. Submit → success page showing the **booking code** and the clinic phone number
- **Booker vs patient:** the person booking is not always the patient. Every appointment stores both: *who booked* (user account, or guest contact mobile) and *who the patient is* (name, age, gender, relation).
- **Guest booking:** no login; booker enters contact mobile + patient info.
- **Registered booking:** "Myself" pre-fills patient info from the profile; "Someone else" shows empty patient fields. The appointment is linked to the user account.
- **Booking limit: max 5 active appointments per booker** (active = `Pending` or `Confirmed`, today or future). A registered user is counted by account; a guest by contact mobile number. The limit is a Setting (`max_active_appointments`, default 5). Completed/cancelled ones don't count.
- **Booking code:** format `MC-001`, `MC-002`, ... The 3-digit serial **restarts at 001 every day** (based on the day the booking is made).
- **Cancelling:** a **registered user can cancel** their own `Pending`/`Confirmed` upcoming appointments from *My Appointments* (admin gets a notification). **Guests cannot track or cancel**; there is no Track page. A guest phones the clinic and the **admin** cancels in the admin panel.
- **Time slots are flexible:** each doctor schedule has its own slot length in minutes. **Default = 10 minutes** (admin can change per doctor, e.g. 15 or 20).
- **Rules:** no double-booking of the same doctor + date + time; no past dates; only on the doctor's working days and within working hours.
- **Status flow:** `Pending → Confirmed → Completed`, or `Cancelled`.

## 3. Authentication (mobile number only)

- **Register:** name, **mobile number**, password. (No email anywhere in the system.)
- **Login / Logout:** mobile number + password. One login page for both roles; redirects to `/user/` or `/admin/` by role.
- Simple session auth with `password_hash` (no advanced security, as agreed).
- Forgot password: not included. Admin can reset a user's password from the admin panel.

## 4. Notifications (database-based, no email/SMS)

- A `notifications` table; a bell icon with unread count in the header of the user panel and admin panel; a notifications page with "mark as read".
- **Admin gets notified:** new appointment booked (guest or user), new contact message, appointment cancelled by a user.
- **Registered user gets notified:** appointment confirmed / completed / cancelled by admin.
- Guests have no account, so they get no notifications (the success page and a phone call are their only confirmation).

## 5. User Panel (registered visitor)

| Page | Features |
|------|----------|
| **Dashboard** | Welcome, counts (upcoming / completed / cancelled), next appointment card |
| **Book Appointment** | Same form; "Myself / Someone else" choice; shows "x of 5 active bookings used" |
| **My Appointments** | Table with patient name, relation, status badges; filter by status; view details; **cancel** pending/confirmed upcoming ones |
| **Notifications** | List, mark as read |
| **My Profile** | Edit name, age, gender, address; change password |

## 6. Admin Panel

| Module | Features |
|--------|----------|
| **Dashboard** | Cards: doctors, patients, today's appointments, pending appointments; latest appointments; unread notifications |
| **Appointments** | List with filters (date, doctor, status, search by name / mobile / code); view details; **confirm / complete / cancel**; delete; **add appointment manually** (for phone/walk-in patients) |
| **Doctors** | Add / edit / delete / activate-deactivate; photo upload; department, fee, qualification, bio |
| **Doctor Schedules** | Per doctor: working days, start/end time, **slot minutes (default 10)** |
| **Departments** | CRUD |
| **Services / Tests** | CRUD (name, category, price, description, active) |
| **Users** | List all users; **create a user or admin by mobile number** (admin sets a starting password); edit, set role (`user` / `admin`), activate/deactivate, reset password; view a patient's appointment history |
| **Messages** | Contact form messages: list, mark read, delete |
| **Reports** | Appointments by date range, by doctor, by status; simple table + totals + print button |
| **Settings (dynamic)** | Stored in the DB and used across the site: clinic name, phone, address, opening hours, about text, default slot minutes, how many days ahead patients can book, max active appointments per booker (default 5), booking on/off switch. Edited from one admin page. |
| **My profile** | Change own name / password |

## 7. Database Tables (preview – detailed in the next step)

`users`, `departments`, `doctors`, `doctor_schedules`, `services`, `appointments`, `notifications`, `contact_messages`, `settings`

## 8. Out of Scope

Online payment, email/SMS, video consultation, prescriptions/medical records, lab report upload, multi-language, fine-grained admin permissions, REST API, advanced security, Gallery/News, guest tracking.

---

### Decisions applied (assumed OK unless you object)
1. **Booking code is not unique across days.** Stored as `booking_date` + `serial_no`, shown as `MC-001`. Admin code search defaults to today's bookings, with an optional date filter.
2. **One patient per slot** per doctor.
3. **Max 5 rule counts only active appointments** (Pending/Confirmed, today or later), so people can book again after visits are done or cancelled.
