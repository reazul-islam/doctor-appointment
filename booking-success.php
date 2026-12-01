<?php
// Shown right after booking. The booking is found through the session,
// so a guest can only see the booking they have just made.
require_once 'includes/functions.php';

$appointment = null;
if (isset($_SESSION['last_booking_id'])) {
    $appointment = db_select_one('SELECT appointments.*, doctors.name AS doctor_name
        FROM appointments
        JOIN doctors ON doctors.id = appointments.doctor_id
        WHERE appointments.id = ?', array((int) $_SESSION['last_booking_id']));
}

// Nothing was booked in this session: go to the booking page
if ($appointment == null) {
    redirect(url('book-appointment.php'));
}

$page_title = 'Appointment Booked';

include 'includes/header.php';
?>

  <section class="max-w-xl mx-auto px-4 mt-14">
    <div class="card p-8 text-center">
      <div class="w-20 h-20 mx-auto rounded-full bg-green-100 text-green-600 flex items-center justify-center text-4xl"><i class="icofont-check"></i></div>
      <h1 class="text-2xl font-extrabold text-slate-800 mt-5">Appointment Booked!</h1>
      <p class="text-slate-500 text-sm mt-1">Please save your booking code.</p>
      <div class="mt-6 bg-blue-50 border-2 border-dashed border-blue-300 rounded-2xl py-5">
        <div class="text-xs uppercase text-blue-500 font-semibold">Booking code</div>
        <div class="text-4xl font-extrabold text-blue-700 tracking-widest"><?php echo booking_code($appointment['serial_no']); ?></div>
      </div>
      <dl class="mt-6 text-sm text-left divide-y divide-slate-100">
        <div class="flex justify-between py-2"><dt class="text-slate-500">Patient</dt><dd class="font-semibold"><?php echo e($appointment['patient_name']); ?> (<?php echo ucfirst($appointment['relation']); ?>)</dd></div>
        <div class="flex justify-between py-2"><dt class="text-slate-500">Doctor</dt><dd class="font-semibold"><?php echo e($appointment['doctor_name']); ?></dd></div>
        <div class="flex justify-between py-2"><dt class="text-slate-500">Date</dt><dd class="font-semibold"><?php echo format_date($appointment['appointment_date']); ?></dd></div>
        <div class="flex justify-between py-2"><dt class="text-slate-500">Time</dt><dd class="font-semibold"><?php echo format_time($appointment['appointment_time']); ?></dd></div>
        <div class="flex justify-between py-2"><dt class="text-slate-500">Status</dt><dd><?php echo status_badge($appointment['status']); ?></dd></div>
      </dl>
      <div class="mt-6 bg-amber-50 text-amber-800 text-sm rounded-xl px-4 py-3 text-left">
        <i class="icofont-phone"></i> To change or cancel, please call the clinic at <b><?php echo e(get_setting('clinic_phone')); ?></b> and mention your booking code.
      </div>
      <div class="flex gap-3 justify-center mt-6">
        <a href="<?php echo url('index.php'); ?>" class="btn btn-outline">Back to Home</a>
        <?php if (is_logged_in() && !is_admin()) { ?>
          <a href="<?php echo url('user/my-appointments.php'); ?>" class="btn btn-primary">My Appointments</a>
        <?php } else { ?>
          <a href="<?php echo url('book-appointment.php'); ?>" class="btn btn-primary">Book Another</a>
        <?php } ?>
      </div>
    </div>
  </section>

<?php include 'includes/footer.php'; ?>
