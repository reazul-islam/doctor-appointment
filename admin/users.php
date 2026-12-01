<?php
// Admin: users. Create a user or admin (by mobile number), edit, change role,
// activate / deactivate, reset password.   Edit link:  users.php?edit=3
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Users';
$my_id = (int) $_SESSION['user_id'];

$form = array('id' => 0, 'name' => '', 'mobile' => '', 'role' => 'user', 'is_active' => 1);
$error = '';
$reset_error = '';

// ---- Reset password (admin types a new one for the user) ----
if ($_SERVER['REQUEST_METHOD'] == 'POST' && post_value('action') == 'reset_password') {
    $id = (int) post_value('id');
    $new_password = post_password('new_password');
    if (strlen($new_password) < 6) {
        $reset_error = 'The new password must be at least 6 characters.';
        $form = db_select_one('SELECT * FROM users WHERE id = ?', array($id));
    } else {
        db_execute('UPDATE users SET password = ? WHERE id = ?', array(password_hash($new_password, PASSWORD_DEFAULT), $id));
        set_flash('success', 'Password was reset. Tell the user the new password.');
        redirect('users.php');
    }
}

// ---- Save (create or edit) ----
if ($_SERVER['REQUEST_METHOD'] == 'POST' && post_value('action') == 'save') {
    $form['id'] = (int) post_value('id');
    $form['name'] = post_value('name');
    $form['mobile'] = post_value('mobile');
    // (the role box is disabled when editing yourself, so it may be missing from the form)
    $form['role'] = 'user';
    if (post_value('role') == 'admin') {
        $form['role'] = 'admin';
    }
    // The "Active" checkbox only exists in the edit form
    $form['is_active'] = 1;
    if ($form['id'] > 0 && !isset($_POST['is_active'])) {
        $form['is_active'] = 0;
    }
    // An admin cannot lock himself out: own role stays admin and own account stays active
    if ($form['id'] == $my_id) {
        $form['role'] = 'admin';
        $form['is_active'] = 1;
    }

    // Is the mobile number already used by somebody else?
    $same = db_select_one('SELECT id FROM users WHERE mobile = ? AND id != ?', array($form['mobile'], $form['id']));

    if ($form['name'] == '') {
        $error = 'Please enter the name.';
    } elseif (!is_valid_mobile($form['mobile'])) {
        $error = 'Please enter a valid mobile number, like 01712345678.';
    } elseif ($same != null) {
        $error = 'This mobile number is already used by another user.';
    } elseif ($form['id'] == 0 && strlen(post_password('password')) < 6) {
        $error = 'The starting password must be at least 6 characters.';
    } elseif ($form['id'] > 0) {
        db_execute('UPDATE users SET name = ?, mobile = ?, role = ?, is_active = ? WHERE id = ?',
            array($form['name'], $form['mobile'], $form['role'], $form['is_active'], $form['id']));
        set_flash('success', 'User saved.');
        redirect('users.php');
    } else {
        db_insert('INSERT INTO users (name, mobile, password, role) VALUES (?, ?, ?, ?)',
            array($form['name'], $form['mobile'], password_hash(post_password('password'), PASSWORD_DEFAULT), $form['role']));
        set_flash('success', 'User created. Tell the user the starting password.');
        redirect('users.php');
    }
}

// ---- Edit link: fill the form with the user ----
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['edit'])) {
    $found = db_select_one('SELECT * FROM users WHERE id = ?', array((int) get_value('edit')));
    if ($found != null) {
        $form = $found;
    }
}

