<?php
// Shared helper functions used by every page.
// Every page starts with:  require_once 'includes/functions.php';

require_once __DIR__ . '/../config/db.php';

// Sessions are used for login and flash messages
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// =====================================================
// Small helpers
// =====================================================

// Print text safely inside HTML
function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Build a full link from a project path:  url('login.php')
function url($path) {
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect($address) {
    header('Location: ' . $address);
    exit;
}

// Flash message: shown once on the next page (green = success, red = error)
function set_flash($type, $message) {
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}

function show_flash() {
    if (!isset($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    if ($flash['type'] == 'success') {
        $color = 'bg-green-50 border-green-300 text-green-800';
    } else {
        $color = 'bg-red-50 border-red-300 text-red-800';
    }
    echo '<div class="mb-4 px-4 py-3 rounded-xl border ' . $color . ' text-sm font-medium">' . e($flash['message']) . '</div>';
}

// Valid mobile number: 11 digits starting with 01 (example 01712345678)
function is_valid_mobile($mobile) {
    return preg_match('/^01[0-9]{9}$/', $mobile) == 1;
}

// =====================================================
// Database helpers (mysqli, procedural)
// All queries use ? placeholders:  db_select_all('SELECT * FROM doctors WHERE id = ?', array($id));
// =====================================================

// Prepare + run a query, return the statement
function db_run($sql, $params = array()) {
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if (count($params) > 0) {
        $types = '';
        foreach ($params as $p) {
            if (is_int($p)) {
                $types .= 'i';
            } else {
                $types .= 's';
            }
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

// Return all rows as an array
function db_select_all($sql, $params = array()) {
    $stmt = db_run($sql, $params);
    $result = mysqli_stmt_get_result($stmt);
    $rows = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

// Return the first row, or null if nothing found
function db_select_one($sql, $params = array()) {
    $rows = db_select_all($sql, $params);
    if (count($rows) > 0) {
        return $rows[0];
    }
    return null;
}

// Run INSERT / UPDATE / DELETE, return number of changed rows
function db_execute($sql, $params = array()) {
    $stmt = db_run($sql, $params);
    $changed = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $changed;
}

// Run INSERT, return the new row id
function db_insert($sql, $params = array()) {
    global $conn;
    $stmt = db_run($sql, $params);
    $new_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $new_id;
}

// =====================================================
// Settings (stored in the settings table)
// =====================================================
function get_setting($key, $default = '') {
    static $settings = null;   // loaded once per page
    if ($settings === null) {
        $settings = array();
        $rows = db_select_all('SELECT setting_key, setting_value FROM settings');
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    if (isset($settings[$key])) {
        return $settings[$key];
    }
    return $default;
}

// =====================================================
// Login helpers
// =====================================================
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

// =====================================================
// Formatting helpers
// =====================================================
function format_date($date) {
    return date('d M Y', strtotime($date));
}

function format_time($time) {
    return date('h:i A', strtotime($time));
}

// "5 minutes ago", "3 hours ago", "2 days ago" ... for notifications
function time_ago($datetime) {
    $seconds = time() - strtotime($datetime);
    if ($seconds < 60) {
        return 'Just now';
    }
    if ($seconds < 3600) {
        return floor($seconds / 60) . ' min ago';
    }
    if ($seconds < 86400) {
        return floor($seconds / 3600) . ' hours ago';
    }
    if ($seconds < 604800) {
        return floor($seconds / 86400) . ' days ago';
    }
    return format_date($datetime);
}

// Serial 5 -> MC-005
function booking_code($serial_no) {
    return 'MC-' . str_pad($serial_no, 3, '0', STR_PAD_LEFT);
}

function day_name($number) {
    $days = array('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday');
    return $days[$number];
}

function status_badge($status) {
    $colors = array(
        'pending'   => 'bg-amber-100 text-amber-700',
        'confirmed' => 'bg-blue-100 text-blue-700',
        'completed' => 'bg-green-100 text-green-700',
        'cancelled' => 'bg-red-100 text-red-700',
    );
    return '<span class="px-2.5 py-1 rounded-full text-xs font-semibold ' . $colors[$status] . '">' . ucfirst($status) . '</span>';
}

// Doctor photo, or a round avatar with the doctor's initials when there is no photo
function doctor_avatar($doctor, $size_classes = 'w-16 h-16 text-xl') {
    if (!empty($doctor['photo'])) {
        $file = __DIR__ . '/../assets/images/doctors/' . $doctor['photo'];
        if (file_exists($file)) {
            return '<img src="' . url('assets/images/doctors/' . $doctor['photo']) . '" alt="' . e($doctor['name']) . '" class="' . $size_classes . ' rounded-full object-cover">';
        }
    }
    $name = str_replace('Dr. ', '', $doctor['name']);
    $initials = strtoupper(substr($name, 0, 1));
    return '<div class="' . $size_classes . ' rounded-full bg-gradient-to-br from-blue-500 to-sky-400 text-white font-bold flex items-center justify-center shrink-0">' . $initials . '</div>';
}

// Save an uploaded doctor photo into assets/images/doctors/
// $file is the entry from $_FILES (for example $_FILES['photo']).
// Returns array('ok' => true, 'name' => 'file name')  or  array('ok' => false, 'error' => '...')
function upload_doctor_photo($file) {
    if ($file['error'] != UPLOAD_ERR_OK) {
        return array('ok' => false, 'error' => 'The photo could not be uploaded. Please try again.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return array('ok' => false, 'error' => 'The photo is too big. Maximum size is 2 MB.');
    }

    // Look at the real file, not only its name: it must be a JPG, PNG or WEBP image
    $info = getimagesize($file['tmp_name']);
    $types = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp');
    if ($info === false || !isset($types[$info[2]])) {
        return array('ok' => false, 'error' => 'The photo must be a JPG, PNG or WEBP image.');
    }

    $folder = __DIR__ . '/../assets/images/doctors';
    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }
    $name = 'doctor-' . time() . '-' . rand(1000, 9999) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $name)) {
        return array('ok' => false, 'error' => 'The photo could not be saved on the server.');
    }
    return array('ok' => true, 'name' => $name);
}

// Remove a doctor photo file (used when a photo is replaced or a doctor is deleted)
function delete_doctor_photo($name) {
    if ($name == '') {
        return;
    }
    $path = __DIR__ . '/../assets/images/doctors/' . basename($name);
    if (file_exists($path)) {
        unlink($path);
    }
}

// Is this menu link the current page?
function is_current($file) {
    return basename($_SERVER['PHP_SELF']) == $file;
}

// One link of the sidebar menu in the user/admin panels
function panel_link($file, $icon, $label) {
    if (is_current($file)) {
        $style = 'bg-white/20 text-white';
    } else {
        $style = 'text-blue-100 hover:bg-white/10';
    }
    // $icon is an IcoFont class name, like 'icofont-home'
    return '<a href="' . $file . '" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium ' . $style . '"><i class="' . $icon . ' text-lg"></i>' . $label . '</a>';
}

// =====================================================
// Notifications (saved in the database, no email/SMS)
// =====================================================
function add_notification($user_id, $title, $message, $link = '') {
    db_execute('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)',
        array((int) $user_id, $title, $message, $link));
}

// One notification for every active admin
function notify_admins($title, $message, $link = '') {
    $admins = db_select_all("SELECT id FROM users WHERE role = 'admin' AND is_active = 1");
    foreach ($admins as $admin) {
        add_notification($admin['id'], $title, $message, $link);
    }
}

function count_unread($user_id) {
    $row = db_select_one('SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0', array((int) $user_id));
    return $row['total'];
}

// "Mark as read" buttons on the notifications pages (user panel and admin panel).
// Call it at the top of the page; it redirects back to notifications.php after saving.
function handle_notification_post($user_id) {
    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        return;
    }
    if (isset($_POST['mark_all'])) {
        db_execute('UPDATE notifications SET is_read = 1 WHERE user_id = ?', array((int) $user_id));
    } elseif (isset($_POST['mark_id'])) {
        // user_id in the WHERE: nobody can mark somebody else's notification
        db_execute('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', array((int) $_POST['mark_id'], (int) $user_id));
    }
    redirect('notifications.php');
}

// =====================================================
// Appointment helpers
// =====================================================

// Slots of one doctor on one date. Each slot: time, label, booked (true/false)
// Slots are calculated from the doctor's schedule (start, end, slot_minutes).
function get_available_slots($doctor_id, $date) {
    $slots = array();

    $day = (int) date('w', strtotime($date));   // 0 = Sunday ... 6 = Saturday
    $schedule = db_select_one('SELECT * FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ? AND is_active = 1',
        array((int) $doctor_id, $day));
    if ($schedule == null) {
        return $slots;   // the doctor does not work on this day
    }

    // Times that are already taken (cancelled bookings free the slot)
    $rows = db_select_all("SELECT appointment_time FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status != 'cancelled'",
        array((int) $doctor_id, $date));
    $taken = array();
    foreach ($rows as $row) {
        $taken[] = $row['appointment_time'];
    }

    $step = max(1, (int) $schedule['slot_minutes']) * 60;   // seconds
    $current = strtotime($date . ' ' . $schedule['start_time']);
    $end = strtotime($date . ' ' . $schedule['end_time']);

    while ($current + $step <= $end) {
        if ($current > time()) {   // do not show times that already passed today
            $time = date('H:i:s', $current);
            $slots[] = array(
                'time'   => $time,
                'label'  => date('h:i A', $current),
                'booked' => in_array($time, $taken),
            );
        }
        $current = $current + $step;
    }
    return $slots;
}

// How many active (pending/confirmed, today or later) appointments does this booker have?
// Registered user = counted by account. Guest = counted by mobile number.
function count_active_appointments($user_id, $mobile) {
    $sql = "SELECT COUNT(*) AS total FROM appointments
            WHERE status IN ('pending','confirmed') AND appointment_date >= CURDATE() AND ";
    if ($user_id) {
        $row = db_select_one($sql . 'user_id = ?', array((int) $user_id));
    } else {
        $row = db_select_one($sql . 'user_id IS NULL AND contact_mobile = ?', array($mobile));
    }
    return $row['total'];
}

// Check everything and save a new appointment.
// $data keys: user_id, contact_mobile, patient_name, patient_age, patient_gender,
//             relation, doctor_id, appointment_date, appointment_time, reason
// Returns array('ok' => true, 'id' => .., 'code' => ..)  or  array('ok' => false, 'error' => '...')
function create_appointment($data, $check_limit = true) {
    if ($data['patient_name'] == '') {
        return array('ok' => false, 'error' => 'Please enter the patient name.');
    }
    if (!is_valid_mobile($data['contact_mobile'])) {
        return array('ok' => false, 'error' => 'Please enter a valid mobile number (11 digits, like 01712345678).');
    }
    if ($data['patient_age'] === '' || $data['patient_age'] < 0 || $data['patient_age'] > 120) {
        return array('ok' => false, 'error' => 'Please enter a valid patient age.');
    }

    $doctor = db_select_one('SELECT * FROM doctors WHERE id = ? AND is_active = 1', array((int) $data['doctor_id']));
    if ($doctor == null) {
        return array('ok' => false, 'error' => 'Please choose a doctor.');
    }

    // Date must be between today and "days ahead" from the settings
    $date = $data['appointment_date'];
    if ($date == '' || strtotime($date) === false) {
        return array('ok' => false, 'error' => 'Please choose an appointment date.');
    }
    $max_date = date('Y-m-d', strtotime('+' . (int) get_setting('booking_days_ahead', 30) . ' days'));
    if ($date < date('Y-m-d') || $date > $max_date) {
        return array('ok' => false, 'error' => 'Please choose a date between today and ' . format_date($max_date) . '.');
    }

    // The chosen time must be one of the free slots
    $slot_ok = false;
    $slots = get_available_slots($doctor['id'], $date);
    foreach ($slots as $slot) {
        if ($slot['time'] == $data['appointment_time'] && $slot['booked'] == false) {
            $slot_ok = true;
        }
    }
    if (!$slot_ok) {
        return array('ok' => false, 'error' => 'Sorry, that time slot is not available. Please choose another slot.');
    }

    // Maximum active appointments per booker
    if ($check_limit) {
        $max = (int) get_setting('max_active_appointments', 5);
        $active = count_active_appointments($data['user_id'], $data['contact_mobile']);
        if ($active >= $max) {
            return array('ok' => false, 'error' => 'You already have ' . $active . ' active appointments. The maximum is ' . $max . '.');
        }
    }

    // Today's next serial number (restarts at 1 every day)
    $row = db_select_one('SELECT COALESCE(MAX(serial_no), 0) + 1 AS next_serial FROM appointments WHERE booking_date = CURDATE()');
    $serial = (int) $row['next_serial'];

    $gender = $data['patient_gender'];
    if ($gender == '') {
        $gender = null;
    }

    $id = db_insert("INSERT INTO appointments
        (booking_date, serial_no, user_id, contact_mobile, patient_name, patient_age, patient_gender, relation, doctor_id, appointment_date, appointment_time, reason, status)
        VALUES (CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
        array($serial, $data['user_id'], $data['contact_mobile'], $data['patient_name'], (int) $data['patient_age'], $gender,
              $data['relation'], (int) $doctor['id'], $date, $data['appointment_time'], $data['reason']));

    $code = booking_code($serial);
    notify_admins('New appointment', $code . ' booked for ' . $data['patient_name'] . ' with ' . $doctor['name'] . '.', 'admin/appointments.php');

    return array('ok' => true, 'id' => $id, 'code' => $code);
}

// IcoFont icon for a service category (the services table has no icon column).
// All icon names: https://icofont.com/icons
function service_icon($category) {
    $icons = array(
        'Imaging'   => 'icofont-xray',
        'Cardiac'   => 'icofont-heart-beat',
        'Pathology' => 'icofont-blood-drop',
    );
    $class = 'icofont-microscope';
    if (isset($icons[$category])) {
        $class = $icons[$category];
    }
    return '<i class="' . $class . '"></i>';
}

// IcoFont icon of a department. The departments table stores the class name, like "icofont-heart-beat".
// If the value is empty or not an IcoFont name (for example an old emoji), a hospital icon is shown.
function department_icon($icon) {
    if (!preg_match('/^icofont-[a-z0-9-]+$/', $icon)) {
        $icon = 'icofont-hospital';
    }
    return '<i class="' . $icon . '"></i>';
}
