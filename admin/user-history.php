<?php
// Admin: all appointments of one registered user:  user-history.php?id=2
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}
$user = db_select_one('SELECT * FROM users WHERE id = ?', array($id));
if ($user == null) {
    set_flash('error', 'User not found.');
    redirect('users.php');
}

$page_title = 'Appointment History';

$appointments = db_select_all('SELECT appointments.*, doctors.name AS doctor_name
    FROM appointments
    JOIN doctors ON doctors.id = appointments.doctor_id
    WHERE appointments.user_id = ?
    ORDER BY appointments.appointment_date DESC, appointments.appointment_time DESC', array($id));

include 'includes/header.php';
?>

  <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div>
      <div class="font-bold text-slate-800 text-lg"><?php echo e($user['name']); ?></div>
      <div class="text-sm text-slate-500"><?php echo e($user['mobile']); ?> · <?php echo count($appointments); ?> appointment(s)</div>
    </div>
    <a href="users.php" class="btn btn-outline btn-sm"><i class="icofont-simple-left"></i> Back to users</a>
  </div>

  <div class="card overflow-hidden">
    <?php if (count($appointments) == 0) { ?>
      <p class="p-6 text-sm text-slate-500">This user has no appointments yet.</p>
    <?php } else { ?>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Code</th><th>Patient</th><th>Doctor</th><th>Date &amp; time</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($appointments as $row) { ?>
          <tr>
            <td class="font-semibold text-blue-700"><?php echo booking_code($row['serial_no']); ?><div class="text-[11px] text-slate-400 font-normal"><?php echo date('d M Y', strtotime($row['booking_date'])); ?></div></td>
            <td>
              <div class="font-medium"><?php echo e($row['patient_name']); ?></div>
              <div class="text-xs text-slate-400"><?php echo e($row['patient_age']); ?> / <?php echo ucfirst($row['patient_gender']); ?> · <?php echo ucfirst($row['relation']); ?></div>
              <div class="text-xs text-slate-500 mt-1"><?php echo e($row['reason']); ?></div>
            </td>
            <td><?php echo e($row['doctor_name']); ?></td>
            <td><?php echo format_date($row['appointment_date']); ?><div class="text-xs text-slate-400"><?php echo format_time($row['appointment_time']); ?></div></td>
            <td><?php echo status_badge($row['status']); ?></td>
          </tr>
        <?php } ?>
      </tbody>
    </table></div>
    <?php } ?>
  </div>

<?php include 'includes/footer.php'; ?>
