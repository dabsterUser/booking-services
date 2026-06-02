<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header"><h1>🚫 Block Staff Time</h1></div>
<?php if($notice==='block_added'):   ?><div class="notice notice-success is-dismissible"><p>✅ Time block added!</p></div><?php endif; ?>
<?php if($notice==='block_deleted'): ?><div class="notice notice-warning is-dismissible"><p>Block removed.</p></div><?php endif; ?>

<div class="rb-admin-grid" style="grid-template-columns:380px 1fr;gap:24px">

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" class="rb-form-card">
    <?php wp_nonce_field('rb_block_time'); ?>
    <input type="hidden" name="action" value="rb_block_time">
    <h3 style="margin-top:0">Add New Block</h3>
    <p class="rb-muted" style="font-size:13px">Block a date/time so no appointments can be booked. Use this for staff breaks, machine maintenance, or holidays.</p>
    <div class="rb-form-row"><label>Date <span class="required">*</span></label><input type="date" name="block_date" required min="<?php echo date('Y-m-d'); ?>"></div>
    <div class="rb-form-row-group">
        <div class="rb-form-row"><label>Start Time</label><input type="time" name="start_time" required value="09:00"></div>
        <div class="rb-form-row"><label>End Time</label><input type="time" name="end_time" required value="10:00"></div>
    </div>
    <div class="rb-form-row"><label>Reason</label><input type="text" name="reason" placeholder="e.g. Machine maintenance, Staff break…"></div>
    <button type="submit" class="button button-primary">Add Block</button>
</form>

<div class="rb-admin-box">
    <h3 style="margin-top:0">Upcoming Blocks</h3>
    <?php if($blocks): ?>
    <table class="rb-table">
        <thead><tr><th>Date</th><th>Time</th><th>Reason</th><th>By</th><th></th></tr></thead>
        <tbody>
        <?php foreach($blocks as $blk): ?>
        <tr>
            <td><strong><?php echo esc_html($blk->block_date); ?></strong></td>
            <td><?php echo esc_html(substr($blk->start_time,0,5).' – '.substr($blk->end_time,0,5)); ?></td>
            <td><?php echo esc_html($blk->reason); ?></td>
            <td><small class="rb-muted"><?php echo esc_html($blk->blocked_by); ?></small></td>
            <td><a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=rb_delete_block&id='.$blk->id),'rb_delete_block_'.$blk->id); ?>" class="button button-small rb-btn-danger" onclick="return confirm('Remove block?')">Remove</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?><p class="rb-empty">No upcoming blocks.</p><?php endif; ?>
</div>
</div>
</div>
