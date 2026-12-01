<?php
// Doctor list. Filters (GET):  doctors.php?search=anwar&department=1
require_once 'includes/functions.php';

$page_title = 'Doctors';
$hero_title = 'Our Doctors';
$hero_text  = 'Find the right specialist and book your visit online.';

$search = '';
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}
$department_id = 0;
if (isset($_GET['department'])) {
    $department_id = (int) $_GET['department'];
}

// Build the query step by step (easy to read for beginners)
$sql = 'SELECT doctors.*, departments.name AS department_name
        FROM doctors
        JOIN departments ON departments.id = doctors.department_id
        WHERE doctors.is_active = 1';
$params = array();

if ($search != '') {
    $sql .= ' AND doctors.name LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($department_id > 0) {
    $sql .= ' AND doctors.department_id = ?';
    $params[] = $department_id;
}
$sql .= ' ORDER BY doctors.name';

$doctors = db_select_all($sql, $params);
$departments = db_select_all('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name');

include 'includes/header.php';
include 'includes/page-hero.php';
?>

  <section class="max-w-7xl mx-auto px-4 mt-10">
    <form method="get" action="<?php echo url('doctors.php'); ?>" class="card p-4 grid gap-3 md:grid-cols-4">
      <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Search by doctor name..." class="input md:col-span-2">
      <select name="department" class="input">
        <option value="0">All departments</option>
        <?php foreach ($departments as $department) { ?>
          <?php if ($department['id'] == $department_id) { $selected = 'selected'; } else { $selected = ''; } ?>
          <option value="<?php echo $department['id']; ?>" <?php echo $selected; ?>><?php echo e($department['name']); ?></option>
        <?php } ?>
      </select>
      <button type="submit" class="btn btn-primary"><i class="icofont-search-1"></i> Search</button>
    </form>

    <?php if (count($doctors) == 0) { ?>
      <p class="text-center text-slate-500 py-14">No doctors found. Try a different search.</p>
    <?php } ?>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-8">
      <?php foreach ($doctors as $doctor) { ?>
        <?php include 'includes/doctor-card.php'; ?>
      <?php } ?>
    </div>
  </section>

<?php include 'includes/footer.php'; ?>
