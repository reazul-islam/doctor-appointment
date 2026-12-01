<?php
// Public site header: top info bar + navigation.
// Before including this file, a page can set:  $page_title = 'Doctors';
require_once __DIR__ . '/functions.php';

if (!isset($page_title)) {
    $page_title = 'Home';
}

// Where does the "Login" / "My Account" link go?
if (is_logged_in() && is_admin()) {
    $account_link = url('admin/dashboard.php');
} elseif (is_logged_in()) {
    $account_link = url('user/dashboard.php');
} else {
    $account_link = url('login.php');
}

// Menu items: file name => label (used for both desktop and mobile menus)
$menu_items = array(
    'index.php'       => 'Home',
    'about.php'       => 'About',
    'departments.php' => 'Departments',
    'doctors.php'     => 'Doctors',
    'services.php'    => 'Services',
    'contact.php'     => 'Contact',
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo e($page_title); ?> | <?php echo e(get_setting('clinic_name', 'MediCare')); ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter', 'sans-serif'] } } } }</script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/icofont@1.0.0/dist/icofont.min.css">
  <link rel="stylesheet" href="<?php echo url('assets/css/custom.css'); ?>">
</head>
<body class="bg-slate-50 text-slate-700">

  <!-- Top info bar (clinic info comes from Settings) -->
  <div class="bg-blue-900 text-blue-100 text-xs hidden md:block">
    <div class="max-w-7xl mx-auto px-4 py-2 flex justify-between">
      <span><i class="icofont-location-pin"></i> <?php echo e(get_setting('clinic_address')); ?> &nbsp;&nbsp; <i class="icofont-clock-time"></i> <?php echo e(get_setting('opening_hours')); ?></span>
      <span><i class="icofont-phone"></i> Call us: <?php echo e(get_setting('clinic_phone')); ?></span>
    </div>
  </div>

  <!-- Navigation -->
  <header class="bg-white/90 backdrop-blur sticky top-0 z-50 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
      <a href="<?php echo url('index.php'); ?>" class="flex items-center gap-2">
        <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-sky-400 text-white flex items-center justify-center font-bold text-xl">+</span>
        <span class="font-extrabold text-lg text-blue-900">MediCare</span>
      </a>

      <nav class="hidden md:flex items-center gap-6">
        <?php foreach ($menu_items as $file => $label) { ?>
          <?php if (is_current($file)) { ?>
            <a href="<?php echo url($file); ?>" class="text-sm text-blue-600 font-semibold"><?php echo $label; ?></a>
          <?php } else { ?>
            <a href="<?php echo url($file); ?>" class="text-sm text-slate-600 hover:text-blue-600"><?php echo $label; ?></a>
          <?php } ?>
        <?php } ?>
      </nav>

      <div class="hidden md:flex items-center gap-3">
        <?php if (is_logged_in()) { ?>
          <a href="<?php echo $account_link; ?>" class="text-sm font-semibold text-blue-700 hover:underline">My Account</a>
          <a href="<?php echo url('logout.php'); ?>" class="text-sm text-slate-500 hover:underline">Logout</a>
        <?php } else { ?>
          <a href="<?php echo url('login.php'); ?>" class="text-sm font-semibold text-blue-700 hover:underline">Login</a>
        <?php } ?>
        <a href="<?php echo url('book-appointment.php'); ?>" class="btn btn-primary btn-sm">Book Appointment</a>
      </div>

      <button id="menu-button" class="md:hidden p-2 text-2xl" aria-label="Menu"><i class="icofont-navigation-menu"></i></button>
    </div>

    <!-- Mobile menu (shown/hidden by assets/js/main.js) -->
    <div id="mobile-menu" class="hidden md:hidden border-t border-slate-200 px-4 pb-4">
      <?php foreach ($menu_items as $file => $label) { ?>
        <a href="<?php echo url($file); ?>" class="block py-2 text-slate-700"><?php echo $label; ?></a>
      <?php } ?>
      <?php if (is_logged_in()) { ?>
        <a href="<?php echo $account_link; ?>" class="block py-2 text-blue-700 font-semibold">My Account</a>
        <a href="<?php echo url('logout.php'); ?>" class="block py-2 text-slate-500">Logout</a>
      <?php } else { ?>
        <a href="<?php echo url('login.php'); ?>" class="block py-2 text-blue-700 font-semibold">Login / Register</a>
      <?php } ?>
      <a href="<?php echo url('book-appointment.php'); ?>" class="btn btn-primary w-full mt-2">Book Appointment</a>
    </div>
  </header>

  <main>
