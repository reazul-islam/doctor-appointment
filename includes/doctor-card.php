<?php
// One doctor card. Used on the home page and the doctors page.
// Before including, set $doctor (a row with the department name as department_name).
?>
<div class="card p-6 hover:shadow-xl hover:-translate-y-1 transition">
  <div class="flex items-center gap-4">
    <?php echo doctor_avatar($doctor); ?>
    <div>
      <h3 class="font-bold text-slate-800"><?php echo e($doctor['name']); ?></h3>
      <p class="text-sm text-blue-600 font-medium"><?php echo e($doctor['specialization']); ?></p>
    </div>
  </div>
  <p class="text-xs text-slate-500 mt-4"><?php echo e($doctor['qualification']); ?></p>
  <div class="flex items-center justify-between mt-3 text-sm text-slate-600">
    <span class="px-2.5 py-1 bg-blue-50 text-blue-700 rounded-full text-xs font-medium"><?php echo e($doctor['department_name']); ?></span>
    <span><?php echo (int) $doctor['experience_years']; ?> yrs exp.</span>
  </div>
  <div class="flex items-center justify-between mt-4 pt-4 border-t border-slate-100">
    <span class="text-slate-800 font-bold">৳ <?php echo number_format($doctor['fee']); ?><span class="text-xs font-normal text-slate-400"> / visit</span></span>
    <div class="flex gap-2">
      <a href="<?php echo url('doctor-profile.php?id=' . $doctor['id']); ?>" class="btn btn-outline btn-sm">Profile</a>
      <a href="<?php echo url('book-appointment.php?doctor_id=' . $doctor['id']); ?>" class="btn btn-primary btn-sm">Book</a>
    </div>
  </div>
</div>
