<?php
// Services / diagnostic tests, with a category filter:  services.php?category=Imaging
require_once 'includes/functions.php';

$page_title = 'Services';
$hero_title = 'Diagnostic Services';
$hero_text  = 'Accurate tests with modern equipment and quick reports.';

// The categories come from the data, so new categories appear automatically
$categories = db_select_all('SELECT DISTINCT category FROM services WHERE is_active = 1 ORDER BY category');

$selected = '';
if (isset($_GET['category'])) {
    $selected = $_GET['category'];
}

if ($selected != '') {
    $services = db_select_all('SELECT * FROM services WHERE is_active = 1 AND category = ? ORDER BY name', array($selected));
} else {
    $services = db_select_all('SELECT * FROM services WHERE is_active = 1 ORDER BY category, name');
}

include 'includes/header.php';
include 'includes/page-hero.php';
?>

  <section class="max-w-7xl mx-auto px-4 mt-10">
    <!-- Category filter buttons -->
    <div class="flex flex-wrap gap-2 mb-8">
      <?php if ($selected == '') { ?>
        <a href="<?php echo url('services.php'); ?>" class="btn btn-primary btn-sm">All</a>
      <?php } else { ?>
        <a href="<?php echo url('services.php'); ?>" class="btn btn-outline btn-sm">All</a>
      <?php } ?>
      <?php foreach ($categories as $category) { ?>
        <?php if ($selected == $category['category']) { ?>
          <a href="<?php echo url('services.php?category=' . urlencode($category['category'])); ?>" class="btn btn-primary btn-sm"><?php echo e($category['category']); ?></a>
        <?php } else { ?>
          <a href="<?php echo url('services.php?category=' . urlencode($category['category'])); ?>" class="btn btn-outline btn-sm"><?php echo e($category['category']); ?></a>
        <?php } ?>
      <?php } ?>
    </div>

    <?php if (count($services) == 0) { ?>
      <p class="text-center text-slate-500 py-10">No services found.</p>
    <?php } ?>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($services as $service) { ?>
        <div class="card p-6 hover:shadow-xl hover:-translate-y-1 transition">
          <div class="flex items-center justify-between">
            <span class="w-12 h-12 rounded-xl bg-sky-50 flex items-center justify-center text-2xl"><?php echo service_icon($service['category']); ?></span>
            <span class="px-2.5 py-1 bg-blue-50 text-blue-700 rounded-full text-xs font-medium"><?php echo e($service['category']); ?></span>
          </div>
          <h3 class="font-bold text-slate-800 mt-4"><?php echo e($service['name']); ?></h3>
          <p class="text-sm text-slate-500 mt-1"><?php echo e($service['description']); ?></p>
          <div class="mt-4 pt-4 border-t border-slate-100 font-bold text-blue-600 text-lg">৳ <?php echo number_format($service['price']); ?></div>
        </div>
      <?php } ?>
    </div>
  </section>

<?php include 'includes/footer.php'; ?>
