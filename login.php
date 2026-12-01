<?php
// Login with mobile number + password. One page for users and admins.
require_once 'includes/functions.php';

// Already logged in? Go to the right panel.
if (is_logged_in()) {
    if (is_admin()) {
        redirect(url('admin/dashboard.php'));
    }
    redirect(url('user/dashboard.php'));
}

$page_title = 'Login';
$mobile = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mobile = post_value('mobile');
    $password = post_password('password');

    $user = db_select_one('SELECT * FROM users WHERE mobile = ?', array($mobile));

    // One message for every failure, so nobody can guess which mobile numbers exist
    if ($user == null || !password_verify($password, $user['password'])) {
        $error = 'Wrong mobile number or password.';
    } elseif ($user['is_active'] == 0) {
        $error = 'This account is blocked. Please call the clinic.';
    } else {
        // Login OK: remember the user in the session
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] == 'admin') {
            redirect(url('admin/dashboard.php'));
        }
        redirect(url('user/dashboard.php'));
    }
}

include 'includes/header.php';
?>

  <section class="max-w-md mx-auto px-4 mt-14">
    <div class="card p-8">
      <div class="text-center mb-6">
        <span class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-blue-600 to-sky-400 text-white flex items-center justify-center font-bold text-3xl">+</span>
        <h1 class="text-2xl font-extrabold text-slate-800 mt-4">Welcome back</h1>
        <p class="text-sm text-slate-500 mt-1">Log in with your mobile number</p>
      </div>

      <?php show_flash(); ?>
      <?php if ($error != '') { ?>
        <div class="mb-4 px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
      <?php } ?>

      <form method="post" action="<?php echo url('login.php'); ?>" class="space-y-4">
        <div><label class="label">Mobile number</label><input name="mobile" value="<?php echo e($mobile); ?>" class="input" placeholder="01712345678" required></div>
        <div><label class="label">Password</label><input type="password" name="password" class="input" placeholder="••••••••" required></div>
        <button type="submit" class="btn btn-primary w-full">Login</button>
      </form>
      <p class="text-sm text-center text-slate-500 mt-6">New here? <a href="<?php echo url('register.php'); ?>" class="text-blue-600 font-semibold">Create an account</a></p>
    </div>
  </section>

<?php include 'includes/footer.php'; ?>
