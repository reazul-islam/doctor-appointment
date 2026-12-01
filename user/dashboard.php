<?php
// User dashboard: welcome, counts, next appointment and recent appointments
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_user();

$page_title = 'Dashboard';
$user_id = (int) $_SESSION['user_id'];

$user = db_select_one('SELECT name, mobile FROM users WHERE id = ?', array($user_id));

// Count this user's bookings by group
$upcoming = db_select_one("SELECT COUNT(*) AS total FROM appointments
    WHERE user_id = ? AND status IN ('pending','confirmed') AND appointment_date >= CURDATE()", array($user_id));
$completed = db_select_one("SELECT COUNT(*) AS total FROM appointments WHERE user_id = ? AND status = 'completed'", array($user_id));
$cancelled = db_select_one("SELECT COUNT(*) AS total FROM appointments WHERE user_id = ? AND status = 'cancelled'", array($user_id));
$all_booked = db_select_one('SELECT COUNT(*) AS total FROM appointments WHERE user_id = ?', array($user_id));

$max_active = (int) get_setting('max_active_appointments', 5);
$used = count_active_appointments($user_id, $user['mobile']);

// The closest upcoming appointment (or null when there is none)
$next = db_select_one("SELECT appointments.*, doctors.name AS doctor_name
    FROM appointments
    JOIN doctors ON doctors.id = appointments.doctor_id
    WHERE appointments.user_id = ? AND appointments.status IN ('pending','confirmed') AND appointments.appointment_date >= CURDATE()
    ORDER BY appointments.appointment_date, appointments.appointment_time
    LIMIT 1", array($user_id));

// The 5 newest bookings
$recent = db_select_all('SELECT appointments.*, doctors.name AS doctor_name
    FROM appointments
    JOIN doctors ON doctors.id = appointments.doctor_id
    WHERE appointments.user_id = ?
    ORDER BY appointments.id DESC
    LIMIT 5', array($user_id));

// First name only, for the greeting
$parts = explode(' ', $user['name']);
$first_name = $parts[0];

include 'includes/header.php';
?>

  <div class="hero-bg rounded-2xl text-white p-6 md:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
      <h2 class="text-2xl font-extrabold">Welcome back, <?php echo e($first_name); ?></h2>
      <p class="text-blue-100 text-sm mt-1">You have <?php echo $upcoming['total']; ?> upcoming appointment(s). Active bookings used: <?php echo $used; ?> of <?php echo $max_active; ?>.</p>
    </div>
    <a href="<?php echo url('book-appointment.php'); ?>" class="btn bg-white text-blue-700 hover:bg-blue-50"><i class="icofont-plus-circle"></i> Book Appointment</a>
  </div>

  <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-6">
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl"><i class="icofont-calendar"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $upcoming['total']; ?></div><div class="text-sm text-slate-500">Upcoming</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-green-50 text-green-600 flex items-center justify-center text-2xl"><i class="icofont-check-circled"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $completed['total']; ?></div><div class="text-sm text-slate-500">Completed</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-red-50 text-red-500 flex items-center justify-center text-2xl"><i class="icofont-close-circled"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $cancelled['total']; ?></div><div class="text-sm text-slate-500">Cancelled</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-2xl"><i class="icofont-ticket"></i></span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $all_booked['total']; ?></div><div class="text-sm text-slate-500">Total booked</div></div></div>
  </div>

  <div class="grid lg:grid-cols-3 gap-6 mt-6">
    <div class="card p-6">
      <h3 class="font-bold text-slate-800 mb-4">Next appointment</h3>
      <?php if ($next == null) { ?>
        <p class="text-sm text-slate-500">You have no upcoming appointment.</p>
        <a href="<?php echo url('book-appointment.php'); ?>" class="btn btn-primary btn-sm mt-4">Book now</a>
      <?php } else { ?>
        <div class="bg-blue-50 rounded-2xl p-5">
          <div class="text-xs font-semibold text-blue-500 uppercase">Booking code</div>
          <div class="text-2xl font-extrabold text-blue-700"><?php echo booking_code($next['serial_no']); ?></div>
          <div class="mt-4 text-sm space-y-1">
            <div><i class="icofont-user"></i> <b><?php echo e($next['patient_name']); ?></b> (<?php echo ucfirst($next['relation']); ?>)</div>
            <div><i class="icofont-doctor"></i> <?php echo e($next['doctor_name']); ?></div>
            <div><i class="icofont-calendar"></i> <?php echo format_date($next['appointment_date']); ?> at <?php echo format_time($next['appointment_time']); ?></div>
          </div>
          <div class="mt-3"><?php echo status_badge($next['status']); ?></div>
        </div>
      <?php } ?>
    </div>

    <div class="card lg:col-span-2 overflow-hidden">
      <div class="p-6 pb-3 flex justify-between items-center"><h3 class="font-bold text-slate-800">Recent appointments</h3><a href="my-appointments.php" class="text-sm text-blue-600 font-semibold">View all</a></div>
      <?php if (count($recent) == 0) { ?>
        <p class="px-6 pb-6 text-sm text-slate-500">No appointments yet.</p>
      <?php } else { ?>
        <div class="overflow-x-auto"><table class="tbl">
          <thead><tr><th>Code</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($recent as $row) { ?>
              <tr>
                <td class="font-semibold text-blue-700 whitespace-nowrap"><?php echo booking_code($row['serial_no']); ?></td>
                <td><?php echo e($row['patient_name']); ?><div class="text-xs text-slate-400"><?php echo ucfirst($row['relation']); ?></div></td>
                <td><?php echo e($row['doctor_name']); ?></td>
                <td><?php echo format_date($row['appointment_date']); ?><div class="text-xs text-slate-400"><?php echo format_time($row['appointment_time']); ?></div></td>
                <td><?php echo status_badge($row['status']); ?></td>
              </tr>
            <?php } ?>
          </tbody>
        </table></div>
      <?php } ?>
    </div>
  </div>

<?php include 'includes/footer.php'; ?>
