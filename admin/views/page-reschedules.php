<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header"><h1>📅 Reschedule Requests</h1></div>
<?php if($notice==='reschedule_approved'): ?><div class="notice notice-success is-dismissible"><p>✅ Reschedule approved & customer notified!</p></div><?php endif; ?>

<div class="rb-admin-box" style="margin-top:16px">
<p class="rb-muted">Only the owner can approve reschedules. Customers may only request rescheduling more than <strong><?php echo get_option('rb_reschedule_hours',48); ?> hours</strong> before their appointment.</p>

<?php if($requests): ?>
<table class="rb-table rb-table-full">
    <thead><tr><th>ID</th><th>Customer</th><th>Service</th><th>Original Appt</th><th>Requested New Time</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach($requests as $r): ?>
    <tr>
        <td>#<?php echo $r->id; ?></td>
        <td><?php echo esc_html($r->customer_name); ?><br><small><?php echo esc_html($r->customer_email); ?></small></td>
        <td><?php echo esc_html($r->service_name); ?></td>
        <td><?php echo esc_html($r->original_date.' '.substr($r->original_time,0,5)); ?></td>
        <td><strong><?php echo esc_html($r->requested_date.' '.substr($r->requested_time,0,5)); ?></strong></td>
        <td><small><?php echo esc_html($r->reason); ?></small></td>
        <td><span class="rb-badge rb-badge-<?php echo $r->status==='approved'?'confirmed':($r->status==='pending'?'pending':'cancelled'); ?>"><?php echo ucfirst($r->status); ?></span></td>
        <td>
        <?php if($r->status==='pending'): ?>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline">
            <?php wp_nonce_field('rb_approve_reschedule'); ?>
            <input type="hidden" name="action"     value="rb_approve_reschedule">
            <input type="hidden" name="request_id" value="<?php echo $r->id; ?>">
            <button type="submit" class="button button-primary button-small">Approve</button>
        </form>
        <?php else: ?><span class="rb-muted">—</span><?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?><div class="rb-empty-state"><div class="rb-empty-icon">📅</div><h2>No reschedule requests</h2></div><?php endif; ?>
</div>
</div>
