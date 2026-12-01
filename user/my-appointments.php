<?php
// My appointments: filter by status, cancel upcoming pending/confirmed ones.
// Filter:  my-appointments.php?status=pending
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_user();

$page_title = 'My Appointments';
$user_id = (int) $_SESSION['user_id'];

// ---- Cancel (form POST) ----
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_id'])) {
    // The WHERE part makes sure it is MY appointment, still active and not in the past
    $changed = db_execute("UPDATE appointments SET status = 'cancelled', cancelled_by = 'user'
        WHERE id = ? AND user_id = ? AND status IN ('pending','confirmed') AND appointment_date >= CURDATE()",
        array((int) post_value('cancel_id'), $user_id));

    if ($changed > 0) {
        $row = db_select_one('SELECT serial_no, patient_name FROM appointments WHERE id = ?', array((int) post_value('cancel_id')));
        notify_admins('Appointment cancelled', booking_code($row['serial_no']) . ' for ' . $row['patient_name'] . ' was cancelled by the patient.', 'admin/appointments.php');
        set_flash('success', 'Your appointment was cancelled.');
    } else {
        set_flash('error', 'This appointment cannot be cancelled.');
    }
    redirect('my-appointments.php');
}

// ---- Filter ----
$status = get_value('status');
$allowed = array('pending', 'confirmed', 'completed', 'cancelled');
if (!in_array($status, $allowed)) {
    $status = '';
}

$sql = 'SELECT appointments.*, doctors.name AS doctor_name
        FROM appointments
        JOIN doctors ON doctors.id = appointments.doctor_id
        WHERE appointments.user_id = ?';
$params = array($user_id);
if ($status != '') {
    $sql .= ' AND appointments.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY appointments.appointment_date DESC, appointments.appointment_time DESC';
$appointments = db_select_all($sql, $params);

$me = db_select_one('SELECT mobile FROM users WHERE id = ?', array($user_id));
$used = count_active_appointments($user_id, $me['mobile']);
$max_active = (int) get_setting('max_active_appointments', 5);
$today = date('Y-m-d');

include 'includes/header.php';
?>

  <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div class="flex flex-wrap gap-2">
      <?php
      $filters = array('' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled');
      foreach ($filters as $value => $label) {
          if ($status == $value) {
              $button = 'btn-primary';
          } else {
              $button = 'btn-outline';
          }
          echo '<a href="my-appointments.php?status=' . $value . '" class="btn ' . $button . ' btn-sm">' . $label . '</a>';
      }
      ?>
    </div>
    <span class="text-sm text-slate-500">Active bookings: <b class="text-blue-700"><?php echo $used; ?> / <?php echo $max_active; ?></b></span>
  </div>

  <div class="card overflow-hidden">
    <?php if (count($appointments) == 0) { ?>
      <p class="p-6 text-sm text-slate-500">No appointments found.</p>
    <?php } else { ?>
    <p class="md:hidden px-4 pt-3 text-xs text-slate-400">Swipe the table sideways to see all columns and the Cancel button.</p>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Code</th><th>Patient</th><th>Doctor</th><th>Date &amp; time</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($appointments as $row) { ?>
          <tr>
            <td class="font-semibold text-blue-700 whitespace-nowrap"><?php echo booking_code($row['serial_no']); ?><div class="text-xs text-slate-400 font-normal">booked <?php echo date('d M', strtotime($row['booking_date'])); ?></div></td>
            <td>
              <div class="font-medium"><?php echo e($row['patient_name']); ?></div>
              <div class="text-xs text-slate-400"><?php echo e($row['patient_age']); ?> / <?php echo ucfirst($row['patient_gender']); ?> · <?php echo ucfirst($row['relation']); ?></div>
              <div class="text-xs text-slate-500 mt-1"><?php echo e($row['reason']); ?></div>
            </td>
            <td><?php echo e($row['doctor_name']); ?></td>
            <td><?php echo format_date($row['appointment_date']); ?><div class="text-xs text-slate-400"><?php echo format_time($row['appointment_time']); ?></div></td>
            <td><?php echo status_badge($row['status']); ?></td>
            <td>
              <?php if (($row['status'] == 'pending' || $row['status'] == 'confirmed') && $row['appointment_date'] >= $today) { ?>
                <form method="post" action="my-appointments.php" data-confirm="Cancel appointment <?php echo booking_code($row['serial_no']); ?>?">
                  <input type="hidden" name="cancel_id" value="<?php echo $row['id']; ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                </form>
              <?php } else { ?>
                <span class="text-xs text-slate-400">—</span>
              <?php } ?>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table></div>
    <?php } ?>
  </div>

<?php include 'includes/footer.php'; ?>
