<?php
// Admin notifications (new bookings, contact messages, cancellations)
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Notifications';
$user_id = (int) $_SESSION['user_id'];

handle_notification_post($user_id);

$notifications = db_select_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50', array($user_id));
$unread = count_unread($user_id);

include 'includes/header.php';
include '../includes/notification-list.php';
include 'includes/footer.php';
