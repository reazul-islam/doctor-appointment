<?php
// Admin: all appointments with filters, and confirm / complete / cancel / delete.
// Filters (GET): search, date, doctor, status
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Appointments';

// One small button that sends the action to this page (with an optional "Are you sure?")
function action_button($id, $action, $label, $style, $confirm) {
    $attribute = '';
    if ($confirm != '') {
        $attribute = ' data-confirm="' . e($confirm) . '"';
    }
    return '<form method="post" action="appointments.php?' . e(current_query_string()) . '"' . $attribute . '>'
        . '<input type="hidden" name="id" value="' . (int) $id . '">'
        . '<input type="hidden" name="action" value="' . $action . '">'
        . '<button type="submit" class="btn ' . $style . ' btn-sm">' . $label . '</button>'
        . '</form>';
}

// ---- Actions (form POST). After saving we come back to the same filtered list. ----
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int) post_value('id');
    $action = post_value('action');

    $row = db_select_one('SELECT * FROM appointments WHERE id = ?', array($id));
    if ($row != null) {
        $code = booking_code($row['serial_no']);
        $new_status = '';
        $done = 0;

        if ($action == 'confirm') {
            $done = db_execute("UPDATE appointments SET status = 'confirmed' WHERE id = ? AND status = 'pending'", array($id));
            $new_status = 'confirmed';
        } elseif ($action == 'complete') {
            $done = db_execute("UPDATE appointments SET status = 'completed' WHERE id = ? AND status = 'confirmed'", array($id));
            $new_status = 'completed';
        } elseif ($action == 'cancel') {
            $done = db_execute("UPDATE appointments SET status = 'cancelled', cancelled_by = 'admin' WHERE id = ? AND status IN ('pending','confirmed')", array($id));
            $new_status = 'cancelled';
        } elseif ($action == 'delete') {
            $done = db_execute('DELETE FROM appointments WHERE id = ?', array($id));
            set_flash('success', 'Appointment ' . $code . ' was deleted.');
        }

        if ($new_status != '' && $done > 0) {
            set_flash('success', 'Appointment ' . $code . ' is now ' . $new_status . '.');
            // Registered users get a notification (guests have no account)
            if ($row['user_id'] != null) {
                add_notification($row['user_id'], 'Appointment ' . $new_status,
                    'Your appointment ' . $code . ' for ' . $row['patient_name'] . ' was ' . $new_status . ' by the clinic.', 'user/my-appointments.php');
            }
        } elseif ($new_status != '') {
            set_flash('error', 'This change is not possible for the current status.');
        }
    }
    redirect('appointments.php?' . current_query_string());
}

// ---- Filters ----
$search = get_value('search');
$date = get_value('date');
$doctor_id = (int) get_value('doctor');
$status = get_value('status');
if (!in_array($status, array('pending', 'confirmed', 'completed', 'cancelled'))) {
    $status = '';
}
// A date must look like 2026-12-31, otherwise it is ignored
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = '';
}

$sql = 'SELECT appointments.*, doctors.name AS doctor_name
        FROM appointments
        JOIN doctors ON doctors.id = appointments.doctor_id
        WHERE 1 = 1';
$params = array();

