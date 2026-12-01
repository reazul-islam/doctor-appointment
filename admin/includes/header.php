<?php
// Admin panel layout: sidebar + top bar. Pages inside /admin/ include this file.
// Before including, the page must call require_admin() and may set $page_title.

if (!isset($page_title)) {
    $page_title = 'Admin';
}

// Who is logged in? (needed for the top bar)
$me = db_select_one('SELECT id, name FROM users WHERE id = ?', array((int) $_SESSION['user_id']));
$unread = count_unread($me['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo e($page_title); ?> - Admin | <?php echo e(get_setting('clinic_name', 'MediCare')); ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter', 'sans-serif'] } } } }</script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/icofont@1.0.0/dist/icofont.min.css">
  <link rel="stylesheet" href="<?php echo url('assets/css/custom.css'); ?>">
</head>
<body class="bg-slate-100 text-slate-700">
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-gradient-to-b from-blue-950 via-blue-900 to-blue-700 text-white transform -translate-x-full md:translate-x-0 md:static transition-transform print:hidden flex flex-col">
    <a href="<?php echo url('index.php'); ?>" class="flex items-center gap-2 px-5 h-16 border-b border-white/10">
      <span class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center font-bold text-xl">+</span>
      <span class="font-extrabold">MediCare <span class="text-blue-300 font-medium text-sm">Admin Panel</span></span>
    </a>
    <nav class="p-3 space-y-1 flex-1 overflow-y-auto">
      <?php echo panel_link('dashboard.php', 'icofont-home', 'Dashboard'); ?>
      <?php echo panel_link('appointments.php', 'icofont-calendar', 'Appointments'); ?>
      <?php echo panel_link('appointment-add.php', 'icofont-plus-circle', 'Add Appointment'); ?>
      <?php echo panel_link('doctors.php', 'icofont-doctor', 'Doctors'); ?>
      <?php echo panel_link('departments.php', 'icofont-hospital', 'Departments'); ?>
      <?php echo panel_link('services.php', 'icofont-test-tube', 'Services / Tests'); ?>
      <?php echo panel_link('users.php', 'icofont-users-alt-4', 'Users'); ?>
      <?php echo panel_link('messages.php', 'icofont-envelope', 'Messages'); ?>
      <?php echo panel_link('reports.php', 'icofont-chart-bar-graph', 'Reports'); ?>
      <?php echo panel_link('settings.php', 'icofont-settings', 'Settings'); ?>
      <?php echo panel_link('notifications.php', 'icofont-notification', 'Notifications'); ?>
      <?php echo panel_link('profile.php', 'icofont-user', 'My Profile'); ?>
    </nav>
    <div class="p-3 border-t border-white/10">
      <a href="<?php echo url('logout.php'); ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-blue-100 hover:bg-white/10"><i class="icofont-logout text-lg"></i>Logout</a>
    </div>
  </aside>

  <div class="flex-1 min-w-0">
    <!-- Top bar -->
    <header class="bg-white shadow-sm h-16 px-4 md:px-6 flex items-center justify-between print:hidden">
      <div class="flex items-center gap-3">
        <button id="sidebar-button" class="md:hidden text-2xl" aria-label="Menu"><i class="icofont-navigation-menu"></i></button>
        <h1 class="font-bold text-slate-800 text-lg"><?php echo e($page_title); ?></h1>
      </div>
      <div class="flex items-center gap-4">
        <a href="<?php echo url('admin/notifications.php'); ?>" class="relative text-xl"><i class="icofont-notification"></i><?php if ($unread > 0) { ?><span class="absolute -top-1.5 -right-2 bg-red-500 text-white text-[10px] font-bold rounded-full w-4 h-4 flex items-center justify-center"><?php echo $unread; ?></span><?php } ?></a>
        <div class="flex items-center gap-2">
          <div class="w-9 h-9 rounded-full bg-gradient-to-br from-blue-500 to-sky-400 text-white font-bold flex items-center justify-center"><?php echo e(strtoupper(substr($me['name'], 0, 1))); ?></div>
          <div class="hidden sm:block leading-tight"><div class="text-sm font-semibold text-slate-800"><?php echo e($me['name']); ?></div><div class="text-xs text-slate-500">Administrator</div></div>
        </div>
      </div>
    </header>

    <main class="p-4 md:p-6">
      <?php show_flash(); ?>
