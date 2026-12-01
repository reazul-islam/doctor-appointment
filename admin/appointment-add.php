<?php
// Admin: add an appointment for a phone / walk-in patient.
// Uses the same slot loading JavaScript as the public booking page.
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Add Appointment';

$min_date = date('Y-m-d');
$max_date = date('Y-m-d', strtotime('+' . (int) get_setting('booking_days_ahead', 30) . ' days'));

$departments = db_select_all('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name');
$doctors = db_select_all('SELECT id, department_id, name, fee FROM doctors WHERE is_active = 1 ORDER BY name');

$form = array(
    'doctor_id' => 0, 'department_id' => 0, 'appointment_date' => '', 'appointment_time' => '',
    'patient_name' => '', 'patient_age' => '', 'patient_gender' => 'male', 'relation' => 'self',
    'contact_mobile' => '', 'reason' => '',
);

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($form as $key => $value) {
        if (isset($_POST[$key])) {
            $form[$key] = trim($_POST[$key]);
        }
    }

    $age = '';
    if (is_numeric($form['patient_age'])) {
        $age = (int) $form['patient_age'];
    }
    $relation = $form['relation'];
    if (!in_array($relation, array('self', 'father', 'mother', 'child', 'spouse', 'other'))) {
        $relation = 'other';
    }
    $gender = $form['patient_gender'];
    if (!in_array($gender, array('male', 'female', 'other'))) {
        $gender = '';
    }

    // If this mobile number belongs to a registered user, link the appointment to that account
    $user_id = null;
    $account = db_select_one("SELECT id FROM users WHERE mobile = ? AND role = 'user'", array($form['contact_mobile']));
    if ($account != null) {
        $user_id = $account['id'];
    }

    // Admin may go over the "max active appointments" limit, so the limit check is off
    $result = create_appointment(array(
        'user_id' => $user_id, 'contact_mobile' => $form['contact_mobile'],
        'patient_name' => $form['patient_name'], 'patient_age' => $age, 'patient_gender' => $gender,
        'relation' => $relation, 'doctor_id' => $form['doctor_id'],
        'appointment_date' => $form['appointment_date'], 'appointment_time' => $form['appointment_time'],
        'reason' => $form['reason'],
    ), false);

    if ($result['ok']) {
        set_flash('success', 'Appointment ' . $result['code'] . ' was saved.');
        redirect('appointments.php');
    }
    $error = $result['error'];
}

// Which department is the chosen doctor in?
foreach ($doctors as $doctor) {
    if ($doctor['id'] == $form['doctor_id']) {
        $form['department_id'] = $doctor['department_id'];
    }
}

include 'includes/header.php';
?>

  <?php if ($error != '') { ?>
    <div class="mb-4 max-w-4xl px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
  <?php } ?>

  <form method="post" action="appointment-add.php" id="booking-form" class="card p-6 max-w-4xl space-y-6">
    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="label">Department</label>
        <select name="department_id" id="department" class="input">
          <option value="0">Select department</option>
          <?php foreach ($departments as $department) { ?>
            <option value="<?php echo $department['id']; ?>" <?php if ($department['id'] == $form['department_id']) { echo 'selected'; } ?>><?php echo e($department['name']); ?></option>
          <?php } ?>
        </select>
      </div>
      <div><label class="label">Doctor</label><select name="doctor_id" id="doctor" class="input" required><option value="">Select doctor</option></select></div>
      <div><label class="label">Date</label><input type="date" name="appointment_date" id="date" value="<?php echo e($form['appointment_date']); ?>" min="<?php echo $min_date; ?>" max="<?php echo $max_date; ?>" class="input" required></div>
      <div class="flex items-end"><p id="schedule-info" class="text-xs text-slate-500"></p></div>
    </div>

    <div>
      <label class="label">Time slot</label>
      <div id="slots" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2" data-selected="<?php echo e($form['appointment_time']); ?>">
        <p class="col-span-full text-sm text-slate-400">Choose a doctor and a date to see the free times.</p>
      </div>
    </div>

    <hr class="border-slate-100">

    <div class="grid sm:grid-cols-3 gap-4">
      <div class="sm:col-span-2"><label class="label">Patient name</label><input name="patient_name" value="<?php echo e($form['patient_name']); ?>" class="input" required></div>
      <div><label class="label">Contact mobile</label><input name="contact_mobile" value="<?php echo e($form['contact_mobile']); ?>" class="input" placeholder="01712345678" required></div>
      <div><label class="label">Age</label><input type="number" name="patient_age" value="<?php echo e($form['patient_age']); ?>" min="0" max="120" class="input" required></div>
      <div>
        <label class="label">Gender</label>
        <select name="patient_gender" class="input">
          <?php foreach (array('male', 'female', 'other') as $option) { ?>
            <option value="<?php echo $option; ?>" <?php if ($form['patient_gender'] == $option) { echo 'selected'; } ?>><?php echo ucfirst($option); ?></option>
          <?php } ?>
        </select>
      </div>
      <div>
        <label class="label">Relation (if booked by someone else)</label>
        <select name="relation" class="input">
          <?php foreach (array('self', 'father', 'mother', 'child', 'spouse', 'other') as $option) { ?>
            <option value="<?php echo $option; ?>" <?php if ($form['relation'] == $option) { echo 'selected'; } ?>><?php echo ucfirst($option); ?></option>
          <?php } ?>
        </select>
      </div>
      <div class="sm:col-span-3"><label class="label">Reason</label><textarea name="reason" rows="2" class="input"><?php echo e($form['reason']); ?></textarea></div>
    </div>
    <p class="text-xs text-slate-500">If the mobile number belongs to a registered user, the appointment is linked to that account.</p>
    <button type="submit" class="btn btn-primary">Save appointment</button>
  </form>

  <script>
    // Data for the JavaScript file below (same file as the public booking page)
    var allDoctors = <?php echo json_encode($doctors); ?>;
    var chosenDoctorId = <?php echo (int) $form['doctor_id']; ?>;
    var getSlotsUrl = "<?php echo url('get-slots.php'); ?>";
  </script>
  <script src="<?php echo url('assets/js/book-appointment.js'); ?>"></script>

<?php include 'includes/footer.php'; ?>
