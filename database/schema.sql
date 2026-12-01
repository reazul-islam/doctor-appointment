-- =====================================================
-- MediCare Clinic - Doctor Appointment System
-- Database schema + sample data (MySQL / MariaDB)
-- Import this file in phpMyAdmin or run: mysql -u root < schema.sql
-- =====================================================

DROP DATABASE IF EXISTS medicare_db;
CREATE DATABASE medicare_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE medicare_db;

-- -----------------------------------------------------
-- 1. users : patients (role = user) and staff (role = admin)
--    Login is by MOBILE NUMBER only. There is no email.
-- -----------------------------------------------------
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    mobile      VARCHAR(15)  NOT NULL UNIQUE,          -- used to log in
    password    VARCHAR(255) NOT NULL,                 -- password_hash() result
    role        ENUM('user','admin') NOT NULL DEFAULT 'user',
    age         INT NULL,
    gender      ENUM('male','female','other') NULL,
    address     VARCHAR(255) NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,         -- 1 = can log in, 0 = blocked
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------------
-- 2. departments : Cardiology, Neurology, ...
-- -----------------------------------------------------
CREATE TABLE departments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description TEXT NULL,
    icon        VARCHAR(50) NULL,                      -- an IcoFont class name, e.g. icofont-heart-beat (icofont.com/icons)
    is_active   TINYINT(1) NOT NULL DEFAULT 1
);

-- -----------------------------------------------------
-- 3. doctors : each doctor belongs to one department
-- -----------------------------------------------------
CREATE TABLE doctors (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    department_id    INT NOT NULL,
    name             VARCHAR(100) NOT NULL,
    photo            VARCHAR(255) NULL,                -- file name inside assets/images/doctors/
    qualification    VARCHAR(255) NULL,                -- e.g. MBBS, FCPS
    specialization   VARCHAR(150) NULL,
    experience_years INT NOT NULL DEFAULT 0,
    fee              DECIMAL(10,2) NOT NULL DEFAULT 0,
    bio              TEXT NULL,
    is_active        TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (department_id) REFERENCES departments(id)
);

-- -----------------------------------------------------
-- 4. doctor_schedules : working time of a doctor on one weekday
--    slot_minutes is flexible per doctor (default 10).
--    Slots are NOT stored; PHP calculates them from
--    start_time, end_time and slot_minutes.
-- -----------------------------------------------------
CREATE TABLE doctor_schedules (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id    INT NOT NULL,
    day_of_week  TINYINT NOT NULL,                     -- 0 = Sunday, 1 = Monday ... 6 = Saturday (same as PHP date('w'))
    start_time   TIME NOT NULL,
    end_time     TIME NOT NULL,
    slot_minutes INT NOT NULL DEFAULT 10,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY one_row_per_day (doctor_id, day_of_week),
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- -----------------------------------------------------
-- 5. services : diagnostic tests and other services
-- -----------------------------------------------------
CREATE TABLE services (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    category    VARCHAR(50)  NOT NULL,                 -- Imaging, Pathology, Cardiac ...
    description TEXT NULL,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1
);

-- -----------------------------------------------------
-- 6. appointments
--    * The BOOKER and the PATIENT can be different people.
--      - booker  : user_id (registered) or just contact_mobile (guest)
--      - patient : patient_name, patient_age, patient_gender, relation
--    * Booking code = "MC-" + serial_no (3 digits). The serial
--      restarts at 001 every day, so the real key is
--      (booking_date + serial_no).
--    * Double booking (same doctor + date + time) is checked in PHP,
--      not by a UNIQUE key, so a cancelled slot can be booked again.
-- -----------------------------------------------------
CREATE TABLE appointments (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    booking_date     DATE NOT NULL,                    -- the day the booking was made
    serial_no        INT NOT NULL,                     -- 1, 2, 3 ... restarts every day
    user_id          INT NULL,                         -- NULL = guest booking
    contact_mobile   VARCHAR(15) NOT NULL,             -- booker's number; the clinic calls this
    patient_name     VARCHAR(100) NOT NULL,
    patient_age      INT NULL,
    patient_gender   ENUM('male','female','other') NULL,
    relation         ENUM('self','father','mother','child','spouse','other') NOT NULL DEFAULT 'self',
    doctor_id        INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason           TEXT NULL,
    status           ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
    cancelled_by     ENUM('user','admin') NULL,        -- who cancelled it
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_serial_per_day (booking_date, serial_no),
    INDEX idx_slot (doctor_id, appointment_date, appointment_time),
    INDEX idx_booker_mobile (contact_mobile),
    INDEX idx_user (user_id),
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id)
);

-- -----------------------------------------------------
-- 7. notifications : database notifications (no email / SMS)
--    One row per receiver. To notify all admins, insert one row
--    for each admin user.
-- -----------------------------------------------------
CREATE TABLE notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,                           -- who receives it
    title      VARCHAR(150) NOT NULL,
    message    VARCHAR(255) NOT NULL,
    link       VARCHAR(255) NULL,                      -- page to open when clicked
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_receiver (user_id, is_read),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- -----------------------------------------------------
-- 8. contact_messages : messages from the Contact Us form
-- -----------------------------------------------------
CREATE TABLE contact_messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    mobile     VARCHAR(15)  NOT NULL,
    subject    VARCHAR(150) NULL,
    message    TEXT NOT NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------------