$users = db_select_all('SELECT users.*,
        (SELECT COUNT(*) FROM appointments WHERE appointments.user_id = users.id) AS appointment_count
    FROM users ORDER BY users.role, users.name');

include 'includes/header.php';
?>

  <div class="grid lg:grid-cols-3 gap-6">
    <div class="space-y-6 self-start">
      <div class="card p-6">
        <?php if ($form['id'] > 0) { ?>
          <h3 class="font-bold text-slate-800 mb-4">Edit user</h3>
        <?php } else { ?>
          <h3 class="font-bold text-slate-800 mb-4">Create user / admin</h3>
        <?php } ?>

        <?php if ($error != '') { ?>
          <div class="mb-4 px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
        <?php } ?>

        <form method="post" action="users.php" class="space-y-4">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>">
          <div><label class="label">Full name</label><input name="name" value="<?php echo e($form['name']); ?>" class="input" required></div>
          <div><label class="label">Mobile number (login)</label><input name="mobile" value="<?php echo e($form['mobile']); ?>" class="input" placeholder="01712345678" required></div>
          <?php if ($form['id'] == 0) { ?>
            <div><label class="label">Starting password</label><input name="password" class="input" placeholder="At least 6 characters" required></div>
          <?php } ?>
          <div>
            <label class="label">Role</label>
            <select name="role" class="input" <?php if ($form['id'] == $my_id) { echo 'disabled'; } ?>>
              <option value="user" <?php if ($form['role'] == 'user') { echo 'selected'; } ?>>User (patient)</option>
              <option value="admin" <?php if ($form['role'] == 'admin') { echo 'selected'; } ?>>Admin</option>
            </select>
          </div>
          <?php if ($form['id'] > 0 && $form['id'] != $my_id) { ?>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="w-4 h-4 accent-blue-600" <?php if ($form['is_active'] == 1) { echo 'checked'; } ?>> Active (can log in)</label>
          <?php } ?>
          <?php if ($form['id'] == $my_id) { ?>
            <p class="text-xs text-slate-400">This is your own account: your role and status cannot be changed here.</p>
          <?php } ?>
          <button type="submit" class="btn btn-primary w-full">Save user</button>
          <?php if ($form['id'] > 0) { ?>
            <a href="users.php" class="btn btn-outline w-full">Cancel edit</a>
          <?php } ?>
        </form>
      </div>

      <?php if ($form['id'] > 0) { ?>
        <div class="card p-6" id="reset">
          <h3 class="font-bold text-slate-800 mb-4">Reset password</h3>
          <?php if ($reset_error != '') { ?>
            <div class="mb-4 px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($reset_error); ?></div>
          <?php } ?>
          <form method="post" action="users.php?edit=<?php echo (int) $form['id']; ?>" class="space-y-4" data-confirm="Set a new password for <?php echo e($form['name']); ?>?">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>">
            <div><label class="label">New password</label><input name="new_password" class="input" placeholder="At least 6 characters" required></div>
            <button type="submit" class="btn btn-outline w-full">Reset password</button>
          </form>
        </div>
      <?php } ?>
    </div>

    <div class="card lg:col-span-2 overflow-hidden">
      <p class="md:hidden px-4 pt-3 text-xs text-slate-400">Swipe the table sideways to see the action buttons.</p>
      <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>User</th><th>Role</th><th>Appointments</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $user) { ?>
          <tr>
            <td>
              <div class="flex items-center gap-3">
                <div class="w-9 h-9 text-sm rounded-full bg-gradient-to-br from-blue-500 to-sky-400 text-white font-bold flex items-center justify-center shrink-0"><?php echo e(strtoupper(substr($user['name'], 0, 1))); ?></div>
                <div><div class="font-medium text-slate-800"><?php echo e($user['name']); ?></div><div class="text-xs text-slate-400"><?php echo e($user['mobile']); ?></div></div>
              </div>
            </td>
            <td>
              <?php if ($user['role'] == 'admin') { ?>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">admin</span>
              <?php } else { ?>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">user</span>
              <?php } ?>
            </td>
            <td><?php echo $user['appointment_count']; ?></td>
            <td>
              <?php if ($user['is_active'] == 1) { ?>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Active</span>
              <?php } else { ?>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-600">Inactive</span>
              <?php } ?>
            </td>
            <td>
              <div class="flex flex-wrap gap-1">
                <a href="user-history.php?id=<?php echo $user['id']; ?>" class="btn btn-outline btn-sm">History</a>
                <a href="users.php?edit=<?php echo $user['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                <a href="users.php?edit=<?php echo $user['id']; ?>#reset" class="btn btn-outline btn-sm">Reset password</a>
              </div>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table></div></div>
  </div>

<?php include 'includes/footer.php'; ?>
