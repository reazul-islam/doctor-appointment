  </main>

  <!-- Footer (clinic info comes from Settings) -->
  <footer class="bg-blue-950 text-blue-200 mt-20">
    <div class="max-w-7xl mx-auto px-4 py-12 grid gap-8 md:grid-cols-4">
      <div class="md:col-span-2">
        <div class="flex items-center gap-2 mb-3">
          <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-sky-400 text-white flex items-center justify-center font-bold text-xl">+</span>
          <span class="font-extrabold text-lg text-white">MediCare</span>
        </div>
        <p class="text-sm text-blue-300 max-w-sm"><?php echo e(get_setting('about_text')); ?></p>
      </div>
      <div>
        <h4 class="font-semibold text-white mb-3">Quick Links</h4>
        <ul class="space-y-2 text-sm">
          <li><a href="<?php echo url('doctors.php'); ?>" class="hover:text-white">Our Doctors</a></li>
          <li><a href="<?php echo url('services.php'); ?>" class="hover:text-white">Services</a></li>
          <li><a href="<?php echo url('book-appointment.php'); ?>" class="hover:text-white">Book Appointment</a></li>
          <li><a href="<?php echo url('faq.php'); ?>" class="hover:text-white">FAQ</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-semibold text-white mb-3">Contact</h4>
        <ul class="space-y-2 text-sm">
          <li><i class="icofont-location-pin"></i> <?php echo e(get_setting('clinic_address')); ?></li>
          <li><i class="icofont-phone"></i> <?php echo e(get_setting('clinic_phone')); ?></li>
          <li><i class="icofont-clock-time"></i> <?php echo e(get_setting('opening_hours')); ?></li>
        </ul>
      </div>
    </div>
    <div class="border-t border-blue-900 py-4 text-center text-xs text-blue-400">© <?php echo date('Y'); ?> <?php echo e(get_setting('clinic_name')); ?>. Training project.</div>
  </footer>

  <script src="<?php echo url('assets/js/main.js'); ?>"></script>
</body>
</html>
