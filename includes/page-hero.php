<?php
// Blue title banner at the top of inner pages.
// Before including, set $hero_title and $hero_text.
?>
  <section class="hero-bg text-white">
    <div class="max-w-7xl mx-auto px-4 py-14 text-center">
      <h1 class="text-3xl md:text-4xl font-extrabold"><?php echo e($hero_title); ?></h1>
      <p class="mt-3 text-blue-100 max-w-2xl mx-auto"><?php echo e($hero_text); ?></p>
    </div>
  </section>
