<?php
// Contact page: shows clinic info and saves the message form into contact_messages
require_once 'includes/functions.php';

$page_title = 'Contact';
$hero_title = 'Contact Us';
$hero_text  = 'Questions? Send us a message or call us directly.';

$name = '';
$mobile = '';
$subject = '';
$message = '';
$error = '';

// Pre-fill name and mobile for a logged-in user
if (is_logged_in()) {
    $me = db_select_one('SELECT name, mobile FROM users WHERE id = ?', array((int) $_SESSION['user_id']));
    if ($me != null) {
        $name = $me['name'];
        $mobile = $me['mobile'];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name    = trim($_POST['name']);
    $mobile  = trim($_POST['mobile']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    // Simple checks (the server must not trust the browser)
    if ($name == '' || $mobile == '' || $message == '') {
        $error = 'Please fill in your name, mobile number and message.';
    } elseif (!is_valid_mobile($mobile)) {
        $error = 'Please enter a valid mobile number, like 01712345678.';
    } else {
        db_execute('INSERT INTO contact_messages (name, mobile, subject, message) VALUES (?, ?, ?, ?)',
            array($name, $mobile, $subject, $message));
        notify_admins('New contact message', 'Message from ' . $name . ' (' . $mobile . ').', 'admin/messages.php');

        set_flash('success', 'Thank you! Your message has been sent. We will call you soon.');
        redirect(url('contact.php'));
    }
}

include 'includes/header.php';
include 'includes/page-hero.php';
?>

  <section class="max-w-6xl mx-auto px-4 mt-12 grid md:grid-cols-5 gap-8">
    <div class="md:col-span-2 space-y-4">
      <div class="card p-5 flex gap-4"><span class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center text-xl text-blue-600"><i class="icofont-location-pin"></i></span><div><h3 class="font-semibold text-slate-800">Address</h3><p class="text-sm text-slate-500"><?php echo e(get_setting('clinic_address')); ?></p></div></div>
      <div class="card p-5 flex gap-4"><span class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center text-xl text-blue-600"><i class="icofont-phone"></i></span><div><h3 class="font-semibold text-slate-800">Phone</h3><p class="text-sm text-slate-500"><?php echo e(get_setting('clinic_phone')); ?></p></div></div>
      <div class="card p-5 flex gap-4"><span class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center text-xl text-blue-600"><i class="icofont-clock-time"></i></span><div><h3 class="font-semibold text-slate-800">Opening hours</h3><p class="text-sm text-slate-500"><?php echo e(get_setting('opening_hours')); ?></p></div></div>
      <div class="rounded-2xl h-44 bg-gradient-to-br from-blue-100 to-sky-100 flex items-center justify-center text-slate-500 text-sm border border-blue-200"><i class="icofont-google-map text-xl mr-2"></i> Map placeholder</div>
    </div>

    <form method="post" action="<?php echo url('contact.php'); ?>" class="md:col-span-3 card p-6 space-y-4">
      <h2 class="text-xl font-bold text-slate-800">Send us a message</h2>

      <?php show_flash(); ?>
      <?php if ($error != '') { ?>
        <div class="px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
      <?php } ?>

      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="label">Your name</label><input name="name" value="<?php echo e($name); ?>" class="input" placeholder="Full name" required></div>
        <div><label class="label">Mobile number</label><input name="mobile" value="<?php echo e($mobile); ?>" class="input" placeholder="01712345678" required></div>
      </div>
      <div><label class="label">Subject</label><input name="subject" value="<?php echo e($subject); ?>" class="input" placeholder="What is this about?"></div>
      <div><label class="label">Message</label><textarea name="message" rows="5" class="input" placeholder="Write your message..." required><?php echo e($message); ?></textarea></div>
      <button type="submit" class="btn btn-primary">Send Message</button>
    </form>
  </section>

<?php include 'includes/footer.php'; ?>
