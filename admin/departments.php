<?php
// Admin: departments (add, edit, delete).  Edit link:  departments.php?edit=3
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Departments';

// Values shown in the form (empty for a new department)
$form = array('id' => 0, 'name' => '', 'icon' => '', 'description' => '', 'is_active' => 1);
$error = '';

// ---- Delete ----
if ($_SERVER['REQUEST_METHOD'] == 'POST' && post_value('action') == 'delete') {
    $id = (int) post_value('id');
    $count = db_select_one('SELECT COUNT(*) AS total FROM doctors WHERE department_id = ?', array($id));
    if ($count['total'] > 0) {
        set_flash('error', 'This department has doctors. Move or delete the doctors first, or make the department inactive.');
    } else {
        db_execute('DELETE FROM departments WHERE id = ?', array($id));
        set_flash('success', 'Department deleted.');
    }
    redirect('departments.php');
}

// ---- Save (add or edit) ----
if ($_SERVER['REQUEST_METHOD'] == 'POST' && post_value('action') == 'save') {
    $form['id'] = (int) post_value('id');
    $form['name'] = post_value('name');
    $form['icon'] = post_value('icon');
    $form['description'] = post_value('description');
    $form['is_active'] = 1;
    // The "Active" checkbox only exists in the edit form
    if ($form['id'] > 0 && !isset($_POST['is_active'])) {
        $form['is_active'] = 0;
    }

    // The icon is an IcoFont class name, like icofont-heart-beat (empty is allowed)
    if ($form['name'] == '') {
        $error = 'Please enter the department name.';
    } elseif ($form['icon'] != '' && !preg_match('/^icofont-[a-z0-9-]+$/', $form['icon'])) {
        $error = 'The icon must be an IcoFont name like icofont-heart-beat. Find names at icofont.com/icons.';
    } elseif ($form['id'] > 0) {
        db_execute('UPDATE departments SET name = ?, icon = ?, description = ?, is_active = ? WHERE id = ?',
            array($form['name'], $form['icon'], $form['description'], $form['is_active'], $form['id']));
        set_flash('success', 'Department saved.');
        redirect('departments.php');
    } else {
        db_insert('INSERT INTO departments (name, icon, description) VALUES (?, ?, ?)',
            array($form['name'], $form['icon'], $form['description']));
        set_flash('success', 'Department added.');
        redirect('departments.php');
    }
}

// ---- Edit link: fill the form with the department ----
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['edit'])) {
    $found = db_select_one('SELECT * FROM departments WHERE id = ?', array((int) get_value('edit')));
    if ($found != null) {
        $form = $found;
    }
}

$departments = db_select_all('SELECT departments.*,
        (SELECT COUNT(*) FROM doctors WHERE doctors.department_id = departments.id) AS doctor_count
    FROM departments ORDER BY departments.name');

include 'includes/header.php';
?>

  <div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-6 self-start">
      <?php if ($form['id'] > 0) { ?>
        <h3 class="font-bold text-slate-800 mb-4">Edit department</h3>
      <?php } else { ?>
        <h3 class="font-bold text-slate-800 mb-4">Add department</h3>
      <?php } ?>

      <?php if ($error != '') { ?>
        <div class="mb-4 px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
      <?php } ?>

      <form method="post" action="departments.php" class="space-y-4">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>">
        <div><label class="label">Name</label><input name="name" value="<?php echo e($form['name']); ?>" class="input" required></div>
        <div>
          <label class="label">Icon (IcoFont name)</label>
          <input name="icon" value="<?php echo e($form['icon']); ?>" class="input" placeholder="icofont-stethoscope-alt">
          <p class="text-xs text-slate-400 mt-1">Pick a name from <a href="https://icofont.com/icons" target="_blank" class="text-blue-600 underline">icofont.com/icons</a>, for example icofont-heart-beat.</p>
        </div>
        <div><label class="label">Description</label><textarea name="description" rows="3" class="input"><?php echo e($form['description']); ?></textarea></div>
        <?php if ($form['id'] > 0) { ?>
          <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="w-4 h-4 accent-blue-600" <?php if ($form['is_active'] == 1) { echo 'checked'; } ?>> Active (shown on the website)</label>
        <?php } ?>
        <button type="submit" class="btn btn-primary w-full">Save department</button>
        <?php if ($form['id'] > 0) { ?>
          <a href="departments.php" class="btn btn-outline w-full">Cancel edit</a>
        <?php } ?>
      </form>
    </div>

    <div class="card lg:col-span-2 overflow-hidden">
      <table class="tbl">
        <thead><tr><th>Department</th><th>Doctors</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($departments as $department) { ?>
            <tr>
              <td><span class="text-xl mr-2 text-blue-600"><?php echo department_icon($department['icon']); ?></span><b><?php echo e($department['name']); ?></b><div class="text-xs text-slate-400 ml-8"><?php echo e($department['description']); ?></div></td>
              <td><?php echo $department['doctor_count']; ?></td>
              <td>
                <?php if ($department['is_active'] == 1) { ?>
                  <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Active</span>
                <?php } else { ?>
                  <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-600">Inactive</span>
                <?php } ?>
              </td>
              <td>
                <div class="flex gap-1">
                  <a href="departments.php?edit=<?php echo $department['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" action="departments.php" data-confirm="Delete the department <?php echo e($department['name']); ?>?">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $department['id']; ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

<?php include 'includes/footer.php'; ?>
