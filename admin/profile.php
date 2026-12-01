<?php
// Admin: own profile. Change own name and password.
// Two forms on one page; a hidden field "action" tells which one was sent.
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'My Profile';
$user_id = (int) $_SESSION['user_id'];

$profile_error = '';
$password_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (post_value('action') == 'profile') {
        $name = post_value('name');
        if ($name == '') {
            $profile_error = 'Please enter your name.';
        } else {
            db_execute('UPDATE users SET name = ? WHERE id = ?', array($name, $user_id));
            set_flash('success', 'Your profile was saved.');
            redirect('profile.php');
        }
    }

    if (post_value('action') == 'password') {
        $me = db_select_one('SELECT password FROM users WHERE id = ?', array($user_id));

        if (!password_verify(post_password('current_password'), $me['password'])) {
            $password_error = 'Your current password is wrong.';
        } elseif (strlen(post_password('new_password')) < 6) {
            $password_error = 'The new password must be at least 6 characters.';
        } elseif (post_password('new_password') != post_password('confirm_password')) {
            $password_error = 'The two new passwords do not match.';
        } else {
            db_execute('UPDATE users SET password = ? WHERE id = ?', array(password_hash(post_password('new_password'), PASSWORD_DEFAULT), $user_id));
            set_flash('success', 'Your password was changed.');
            redirect('profile.php');
        }
    }
}

// Load after saving, so the form shows the newest values
$user = db_select_one('SELECT * FROM users WHERE id = ?', array($user_id));

include 'includes/header.php';
?>

  <div class="grid lg:grid-cols-2 gap-6 max-w-5xl">
    <form method="post" action="profile.php" class="card p-6 space-y-4">
      <input type="hidden" name="action" value="profile">
      <h3 class="font-bold text-slate-800">Admin information</h3>
      <?php if ($profile_error != '') { ?>
        <div class="px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($profile_error); ?></div>
      <?php } ?>
      <div><label class="label">Full name</label><input name="name" value="<?php echo e($user['name']); ?>" class="input" required></div>
      <div><label class="label">Mobile number (login)</label><input class="input bg-slate-100" value="<?php echo e($user['mobile']); ?>" disabled></div>
      <button type="submit" class="btn btn-primary">Save changes</button>
    </form>

    <form method="post" action="profile.php" class="card p-6 space-y-4 self-start">
      <input type="hidden" name="action" value="password">
      <h3 class="font-bold text-slate-800">Change password</h3>
      <?php if ($password_error != '') { ?>
        <div class="px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($password_error); ?></div>
      <?php } ?>
      <div><label class="label">Current password</label><input type="password" name="current_password" class="input" required></div>
      <div><label class="label">New password</label><input type="password" name="new_password" class="input" required></div>
      <div><label class="label">Confirm new password</label><input type="password" name="confirm_password" class="input" required></div>
      <button type="submit" class="btn btn-primary">Update password</button>
    </form>
  </div>

<?php include 'includes/footer.php'; ?>
