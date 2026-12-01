<?php
// Admin: add a doctor, or edit one:  doctor-form.php?id=3
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}

$form = array(
    'id' => 0, 'department_id' => 0, 'name' => 'Dr. ', 'photo' => '', 'qualification' => '',
    'specialization' => '', 'experience_years' => 0, 'fee' => '', 'bio' => '', 'is_active' => 1,
);

// Editing: load the doctor (unknown id goes back to the list)
if ($id > 0) {
    $found = db_select_one('SELECT * FROM doctors WHERE id = ?', array($id));
    if ($found == null) {
        set_flash('error', 'Doctor not found.');
        redirect('doctors.php');
    }
    $form = $found;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form['department_id'] = (int) $_POST['department_id'];
    $form['name'] = trim($_POST['name']);
    $form['qualification'] = trim($_POST['qualification']);
    $form['specialization'] = trim($_POST['specialization']);
    $form['experience_years'] = trim($_POST['experience_years']);
    $form['fee'] = trim($_POST['fee']);
    $form['bio'] = trim($_POST['bio']);
    $form['is_active'] = (int) $_POST['is_active'];

    $department = db_select_one('SELECT id FROM departments WHERE id = ?', array($form['department_id']));

    if ($form['name'] == '' || $form['name'] == 'Dr.') {
        $error = 'Please enter the doctor name.';
    } elseif ($department == null) {
        $error = 'Please choose a department.';
    } elseif (!is_numeric($form['fee']) || $form['fee'] < 0) {
        $error = 'Please enter a valid consultation fee.';
    } elseif (!is_numeric($form['experience_years']) || $form['experience_years'] < 0) {
        $error = 'Please enter the years of experience (0 or more).';
    }

    // Photo (optional). A new photo replaces the old one.
    $old_photo = $form['photo'];
    $new_photo = '';
    if ($error == '' && isset($_FILES['photo']) && $_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE) {
        $upload = upload_doctor_photo($_FILES['photo']);
        if ($upload['ok']) {
            $new_photo = $upload['name'];
        } else {
            $error = $upload['error'];
        }
    }

    if ($error == '') {
        $photo = $old_photo;
        if ($new_photo != '') {
            $photo = $new_photo;
        }

        if ($form['id'] > 0) {
            db_execute('UPDATE doctors SET department_id = ?, name = ?, photo = ?, qualification = ?, specialization = ?,
                experience_years = ?, fee = ?, bio = ?, is_active = ? WHERE id = ?',
                array($form['department_id'], $form['name'], $photo, $form['qualification'], $form['specialization'],
                      (int) $form['experience_years'], $form['fee'], $form['bio'], $form['is_active'], $form['id']));
            if ($new_photo != '') {
                delete_doctor_photo($old_photo);
            }
            set_flash('success', 'Doctor saved.');
            redirect('doctors.php');
        } else {
            $new_id = db_insert('INSERT INTO doctors (department_id, name, photo, qualification, specialization, experience_years, fee, bio, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array($form['department_id'], $form['name'], $photo, $form['qualification'], $form['specialization'],
                      (int) $form['experience_years'], $form['fee'], $form['bio'], $form['is_active']));
            set_flash('success', 'Doctor added. Now set the working days and times.');
            redirect('doctor-schedule.php?doctor_id=' . $new_id);
        }
    }
}

$departments = db_select_all('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name');

if ($form['id'] > 0) {
    $page_title = 'Edit Doctor';
} else {
    $page_title = 'Add Doctor';
}

include 'includes/header.php';
?>

  <form method="post" action="doctor-form.php?id=<?php echo (int) $form['id']; ?>" enctype="multipart/form-data" class="card p-6 max-w-4xl space-y-4">
    <?php if ($error != '') { ?>
      <div class="px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
    <?php } ?>

    <div class="grid sm:grid-cols-2 gap-4">
      <div><label class="label">Doctor name</label><input name="name" value="<?php echo e($form['name']); ?>" class="input" required></div>
      <div>
        <label class="label">Department</label>
        <select name="department_id" class="input" required>
          <option value="0">Select department</option>
          <?php foreach ($departments as $department) { ?>
            <option value="<?php echo $department['id']; ?>" <?php if ($department['id'] == $form['department_id']) { echo 'selected'; } ?>><?php echo e($department['name']); ?></option>
          <?php } ?>
        </select>
      </div>
      <div><label class="label">Qualification</label><input name="qualification" value="<?php echo e($form['qualification']); ?>" class="input" placeholder="MBBS, FCPS"></div>
      <div><label class="label">Specialization</label><input name="specialization" value="<?php echo e($form['specialization']); ?>" class="input" placeholder="Heart Specialist"></div>
      <div><label class="label">Experience (years)</label><input type="number" name="experience_years" min="0" value="<?php echo e($form['experience_years']); ?>" class="input"></div>
      <div><label class="label">Consultation fee (৳)</label><input type="number" name="fee" min="0" value="<?php echo e($form['fee']); ?>" class="input" required></div>
      <div>
        <label class="label">Photo (JPG, PNG or WEBP, max 2 MB)</label>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="input">
        <?php if ($form['photo'] != '') { ?>
          <div class="mt-2 flex items-center gap-3 text-xs text-slate-500"><?php echo doctor_avatar($form, 'w-12 h-12 text-sm'); ?> Current photo. Choose a file to replace it.</div>
        <?php } ?>
      </div>
      <div>
        <label class="label">Status</label>
        <select name="is_active" class="input">
          <option value="1" <?php if ($form['is_active'] == 1) { echo 'selected'; } ?>>Active</option>
          <option value="0" <?php if ($form['is_active'] == 0) { echo 'selected'; } ?>>Inactive</option>
        </select>
      </div>
      <div class="sm:col-span-2"><label class="label">Bio</label><textarea name="bio" rows="3" class="input"><?php echo e($form['bio']); ?></textarea></div>
    </div>
    <div class="flex gap-3"><button type="submit" class="btn btn-primary">Save doctor</button><a href="doctors.php" class="btn btn-outline">Cancel</a></div>
  </form>

<?php include 'includes/footer.php'; ?>
