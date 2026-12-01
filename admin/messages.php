<?php
// Admin: messages from the Contact page. Mark as read, delete.
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_admin();

$page_title = 'Messages';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int) post_value('id');
    if (post_value('action') == 'read') {
        db_execute('UPDATE contact_messages SET is_read = 1 WHERE id = ?', array($id));
    }
    if (post_value('action') == 'delete') {
        db_execute('DELETE FROM contact_messages WHERE id = ?', array($id));
        set_flash('success', 'Message deleted.');
    }
    redirect('messages.php');
}

$messages = db_select_all('SELECT * FROM contact_messages ORDER BY id DESC');

include 'includes/header.php';
?>

  <div class="max-w-4xl space-y-3">
    <?php if (count($messages) == 0) { ?>
      <div class="card p-6 text-sm text-slate-500">No messages yet.</div>
    <?php } ?>

    <?php foreach ($messages as $message) { ?>
      <?php if ($message['is_read'] == 0) { $style = 'border-l-4 border-l-blue-500'; } else { $style = ''; } ?>
      <div class="card p-5 <?php echo $style; ?>">
        <div class="flex flex-wrap justify-between gap-2">
          <div>
            <span class="font-semibold text-slate-800"><?php echo e($message['name']); ?></span>
            <span class="text-sm text-slate-400">· <?php echo e($message['mobile']); ?></span>
            <?php if ($message['is_read'] == 0) { ?><span class="ml-2 text-[10px] bg-blue-600 text-white rounded-full px-2 py-0.5">UNREAD</span><?php } ?>
          </div>
          <span class="text-xs text-slate-400"><?php echo time_ago($message['created_at']); ?></span>
        </div>
        <?php if ($message['subject'] != '') { ?>
          <div class="text-sm font-medium text-slate-700 mt-2"><?php echo e($message['subject']); ?></div>
        <?php } ?>
        <p class="text-sm text-slate-600 mt-1"><?php echo nl2br(e($message['message'])); ?></p>
        <div class="flex gap-2 mt-3">
          <?php if ($message['is_read'] == 0) { ?>
            <form method="post" action="messages.php">
              <input type="hidden" name="action" value="read">
              <input type="hidden" name="id" value="<?php echo $message['id']; ?>">
              <button type="submit" class="btn btn-outline btn-sm">Mark as read</button>
            </form>
          <?php } ?>
          <form method="post" action="messages.php" data-confirm="Delete this message?">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?php echo $message['id']; ?>">
            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
          </form>
        </div>
      </div>
    <?php } ?>
  </div>

<?php include 'includes/footer.php'; ?>
