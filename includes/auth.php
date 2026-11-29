<?php
// Login checks for protected pages.
// Use at the top of a page:  require_user();  or  require_admin();

// Any logged in person
function require_login() {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in first.');
        redirect(url('login.php'));
    }
}

// Pages inside /user/ : normal users only (admins go to their own panel)
function require_user() {
    require_login();
    if ($_SESSION['role'] == 'admin') {
        redirect(url('admin/dashboard.php'));
    }
}

// Pages inside /admin/ : admins only
function require_admin() {
    require_login();
    if ($_SESSION['role'] != 'admin') {
        redirect(url('user/dashboard.php'));
    }
}
