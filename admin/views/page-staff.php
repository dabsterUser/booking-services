<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header"><h1>👩‍⚕️ Staff Management</h1></div>

<?php if($notice==='staff_saved'): ?><div class="notice notice-success is-dismissible"><p>✅ Staff member saved!</p></div><?php endif; ?>
<?php if($notice==='staff_deleted'): ?><div class="notice notice-success is-dismissible"><p>✅ Staff member deleted!</p></div><?php endif; ?>

<?php
global $wpdb;
$edit_id = absint($_GET['edit'] ?? 0);
$edit_staff = $edit_id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}rb_staff WHERE id = %d", $edit_id)) : null;
?>

<div class="rb-admin-grid">
    <div class="rb-admin-box">
        <h2><?php echo $edit_staff ? 'Edit Staff Member' : 'Add New Staff Member'; ?></h2>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('rb_staff_nonce'); ?>
            <input type="hidden" name="action" value="rb_save_staff">
            <?php if($edit_staff): ?><input type="hidden" name="edit_id" value="<?php echo $edit_staff->id; ?>"><?php endif; ?>

            <div class="rb-form-row">
                <label>Name</label>
                <input type="text" name="name" value="<?php echo esc_attr($edit_staff->name ?? ''); ?>" required style="width:100%">
            </div>

            <div class="rb-form-row">
                <label>
                    <input type="checkbox" name="is_active" value="1" <?php checked($edit_staff ? $edit_staff->is_active : 1, 1); ?>>
                    Active (Available for bookings)
                </label>
            </div>

            <div class="rb-form-actions">
                <button type="submit" class="button button-primary"><?php echo $edit_staff ? 'Update Staff' : 'Add Staff'; ?></button>
                <?php if($edit_staff): ?><a href="<?php echo admin_url('admin.php?page=rb-staff'); ?>" class="button">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="rb-admin-box">
        <h2>Current Staff</h2>
        <table class="rb-table">
            <thead><tr><th>Name</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php
            $staff_list = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}rb_staff ORDER BY name ASC");
            foreach($staff_list as $s):
            ?>
            <tr class="<?php echo ($edit_id === (int)$s->id) ? 'rb-row-highlight' : ''; ?>">
                <td><?php echo esc_html($s->name); ?></td>
                <td>
                    <span class="rb-badge rb-badge-<?php echo $s->is_active ? 'confirmed' : 'cancelled'; ?>">
                        <?php echo $s->is_active ? 'Active' : 'Inactive'; ?>
                    </span>
                </td>
                <td>
                    <a href="<?php echo admin_url('admin.php?page=rb-staff&edit='.$s->id); ?>" class="button button-small">Edit</a>
                    <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=rb_delete_staff&id='.$s->id), 'rb_delete_staff_'.$s->id); ?>"
                       class="button button-small rb-btn-danger" data-confirm="Are you sure? This will remove the staff member from the system.">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
