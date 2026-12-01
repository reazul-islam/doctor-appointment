<?php
// One doctor:  doctor-profile.php?id=1
require_once 'includes/functions.php';

$doctor_id = 0;
if (isset($_GET['id'])) {
    $doctor_id = (int) $_GET['id'];
}

$doctor = db_select_one('SELECT doctors.*, departments.name AS department_name
    FROM doctors
    JOIN departments ON departments.id = doctors.department_id
    WHERE doctors.id = ? AND doctors.is_active = 1', array($doctor_id));

// Unknown doctor: go back to the list
if ($doctor == null) {
    set_flash('error', 'Doctor not found.');
    redirect(url('doctors.php'));
}

// Working days, Sunday (0) to Saturday (6)
$schedules = db_select_all('SELECT * FROM doctor_schedules WHERE doctor_id = ? AND is_active = 1 ORDER BY day_of_week', array($doctor_id));

$page_title = $doctor['name'];
$hero_title = 'Doctor Profile';
$hero_text  = 'Qualification, schedule and consultation fee.';

include 'includes/header.php';
include 'includes/page-hero.php';
?>

  <section class="max-w-5xl mx-auto px-4 mt-10 grid md:grid-cols-3 gap-6">
    <div class="md:col-span-2 space-y-6">
      <div class="card p-6 flex flex-col sm:flex-row gap-6 items-center sm:items-start">
        <?php echo doctor_avatar($doctor, 'w-28 h-28 text-4xl'); ?>
        <div class="text-center sm:text-left">
          <h2 class="text-2xl font-extrabold text-slate-800"><?php echo e($doctor['name']); ?></h2>
          <p class="text-blue-600 font-semibold"><?php echo e($doctor['specialization']); ?></p>
          <p class="text-sm text-slate-500 mt-1"><?php echo e($doctor['qualification']); ?></p>
          <div class="flex flex-wrap gap-2 mt-3 justify-center sm:justify-start">
            <span class="px-3 py-1 bg-blue-50 text-blue-700 rounded-full text-xs font-medium"><?php echo e($doctor['department_name']); ?></span>
            <span class="px-3 py-1 bg-blue-50 text-blue-700 rounded-full text-xs font-medium"><?php echo (int) $doctor['experience_years']; ?> years experience</span>
          </div>
        </div>
      </div>

      <div class="card p-6">
        <h3 class="font-bold text-slate-800 mb-2">About</h3>
        <p class="text-sm text-slate-600"><?php echo e($doctor['bio']); ?></p>
      </div>

      <div class="card overflow-hidden">
        <h3 class="font-bold text-slate-800 p-6 pb-3">Weekly Schedule</h3>
        <?php if (count($schedules) == 0) { ?>
          <p class="px-6 pb-6 text-sm text-slate-500">No schedule has been added yet. Please call the clinic.</p>
        <?php } else { ?>
          <table class="tbl">
            <thead><tr><th>Day</th><th>Time</th><th>Slot length</th></tr></thead>
            <tbody>
              <?php foreach ($schedules as $schedule) { ?>
                <tr>
                  <td class="font-medium"><?php echo day_name($schedule['day_of_week']); ?></td>
                  <td><?php echo format_time($schedule['start_time']); ?> - <?php echo format_time($schedule['end_time']); ?></td>
                  <td><?php echo (int) $schedule['slot_minutes']; ?> min</td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        <?php } ?>
      </div>
    </div>

    <aside>
      <div class="card p-6 sticky top-24 text-center">
        <div class="text-sm text-slate-500">Consultation fee</div>
        <div class="text-4xl font-extrabold text-blue-600 mt-1">৳ <?php echo number_format($doctor['fee']); ?></div>
        <a href="<?php echo url('book-appointment.php?doctor_id=' . $doctor['id']); ?>" class="btn btn-primary w-full mt-5">Book Appointment</a>
        <p class="text-xs text-slate-400 mt-3">Guests can book without an account.</p>
      </div>
    </aside>
  </section>

<?php include 'includes/footer.php'; ?>
