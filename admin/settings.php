<?php
// Admin: settings. Everything is saved in the "settings" table and used across the site
// through get_setting('key').
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Settings';

// The setting keys on this page
$text_keys = array('clinic_name', 'clinic_tagline', 'clinic_phone', 'clinic_address', 'opening_hours', 'about_text');
$number_keys = array('default_slot_minutes', 'booking_days_ahead', 'max_active_appointments');

// Show the saved values (or, after an error, what the admin typed)
$values = array();
foreach (array_merge($text_keys, $number_keys, array('booking_enabled')) as $key) {
    $values[$key] = get_setting($key);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($text_keys as $key) {
        $values[$key] = post_value($key);
    }
    foreach ($number_keys as $key) {
        $values[$key] = post_value($key);
    }
    $values['booking_enabled'] = '0';
    if (post_value('booking_enabled') == '1') {
        $values['booking_enabled'] = '1';
    }

    if ($values['clinic_name'] == '' || $values['clinic_phone'] == '') {
        $error = 'Please enter the clinic name and phone number.';
    } elseif (!is_numeric($values['default_slot_minutes']) || $values['default_slot_minutes'] < 1 || $values['default_slot_minutes'] > 120) {
        $error = 'Slot length must be between 1 and 120 minutes.';
    } elseif (!is_numeric($values['booking_days_ahead']) || $values['booking_days_ahead'] < 1 || $values['booking_days_ahead'] > 365) {
        $error = 'Days ahead must be between 1 and 365.';
    } elseif (!is_numeric($values['max_active_appointments']) || $values['max_active_appointments'] < 1 || $values['max_active_appointments'] > 50) {
        $error = 'Max active appointments must be between 1 and 50.';
    } else {
        // Whole numbers only (so "10.5" is saved as 10)
        foreach ($number_keys as $key) {
            $values[$key] = (int) $values[$key];
        }
        foreach ($values as $key => $value) {
            db_execute('UPDATE settings SET setting_value = ? WHERE setting_key = ?', array((string) $value, $key));
        }
        set_flash('success', 'Settings saved.');
        redirect('settings.php');
    }
}

include 'includes/header.php';
?>

  <form method="post" action="settings.php" class="max-w-4xl space-y-6">
    <?php if ($error != '') { ?>
      <div class="px-4 py-3 rounded-xl border bg-red-50 border-red-300 text-red-800 text-sm font-medium"><?php echo e($error); ?></div>
    <?php } ?>

    <div class="card p-6">
      <h3 class="font-bold text-slate-800 mb-4">Clinic information</h3>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="label">Clinic name</label><input name="clinic_name" value="<?php echo e($values['clinic_name']); ?>" class="input" required></div>
        <div><label class="label">Tagline</label><input name="clinic_tagline" value="<?php echo e($values['clinic_tagline']); ?>" class="input"></div>
        <div><label class="label">Clinic phone</label><input name="clinic_phone" value="<?php echo e($values['clinic_phone']); ?>" class="input" required></div>
        <div><label class="label">Opening hours</label><input name="opening_hours" value="<?php echo e($values['opening_hours']); ?>" class="input"></div>
        <div class="sm:col-span-2"><label class="label">Address</label><input name="clinic_address" value="<?php echo e($values['clinic_address']); ?>" class="input"></div>
        <div class="sm:col-span-2"><label class="label">About text</label><textarea name="about_text" rows="3" class="input"><?php echo e($values['about_text']); ?></textarea></div>
      </div>
    </div>

    <div class="card p-6">
      <h3 class="font-bold text-slate-800 mb-4">Booking rules</h3>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="label">Default slot length (minutes)</label><input type="number" name="default_slot_minutes" min="1" max="120" value="<?php echo e($values['default_slot_minutes']); ?>" class="input"></div>
        <div><label class="label">Days ahead a patient can book</label><input type="number" name="booking_days_ahead" min="1" max="365" value="<?php echo e($values['booking_days_ahead']); ?>" class="input"></div>
        <div><label class="label">Max active appointments per booker</label><input type="number" name="max_active_appointments" min="1" max="50" value="<?php echo e($values['max_active_appointments']); ?>" class="input"></div>
        <div>
          <label class="label">Online booking</label>
          <select name="booking_enabled" class="input">
            <option value="1" <?php if ($values['booking_enabled'] == '1') { echo 'selected'; } ?>>On</option>
            <option value="0" <?php if ($values['booking_enabled'] == '0') { echo 'selected'; } ?>>Off</option>
          </select>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary">Save settings</button>
  </form>

<?php include 'includes/footer.php'; ?>
