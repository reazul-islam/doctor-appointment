<?php
// The notification list. Shared by user/notifications.php and admin/notifications.php.
// Before including, set $notifications (rows) and $unread (number).
?>
  <div class="max-w-3xl">
    <?php if ($unread > 0) { ?>
      <form method="post" action="notifications.php" class="mb-4">
        <button type="submit" name="mark_all" value="1" class="btn btn-outline btn-sm"><i class="icofont-check"></i> Mark all as read (<?php echo $unread; ?>)</button>
      </form>
    <?php } ?>

    <?php if (count($notifications) == 0) { ?>
      <div class="card p-6 text-sm text-slate-500">You have no notifications yet.</div>
    <?php } ?>

    <div class="space-y-3">
      <?php foreach ($notifications as $item) { ?>
        <?php if ($item['is_read'] == 0) { $style = 'border-l-4 border-l-blue-500 bg-blue-50/40'; } else { $style = ''; } ?>
        <div class="card p-4 flex gap-4 <?php echo $style; ?>">
          <span class="w-10 h-10 shrink-0 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center"><i class="icofont-notification"></i></span>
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
