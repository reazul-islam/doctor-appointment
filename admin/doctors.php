<?php
// Admin: list of doctors, with activate / deactivate and delete
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Doctors';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int) post_value('id');
    $doctor = db_select_one('SELECT * FROM doctors WHERE id = ?', array($id));

    if ($doctor != null && post_value('action') == 'toggle') {
        // 1 becomes 0, 0 becomes 1
        $new_value = 1 - $doctor['is_active'];
        db_execute('UPDATE doctors SET is_active = ? WHERE id = ?', array($new_value, $id));
        if ($new_value == 1) {
            set_flash('success', $doctor['name'] . ' is now active.');
        } else {
            set_flash('success', $doctor['name'] . ' is now inactive (hidden from the website and from booking).');
        }
    }

    if ($doctor != null && post_value('action') == 'delete') {
        // Appointments keep a link to their doctor, so a doctor with appointments cannot be deleted
        $count = db_select_one('SELECT COUNT(*) AS total FROM appointments WHERE doctor_id = ?', array($id));
        if ($count['total'] > 0) {
            set_flash('error', $doctor['name'] . ' has ' . $count['total'] . ' appointment(s) and cannot be deleted. Make the doctor inactive instead.');
        } else {
            db_execute('DELETE FROM doctors WHERE id = ?', array($id));   // the schedule rows are deleted with it
            delete_doctor_photo($doctor['photo']);
            set_flash('success', 'Doctor deleted.');
        }
    }
    redirect('doctors.php');
}

$doctors = db_select_all('SELECT doctors.*, departments.name AS department_name
    FROM doctors
    JOIN departments ON departments.id = doctors.department_id
    ORDER BY doctors.name');

include 'includes/header.php';
?>

  <div class="flex justify-between items-center mb-4">
    <p class="text-sm text-slate-500"><?php echo count($doctors); ?> doctors</p>
    <a href="doctor-form.php" class="btn btn-primary btn-sm"><i class="icofont-plus-circle"></i> Add doctor</a>
  </div>

  <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Doctor</th><th>Department</th><th>Fee</th><th>Experience</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($doctors as $doctor) { ?>
        <tr>
          <td>
            <div class="flex items-center gap-3">
              <?php echo doctor_avatar($doctor, 'w-10 h-10 text-sm'); ?>
              <div><div class="font-medium text-slate-800"><?php echo e($doctor['name']); ?></div><div class="text-xs text-slate-400"><?php echo e($doctor['qualification']); ?></div></div>
            </div>
          </td>
          <td><?php echo e($doctor['department_name']); ?></td>
          <td>৳ <?php echo number_format($doctor['fee']); ?></td>
          <td><?php echo (int) $doctor['experience_years']; ?> yrs</td>
          <td>
            <?php if ($doctor['is_active'] == 1) { ?>
              <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Active</span>
            <?php } else { ?>
              <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-600">Inactive</span>
            <?php } ?>
          </td>
          <td>
            <div class="flex flex-wrap gap-1">
              <a href="doctor-schedule.php?doctor_id=<?php echo $doctor['id']; ?>" class="btn btn-outline btn-sm"><i class="icofont-clock-time"></i> Schedule</a>
              <a href="doctor-form.php?id=<?php echo $doctor['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
              <form method="post" action="doctors.php">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?php echo $doctor['id']; ?>">
                <button type="submit" class="btn btn-outline btn-sm"><?php if ($doctor['is_active'] == 1) { echo 'Deactivate'; } else { echo 'Activate'; } ?></button>
              </form>
              <form method="post" action="doctors.php" data-confirm="Delete <?php echo e($doctor['name']); ?>?">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?php echo $doctor['id']; ?>">
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php } ?>
    </tbody>
  </table></div></div>

<?php include 'includes/footer.php'; ?>
