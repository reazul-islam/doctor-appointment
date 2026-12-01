<?php
// Admin: appointment report for a date range (appointment day), with totals and a print button.
// Filters (GET): from, to, doctor, status
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Reports';

// Default range: this month
$from = date('Y-m-01');
$to = date('Y-m-t');
if (isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'])) {
    $from = $_GET['from'];
}
if (isset($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'])) {
    $to = $_GET['to'];
}
// If the dates are the wrong way round, swap them
if ($from > $to) {
    $swap = $from;
    $from = $to;
    $to = $swap;
}
$doctor_id = 0;
if (isset($_GET['doctor'])) {
    $doctor_id = (int) $_GET['doctor'];
}
$status = '';
if (isset($_GET['status']) && in_array($_GET['status'], array('pending', 'confirmed', 'completed', 'cancelled'))) {
    $status = $_GET['status'];
}

$sql = 'SELECT appointments.*, doctors.name AS doctor_name
        FROM appointments
        JOIN doctors ON doctors.id = appointments.doctor_id
        WHERE appointments.appointment_date BETWEEN ? AND ?';
$params = array($from, $to);
if ($doctor_id > 0) {
    $sql .= ' AND appointments.doctor_id = ?';
    $params[] = $doctor_id;
}
if ($status != '') {
    $sql .= ' AND appointments.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY appointments.appointment_date, appointments.appointment_time';
$rows = db_select_all($sql, $params);

// Totals by status and by doctor (counted in PHP while looping over the rows)
$totals = array('pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0);
$by_doctor = array();
foreach ($rows as $row) {
    $totals[$row['status']] = $totals[$row['status']] + 1;
    if (!isset($by_doctor[$row['doctor_name']])) {
        $by_doctor[$row['doctor_name']] = 0;
    }
    $by_doctor[$row['doctor_name']] = $by_doctor[$row['doctor_name']] + 1;
}
arsort($by_doctor);   // the busiest doctor first

$doctor_list = db_select_all('SELECT id, name FROM doctors ORDER BY name');

include 'includes/header.php';
?>

  <form method="get" action="reports.php" class="card p-4 grid gap-3 md:grid-cols-5 mb-5 print:hidden">
    <div><label class="label">From</label><input type="date" name="from" value="<?php echo e($from); ?>" class="input"></div>
    <div><label class="label">To</label><input type="date" name="to" value="<?php echo e($to); ?>" class="input"></div>
    <div>
      <label class="label">Doctor</label>
      <select name="doctor" class="input">
        <option value="0">All doctors</option>
        <?php foreach ($doctor_list as $doctor) { ?>
          <option value="<?php echo $doctor['id']; ?>" <?php if ($doctor['id'] == $doctor_id) { echo 'selected'; } ?>><?php echo e($doctor['name']); ?></option>
        <?php } ?>
      </select>
    </div>
    <div>
      <label class="label">Status</label>
      <select name="status" class="input">
        <option value="">All</option>
        <?php foreach (array('pending', 'confirmed', 'completed', 'cancelled') as $option) { ?>
          <option value="<?php echo $option; ?>" <?php if ($status == $option) { echo 'selected'; } ?>><?php echo ucfirst($option); ?></option>
        <?php } ?>
      </select>
    </div>
    <div class="flex items-end gap-2">
      <button type="submit" class="btn btn-primary flex-1">Show</button>
      <button type="button" data-print="1" class="btn btn-outline"><i class="icofont-print"></i> Print</button>
    </div>
  </form>

  <h2 class="hidden print:block text-xl font-bold text-slate-800 mb-3"><?php echo e(get_setting('clinic_name')); ?> – Appointment report</h2>

  <div class="grid sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-5">
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl"><i class="icofont-file-alt"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo count($rows); ?></div><div class="text-sm text-slate-500">Total</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-2xl"><i class="icofont-hour-glass"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $totals['pending']; ?></div><div class="text-sm text-slate-500">Pending</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-2xl"><i class="icofont-tick-mark"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $totals['confirmed']; ?></div><div class="text-sm text-slate-500">Confirmed</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-green-50 text-green-600 flex items-center justify-center text-2xl"><i class="icofont-check-circled"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $totals['completed']; ?></div><div class="text-sm text-slate-500">Completed</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-red-50 text-red-500 flex items-center justify-center text-2xl"><i class="icofont-close-circled"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $totals['cancelled']; ?></div><div class="text-sm text-slate-500">Cancelled</div></div></div>
  </div>

  <div class="grid xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2 overflow-hidden">
      <h3 class="font-bold text-slate-800 p-6 pb-3">Appointment list (<?php echo format_date($from); ?> - <?php echo format_date($to); ?>)</h3>
      <?php if (count($rows) == 0) { ?>
        <p class="px-6 pb-6 text-sm text-slate-500">No appointments in this range.</p>
      <?php } else { ?>
        <div class="overflow-x-auto"><table class="tbl">
          <thead><tr><th>Code</th><th>Patient</th><th>Contact</th><th>Doctor</th><th>Date &amp; time</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $row) { ?>
              <tr>
                <td class="font-semibold text-blue-700"><?php echo booking_code($row['serial_no']); ?><div class="text-[11px] text-slate-400 font-normal"><?php echo date('d M', strtotime($row['booking_date'])); ?></div></td>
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

    <div class="card p-6 self-start">
      <h3 class="font-bold text-slate-800 mb-4">By doctor</h3>
      <?php if (count($by_doctor) == 0) { ?>
        <p class="text-sm text-slate-500">Nothing to show.</p>
      <?php } ?>
      <?php foreach ($by_doctor as $doctor_name => $count) { ?>
        <div class="flex justify-between text-sm py-2 border-b border-slate-100 last:border-0"><span><?php echo e($doctor_name); ?></span><b><?php echo $count; ?></b></div>
      <?php } ?>
    </div>
  </div>

<?php include 'includes/footer.php'; ?>
