<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header">
    <h1>🛎️ Services</h1>
    <div>
        <a href="<?php echo admin_url('admin.php?page=rb-categories'); ?>" class="button button-secondary">📂 Manage Categories</a>
        <a href="<?php echo admin_url('admin.php?page=rb-add-service'); ?>" class="button button-primary">+ Add Service</a>
    </div>
</div>

<?php if ($notice==='service_created'): ?><div class="notice notice-success is-dismissible"><p>✅ Service created!</p></div><?php endif; ?>
<?php if ($notice==='service_updated'): ?><div class="notice notice-success is-dismissible"><p>✅ Service updated!</p></div><?php endif; ?>
<?php if ($notice==='service_deleted'): ?><div class="notice notice-warning is-dismissible"><p>Service deactivated.</p></div><?php endif; ?>
<?php if ($notice==='service_error'):   ?><div class="notice notice-error is-dismissible"><p>❌ Error saving. <a href="<?php echo admin_url('admin.php?page=raman-booking'); ?>">Re-run Setup</a> first.</p></div><?php endif; ?>

<?php if ( empty($by_cat) ): ?>
<div class="rb-empty-state">
    <div class="rb-empty-icon">🛎️</div>
    <h2>No services yet</h2>
    <p>Go to Dashboard and click <strong>Re-run Setup</strong> to auto-load all 21 services.</p>
    <a href="<?php echo admin_url('admin.php?page=rb-add-service'); ?>" class="button button-primary button-large">Add Manually</a>
</div>
<?php else: ?>

<?php foreach ($by_cat as $cat => $svcs): ?>
<div class="rb-svc-list-section">
    <h2 class="rb-cat-heading"><?php echo esc_html($cat); ?></h2>
    <div class="rb-svc-admin-grid">
        <?php foreach ($svcs as $s): ?>
        <div class="rb-svc-admin-card <?php echo $s->is_active ? '' : 'rb-svc-inactive'; ?>">

            <!-- Thumbnail -->
            <div class="rb-svc-card-thumb">
                <?php if ( ! empty($s->thumbnail_url) ): ?>
                    <img src="<?php echo esc_url($s->thumbnail_url); ?>" alt="<?php echo esc_attr($s->name); ?>">
                <?php else: ?>
                    <div class="rb-svc-card-no-img">🖼️<span>No image</span></div>
                <?php endif; ?>
                <span class="rb-svc-card-status rb-badge rb-badge-<?php echo $s->is_active?'confirmed':'cancelled'; ?>">
                    <?php echo $s->is_active ? 'Active' : 'Inactive'; ?>
                </span>
            </div>

            <!-- Info -->
            <div class="rb-svc-card-body">
                <div class="rb-svc-card-name">
                    <?php echo esc_html($s->name); ?>
                    <?php if($s->is_free): ?><span class="rb-badge rb-badge-free">FREE</span><?php endif; ?>
                </div>
                <?php if($s->description): ?>
                <div class="rb-svc-card-desc"><?php echo esc_html(wp_trim_words($s->description, 10)); ?></div>
                <?php endif; ?>
                <div class="rb-svc-card-meta">
                    <span>⏱ <?php echo $s->duration; ?> min</span>
                    <?php if($s->buffer_time > 0): ?>
                    <span>+ <?php echo $s->buffer_time; ?> buffer</span>
                    <?php endif; ?>
                    <span><?php echo $s->is_free ? '<strong>Free</strong>' : '<strong>$'.number_format($s->price,2).'</strong>'; ?></span>
                    <?php if($s->deposit > 0): ?>
                    <span class="rb-svc-card-fee">$<?php echo number_format($s->deposit,2); ?> fee</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <div class="rb-svc-card-actions">
                <a href="<?php echo admin_url('admin.php?page=rb-add-service&edit='.$s->id); ?>"
                   class="button button-primary button-small">✏️ Edit</a>
                <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=rb_delete_service&id='.$s->id),'rb_delete_service_'.$s->id); ?>"
                   class="button button-small rb-btn-danger"
                   onclick="return confirm('Deactivate this service?')">
                   <?php echo $s->is_active ? 'Deactivate' : 'Reactivate'; ?>
                </a>
            </div>

        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>
