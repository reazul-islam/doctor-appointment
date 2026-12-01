<?php
// Create a new patient account: name + mobile number + password
require_once 'includes/functions.php';

if (is_logged_in()) {
    redirect(url('user/dashboard.php'));
}

$page_title = 'Register';
$name = '';
$mobile = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = post_value('name');
    $mobile = post_value('mobile');
    $password = post_password('password');
    $confirm = post_password('confirm_password');

    // Server-side checks (they still work if JavaScript is turned off)
    if ($name == '' || $mobile == '' || $password == '') {
        $error = 'Please fill in all fields.';
    } elseif (!is_valid_mobile($mobile)) {
        $error = 'Please enter a valid mobile number, like 01712345678.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password != $confirm) {
        $error = 'The two passwords do not match.';
    } elseif (db_select_one('SELECT id FROM users WHERE mobile = ?', array($mobile)) != null) {
        $error = 'This mobile number is already registered. Please log in.';
    } else {
        // Save the user. Never store the plain password.
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $new_id = db_insert("INSERT INTO users (name, mobile, password, role) VALUES (?, ?, ?, 'user')",
            array($name, $mobile, $hash));

        // Log the new user in straight away
        session_regenerate_id(true);
        $_SESSION['user_id'] = $new_id;
        $_SESSION['role'] = 'user';

        set_flash('success', 'Welcome to MediCare! Your account is ready.');
        redirect(url('user/dashboard.php'));
    }
}

include 'includes/header.php';
?>

  <section class="max-w-md mx-auto px-4 mt-14">
    <div class="card p-8">
      <div class="text-center mb-6">
        <span class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-blue-600 to-sky-400 text-white flex items-center justify-center font-bold text-3xl">+</span>
        <h1 class="text-2xl font-extrabold text-slate-800 mt-4">Create your account</h1>
        <p class="text-sm text-slate-500 mt-1">Register with your mobile number</p>
      </div>

      <?php if ($error != '') { ?>
        <div class="mb-4 px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
      <?php } ?>

      <form method="post" action="<?php echo url('register.php'); ?>" id="register-form" class="space-y-4">
        <div><label class="label">Full name</label><input name="name" value="<?php echo e($name); ?>" class="input" placeholder="Your name" required></div>
        <div><label class="label">Mobile number</label><input name="mobile" value="<?php echo e($mobile); ?>" class="input" placeholder="01712345678" required></div>
        <div><label class="label">Password</label><input type="password" name="password" class="input" placeholder="At least 6 characters" required></div>
        <div><label class="label">Confirm password</label><input type="password" name="confirm_password" class="input" placeholder="Type the password again" required></div>
        <p id="form-error" class="hidden text-sm text-red-600"></p>
        <button type="submit" class="btn btn-primary w-full">Register</button>
      </form>
      <p class="text-sm text-center text-slate-500 mt-6">Already have an account? <a href="<?php echo url('login.php'); ?>" class="text-blue-600 font-semibold">Login</a></p>
    </div>
  </section>

  <script src="<?php echo url('assets/js/register.js'); ?>"></script>

<?php include 'includes/footer.php'; ?>
