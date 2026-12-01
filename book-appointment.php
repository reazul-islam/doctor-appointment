<?php
// Book an appointment. Works for guests AND logged-in users.
// The booker (user account or guest mobile) and the patient can be different people.
require_once 'includes/functions.php';

$page_title = 'Book Appointment';
$hero_title = 'Book an Appointment';
$hero_text  = 'Fill in the form below. No account needed.';

$max_active = (int) get_setting('max_active_appointments', 5);
$days_ahead = (int) get_setting('booking_days_ahead', 30);
$min_date = date('Y-m-d');
$max_date = date('Y-m-d', strtotime('+' . $days_ahead . ' days'));

// Logged-in user: their profile fills in the "Myself" details
$me = null;
$used = 0;
if (is_logged_in()) {
    $me = db_select_one('SELECT * FROM users WHERE id = ?', array((int) $_SESSION['user_id']));
    $used = count_active_appointments($me['id'], $me['mobile']);
}

// Doctors list. JavaScript uses it to fill the doctor dropdown after a department is chosen.
$departments = db_select_all('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name');
$doctors = db_select_all('SELECT id, department_id, name, fee FROM doctors WHERE is_active = 1 ORDER BY name');

// Form values (empty at first, refilled when there is an error)
$form = array(
    'doctor_id' => 0, 'department_id' => 0, 'appointment_date' => '', 'appointment_time' => '',
    'booking_for' => 'self', 'relation' => 'father', 'patient_name' => '', 'patient_age' => '',
    'patient_gender' => '', 'contact_mobile' => '', 'reason' => '',
);
if ($me != null) {
    $form['patient_name'] = $me['name'];
    $form['patient_age'] = $me['age'];
    $form['patient_gender'] = $me['gender'];
    $form['contact_mobile'] = $me['mobile'];
}
// Coming from a doctor card: ?doctor_id=3
if (isset($_GET['doctor_id'])) {
    $form['doctor_id'] = (int) $_GET['doctor_id'];
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($form as $key => $value) {
        if (isset($_POST[$key])) {
            $form[$key] = trim($_POST[$key]);
        }
    }

    // Relation: "self" when booking for myself, otherwise one of the allowed words
    $relation = 'self';
    if ($form['booking_for'] == 'other') {
        $relation = $form['relation'];
        if (!in_array($relation, array('father', 'mother', 'child', 'spouse', 'other'))) {
            $relation = 'other';
        }
    }
    $gender = $form['patient_gender'];
    if (!in_array($gender, array('male', 'female', 'other'))) {
        $gender = '';
    }
    $age = '';
    if (is_numeric($form['patient_age'])) {
        $age = (int) $form['patient_age'];
    }

    if (get_setting('booking_enabled', '1') != '1') {
        $error = 'Online booking is closed right now. Please call the clinic.';
    } else {
        $user_id = null;
        if ($me != null) {
            $user_id = $me['id'];
        }
        $result = create_appointment(array(
            'user_id' => $user_id, 'contact_mobile' => $form['contact_mobile'],
            'patient_name' => $form['patient_name'], 'patient_age' => $age, 'patient_gender' => $gender,
            'relation' => $relation, 'doctor_id' => $form['doctor_id'],
            'appointment_date' => $form['appointment_date'], 'appointment_time' => $form['appointment_time'],
            'reason' => $form['reason'],
        ));
        if ($result['ok']) {
            // The success page finds the booking through the session (guests have no account)
            $_SESSION['last_booking_id'] = $result['id'];
            redirect(url('booking-success.php'));
        }
        $error = $result['error'];
    }
}

// Which department is the chosen doctor in?
foreach ($doctors as $doctor) {
    if ($doctor['id'] == $form['doctor_id']) {
        $form['department_id'] = $doctor['department_id'];
    }
}

