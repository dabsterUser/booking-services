<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header"><h1>📋 Bookings</h1><a href="<?php echo admin_url('admin.php?page=rb-new-booking'); ?>" class="button button-primary">+ New Booking</a></div>
<?php if($notice==='booking_updated'): ?><div class="notice notice-success is-dismissible"><p>✅ Booking updated!</p></div><?php endif; ?>
<?php if($notice==='booking_created'): ?><div class="notice notice-success is-dismissible"><p>✅ Booking created!</p></div><?php endif; ?>

<div class="rb-filter-bar">
    <a href="<?php echo admin_url('admin.php?page=rb-bookings'); ?>" class="<?php echo !$status?'active':''; ?>">All</a>
    <?php foreach(['pending','confirmed','completed','cancelled','refused'] as $s): ?>
    <a href="<?php echo admin_url('admin.php?page=rb-bookings&status='.$s); ?>" class="<?php echo $status===$s?'active':''; ?>"><?php echo ucfirst($s); ?></a>
    <?php endforeach; ?>
</div>

<?php if($bookings): ?>
<table class="rb-table rb-table-full">
    <thead><tr><th>ID</th><th>Customer</th><th>Service</th><th>Staff</th><th>Date & Time</th><th>Booking Fee</th><th>Status</th><th>Medical</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($bookings as $b): ?>
    <tr>
        <td>#<?php echo $b->id; ?></td>
        <td>
            <strong><?php echo esc_html($b->customer_name); ?></strong><br>
            <small><?php echo esc_html($b->customer_email); ?></small><br>
            <small><?php echo esc_html($b->customer_phone); ?></small>
        </td>
        <td>
            <?php echo esc_html($b->service_name); ?><br>
            <small class="rb-muted"><?php echo esc_html($b->category??''); ?></small>
        </td>
        <td>
            <?php
            if ($b->staff_id) {
                static $staff_names = [];
                if (!isset($staff_names[$b->staff_id])) {
                    global $wpdb;
                    $staff_names[$b->staff_id] = $wpdb->get_var($wpdb->prepare("SELECT name FROM {$wpdb->prefix}rb_staff WHERE id = %d", $b->staff_id));
                }
                echo esc_html($staff_names[$b->staff_id] ?? 'Unknown');
            } else {
                echo '<span class="rb-hint">Any</span>';
            }
            ?>
        </td>
        <td><strong><?php echo esc_html($b->booking_date); ?></strong><br>
            <?php echo esc_html(substr($b->start_time,0,5).' – '.substr($b->end_time,0,5)); ?>
            <?php if($b->buffer_time>0): ?><br><span class="rb-buffer-tag">+<?php echo $b->buffer_time; ?>min buffer</span><?php endif; ?>
        </td>
        <td>$<?php echo number_format($b->deposit_paid,2); ?><br>
            <span class="rb-badge rb-badge-<?php echo esc_attr($b->payment_status); ?>"><?php echo ucfirst(str_replace('_',' ',$b->payment_status)); ?></span>
        </td>
        <td><span class="rb-badge rb-badge-<?php echo esc_attr($b->status); ?>"><?php echo ucfirst($b->status); ?></span>
            <?php if($b->booked_by==='admin'): ?><br><small class="rb-muted">Admin booking</small><?php endif; ?></td>
        <td>
            <?php if($b->consent_received): ?><span class="rb-badge rb-badge-confirmed">Consent ✓</span><br><?php else: ?><span class="rb-badge rb-badge-pending">No Consent</span><br><?php endif; ?>
            <?php if($b->medical_cleared): ?><span class="rb-badge rb-badge-confirmed">Medical ✓</span><?php else: ?><span class="rb-badge rb-badge-pending">Pending</span><?php endif; ?>
        </td>
        <td>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="min-width:180px">
            <?php wp_nonce_field('rb_update_booking'); ?>
            <input type="hidden" name="action" value="rb_update_booking">
            <input type="hidden" name="booking_id" value="<?php echo $b->id; ?>">
            <select name="status" class="rb-select-small">
                <?php foreach(['pending','confirmed','completed','cancelled','refused'] as $s): ?>
                <option value="<?php echo $s; ?>" <?php selected($b->status,$s); ?>><?php echo ucfirst($s); ?></option>
                <?php endforeach; ?>
            </select><br><br>
            <input type="text" name="staff_note" placeholder="Staff note…" value="<?php echo esc_attr($b->staff_note??''); ?>" class="rb-input-small"><br><br>
            <?php if(in_array($b->status,['pending','confirmed'])): ?>
            <input type="text" name="refusal_reason" placeholder="Refusal reason (if refused)" class="rb-input-small"><br><br>
            <?php endif; ?>
            <button type="submit" class="button button-small">Save</button>
        </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?>
<div class="rb-empty-state"><div class="rb-empty-icon">📋</div><h2>No bookings found</h2></div>
<?php endif; ?>
</div>
