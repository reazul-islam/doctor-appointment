<?php
// Departments, each with its doctors
require_once 'includes/functions.php';

$page_title = 'Departments';
$hero_title = 'Our Departments';
$hero_text  = 'Specialized care across all major medical fields.';

$departments = db_select_all('SELECT * FROM departments WHERE is_active = 1 ORDER BY name');

// Put each department's doctors inside the department row
$index = 0;
foreach ($departments as $department) {
    $departments[$index]['doctors'] = db_select_all(
        'SELECT * FROM doctors WHERE is_active = 1 AND department_id = ? ORDER BY name',
        array((int) $department['id'])
    );
    $index++;
}

include 'includes/header.php';
include 'includes/page-hero.php';
?>

  <section class="max-w-7xl mx-auto px-4 mt-12 grid md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach ($departments as $department) { ?>
      <?php $doctor_count = count($department['doctors']); ?>
      <div class="card p-6">
        <div class="flex items-center gap-4">
          <span class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl"><?php echo department_icon($department['icon']); ?></span>
          <div>
            <h3 class="font-bold text-slate-800 text-lg"><?php echo e($department['name']); ?></h3>
            <p class="text-xs text-blue-600 font-medium"><?php echo $doctor_count; ?> <?php if ($doctor_count == 1) { echo 'doctor'; } else { echo 'doctors'; } ?></p>
          </div>
        </div>
        <p class="text-sm text-slate-500 mt-4"><?php echo e($department['description']); ?></p>
        <div class="mt-4 space-y-2">
          <?php foreach ($department['doctors'] as $doctor) { ?>
            <div class="flex items-center gap-3 text-sm">
              <?php echo doctor_avatar($doctor, 'w-8 h-8 text-xs'); ?>
              <span class="text-slate-700"><?php echo e($doctor['name']); ?></span>
            </div>
          <?php } ?>
        </div>
        <a href="<?php echo url('doctors.php?department=' . $department['id']); ?>" class="btn btn-outline btn-sm mt-5">View doctors</a>
      </div>
    <?php } ?>
  </section>

<?php include 'includes/footer.php'; ?>
