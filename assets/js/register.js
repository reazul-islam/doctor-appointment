// Quick checks on the register form, before it is sent to the server.
// (register.php checks everything again, so this is only a convenience.)

var registerForm = document.getElementById('register-form');
var formError = document.getElementById('form-error');

registerForm.addEventListener('submit', function (event) {
    var mobile = registerForm.elements['mobile'].value.trim();
    var password = registerForm.elements['password'].value;
    var confirmPassword = registerForm.elements['confirm_password'].value;
    var message = '';

    // 11 digits, starting with 01
    if (!/^01[0-9]{9}$/.test(mobile)) {
        message = 'Please enter a valid mobile number, like 01712345678.';
    } else if (password.length < 6) {
        message = 'Password must be at least 6 characters.';
    } else if (password != confirmPassword) {
        message = 'The two passwords do not match.';
    }

    if (message != '') {
        event.preventDefault();          // stop the form from being sent
        formError.textContent = message;
        formError.classList.remove('hidden');
    }
});
