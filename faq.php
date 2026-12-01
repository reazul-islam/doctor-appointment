<?php
// FAQ page. Questions and answers are kept in a simple array.
require_once 'includes/functions.php';

$page_title = 'FAQ';
$hero_title = 'Frequently Asked Questions';
$hero_text  = 'Quick answers to common questions.';

$max_active   = (int) get_setting('max_active_appointments', 5);
$slot_minutes = (int) get_setting('default_slot_minutes', 10);

$faqs = array(
    array('Do I need an account to book an appointment?',
          "No. You can book as a guest with your name and mobile number. An account lets you see your appointments and get notifications."),
    array('Can I book for someone else?',
          "Yes. Choose \"Someone else\" in the booking form and enter the patient's details. You can have up to " . $max_active . " active appointments at a time."),
    array('What is the booking code?',
          "After booking you get a code like MC-014. Show it at the reception when you arrive."),
    array('How do I cancel or change my appointment?',
          "Registered users can cancel from My Appointments. Guests should call us on " . get_setting('clinic_phone') . " and our staff will help."),
    array('How long is each appointment slot?',
          "Usually " . $slot_minutes . " minutes. It may be longer for some doctors."),
    array('How much do I pay online?',
          "Nothing. You pay the consultation fee at the clinic."),
);

include 'includes/header.php';
include 'includes/page-hero.php';
?>

  <section class="max-w-3xl mx-auto px-4 mt-12 space-y-3">
    <?php foreach ($faqs as $faq) { ?>
      <details class="card p-5 group">
        <summary class="font-semibold text-slate-800 cursor-pointer flex justify-between items-center"><?php echo e($faq[0]); ?><span class="text-blue-600 text-xl group-open:rotate-45 transition">+</span></summary>
        <p class="text-sm text-slate-600 mt-3"><?php echo e($faq[1]); ?></p>
      </details>
    <?php } ?>
  </section>

<?php include 'includes/footer.php'; ?>
