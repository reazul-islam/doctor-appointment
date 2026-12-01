<?php
// Appointment helpers: free time slots, the booking limit and saving a new appointment.
// This file is loaded by includes/functions.php, so every page can use these functions.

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
    // Two visitors can press "Confirm" at the very same moment. Without a lock both of them would
    // see the slot as free (and get the same booking code). So only ONE booking is saved at a time:
    // GET_LOCK waits until the other booking has finished (at most 10 seconds).
    $lock = db_select_one("SELECT GET_LOCK('medicare_booking', 10) AS got");
    if ($lock['got'] != 1) {
        return array('ok' => false, 'error' => 'The system is busy right now. Please try again in a moment.');
    }

    $result = save_appointment($data, $check_limit);

    db_select_one("SELECT RELEASE_LOCK('medicare_booking') AS released");
    return $result;
}

// The checks and the INSERT. Do not call this directly: use create_appointment(), which adds the lock.
function save_appointment($data, $check_limit) {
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
