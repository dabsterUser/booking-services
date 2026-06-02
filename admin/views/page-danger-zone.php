<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">

<div class="rb-admin-header">
    <div>
        <h1>⚠️ Danger Zone</h1>
        <p class="rb-tagline">Irreversible actions — read carefully before proceeding.</p>
    </div>
</div>

<div class="rb-danger-zone">
    <div class="rb-danger-header">
        <span class="rb-danger-icon">⚠️</span>
        <div>
            <h2>These actions are permanent and cannot be undone</h2>
            <p>All data deleted here is gone forever. There is no trash, no backup, and no undo.</p>
        </div>
    </div>

    <!-- Delete all data -->
    <div class="rb-danger-item">
        <div class="rb-danger-info">
            <strong>Delete All Plugin Data</strong>
            <p>Permanently removes all bookings, customers, services, settings, and all database tables created by this plugin. The plugin files remain installed but every piece of data is wiped.</p>
            <p style="margin-top:6px"><strong>What gets deleted:</strong> all bookings, all customers &amp; medical records, all services, all blocked times, all reschedule requests, all Stripe settings, all plugin options.</p>
        </div>
        <button type="button" id="rb-delete-data-btn" class="rb-btn-danger-solid">
            🗑️ Delete All Data
        </button>
    </div>

    <!-- Fully remove plugin -->
    <div class="rb-danger-item">
        <div class="rb-danger-info">
            <strong>Fully Remove Plugin &amp; All Data</strong>
            <p>To completely remove everything: first use the button above to wipe all data, then go to <a href="<?php echo admin_url('plugins.php'); ?>">Plugins → Deactivate → Delete</a>. The plugin's <code>uninstall.php</code> automatically cleans up any remaining tables and options when WordPress deletes it.</p>
        </div>
        <a href="<?php echo admin_url('plugins.php'); ?>" class="button button-secondary">Go to Plugins →</a>
    </div>

    <!-- Re-run setup -->
    <div class="rb-danger-item">
        <div class="rb-danger-info">
            <strong>Re-seed All 21 Services</strong>
            <p>Wipes all existing services and re-loads all 21 default services (Laser Hair Removal, Combos, Facials, Consultation). Use this after a data reset or if services are missing. <strong>This will delete any custom services you have added.</strong></p>
        </div>
        <a href="<?php echo wp_nonce_url( admin_url('admin-post.php?action=rb_repair_tables'), 'rb_repair_tables' ); ?>"
           class="button button-secondary"
           onclick="return confirm('This will delete all current services and reload all 21 defaults. Are you sure?')">
            🔄 Re-seed Services
        </a>
    </div>

</div>

<!-- ── Confirmation Modal ── -->
<div id="rb-delete-modal" class="rb-modal-overlay rb-hidden">
    <div class="rb-modal-box">
        <div class="rb-modal-icon">🗑️</div>
        <h3>Delete All Plugin Data?</h3>
        <p>This will permanently delete:</p>
        <ul>
            <li>All <strong>bookings</strong> and booking history</li>
            <li>All <strong>customer profiles</strong>, Medical history and consent documentation</li>
            <li>All <strong>services</strong> and service settings</li>
            <li>All <strong>blocked time slots</strong> and reschedule requests</li>
            <li>All <strong>plugin settings</strong> including Stripe keys</li>
            <li>All <strong>database tables</strong> created by this plugin</li>
        </ul>
        <p class="rb-modal-warn">⚠️ This action <strong>cannot be undone.</strong> There is no recovery option.</p>
        <p>Type <strong>DELETE</strong> below to confirm:</p>
        <input type="text" id="rb-delete-confirm-input" class="rb-modal-input"
               placeholder="Type DELETE to confirm" autocomplete="off">
        <div class="rb-modal-actions">
            <button type="button" id="rb-delete-confirm-btn" class="rb-btn-danger-solid" disabled>
                Yes, Delete Everything
            </button>
            <button type="button" id="rb-delete-cancel-btn" class="button button-secondary">
                Cancel
            </button>
        </div>
        <div id="rb-delete-progress" class="rb-hidden"
             style="margin-top:14px;text-align:center;color:#64748b;font-size:13px">
            <div class="rb-spinner" style="display:inline-block;vertical-align:middle;margin-right:8px"></div>
            Deleting all data…
        </div>
    </div>
</div>

</div>

<script>
(function($){
    // Open modal
    $('#rb-delete-data-btn').on('click', function(){
        $('#rb-delete-modal').removeClass('rb-hidden');
        $('#rb-delete-confirm-input').val('').focus();
        $('#rb-delete-confirm-btn').prop('disabled', true);
    });

    // Enable confirm only when "DELETE" typed exactly
    $('#rb-delete-confirm-input').on('input', function(){
        $('#rb-delete-confirm-btn').prop('disabled', $(this).val().trim() !== 'DELETE');
    });

    // Close on cancel or backdrop click
    $('#rb-delete-cancel-btn').on('click', function(){
        $('#rb-delete-modal').addClass('rb-hidden');
    });
    $('#rb-delete-modal').on('click', function(e){
        if ($(e.target).is('#rb-delete-modal')) $('#rb-delete-modal').addClass('rb-hidden');
    });

    // Confirm delete
    $('#rb-delete-confirm-btn').on('click', function(){
        $(this).prop('disabled', true);
        $('#rb-delete-progress').removeClass('rb-hidden');
        $('.rb-modal-actions').addClass('rb-hidden');

        $.post(ajaxurl, {
            action: 'rb_delete_all_data',
            nonce:  '<?php echo wp_create_nonce("rb_delete_all_data"); ?>'
        }, function(res){
            if (res.success) {
                $('#rb-delete-modal .rb-modal-box').html(
                    '<div style="text-align:center;padding:20px">' +
                    '<div style="font-size:52px;margin-bottom:12px">✅</div>' +
                    '<h3 style="color:#16a34a;margin:0 0 8px">All data deleted successfully.</h3>' +
                    '<p style="color:#64748b;font-size:13px">All tables and settings have been removed.<br>You may now deactivate and delete the plugin from the Plugins page.</p>' +
                    '<a href="<?php echo admin_url('plugins.php'); ?>" class="button button-primary" style="margin-top:16px;display:inline-block">Go to Plugins</a>' +
                    '</div>'
                );
            } else {
                $('#rb-delete-progress').html('<span style="color:#dc2626">❌ Error: ' + res.data + '</span>');
                $('.rb-modal-actions').removeClass('rb-hidden');
                $('#rb-delete-confirm-btn').prop('disabled', false);
            }
        });
    });
})(jQuery);
</script>
