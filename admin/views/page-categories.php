<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header"><h1>📂 Service Categories</h1></div>

<?php if($notice==='cat_saved'): ?><div class="notice notice-success is-dismissible"><p>✅ Category saved!</p></div><?php endif; ?>
<?php if($notice==='cat_deleted'): ?><div class="notice notice-success is-dismissible"><p>✅ Category deleted!</p></div><?php endif; ?>

<div class="rb-admin-grid">
    <div class="rb-admin-box">
        <h2>Add New Category</h2>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('rb_category_nonce'); ?>
            <input type="hidden" name="action" value="rb_save_category">
            <div class="rb-form-row">
                <label>Category Name</label>
                <input type="text" name="name" required style="width:100%">
            </div>
            <div class="rb-form-row">
                <label>Sort Order</label>
                <input type="number" name="sort_order" value="0" style="width:100px">
            </div>
            <div class="rb-form-actions">
                <button type="submit" class="button button-primary">Create Category</button>
            </div>
        </form>
    </div>

    <div class="rb-admin-box">
        <h2>Existing Categories</h2>
        <table class="rb-table">
            <thead><tr><th>Name</th><th>Sort Order</th><th>Actions</th></tr></thead>
            <tbody>
            <?php
            global $wpdb;
            $cats = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}rb_categories ORDER BY sort_order ASC, name ASC");
            foreach($cats as $c):
            ?>
            <tr>
                <td><?php echo esc_html($c->name); ?></td>
                <td><?php echo $c->sort_order; ?></td>
                <td>
                    <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=rb_delete_category&id='.$c->id), 'rb_delete_category_'.$c->id); ?>"
                       class="button button-small rb-btn-danger" data-confirm="Are you sure? Services in this category will become uncategorized.">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
