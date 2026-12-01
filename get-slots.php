<?php
// Small JSON endpoint used by assets/js/book-appointment.js (with fetch).
// Example:  get-slots.php?doctor_id=1&date=2026-12-02
// It answers with:  { "schedule": "Sat 05:00 PM - 09:00 PM, ...", "slots": [ {time, label, booked}, ... ] }
require_once 'includes/functions.php';

header('Content-Type: application/json');

$doctor_id = 0;
if (isset($_GET['doctor_id'])) {
    $doctor_id = (int) $_GET['doctor_id'];
}
$date = '';
if (isset($_GET['date'])) {
    $date = $_GET['date'];
}

// A short text like "Sat 05:00 PM - 09:00 PM, Mon 05:00 PM - 09:00 PM"
$schedule_text = '';
$schedules = db_select_all('SELECT * FROM doctor_schedules WHERE doctor_id = ? AND is_active = 1 ORDER BY day_of_week', array($doctor_id));
foreach ($schedules as $schedule) {
    if ($schedule_text != '') {
        $schedule_text .= ', ';
    }
    $schedule_text .= substr(day_name($schedule['day_of_week']), 0, 3) . ' ' . format_time($schedule['start_time']) . ' - ' . format_time($schedule['end_time']);
}

// Only a real date in the form YYYY-MM-DD gets slots
$slots = array();
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && $doctor_id > 0) {
    $slots = get_available_slots($doctor_id, $date);
}

echo json_encode(array('schedule' => $schedule_text, 'slots' => $slots));
