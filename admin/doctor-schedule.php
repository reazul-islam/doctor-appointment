<?php
// Admin: working days, times and slot length of one doctor:  doctor-schedule.php?doctor_id=3
// One row per weekday in doctor_schedules (0 = Sunday ... 6 = Saturday).
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$doctor_id = 0;
if (isset($_GET['doctor_id'])) {
    $doctor_id = (int) $_GET['doctor_id'];
}
$doctor = db_select_one('SELECT * FROM doctors WHERE id = ?', array($doctor_id));
if ($doctor == null) {
    set_flash('error', 'Doctor not found.');
    redirect('doctors.php');
}

$page_title = 'Schedule';
$default_slot = (int) get_setting('default_slot_minutes', 10);

// The clinic week starts on Saturday
$day_order = array(6, 0, 1, 2, 3, 4, 5);

// What is saved now: $saved[day number] = row
$saved = array();
$rows = db_select_all('SELECT * FROM doctor_schedules WHERE doctor_id = ?', array($doctor_id));
foreach ($rows as $row) {
    $saved[$row['day_of_week']] = $row;
}

// Values for the form: saved values, or sensible defaults for a new day
$days = array();
foreach ($day_order as $day) {
    $days[$day] = array('working' => 0, 'start' => '17:00', 'end' => '21:00', 'slot' => $default_slot);
    if (isset($saved[$day])) {
        $days[$day]['working'] = $saved[$day]['is_active'];
        $days[$day]['start'] = substr($saved[$day]['start_time'], 0, 5);
        $days[$day]['end'] = substr($saved[$day]['end_time'], 0, 5);
        $days[$day]['slot'] = $saved[$day]['slot_minutes'];
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Read the form, then check every working day before saving anything
    foreach ($day_order as $day) {
        $days[$day]['working'] = 0;
        if (isset($_POST['working'][$day])) {
            $days[$day]['working'] = 1;
        }
        $days[$day]['start'] = $_POST['start'][$day];
        $days[$day]['end'] = $_POST['end'][$day];
        $days[$day]['slot'] = $_POST['slot'][$day];

        if ($days[$day]['working'] == 1) {
            if (!preg_match('/^\d{2}:\d{2}$/', $days[$day]['start']) || !preg_match('/^\d{2}:\d{2}$/', $days[$day]['end'])) {
                $error = day_name($day) . ': please enter the start and end time.';
            } elseif ($days[$day]['end'] <= $days[$day]['start']) {
                $error = day_name($day) . ': the end time must be after the start time.';
            } elseif (!is_numeric($days[$day]['slot']) || $days[$day]['slot'] < 1 || $days[$day]['slot'] > 120) {
                $error = day_name($day) . ': slot length must be between 1 and 120 minutes.';
            }
        }
    }

    if ($error == '') {
        foreach ($day_order as $day) {
            if (isset($saved[$day])) {
                // The row exists: update it (a day that is switched off keeps its times, only is_active = 0)
                if ($days[$day]['working'] == 1) {
                    db_execute('UPDATE doctor_schedules SET start_time = ?, end_time = ?, slot_minutes = ?, is_active = 1 WHERE id = ?',
                        array($days[$day]['start'] . ':00', $days[$day]['end'] . ':00', (int) $days[$day]['slot'], $saved[$day]['id']));
                } else {
                    db_execute('UPDATE doctor_schedules SET is_active = 0 WHERE id = ?', array($saved[$day]['id']));
                }
            } elseif ($days[$day]['working'] == 1) {
                db_insert('INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_minutes) VALUES (?, ?, ?, ?, ?)',
                    array($doctor_id, $day, $days[$day]['start'] . ':00', $days[$day]['end'] . ':00', (int) $days[$day]['slot']));
            }
        }
        set_flash('success', 'Schedule saved.');
        redirect('doctor-schedule.php?doctor_id=' . $doctor_id);
    }
}

include 'includes/header.php';
?>

  <div class="card p-6 max-w-4xl">
    <div class="flex items-center gap-4 mb-5">
      <?php echo doctor_avatar($doctor, 'w-12 h-12 text-base'); ?>
      <div>
        <div class="font-bold text-slate-800"><?php echo e($doctor['name']); ?></div>
        <div class="text-sm text-slate-500">Set working days, time and slot length. Default slot: <?php echo $default_slot; ?> minutes.</div>
      </div>
    </div>

    <?php if ($error != '') { ?>
      <div class="mb-4 px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
    <?php } ?>

    <form method="post" action="doctor-schedule.php?doctor_id=<?php echo $doctor_id; ?>">
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Working?</th><th>Day</th><th>Start time</th><th>End time</th><th>Slot (minutes)</th></tr></thead>
        <tbody>
          <?php foreach ($day_order as $day) { ?>
            <tr>
              <td><input type="checkbox" name="working[<?php echo $day; ?>]" value="1" class="w-4 h-4 accent-blue-600" <?php if ($days[$day]['working'] == 1) { echo 'checked'; } ?>></td>
              <td class="font-medium"><?php echo day_name($day); ?></td>
              <td><input type="time" name="start[<?php echo $day; ?>]" value="<?php echo e($days[$day]['start']); ?>" class="input"></td>
              <td><input type="time" name="end[<?php echo $day; ?>]" value="<?php echo e($days[$day]['end']); ?>" class="input"></td>
              <td><input type="number" name="slot[<?php echo $day; ?>]" value="<?php echo e($days[$day]['slot']); ?>" min="1" max="120" class="input w-24"></td>
            </tr>
          <?php } ?>
        </tbody>
      </table></div>
      <div class="flex gap-3 mt-5">
        <button type="submit" class="btn btn-primary">Save schedule</button>
        <a href="doctors.php" class="btn btn-outline">Back to doctors</a>
      </div>
    </form>
  </div>

<?php include 'includes/footer.php'; ?>
