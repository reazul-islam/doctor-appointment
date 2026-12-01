<?php
// Log out: clear the session and go to the login page
require_once 'includes/functions.php';

$_SESSION = array();
session_destroy();

// A new session is needed to show the flash message
session_start();
set_flash('success', 'You have been logged out.');
redirect(url('login.php'));
