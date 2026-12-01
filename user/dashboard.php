<?php
// User dashboard (basic version: welcome + counts).
// Phase 5 adds the "next appointment" card and the recent appointments table.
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

// First name only, for the greeting
$parts = explode(' ', $user['name']);
$first_name = $parts[0];

include 'includes/header.php';
?>

  <div class="hero-bg rounded-2xl text-white p-6 md:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
      <h2 class="text-2xl font-extrabold">Welcome back, <?php echo e($first_name); ?> 👋</h2>
      <p class="text-blue-100 text-sm mt-1">You have <?php echo $upcoming['total']; ?> upcoming appointment(s). Active bookings used: <?php echo $used; ?> of <?php echo $max_active; ?>.</p>
    </div>
    <a href="<?php echo url('book-appointment.php'); ?>" class="btn bg-white text-blue-700 hover:bg-blue-50">➕ Book Appointment</a>
  </div>

  <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-6">
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center text-2xl">📅</span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $upcoming['total']; ?></div><div class="text-sm text-slate-500">Upcoming</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-green-50 flex items-center justify-center text-2xl">✅</span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $completed['total']; ?></div><div class="text-sm text-slate-500">Completed</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-red-50 flex items-center justify-center text-2xl">❌</span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $cancelled['total']; ?></div><div class="text-sm text-slate-500">Cancelled</div></div></div>
    <div class="card p-5 flex items-center gap-4"><span class="w-12 h-12 rounded-xl bg-amber-50 flex items-center justify-center text-2xl">🎟️</span><div><div class="text-2xl font-extrabold text-slate-800"><?php echo $all_booked['total']; ?></div><div class="text-sm text-slate-500">Total booked</div></div></div>
  </div>

<?php include 'includes/footer.php'; ?>
