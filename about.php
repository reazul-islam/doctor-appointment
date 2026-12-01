<?php
// About page
require_once 'includes/functions.php';

$page_title = 'About';
$hero_title = 'About ' . get_setting('clinic_name');
$hero_text  = get_setting('about_text');

include 'includes/header.php';
include 'includes/page-hero.php';
?>

  <section class="max-w-7xl mx-auto px-4 mt-14 grid md:grid-cols-2 gap-10 items-center">
    <div class="hero-bg rounded-3xl h-80 flex items-center justify-center text-8xl"><i class="icofont-hospital"></i></div>
    <div>
      <span class="text-blue-600 font-semibold text-sm uppercase tracking-wide">Our Story</span>
      <h2 class="text-3xl font-extrabold text-slate-800 mt-1">Caring for families, every day</h2>
      <p class="mt-4 text-slate-600">MediCare started as a small clinic with three doctors. Today we are a full diagnostic center with specialists in many departments, a modern pathology lab and imaging unit. Our goal is simple: quality care that is easy to reach.</p>
      <p class="mt-3 text-slate-600">With our online appointment system, patients can book a doctor in minutes, for themselves or for a family member.</p>
    </div>
  </section>

  <section class="max-w-7xl mx-auto px-4 mt-14 grid md:grid-cols-3 gap-5">
    <div class="card p-6"><div class="text-3xl mb-3 text-blue-600"><i class="icofont-focus"></i></div><h3 class="font-bold text-slate-800">Our Mission</h3><p class="text-sm text-slate-500 mt-2">To provide accurate diagnosis and compassionate care at a fair price.</p></div>
    <div class="card p-6"><div class="text-3xl mb-3 text-blue-600"><i class="icofont-eye"></i></div><h3 class="font-bold text-slate-800">Our Vision</h3><p class="text-sm text-slate-500 mt-2">To be the most trusted healthcare partner in our community.</p></div>
    <div class="card p-6"><div class="text-3xl mb-3 text-blue-600"><i class="icofont-clock-time"></i></div><h3 class="font-bold text-slate-800">Opening Hours</h3><p class="text-sm text-slate-500 mt-2"><?php echo e(get_setting('opening_hours')); ?></p></div>
  </section>

<?php include 'includes/footer.php'; ?>
