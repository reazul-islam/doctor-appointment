<?php
// Home page
require_once 'includes/functions.php';

$page_title = 'Home';

// Quick stats (real numbers from the database)
$stat_doctors  = db_select_one('SELECT COUNT(*) AS total FROM doctors WHERE is_active = 1');
$stat_patients = db_select_one("SELECT COUNT(*) AS total FROM users WHERE role = 'user'");
$stat_services = db_select_one('SELECT COUNT(*) AS total FROM services WHERE is_active = 1');
$stat_depts    = db_select_one('SELECT COUNT(*) AS total FROM departments WHERE is_active = 1');

// Featured departments, doctors and services
$departments = db_select_all('SELECT * FROM departments WHERE is_active = 1 ORDER BY id LIMIT 6');

$doctors = db_select_all('SELECT doctors.*, departments.name AS department_name
    FROM doctors
    JOIN departments ON departments.id = doctors.department_id
    WHERE doctors.is_active = 1
    ORDER BY doctors.id LIMIT 4');

$services = db_select_all('SELECT * FROM services WHERE is_active = 1 ORDER BY id LIMIT 6');

include 'includes/header.php';
?>

  <!-- Hero -->
  <section class="hero-bg text-white relative overflow-hidden">
    <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/10 rounded-full"></div>
    <div class="absolute bottom-0 left-1/3 w-64 h-64 bg-sky-300/10 rounded-full"></div>
    <div class="max-w-7xl mx-auto px-4 py-16 md:py-24 grid md:grid-cols-2 gap-10 items-center relative">
      <div>
        <span class="inline-block bg-white/15 text-blue-50 text-xs font-semibold px-3 py-1.5 rounded-full mb-5"><i class="icofont-star"></i> <?php echo e(get_setting('clinic_tagline')); ?></span>
        <h1 class="text-4xl md:text-5xl font-extrabold leading-tight">Your Health, <br><span class="text-sky-300">Our Priority.</span></h1>
        <p class="mt-5 text-blue-100 text-lg max-w-lg">Book an appointment with expert doctors in minutes. Modern diagnostic tests, friendly care, and no waiting in line.</p>
        <div class="mt-8 flex flex-wrap gap-3">
          <a href="<?php echo url('book-appointment.php'); ?>" class="btn bg-white text-blue-700 hover:bg-blue-50 px-6 py-3 shadow-lg"><i class="icofont-calendar"></i> Book Appointment</a>
          <a href="<?php echo url('doctors.php'); ?>" class="btn border border-white/40 text-white hover:bg-white/10 px-6 py-3">Find a Doctor</a>
        </div>
        <p class="mt-6 text-sm text-blue-200">No account needed — you can book as a guest.</p>
      </div>
      <!-- decorative booking preview card -->
      <div class="hidden md:block">
        <div class="bg-white rounded-3xl shadow-2xl p-6 text-slate-700 max-w-sm ml-auto rotate-2">
          <div class="flex items-center gap-4">
            <div class="w-14 h-14 text-xl rounded-full bg-gradient-to-br from-blue-500 to-sky-400 text-white font-bold flex items-center justify-center shrink-0">A</div>
            <div><div class="font-bold text-slate-800">Dr. Anwar Hossain</div><div class="text-sm text-blue-600">Cardiology</div></div>
          </div>
          <div class="mt-5 text-xs font-semibold text-slate-500 uppercase">Available tomorrow</div>
          <div class="grid grid-cols-3 gap-2 mt-2 text-sm">
            <span class="py-2 text-center rounded-lg bg-blue-50 text-blue-700">05:00 PM</span>
            <span class="py-2 text-center rounded-lg bg-blue-600 text-white">05:10 PM</span>
            <span class="py-2 text-center rounded-lg bg-blue-50 text-blue-700">05:20 PM</span>
            <span class="py-2 text-center rounded-lg bg-slate-100 text-slate-400 line-through">05:30 PM</span>
            <span class="py-2 text-center rounded-lg bg-blue-50 text-blue-700">05:40 PM</span>
            <span class="py-2 text-center rounded-lg bg-blue-50 text-blue-700">05:50 PM</span>
          </div>
          <div class="mt-5 bg-green-50 text-green-700 text-sm font-medium rounded-xl px-4 py-3"><i class="icofont-check-circled"></i> Booking code: MC-014</div>
        </div>
      </div>
    </div>
  </section>

  <!-- Stats -->
  <section class="max-w-6xl mx-auto px-4 -mt-10 relative">
    <div class="card grid grid-cols-2 md:grid-cols-4 divide-x divide-slate-100 text-center py-6 shadow-xl">
      <div><div class="text-3xl font-extrabold text-blue-600"><?php echo $stat_doctors['total']; ?></div><div class="text-sm text-slate-500">Expert Doctors</div></div>
      <div><div class="text-3xl font-extrabold text-blue-600"><?php echo $stat_patients['total']; ?></div><div class="text-sm text-slate-500">Registered Patients</div></div>
      <div><div class="text-3xl font-extrabold text-blue-600"><?php echo $stat_services['total']; ?></div><div class="text-sm text-slate-500">Diagnostic Tests</div></div>
      <div><div class="text-3xl font-extrabold text-blue-600"><?php echo $stat_depts['total']; ?></div><div class="text-sm text-slate-500">Departments</div></div>
    </div>
  </section>

  <!-- Departments -->
  <section class="max-w-7xl mx-auto px-4 mt-20">
    <div class="text-center mb-10">
      <span class="text-blue-600 font-semibold text-sm uppercase tracking-wide">Departments</span>
      <h2 class="text-3xl font-extrabold text-slate-800 mt-1">Care for every need</h2>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($departments as $department) { ?>
        <a href="<?php echo url('doctors.php?department=' . $department['id']); ?>" class="card p-6 flex items-start gap-4 hover:shadow-xl hover:-translate-y-1 transition group">
          <span class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center text-2xl transition"><?php echo department_icon($department['icon']); ?></span>
          <div>
            <h3 class="font-bold text-slate-800"><?php echo e($department['name']); ?></h3>
            <p class="text-sm text-slate-500 mt-1"><?php echo e($department['description']); ?></p>
          </div>
        </a>
      <?php } ?>
    </div>
  </section>

  <!-- How it works -->
  <section class="bg-blue-50 mt-20 py-16">
    <div class="max-w-7xl mx-auto px-4">
      <div class="text-center mb-10">
        <span class="text-blue-600 font-semibold text-sm uppercase tracking-wide">How it works</span>
        <h2 class="text-3xl font-extrabold text-slate-800 mt-1">Book in 3 easy steps</h2>
      </div>
      <div class="grid md:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl p-6 text-center shadow-sm"><div class="w-12 h-12 mx-auto rounded-full bg-blue-600 text-white font-bold flex items-center justify-center mb-4">1</div><h3 class="font-bold text-slate-800">Choose a doctor</h3><p class="text-sm text-slate-500 mt-2">Pick a department and doctor that fits your need.</p></div>
        <div class="bg-white rounded-2xl p-6 text-center shadow-sm"><div class="w-12 h-12 mx-auto rounded-full bg-blue-600 text-white font-bold flex items-center justify-center mb-4">2</div><h3 class="font-bold text-slate-800">Pick a time slot</h3><p class="text-sm text-slate-500 mt-2">Select a date and a free time. Book for yourself or a family member.</p></div>
        <div class="bg-white rounded-2xl p-6 text-center shadow-sm"><div class="w-12 h-12 mx-auto rounded-full bg-blue-600 text-white font-bold flex items-center justify-center mb-4">3</div><h3 class="font-bold text-slate-800">Get your booking code</h3><p class="text-sm text-slate-500 mt-2">Show the code (like MC-014) when you arrive at the clinic.</p></div>
      </div>
    </div>
  </section>

  <!-- Featured doctors -->
  <section class="max-w-7xl mx-auto px-4 mt-20">
    <div class="flex items-end justify-between mb-8">
      <div>
        <span class="text-blue-600 font-semibold text-sm uppercase tracking-wide">Our Doctors</span>
        <h2 class="text-3xl font-extrabold text-slate-800 mt-1">Meet our specialists</h2>
      </div>
      <a href="<?php echo url('doctors.php'); ?>" class="text-blue-600 font-semibold text-sm hover:underline">View all <i class="icofont-simple-right"></i></a>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($doctors as $doctor) { ?>
        <?php include 'includes/doctor-card.php'; ?>
      <?php } ?>
    </div>
  </section>

  <!-- Services -->
  <section class="max-w-7xl mx-auto px-4 mt-20">
    <div class="flex items-end justify-between mb-8">
      <div>
        <span class="text-blue-600 font-semibold text-sm uppercase tracking-wide">Diagnostic Services</span>
        <h2 class="text-3xl font-extrabold text-slate-800 mt-1">Modern tests, accurate reports</h2>
      </div>
      <a href="<?php echo url('services.php'); ?>" class="text-blue-600 font-semibold text-sm hover:underline">All services <i class="icofont-simple-right"></i></a>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($services as $service) { ?>
        <div class="card p-5 flex items-center gap-4">
          <span class="w-12 h-12 rounded-xl bg-sky-50 flex items-center justify-center text-2xl"><?php echo service_icon($service['category']); ?></span>
          <div class="flex-1">
            <h3 class="font-semibold text-slate-800"><?php echo e($service['name']); ?></h3>
            <p class="text-xs text-slate-500"><?php echo e($service['category']); ?></p>
          </div>
          <span class="font-bold text-blue-600">৳ <?php echo number_format($service['price']); ?></span>
        </div>
      <?php } ?>
    </div>
  </section>

  <!-- Why choose us -->
  <section class="max-w-7xl mx-auto px-4 mt-20 grid md:grid-cols-2 gap-10 items-center">
    <div class="hero-bg rounded-3xl text-white p-10">
      <h2 class="text-3xl font-extrabold">Why patients choose MediCare</h2>
      <p class="mt-3 text-blue-100">We combine experienced doctors with modern technology, so you get the right care without the hassle.</p>
      <div class="mt-6 grid grid-cols-2 gap-4 text-center">
        <div class="bg-white/10 rounded-2xl p-4"><div class="text-2xl font-extrabold"><?php echo (int) get_setting('default_slot_minutes', 10); ?> min</div><div class="text-xs text-blue-100">Average slot time</div></div>
        <div class="bg-white/10 rounded-2xl p-4"><div class="text-2xl font-extrabold">0 queue</div><div class="text-xs text-blue-100">Book online, arrive on time</div></div>
      </div>
    </div>
    <ul class="space-y-5">
      <li class="flex gap-4"><span class="w-10 h-10 shrink-0 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center"><i class="icofont-check"></i></span><div><h3 class="font-bold text-slate-800">Experienced specialists</h3><p class="text-sm text-slate-500">Qualified doctors across all major departments.</p></div></li>
      <li class="flex gap-4"><span class="w-10 h-10 shrink-0 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center"><i class="icofont-check"></i></span><div><h3 class="font-bold text-slate-800">Easy online booking</h3><p class="text-sm text-slate-500">Book as a guest or with an account, for yourself or your family.</p></div></li>
      <li class="flex gap-4"><span class="w-10 h-10 shrink-0 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center"><i class="icofont-check"></i></span><div><h3 class="font-bold text-slate-800">Modern diagnostic lab</h3><p class="text-sm text-slate-500">Digital X-ray, ultrasound, ECG, pathology and more under one roof.</p></div></li>
      <li class="flex gap-4"><span class="w-10 h-10 shrink-0 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center"><i class="icofont-check"></i></span><div><h3 class="font-bold text-slate-800">Long opening hours</h3><p class="text-sm text-slate-500"><?php echo e(get_setting('opening_hours')); ?></p></div></li>
    </ul>
  </section>

  <!-- Testimonials (sample text) -->
  <section class="max-w-7xl mx-auto px-4 mt-20">
    <div class="text-center mb-10">
      <span class="text-blue-600 font-semibold text-sm uppercase tracking-wide">Testimonials</span>
      <h2 class="text-3xl font-extrabold text-slate-800 mt-1">What our patients say</h2>
    </div>
    <div class="grid md:grid-cols-3 gap-5">
      <div class="card p-6">
        <div class="text-amber-400 mb-3"><?php echo str_repeat('<i class="icofont-star"></i>', 5); ?></div>
        <p class="text-sm text-slate-600">“Booking was so simple. I got my slot in two minutes and the doctor was on time.”</p>
        <div class="flex items-center gap-3 mt-5"><div class="w-10 h-10 text-sm rounded-full bg-gradient-to-br from-blue-500 to-sky-400 text-white font-bold flex items-center justify-center shrink-0">R</div><span class="font-semibold text-slate-800 text-sm">Rahim Uddin</span></div>
      </div>
      <div class="card p-6">
        <div class="text-amber-400 mb-3"><?php echo str_repeat('<i class="icofont-star"></i>', 5); ?></div>
        <p class="text-sm text-slate-600">“I booked for my mother from my own account. Very helpful and caring staff.”</p>
        <div class="flex items-center gap-3 mt-5"><div class="w-10 h-10 text-sm rounded-full bg-gradient-to-br from-blue-500 to-sky-400 text-white font-bold flex items-center justify-center shrink-0">S</div><span class="font-semibold text-slate-800 text-sm">Salma Akter</span></div>
      </div>
      <div class="card p-6">
        <div class="text-amber-400 mb-3"><?php echo str_repeat('<i class="icofont-star"></i>', 5); ?></div>
        <p class="text-sm text-slate-600">“I don't have an account but could still book as a guest. Great experience.”</p>
        <div class="flex items-center gap-3 mt-5"><div class="w-10 h-10 text-sm rounded-full bg-gradient-to-br from-blue-500 to-sky-400 text-white font-bold flex items-center justify-center shrink-0">K</div><span class="font-semibold text-slate-800 text-sm">Karim Mia</span></div>
      </div>
    </div>
  </section>

  <!-- Call to action -->
  <section class="max-w-7xl mx-auto px-4 mt-20">
    <div class="hero-bg rounded-3xl text-white px-8 py-12 text-center">
      <h2 class="text-3xl font-extrabold">Need to see a doctor?</h2>
      <p class="mt-2 text-blue-100">Book online now, or call us at <b><?php echo e(get_setting('clinic_phone')); ?></b>.</p>
      <a href="<?php echo url('book-appointment.php'); ?>" class="btn bg-white text-blue-700 hover:bg-blue-50 mt-6 px-8 py-3">Book Appointment</a>
    </div>
  </section>

<?php include 'includes/footer.php'; ?>