include 'includes/header.php';
include 'includes/page-hero.php';
?>

  <section class="max-w-4xl mx-auto px-4 mt-10">
    <?php if ($me != null) { ?>
      <div class="bg-blue-50 border border-blue-200 text-blue-800 text-sm rounded-xl px-4 py-3 mb-6">
        <i class="icofont-light-bulb"></i> Your details are filled in automatically. <b>You have used <?php echo $used; ?> of <?php echo $max_active; ?></b> active bookings.
      </div>
    <?php } else { ?>
      <div class="bg-blue-50 border border-blue-200 text-blue-800 text-sm rounded-xl px-4 py-3 mb-6">
        <i class="icofont-light-bulb"></i> Booking as a guest. <a href="<?php echo url('login.php'); ?>" class="font-semibold underline">Log in</a> to track and cancel your appointments. Maximum <?php echo $max_active; ?> active bookings per mobile number.
      </div>
    <?php } ?>

    <?php if ($error != '') { ?>
      <div class="mb-6 px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
    <?php } ?>

    <?php if (get_setting('booking_enabled', '1') != '1') { ?>
      <div class="card p-8 text-center text-slate-600">Online booking is closed right now. Please call us on <b><?php echo e(get_setting('clinic_phone')); ?></b>.</div>
    <?php } else { ?>

    <form method="post" action="<?php echo url('book-appointment.php'); ?>" id="booking-form" class="space-y-6"
          <?php if ($me != null) { ?>data-self-name="<?php echo e($me['name']); ?>" data-self-age="<?php echo e($me['age']); ?>" data-self-gender="<?php echo e($me['gender']); ?>"<?php } ?>>

      <!-- Step 1 -->
      <div class="card p-6">
        <h2 class="font-bold text-slate-800 mb-4 flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-blue-600 text-white text-sm flex items-center justify-center">1</span> Choose doctor</h2>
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
          <div>
            <label class="label">Doctor</label>
            <select name="doctor_id" id="doctor" class="input" required><option value="">Select doctor</option></select>
          </div>
        </div>
      </div>

      <!-- Step 2 -->
      <div class="card p-6">
        <h2 class="font-bold text-slate-800 mb-4 flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-blue-600 text-white text-sm flex items-center justify-center">2</span> Pick date and time</h2>
        <div class="max-w-xs"><label class="label">Appointment date</label><input type="date" name="appointment_date" id="date" value="<?php echo e($form['appointment_date']); ?>" min="<?php echo $min_date; ?>" max="<?php echo $max_date; ?>" class="input" required></div>
        <p id="schedule-info" class="text-xs text-slate-500 mt-2"></p>
        <label class="label mt-5">Available time slots</label>
        <div id="slots" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2" data-selected="<?php echo e($form['appointment_time']); ?>">
          <p class="col-span-full text-sm text-slate-400">Choose a doctor and a date to see the free times.</p>
        </div>
        <p class="text-xs text-slate-400 mt-2">Crossed-out times are already booked.</p>
      </div>

      <!-- Step 3 -->
      <div class="card p-6">
        <h2 class="font-bold text-slate-800 mb-4 flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-blue-600 text-white text-sm flex items-center justify-center">3</span> Patient details</h2>
        <label class="label">Who is this appointment for?</label>
        <div class="flex gap-3 mb-4">
          <label class="cursor-pointer"><input type="radio" name="booking_for" value="self" class="peer sr-only" <?php if ($form['booking_for'] == 'self') { echo 'checked'; } ?>><span class="block px-5 py-2 rounded-xl border border-slate-300 text-sm font-medium peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600"><i class="icofont-user"></i> Myself</span></label>
          <label class="cursor-pointer"><input type="radio" name="booking_for" value="other" class="peer sr-only" <?php if ($form['booking_for'] == 'other') { echo 'checked'; } ?>><span class="block px-5 py-2 rounded-xl border border-slate-300 text-sm font-medium peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600"><i class="icofont-users"></i> Someone else</span></label>
        </div>
        <div id="relation-box" class="hidden mb-4 max-w-xs">
          <label class="label">Relation with patient</label>
          <select name="relation" class="input">
            <?php foreach (array('father', 'mother', 'child', 'spouse', 'other') as $relation_option) { ?>
              <option value="<?php echo $relation_option; ?>" <?php if ($form['relation'] == $relation_option) { echo 'selected'; } ?>><?php echo ucfirst($relation_option); ?></option>
            <?php } ?>
          </select>
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
          <div class="sm:col-span-3"><label class="label">Patient name</label><input name="patient_name" value="<?php echo e($form['patient_name']); ?>" class="input" placeholder="Patient full name" required></div>
          <div><label class="label">Age</label><input type="number" name="patient_age" value="<?php echo e($form['patient_age']); ?>" min="0" max="120" class="input" placeholder="Age" required></div>
          <div>
            <label class="label">Gender</label>
            <select name="patient_gender" class="input">
              <option value="">Select</option>
              <?php foreach (array('male', 'female', 'other') as $gender_option) { ?>
                <option value="<?php echo $gender_option; ?>" <?php if ($form['patient_gender'] == $gender_option) { echo 'selected'; } ?>><?php echo ucfirst($gender_option); ?></option>
              <?php } ?>
            </select>
          </div>
          <div><label class="label">Contact mobile</label><input name="contact_mobile" value="<?php echo e($form['contact_mobile']); ?>" class="input" placeholder="01712345678" required></div>
          <div class="sm:col-span-3"><label class="label">Reason / symptoms</label><textarea name="reason" rows="3" class="input" placeholder="Briefly describe the problem..."><?php echo e($form['reason']); ?></textarea></div>
        </div>
        <p class="text-xs text-slate-500 mt-3"><i class="icofont-phone"></i> The clinic will call the contact mobile number if needed.</p>
      </div>

      <div class="flex justify-end">
        <button type="submit" class="btn btn-primary px-8 py-3">Confirm Booking <i class="icofont-simple-right"></i></button>
      </div>
    </form>

    <?php } ?>
  </section>

  <script>
    // Data for the JavaScript file below (doctors list and the doctor chosen before)
    var allDoctors = <?php echo json_encode($doctors); ?>;
    var chosenDoctorId = <?php echo (int) $form['doctor_id']; ?>;
    var getSlotsUrl = "<?php echo url('get-slots.php'); ?>";
  </script>
  <script src="<?php echo url('assets/js/book-appointment.js'); ?>"></script>

<?php include 'includes/footer.php'; ?>
