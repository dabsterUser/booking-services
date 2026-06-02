<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header"><h1>👥 Customer Profiles</h1></div>
<?php if($notice==='customer_saved'): ?><div class="notice notice-success is-dismissible"><p>✅ Customer profile saved!</p></div><?php endif; ?>

<!-- Search bar -->
<form method="get" class="rb-search-bar">
    <input type="hidden" name="page" value="rb-customers">
    <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search by name, email or phone…" class="rb-input" style="max-width:360px">
    <button type="submit" class="button button-primary">Search</button>
    <?php if($search): ?><a href="<?php echo admin_url('admin.php?page=rb-customers'); ?>" class="button">Clear</a><?php endif; ?>
</form>

<?php if($customer): ?>
<!-- ── Customer Detail View ── -->
<div class="rb-customer-detail">
    <div class="rb-cd-header">
        <div>
            <h2><?php echo esc_html($customer->first_name.' '.$customer->last_name); ?></h2>
            <p class="rb-muted"><?php echo esc_html($customer->email); ?> &nbsp;·&nbsp; <?php echo esc_html($customer->phone); ?></p>
        </div>
        <div>
            <?php if($customer->patch_test_done): ?>
                <span class="rb-badge rb-badge-confirmed">✓ Patch Test Done <?php echo esc_html($customer->patch_test_date); ?></span>
            <?php else: ?>
                <span class="rb-badge rb-badge-pending">No Patch Test</span>
            <?php endif; ?>
            &nbsp;
            <?php if($customer->consent_signed_at): ?>
                <span class="rb-badge rb-badge-confirmed">✓ Consent Signed <?php echo esc_html(substr($customer->consent_signed_at,0,10)); ?></span>
            <?php else: ?>
                <span class="rb-badge rb-badge-cancelled">No Consent</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="rb-admin-grid" style="grid-template-columns:1fr 1fr;gap:20px;margin-top:20px">

        <!-- Edit form -->
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" class="rb-admin-box">
            <?php wp_nonce_field('rb_save_customer'); ?>
            <input type="hidden" name="action"      value="rb_save_customer">
            <input type="hidden" name="customer_id" value="<?php echo esc_attr($customer->id); ?>">
            <h3 style="margin-top:0">Edit Profile</h3>
            <div class="rb-form-row-group">
                <div class="rb-form-row"><label>First Name</label><input type="text" name="first_name" class="rb-input" value="<?php echo esc_attr($customer->first_name); ?>"></div>
                <div class="rb-form-row"><label>Last Name</label><input type="text"  name="last_name"  class="rb-input" value="<?php echo esc_attr($customer->last_name); ?>"></div>
            </div>
            <div class="rb-form-row"><label>Phone</label><input type="text" name="phone" class="rb-input" value="<?php echo esc_attr($customer->phone); ?>"></div>
            <div class="rb-form-row rb-form-row-check"><label><input type="checkbox" name="patch_test_done" value="1" <?php checked($customer->patch_test_done,1); ?>> Patch Test Completed</label></div>
            <div class="rb-form-row"><label>Medical History</label><textarea name="medical_history" rows="6" class="rb-input"><?php echo esc_textarea($customer->medical_history); ?></textarea></div>
            <div class="rb-form-row"><label>Signed Consent Form</label><textarea name="consent_form" rows="4" class="rb-input"><?php echo esc_textarea($customer->consent_form); ?></textarea></div>
            <div class="rb-form-row"><label>Staff Notes</label><textarea name="notes" rows="3" class="rb-input"><?php echo esc_textarea($customer->notes); ?></textarea></div>
            <button type="submit" class="button button-primary">Save Changes</button>
            <a href="<?php echo admin_url('admin.php?page=rb-customers'); ?>" class="button">← Back</a>
        </form>

        <!-- Booking history -->
        <div class="rb-admin-box">
            <h3 style="margin-top:0">Booking History (<?php echo count($cust_bookings); ?>)</h3>
            <?php if($cust_bookings): ?>
            <table class="rb-table">
                <thead><tr><th>Service</th><th>Date</th><th>Status</th><th>Paid</th></tr></thead>
                <tbody>
                <?php foreach($cust_bookings as $bk): ?>
                <tr>
                    <td><?php echo esc_html($bk->service_name); ?></td>
                    <td><?php echo esc_html($bk->booking_date.' '.substr($bk->start_time,0,5)); ?></td>
                    <td><span class="rb-badge rb-badge-<?php echo esc_attr($bk->status); ?>"><?php echo ucfirst($bk->status); ?></span></td>
                    <td>$<?php echo number_format($bk->deposit_paid,2); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?><p class="rb-empty">No bookings yet.</p><?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ── Customer List ── -->
<?php if($customers): ?>
<table class="rb-table rb-table-full" style="margin-top:16px">
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Patch Test</th><th>Consent</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($customers as $c): ?>
    <tr>
        <td><strong><?php echo esc_html($c->first_name.' '.$c->last_name); ?></strong></td>
        <td><?php echo esc_html($c->email); ?></td>
        <td><?php echo esc_html($c->phone); ?></td>
        <td><?php echo $c->patch_test_done?'<span class="rb-badge rb-badge-confirmed">Done</span>':'<span class="rb-badge rb-badge-pending">Pending</span>'; ?></td>
        <td><?php echo $c->consent_signed_at?'<span class="rb-badge rb-badge-confirmed">Signed</span>':'<span class="rb-badge rb-badge-cancelled">Missing</span>'; ?></td>
        <td><small><?php echo esc_html(substr($c->created_at,0,10)); ?></small></td>
        <td><a href="<?php echo admin_url('admin.php?page=rb-customers&view='.$c->id); ?>" class="button button-small">View / Edit</a></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?>
<div class="rb-empty-state"><div class="rb-empty-icon">👥</div><h2>No customers yet</h2><p>Customers are created automatically when a booking is made.</p></div>
<?php endif; ?>
<?php endif; ?>
</div>