-- 9. settings : dynamic key/value settings
--    Read with get_setting('clinic_name') in PHP.
-- -----------------------------------------------------
CREATE TABLE settings (
    setting_key   VARCHAR(50) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    label         VARCHAR(100) NOT NULL                -- shown on the admin settings page
);


-- =====================================================
-- SAMPLE DATA
-- =====================================================

-- Settings
INSERT INTO settings (setting_key, setting_value, label) VALUES
('clinic_name',            'MediCare Clinic & Diagnostic Center', 'Clinic name'),
('clinic_tagline',         'Caring for your health, every day',   'Tagline'),
('clinic_phone',           '01711-000000',                        'Clinic phone'),
('clinic_address',         '123 Health Avenue, Dhaka',            'Address'),
('opening_hours',          'Sat - Thu: 8:00 AM - 10:00 PM',       'Opening hours'),
('about_text',             'MediCare is a trusted diagnostic center with experienced doctors and modern equipment.', 'About text'),
('default_slot_minutes',   '10',                                  'Default slot length (minutes)'),
('booking_days_ahead',     '30',                                  'How many days ahead a patient can book'),
('max_active_appointments','5',                                   'Max active appointments per booker'),
('booking_enabled',        '1',                                   'Online booking on (1) / off (0)');

-- Users. Admin login:  mobile 01700000000  /  password "password"
-- (the long text is the password_hash() of "password")
INSERT INTO users (name, mobile, password, role, age, gender) VALUES
('Clinic Admin', '01700000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, NULL),
('Rahim Uddin',  '01800000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  35, 'male'),
('Salma Akter',  '01800000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  28, 'female');

-- Departments
INSERT INTO departments (name, description, icon) VALUES
('Cardiology',       'Heart and blood vessel care.',              'icofont-heart-beat'),
('Neurology',        'Brain, spine and nerve disorders.',         'icofont-brain-alt'),
('Pediatrics',       'Healthcare for babies and children.',       'icofont-baby'),
('Orthopedics',      'Bones, joints and muscles.',                'icofont-bone'),
('Gynecology',       'Women''s health and pregnancy care.',       'icofont-female'),
('General Medicine', 'General check-ups and common illnesses.',   'icofont-stethoscope-alt');

-- Doctors
INSERT INTO doctors (department_id, name, qualification, specialization, experience_years, fee, bio) VALUES
(1, 'Dr. Anwar Hossain',  'MBBS, FCPS (Medicine), MD (Cardiology)', 'Heart Specialist',        15, 1000, 'Experienced cardiologist treating heart disease and high blood pressure.'),
(1, 'Dr. Farhana Islam',  'MBBS, MD (Cardiology)',                  'Interventional Cardiology', 9,  800, 'Focuses on heart failure and preventive cardiology.'),
(2, 'Dr. Kamal Ahmed',    'MBBS, FCPS, MD (Neurology)',             'Neurologist',             12, 1000, 'Treats headache, stroke, epilepsy and nerve problems.'),
(3, 'Dr. Nusrat Jahan',   'MBBS, DCH',                              'Child Specialist',         8,  600, 'Friendly pediatrician for newborns and children.'),
(4, 'Dr. Mizanur Rahman', 'MBBS, MS (Orthopedics)',                 'Orthopedic Surgeon',      14,  900, 'Treats fractures, joint pain and sports injuries.'),
(5, 'Dr. Shirin Sultana', 'MBBS, FCPS (Gynecology)',                'Gynecologist',            11,  800, 'Pregnancy care and women''s health.'),
(6, 'Dr. Habibur Rahman', 'MBBS, MD (Medicine)',                    'General Physician',        7,  500, 'General check-ups, fever, diabetes and more.'),
(6, 'Dr. Tania Sharmin',  'MBBS, BCS (Health)',                     'General Physician',        5,  400, 'Primary care and health screening.');

-- Doctor schedules (day_of_week: 0 = Sunday ... 6 = Saturday). Default slot = 10 minutes.
INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_minutes) VALUES
-- Dr. Anwar Hossain : Sat, Mon, Wed  5 PM - 9 PM
(1, 6, '17:00:00', '21:00:00', 10),
(1, 1, '17:00:00', '21:00:00', 10),
(1, 3, '17:00:00', '21:00:00', 10),
-- Dr. Farhana Islam : Sun, Tue, Thu  10 AM - 2 PM, 15 minute slots
(2, 0, '10:00:00', '14:00:00', 15),
(2, 2, '10:00:00', '14:00:00', 15),
(2, 4, '10:00:00', '14:00:00', 15),
-- Dr. Kamal Ahmed : Sat, Sun, Tue  4 PM - 8 PM, 20 minute slots
(3, 6, '16:00:00', '20:00:00', 20),
(3, 0, '16:00:00', '20:00:00', 20),
(3, 2, '16:00:00', '20:00:00', 20),
-- Dr. Nusrat Jahan : Sat - Thu  9 AM - 1 PM
(4, 6, '09:00:00', '13:00:00', 10),
(4, 0, '09:00:00', '13:00:00', 10),
(4, 1, '09:00:00', '13:00:00', 10),
(4, 2, '09:00:00', '13:00:00', 10),
(4, 3, '09:00:00', '13:00:00', 10),
(4, 4, '09:00:00', '13:00:00', 10),
-- Dr. Mizanur Rahman : Mon, Wed, Thu  6 PM - 9 PM
(5, 1, '18:00:00', '21:00:00', 10),
(5, 3, '18:00:00', '21:00:00', 10),
(5, 4, '18:00:00', '21:00:00', 10),
-- Dr. Shirin Sultana : Sun, Tue, Thu  3 PM - 7 PM
(6, 0, '15:00:00', '19:00:00', 10),
(6, 2, '15:00:00', '19:00:00', 10),
(6, 4, '15:00:00', '19:00:00', 10),
-- Dr. Habibur Rahman : Sat - Thu  4 PM - 10 PM
(7, 6, '16:00:00', '22:00:00', 10),
(7, 0, '16:00:00', '22:00:00', 10),
(7, 1, '16:00:00', '22:00:00', 10),
(7, 2, '16:00:00', '22:00:00', 10),
(7, 3, '16:00:00', '22:00:00', 10),
(7, 4, '16:00:00', '22:00:00', 10),
-- Dr. Tania Sharmin : Sat - Thu  9 AM - 3 PM
(8, 6, '09:00:00', '15:00:00', 10),
(8, 0, '09:00:00', '15:00:00', 10),
(8, 1, '09:00:00', '15:00:00', 10),
(8, 2, '09:00:00', '15:00:00', 10),
(8, 3, '09:00:00', '15:00:00', 10),
(8, 4, '09:00:00', '15:00:00', 10);

-- Services
INSERT INTO services (name, category, description, price) VALUES
('X-Ray',                 'Imaging',   'Digital X-ray of chest, bones and joints.',  500),
('Ultrasonography (USG)', 'Imaging',   'Whole abdomen and pregnancy ultrasound.',    1200),
('CT Scan',               'Imaging',   'Detailed cross-section body images.',        6000),
('MRI',                   'Imaging',   'High resolution MRI scan.',                  9000),
('ECG',                   'Cardiac',   'Electrocardiogram heart rhythm test.',       300),
('Echocardiogram',        'Cardiac',   'Ultrasound of the heart.',                   2000),
('Complete Blood Count',  'Pathology', 'CBC - basic blood test.',                    400),
('Blood Sugar (FBS/RBS)', 'Pathology', 'Fasting or random blood sugar.',             150),
('Lipid Profile',         'Pathology', 'Cholesterol and triglyceride test.',         900),
('Urine R/E',             'Pathology', 'Routine urine examination.',                 200),
('Thyroid Profile',       'Pathology', 'TSH, T3 and T4 tests.',                      1500),
('Health Check-up Package','Package',  'CBC, sugar, lipid, urine, ECG and doctor consultation.', 3500);

-- Sample appointments (dates are relative to today so the demo always looks fresh)
-- 1) Registered user booked for himself
-- 2) Registered user booked for his mother
-- 3) Guest booking (user_id is NULL)
-- 4) An old completed appointment
INSERT INTO appointments
(booking_date, serial_no, user_id, contact_mobile, patient_name, patient_age, patient_gender, relation, doctor_id, appointment_date, appointment_time, reason, status, cancelled_by)
VALUES
(CURDATE(), 1, 2,    '01800000001', 'Rahim Uddin',    35, 'male',   'self',   7, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00:00', 'Fever for 3 days',      'pending',   NULL),
(CURDATE(), 2, 2,    '01800000001', 'Amena Begum',    62, 'female', 'mother', 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '17:10:00', 'Chest pain, check-up',  'confirmed', NULL),
(CURDATE(), 3, NULL, '01911111111', 'Karim Mia',      45, 'male',   'self',   5, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '18:00:00', 'Knee pain',             'pending',   NULL),
(DATE_SUB(CURDATE(), INTERVAL 10 DAY), 1, 3, '01800000002', 'Salma Akter', 28, 'female', 'self', 6, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '15:30:00', 'Regular check-up', 'completed', NULL);

-- Sample notifications
INSERT INTO notifications (user_id, title, message, link) VALUES
(1, 'New appointment', 'MC-001 booked for Rahim Uddin with Dr. Habibur Rahman.', 'admin/appointments.php'),
(1, 'New appointment', 'MC-003 booked for Karim Mia (guest) with Dr. Mizanur Rahman.', 'admin/appointments.php'),
(2, 'Appointment confirmed', 'Your appointment MC-002 for Amena Begum was confirmed.', 'user/my-appointments.php');

-- Sample contact message
INSERT INTO contact_messages (name, mobile, subject, message) VALUES
('Jamal Hossain', '01922222222', 'Test report time', 'What time can I collect my blood test report?');
