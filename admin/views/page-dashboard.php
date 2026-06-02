<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header">
    <h1><span class="rb-logo">💆</span> Booking Services</h1>
    <p class="rb-tagline">Laser Hair Removal &amp; Facial Treatments</p>
</div>

<?php
global $wpdb;
$st = $wpdb->prefix . 'rb_services';
$bt = $wpdb->prefix . 'rb_bookings';
$svc_ok = $wpdb->get_var("SHOW TABLES LIKE '{$st}'")===$st;
$bk_ok  = $wpdb->get_var("SHOW TABLES LIKE '{$bt}'")===$bt;
?>

<?php if ( $notice === 'tables_repaired' ): ?><div class="notice notice-success is-dismissible"><p>✅ Tables created/repaired!</p></div><?php endif; ?>

<?php if (!$svc_ok || !$bk_ok): ?>
<div class="notice notice-error">
    <p><strong>⚠️ Database tables missing!</strong> Services cannot be saved until tables exist.</p>
    <p><a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=rb_repair_tables'),'rb_repair_tables'); ?>" class="button button-primary">🔧 Create Tables &amp; Load All 21 Services</a></p>
</div>
<?php else: ?>
<div class="notice notice-success" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap">
    <p style="margin:8px 0">✅ Tables OK: <code><?php echo esc_html($st); ?></code> &amp; <code><?php echo esc_html($bt); ?></code></p>
    <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=rb_repair_tables'),'rb_repair_tables'); ?>" class="button button-secondary" style="margin:6px 16px">🔧 Re-run Setup &amp; Re-seed Services</a>
</div>
<?php endif; ?>

<div class="rb-stat-cards">
    <div class="rb-stat-card rb-stat-blue">  <div class="rb-stat-icon">📋</div><div class="rb-stat-value"><?php echo $stats['total']; ?></div><div class="rb-stat-label">Total Bookings</div></div>
    <div class="rb-stat-card rb-stat-green"> <div class="rb-stat-icon">✅</div><div class="rb-stat-value"><?php echo $stats['confirmed']; ?></div><div class="rb-stat-label">Confirmed</div></div>
    <div class="rb-stat-card rb-stat-yellow"><div class="rb-stat-icon">⏳</div><div class="rb-stat-value"><?php echo $stats['pending']; ?></div><div class="rb-stat-label">Pending</div></div>
    <div class="rb-stat-card rb-stat-purple"><div class="rb-stat-icon">💰</div><div class="rb-stat-value">$<?php echo number_format($stats['revenue'],2); ?></div><div class="rb-stat-label">Booking Fees Collected</div></div>
    <div class="rb-stat-card rb-stat-orange"><div class="rb-stat-icon">🛎️</div><div class="rb-stat-value"><?php echo $stats['services']; ?></div><div class="rb-stat-label">Active Services</div></div>
    <div class="rb-stat-card rb-stat-teal">  <div class="rb-stat-icon">👥</div><div class="rb-stat-value"><?php echo $stats['customers']; ?></div><div class="rb-stat-label">Customers</div></div>
</div>

<div class="rb-admin-grid">
<div class="rb-admin-box">
    <h2>Recent Bookings</h2>
    <?php if ($recent_bookings): ?>
    <table class="rb-table">
        <thead><tr><th>ID</th><th>Customer</th><th>Service</th><th>Date</th><th>Deposit</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($recent_bookings as $b): ?>
        <tr>
            <td>#<?php echo $b->id; ?></td>
            <td><?php echo esc_html($b->customer_name); ?></td>
            <td><small><?php echo esc_html($b->service_name); ?></small></td>
            <td><?php echo esc_html($b->booking_date.' '.substr($b->start_time,0,5)); ?></td>
            <td>$<?php echo number_format($b->deposit_paid,2); ?></td>
            <td><span class="rb-badge rb-badge-<?php echo esc_attr($b->status); ?>"><?php echo ucfirst($b->status); ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?><p class="rb-empty">No bookings yet.</p><?php endif; ?>
    <a href="<?php echo admin_url('admin.php?page=rb-bookings'); ?>" class="button button-secondary" style="margin-top:12px">View All →</a>
</div>
<div class="rb-admin-box">
    <h2>Quick Links</h2>
    <ul class="rb-quick-links">
        <li><a href="<?php echo admin_url('admin.php?page=rb-new-booking'); ?>">➕ New Booking (No Payment)</a></li>
        <li><a href="<?php echo admin_url('admin.php?page=rb-add-service'); ?>">🛎️ Add Service</a></li>
        <li><a href="<?php echo admin_url('admin.php?page=rb-customers'); ?>">👥 Customer Profiles</a></li>
        <li><a href="<?php echo admin_url('admin.php?page=rb-block-time'); ?>">🚫 Block Staff Time</a></li>
        <li><a href="<?php echo admin_url('admin.php?page=rb-reschedules'); ?>">📅 Reschedule Requests</a></li>
        <li><a href="<?php echo admin_url('admin.php?page=rb-settings'); ?>">⚙️ Settings &amp; Stripe</a></li>
    </ul>
    <div class="rb-shortcode-tip">
        <h3>Shortcodes</h3>
        <code>[book_services]</code> All services booking form<br><br>
        <code>[book_service service_name="Full Body Laser"]</code> Single service<br><br>
        <code>[book_services_list]</code> Services catalogue<br><br>
        <code>[book_my_bookings]</code> Customer booking lookup<br><br>
        <code>[book_cancel]</code> Self-service cancellation
    </div>
</div>
</div>
</div>