// A booking code (MC-001) only means something together with the day it was booked.
// So a code search looks at today's bookings, or at the booking day chosen in the date box.
$is_code_search = preg_match('/^MC-?(\d+)$/i', $search, $match) == 1;
if ($is_code_search) {
    $booked_on = date('Y-m-d');
    if ($date != '') {
        $booked_on = $date;
    }
    $sql .= ' AND appointments.serial_no = ? AND appointments.booking_date = ?';
    $params[] = (int) $match[1];
    $params[] = $booked_on;
} else {
    if ($search != '') {
        $sql .= ' AND (appointments.patient_name LIKE ? OR appointments.contact_mobile LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    if ($date != '') {
        $sql .= ' AND appointments.appointment_date = ?';
        $params[] = $date;
    }
}
if ($doctor_id > 0) {
    $sql .= ' AND appointments.doctor_id = ?';
    $params[] = $doctor_id;
}
if ($status != '') {
    $sql .= ' AND appointments.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY appointments.appointment_date DESC, appointments.appointment_time DESC LIMIT 200';

$appointments = db_select_all($sql, $params);
$doctor_list = db_select_all('SELECT id, name FROM doctors ORDER BY name');

include 'includes/header.php';
?>

  <form method="get" action="appointments.php" class="card p-4 grid gap-3 md:grid-cols-6 mb-5">
    <input name="search" value="<?php echo e($search); ?>" class="input md:col-span-2" placeholder="Search name, mobile or code (MC-001)">
    <input type="date" name="date" value="<?php echo e($date); ?>" class="input">
    <select name="doctor" class="input">
      <option value="0">All doctors</option>
      <?php foreach ($doctor_list as $doctor) { ?>
        <option value="<?php echo $doctor['id']; ?>" <?php if ($doctor['id'] == $doctor_id) { echo 'selected'; } ?>><?php echo e($doctor['name']); ?></option>
      <?php } ?>
    </select>
    <select name="status" class="input">
      <option value="">All status</option>
      <?php foreach (array('pending', 'confirmed', 'completed', 'cancelled') as $option) { ?>
        <option value="<?php echo $option; ?>" <?php if ($status == $option) { echo 'selected'; } ?>><?php echo ucfirst($option); ?></option>
      <?php } ?>
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
  </form>

  <div class="flex justify-between items-center mb-3">
    <p class="text-sm text-slate-500">
      Showing <?php echo count($appointments); ?> appointments ·
      <?php if ($is_code_search) { ?>code search looks at bookings made on <?php echo format_date($booked_on); ?> (use the date box to change the day)<?php } else { ?>the date box filters the appointment day<?php } ?>
    </p>
    <a href="appointment-add.php" class="btn btn-primary btn-sm"><i class="icofont-plus-circle"></i> Add appointment</a>
  </div>

  <div class="card overflow-hidden">
    <?php if (count($appointments) == 0) { ?>
      <p class="p-6 text-sm text-slate-500">No appointments found.</p>
    <?php } else { ?>
    <p class="md:hidden px-4 pt-3 text-xs text-slate-400">Swipe the table sideways to see all columns and the action buttons.</p>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Code</th><th>Patient</th><th>Contact</th><th>Doctor</th><th>Date &amp; time</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($appointments as $row) { ?>
          <tr>
            <td class="font-semibold text-blue-700 whitespace-nowrap"><?php echo booking_code($row['serial_no']); ?><div class="text-[11px] text-slate-400 font-normal"><?php echo date('d M', strtotime($row['booking_date'])); ?></div></td>
            <td>
              <div class="font-medium"><?php echo e($row['patient_name']); ?></div>
              <div class="text-xs text-slate-400"><?php echo e($row['patient_age']); ?> / <?php echo ucfirst($row['patient_gender']); ?> · <?php echo ucfirst($row['relation']); ?></div>
              <div class="text-xs text-slate-500 mt-1"><?php echo e($row['reason']); ?></div>
            </td>
            <td><?php echo e($row['contact_mobile']); ?><?php if ($row['user_id']) { ?><div class="text-xs text-slate-400">Registered</div><?php } else { ?><div class="text-xs text-amber-600">Guest</div><?php } ?></td>
            <td><?php echo e($row['doctor_name']); ?></td>
            <td><?php echo format_date($row['appointment_date']); ?><div class="text-xs text-slate-400"><?php echo format_time($row['appointment_time']); ?></div></td>
            <td><?php echo status_badge($row['status']); ?><?php if ($row['status'] == 'cancelled' && $row['cancelled_by']) { ?><div class="text-[11px] text-slate-400 mt-1">by <?php echo $row['cancelled_by']; ?></div><?php } ?></td>
            <td>
              <div class="flex flex-wrap gap-1">
                <?php
                // Which buttons make sense for this status
                if ($row['status'] == 'pending') {
                    echo action_button($row['id'], 'confirm', 'Confirm', 'btn-primary', '');
                }
                if ($row['status'] == 'confirmed') {
                    echo action_button($row['id'], 'complete', 'Complete', 'btn-success', '');
                }
                if ($row['status'] == 'pending' || $row['status'] == 'confirmed') {
                    echo action_button($row['id'], 'cancel', 'Cancel', 'btn-outline', 'Cancel appointment ' . booking_code($row['serial_no']) . '?');
                }
                echo action_button($row['id'], 'delete', 'Delete', 'btn-danger', 'Delete appointment ' . booking_code($row['serial_no']) . ' for good?');
                ?>
              </div>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table></div>
    <?php } ?>
  </div>

<?php include 'includes/footer.php'; ?>
