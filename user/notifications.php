<?php
// My notifications (saved in the database). Newest first.
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_user();

$page_title = 'Notifications';
$user_id = (int) $_SESSION['user_id'];

// ---- Mark as read (form POST) ----
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['mark_all'])) {
        db_execute('UPDATE notifications SET is_read = 1 WHERE user_id = ?', array($user_id));
    } elseif (isset($_POST['mark_id'])) {
        // user_id in the WHERE: nobody can mark somebody else's notification
        db_execute('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', array((int) $_POST['mark_id'], $user_id));
    }
    redirect('notifications.php');
}

$notifications = db_select_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50', array($user_id));
$unread = count_unread($user_id);

include 'includes/header.php';
?>

  <div class="max-w-3xl">
    <?php if ($unread > 0) { ?>
      <form method="post" action="notifications.php" class="mb-4">
        <button type="submit" name="mark_all" value="1" class="btn btn-outline btn-sm">✓ Mark all as read (<?php echo $unread; ?>)</button>
      </form>
    <?php } ?>

    <?php if (count($notifications) == 0) { ?>
      <div class="card p-6 text-sm text-slate-500">You have no notifications yet.</div>
    <?php } ?>

    <div class="space-y-3">
      <?php foreach ($notifications as $item) { ?>
        <?php if ($item['is_read'] == 0) { $style = 'border-l-4 border-l-blue-500 bg-blue-50/40'; } else { $style = ''; } ?>
        <div class="card p-4 flex gap-4 <?php echo $style; ?>">
          <span class="w-10 h-10 shrink-0 rounded-full bg-blue-100 flex items-center justify-center">🔔</span>
          <div class="flex-1">
            <div class="font-semibold text-slate-800 text-sm">
              <?php echo e($item['title']); ?>
              <?php if ($item['is_read'] == 0) { ?><span class="ml-2 text-[10px] bg-blue-600 text-white rounded-full px-2 py-0.5">NEW</span><?php } ?>
            </div>
            <p class="text-sm text-slate-600"><?php echo e($item['message']); ?></p>
            <div class="flex gap-3 mt-2 items-center">
              <?php if ($item['link'] != '') { ?>
                <a href="<?php echo url($item['link']); ?>" class="text-xs text-blue-600 font-semibold">View</a>
              <?php } ?>
              <?php if ($item['is_read'] == 0) { ?>
                <form method="post" action="notifications.php">
                  <input type="hidden" name="mark_id" value="<?php echo $item['id']; ?>">
                  <button type="submit" class="text-xs text-slate-500 hover:underline">Mark as read</button>
                </form>
              <?php } ?>
            </div>
          </div>
          <span class="text-xs text-slate-400 whitespace-nowrap"><?php echo time_ago($item['created_at']); ?></span>
        </div>
      <?php } ?>
    </div>
  </div>

<?php include 'includes/footer.php'; ?>
