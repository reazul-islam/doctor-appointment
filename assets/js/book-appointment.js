// Booking page: fills the doctor list, loads time slots with fetch,
// and shows/hides the "relation" box.
// Used by book-appointment.php and by admin/appointment-add.php.
// The page defines these variables before loading this file:
//   allDoctors, chosenDoctorId, getSlotsUrl

var form = document.getElementById('booking-form');

// The page shows "closed" text instead of the form when booking is switched off
if (form) {
    var departmentSelect = document.getElementById('department');
    var doctorSelect = document.getElementById('doctor');
    var dateInput = document.getElementById('date');
    var slotsBox = document.getElementById('slots');
    var scheduleInfo = document.getElementById('schedule-info');
    var relationBox = document.getElementById('relation-box');
    var selectedTime = slotsBox.getAttribute('data-selected');   // kept after a form error

    // 1) Fill the doctor dropdown with the doctors of the chosen department
    function fillDoctors() {
        var departmentId = departmentSelect.value;
        doctorSelect.innerHTML = '';

        var firstOption = document.createElement('option');
        firstOption.value = '';
        firstOption.textContent = 'Select doctor';
        doctorSelect.appendChild(firstOption);

        for (var i = 0; i < allDoctors.length; i++) {
            var doctor = allDoctors[i];
            if (departmentId == 0 || doctor.department_id == departmentId) {
                var option = document.createElement('option');
                option.value = doctor.id;
                option.textContent = doctor.name + ' - ৳' + Math.round(doctor.fee);
                if (doctor.id == chosenDoctorId) {
                    option.selected = true;
                }
                doctorSelect.appendChild(option);
            }
        }
    }

    // 2) Ask the server for the slots of this doctor on this date
    function loadSlots() {
        var doctorId = doctorSelect.value;
        var date = dateInput.value;

        scheduleInfo.textContent = '';
        if (doctorId == '') {
            slotsBox.innerHTML = '<p class="col-span-full text-sm text-slate-400">Choose a doctor and a date to see the free times.</p>';
            return;
        }

        fetch(getSlotsUrl + '?doctor_id=' + doctorId + '&date=' + date)
            .then(function (response) { return response.json(); })
            .then(function (data) { showSlots(data); })
            .catch(function () {
                slotsBox.innerHTML = '<p class="col-span-full text-sm text-red-600">Could not load the time slots. Please try again.</p>';
            });
    }

    function showSlots(data) {
        if (data.schedule != '') {
            scheduleInfo.textContent = 'Available: ' + data.schedule;
        } else {
            scheduleInfo.textContent = 'This doctor has no schedule yet. Please call the clinic.';
        }

        slotsBox.innerHTML = '';
        if (dateInput.value == '') {
            slotsBox.innerHTML = '<p class="col-span-full text-sm text-slate-400">Now choose a date.</p>';
            return;
        }
        if (data.slots.length == 0) {
            slotsBox.innerHTML = '<p class="col-span-full text-sm text-amber-700">No time slots on this date. Please try another date.</p>';
            return;
        }

        // One radio button per slot (booked slots are disabled)
        for (var i = 0; i < data.slots.length; i++) {
            var slot = data.slots[i];

            var label = document.createElement('label');
            label.className = 'cursor-pointer';

            var radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'appointment_time';
            radio.value = slot.time;
            radio.className = 'peer sr-only';
            radio.required = true;
            if (slot.booked) {
                radio.disabled = true;
            }
            if (slot.time == selectedTime && !slot.booked) {
                radio.checked = true;
            }

            var text = document.createElement('span');
            text.className = 'block text-center text-sm py-2 rounded-lg border border-blue-200 text-blue-700 bg-white hover:bg-blue-50 ' +
                'peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 ' +
                'peer-disabled:bg-slate-100 peer-disabled:text-slate-400 peer-disabled:border-slate-200 peer-disabled:line-through peer-disabled:cursor-not-allowed';
            text.textContent = slot.label;

            label.appendChild(radio);
            label.appendChild(text);
            slotsBox.appendChild(label);
        }
    }

    // 3) "Myself" / "Someone else"
    function updatePatientBox() {
        var bookingFor = form.elements['booking_for'].value;
        if (bookingFor == 'other') {
            relationBox.classList.remove('hidden');
        } else {
            relationBox.classList.add('hidden');
        }

        // Logged-in users: "Myself" fills the profile details, "Someone else" clears them
        var selfName = form.getAttribute('data-self-name');
        if (selfName !== null) {
            if (bookingFor == 'self') {
                form.elements['patient_name'].value = selfName;
                form.elements['patient_age'].value = form.getAttribute('data-self-age');
                form.elements['patient_gender'].value = form.getAttribute('data-self-gender');
            } else {
                form.elements['patient_name'].value = '';
                form.elements['patient_age'].value = '';
                form.elements['patient_gender'].value = '';
            }
        }
    }

    // Connect everything to the page
    departmentSelect.addEventListener('change', function () {
        chosenDoctorId = 0;
        fillDoctors();
        selectedTime = '';
        loadSlots();
    });
    doctorSelect.addEventListener('change', function () {
        selectedTime = '';
        loadSlots();
    });
    dateInput.addEventListener('change', function () {
        selectedTime = '';
        loadSlots();
    });
    var bookingForRadios = document.getElementsByName('booking_for');
    for (var i = 0; i < bookingForRadios.length; i++) {
        bookingForRadios[i].addEventListener('change', updatePatientBox);
    }

    // First run when the page opens
    fillDoctors();
    loadSlots();
    // (the admin form has no "Myself / Someone else" buttons, so check first)
    if (form.elements['booking_for'] && form.elements['booking_for'].value == 'other') {
        relationBox.classList.remove('hidden');
    }
}
