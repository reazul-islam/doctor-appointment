<?php
// Admin: services / diagnostic tests (add, edit, delete).  Edit link:  services.php?edit=3
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Services / Tests';

$form = array('id' => 0, 'name' => '', 'category' => '', 'price' => '', 'description' => '', 'is_active' => 1);
$error = '';

// ---- Delete ----
if ($_SERVER['REQUEST_METHOD'] == 'POST' && post_value('action') == 'delete') {
    db_execute('DELETE FROM services WHERE id = ?', array((int) post_value('id')));
    set_flash('success', 'Service deleted.');
    redirect('services.php');
}

// ---- Save (add or edit) ----
if ($_SERVER['REQUEST_METHOD'] == 'POST' && post_value('action') == 'save') {
    $form['id'] = (int) post_value('id');
    $form['name'] = post_value('name');
    $form['category'] = post_value('category');
    $form['price'] = post_value('price');
    $form['description'] = post_value('description');
    $form['is_active'] = 1;
    // The "Active" checkbox only exists in the edit form
    if ($form['id'] > 0 && !isset($_POST['is_active'])) {
        $form['is_active'] = 0;
    }

    if ($form['name'] == '' || $form['category'] == '') {
        $error = 'Please enter the service name and category.';
    } elseif (!is_numeric($form['price']) || $form['price'] < 0) {
        $error = 'Please enter a valid price (0 or more).';
    } elseif ($form['id'] > 0) {
        db_execute('UPDATE services SET name = ?, category = ?, price = ?, description = ?, is_active = ? WHERE id = ?',
            array($form['name'], $form['category'], $form['price'], $form['description'], $form['is_active'], $form['id']));
        set_flash('success', 'Service saved.');
        redirect('services.php');
    } else {
        db_insert('INSERT INTO services (name, category, price, description) VALUES (?, ?, ?, ?)',
            array($form['name'], $form['category'], $form['price'], $form['description']));
        set_flash('success', 'Service added.');
        redirect('services.php');
    }
}

// ---- Edit link: fill the form with the service ----
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['edit'])) {
    $found = db_select_one('SELECT * FROM services WHERE id = ?', array((int) get_value('edit')));
    if ($found != null) {
        $form = $found;
    }
}

$services = db_select_all('SELECT * FROM services ORDER BY category, name');
$categories = db_select_all('SELECT DISTINCT category FROM services ORDER BY category');

include 'includes/header.php';
?>

  <div class="grid lg:grid-cols-3 gap-6">
    <div class="card p-6 self-start">
      <?php if ($form['id'] > 0) { ?>
        <h3 class="font-bold text-slate-800 mb-4">Edit service</h3>
      <?php } else { ?>
        <h3 class="font-bold text-slate-800 mb-4">Add service</h3>
      <?php } ?>

      <?php if ($error != '') { ?>
        <div class="mb-4 px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
      <?php } ?>

      <form method="post" action="services.php" class="space-y-4">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>">
        <div><label class="label">Name</label><input name="name" value="<?php echo e($form['name']); ?>" class="input" required></div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="label">Category</label>
            <input name="category" value="<?php echo e($form['category']); ?>" list="category-list" class="input" placeholder="Imaging" required>
            <datalist id="category-list">
              <?php foreach ($categories as $category) { ?>
                <option value="<?php echo e($category['category']); ?>">
              <?php } ?>
            </datalist>
          </div>
          <div><label class="label">Price (৳)</label><input type="number" name="price" min="0" step="1" value="<?php echo e($form['price']); ?>" class="input" required></div>
        </div>
        <div><label class="label">Description</label><textarea name="description" rows="3" class="input"><?php echo e($form['description']); ?></textarea></div>
        <?php if ($form['id'] > 0) { ?>
          <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="w-4 h-4 accent-blue-600" <?php if ($form['is_active'] == 1) { echo 'checked'; } ?>> Active (shown on the website)</label>
        <?php } ?>
        <button type="submit" class="btn btn-primary w-full">Save service</button>
        <?php if ($form['id'] > 0) { ?>
          <a href="services.php" class="btn btn-outline w-full">Cancel edit</a>
        <?php } ?>
      </form>
    </div>

    <div class="card lg:col-span-2 overflow-hidden">
      <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Service</th><th>Category</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($services as $service) { ?>
            <tr>
              <td><span class="mr-2"><?php echo service_icon($service['category']); ?></span><b><?php echo e($service['name']); ?></b></td>
              <td><?php echo e($service['category']); ?></td>
              <td>৳ <?php echo number_format($service['price']); ?></td>
              <td>
                <?php if ($service['is_active'] == 1) { ?>
                  <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Active</span>
                <?php } else { ?>
                  <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-600">Inactive</span>
                <?php } ?>
              </td>
              <td>
                <div class="flex gap-1">
                  <a href="services.php?edit=<?php echo $service['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" action="services.php" data-confirm="Delete <?php echo e($service['name']); ?>?">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $service['id']; ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table></div>
    </div>
  </div>

<?php include 'includes/footer.php'; ?>
