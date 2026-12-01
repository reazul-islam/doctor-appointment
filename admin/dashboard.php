<?php
// Admin dashboard: key numbers, latest appointments, quick actions
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Dashboard';

$doctors  = db_select_one('SELECT COUNT(*) AS total FROM doctors WHERE is_active = 1');
$patients = db_select_one("SELECT COUNT(*) AS total FROM users WHERE role = 'user'");
$today    = db_select_one("SELECT COUNT(*) AS total FROM appointments WHERE appointment_date = CURDATE() AND status != 'cancelled'");
$pending  = db_select_one("SELECT COUNT(*) AS total FROM appointments WHERE status = 'pending'");
$messages = db_select_one('SELECT COUNT(*) AS total FROM contact_messages WHERE is_read = 0');

$latest = db_select_all('SELECT appointments.*, doctors.name AS doctor_name
    FROM appointments
    JOIN doctors ON doctors.id = appointments.doctor_id
    ORDER BY appointments.id DESC
    LIMIT 5');

// Appointments by status (for the small bars)
$status_list = array(
    'pending'   => 'bg-amber-400',
    'confirmed' => 'bg-blue-500',
    'completed' => 'bg-green-500',
    'cancelled' => 'bg-red-400',
);
$status_counts = array();
$all_total = 0;
foreach ($status_list as $status => $color) {
    $row = db_select_one('SELECT COUNT(*) AS total FROM appointments WHERE status = ?', array($status));
    $status_counts[$status] = $row['total'];
    $all_total = $all_total + $row['total'];
}

include 'includes/header.php';
?>

  <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl"><i class="icofont-doctor"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $doctors['total']; ?></div><div class="text-sm text-slate-500">Doctors</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-2xl"><i class="icofont-users-alt-4"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $patients['total']; ?></div><div class="text-sm text-slate-500">Registered patients</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-green-50 text-green-600 flex items-center justify-center text-2xl"><i class="icofont-calendar"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $today['total']; ?></div><div class="text-sm text-slate-500">Today's appointments</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-2xl"><i class="icofont-hour-glass"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $pending['total']; ?></div><div class="text-sm text-slate-500">Pending appointments</div></div></div>
  </div>

  <div class="grid xl:grid-cols-3 gap-6 mt-6">
    <div class="card xl:col-span-2 overflow-hidden">
      <div class="p-6 pb-3 flex justify-between items-center"><h3 class="font-bold text-slate-800">Latest appointments</h3><a href="appointments.php" class="text-sm text-blue-600 font-semibold">View all</a></div>
      <?php if (count($latest) == 0) { ?>
        <p class="px-6 pb-6 text-sm text-slate-500">No appointments yet.</p>
      <?php } else { ?>
        <div class="overflow-x-auto"><table class="tbl">
          <thead><tr><th>Code</th><th>Patient</th><th>Contact</th><th>Doctor</th><th>Date &amp; time</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($latest as $row) { ?>
              <tr>
                <td class="font-semibold text-blue-700 whitespace-nowrap"><?php echo booking_code($row['serial_no']); ?><div class="text-[11px] text-slate-400 font-normal"><?php echo date('d M', strtotime($row['booking_date'])); ?></div></td>
                <td><div class="font-medium"><?php echo e($row['patient_name']); ?></div><div class="text-xs text-slate-400"><?php echo e($row['patient_age']); ?> / <?php echo ucfirst($row['patient_gender']); ?> · <?php echo ucfirst($row['relation']); ?></div></td>
                <td><?php echo e($row['contact_mobile']); ?><?php if ($row['user_id']) { ?><div class="text-xs text-slate-400">Registered</div><?php } else { ?><div class="text-xs text-amber-600">Guest</div><?php } ?></td>
                <td><?php echo e($row['doctor_name']); ?></td>
                <td><?php echo format_date($row['appointment_date']); ?><div class="text-xs text-slate-400"><?php echo format_time($row['appointment_time']); ?></div></td>
                <td><?php echo status_badge($row['status']); ?></td>
              </tr>
            <?php } ?>
          </tbody>
        </table></div>
      <?php } ?>
    </div>

    <div class="space-y-6">
      <div class="card p-6">
        <h3 class="font-bold text-slate-800 mb-4">Quick actions</h3>
        <div class="grid grid-cols-2 gap-3 text-sm font-medium text-center">
          <a href="appointment-add.php" class="rounded-xl bg-blue-50 text-blue-700 p-4 hover:bg-blue-100"><i class="icofont-plus-circle text-2xl"></i><br>Add appointment</a>
          <a href="doctors.php" class="rounded-xl bg-blue-50 text-blue-700 p-4 hover:bg-blue-100"><i class="icofont-doctor text-2xl"></i><br>Doctors</a>
          <a href="reports.php" class="rounded-xl bg-blue-50 text-blue-700 p-4 hover:bg-blue-100"><i class="icofont-chart-bar-graph text-2xl"></i><br>Reports</a>
          <a href="messages.php" class="rounded-xl bg-blue-50 text-blue-700 p-4 hover:bg-blue-100"><i class="icofont-envelope text-2xl"></i><br>Messages (<?php echo $messages['total']; ?>)</a>
        </div>
      </div>

      <div class="card p-6">
        <h3 class="font-bold text-slate-800 mb-4">Appointments by status</h3>
        <?php foreach ($status_list as $status => $color) { ?>
          <?php
          $percent = 0;
          if ($all_total > 0) {
              $percent = round($status_counts[$status] * 100 / $all_total);
          }
          ?>
          <div class="mb-3">
            <div class="flex justify-between text-sm"><span><?php echo ucfirst($status); ?></span><b><?php echo $status_counts[$status]; ?></b></div>
            <div class="h-2 bg-slate-100 rounded-full mt-1"><div class="h-2 rounded-full <?php echo $color; ?>" style="width:<?php echo $percent; ?>%"></div></div>
          </div>
        <?php } ?>
      </div>
    </div>
  </div>

<?php include 'includes/footer.php'; ?>
