<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">

<div class="rb-admin-header">
    <div>
        <h1><?php echo $service ? '✏️ Edit Service' : '➕ Add New Service'; ?></h1>
        <p class="rb-tagline"><?php echo $service ? 'Update the details for ' . esc_html($service->name) : 'Add a new service to your booking menu'; ?></p>
    </div>
    <a href="<?php echo admin_url('admin.php?page=rb-services'); ?>" class="button button-secondary">← Back to Services</a>
</div>

<?php if($notice==='service_created'): ?><div class="notice notice-success is-dismissible"><p>✅ Service created successfully!</p></div><?php endif; ?>
<?php if($notice==='service_updated'): ?><div class="notice notice-success is-dismissible"><p>✅ Service updated successfully!</p></div><?php endif; ?>
<?php if($notice==='service_error'):   ?><div class="notice notice-error is-dismissible"><p>❌ Could not save service. Go to <a href="<?php echo admin_url('admin.php?page=raman-booking'); ?>">Dashboard → Re-run Setup</a> first.</p></div><?php endif; ?>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" enctype="multipart/form-data" id="rb-service-form">
<?php wp_nonce_field('rb_service_nonce'); ?>
<input type="hidden" name="action"  value="rb_save_service">
<input type="hidden" name="edit_id" value="<?php echo esc_attr($service->id ?? 0); ?>">

<div class="rb-svc-form-layout">

    <!-- ── LEFT COLUMN ── -->
    <div class="rb-svc-form-main">

        <!-- Basic Info -->
        <div class="rb-form-section">
            <div class="rb-form-section-title">📋 Basic Information</div>
            <div class="rb-form-row-group">
                <div class="rb-form-row rb-col-2">
                    <label>Service Name <span class="required">*</span></label>
                    <input type="text" name="name" required
                           value="<?php echo esc_attr($service->name ?? ''); ?>"
                           placeholder="e.g. Full Body Laser">
                </div>
                <div class="rb-form-row rb-col-1">
                    <label>Category</label>
                    <select name="category_id">
                        <option value="0">— Uncategorized —</option>
                        <?php
                        global $wpdb;
                        $cats = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}rb_categories ORDER BY sort_order ASC, name ASC");
                        foreach($cats as $c):
                        ?>
                        <option value="<?php echo $c->id; ?>" <?php selected($service->category_id ?? 0, $c->id); ?>><?php echo esc_html($c->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="rb-form-row">
                <label>Description <span class="rb-hint-inline">Short tagline shown on the booking page</span></label>
                <textarea name="description" rows="2" placeholder="Brief description of the service…"><?php echo esc_textarea($service->description ?? ''); ?></textarea>
            </div>
        </div>

        <!-- Treatment Details -->
        <div class="rb-form-section">
            <div class="rb-form-section-title">🔬 Treatment Details <span class="rb-section-opt">optional</span></div>
            <div class="rb-form-row">
                <label>Steps <span class="rb-hint-inline">Numbered list of what happens during the treatment</span></label>
                <textarea name="steps" rows="5"
                    placeholder="1. Deep cleansing&#10;2. Steam&#10;3. Exfoliation&#10;..."><?php echo esc_textarea($service->steps ?? ''); ?></textarea>
            </div>
            <div class="rb-form-row">
                <label>Benefits <span class="rb-hint-inline">What results the client can expect</span></label>
                <textarea name="benefits" rows="3"
                    placeholder="Reduces hair growth, smooth skin…"><?php echo esc_textarea($service->benefits ?? ''); ?></textarea>
            </div>
        </div>

        <!-- Timing -->
        <div class="rb-form-section">
            <div class="rb-form-section-title">⏱ Timing</div>
            <div class="rb-form-row-group">
                <div class="rb-form-row rb-col-1">
                    <label>Duration (minutes) <span class="required">*</span></label>
                    <input type="number" name="duration" min="5" step="5" required
                           value="<?php echo esc_attr($service->duration ?? 60); ?>">
                </div>
                <div class="rb-form-row rb-col-1">
                    <label>Buffer / Cleanup (minutes)</label>
                    <input type="number" name="buffer_time" min="0" step="5"
                           value="<?php echo esc_attr($service->buffer_time ?? 10); ?>">
                    <p class="rb-hint">Prep/cleanup blocked after the appointment ends.</p>
                </div>
            </div>

            <!-- Visual timeline -->
            <div class="rb-timeline-preview">
                <div class="rb-tl-track">
                    <div class="rb-tl-service" id="tl-service-bar">
                        <span>Service</span>
                        <strong id="tl-dur-label"><?php echo $service->duration ?? 60; ?> min</strong>
                    </div>
                    <div class="rb-tl-buffer" id="tl-buffer-bar" style="<?php echo ($service->buffer_time ?? 10) == 0 ? 'display:none' : ''; ?>">
                        <span>Buffer</span>
                        <strong id="tl-buf-label"><?php echo $service->buffer_time ?? 10; ?> min</strong>
                    </div>
                </div>
                <p class="rb-hint" style="margin-top:8px">
                    Next available slot starts <strong id="tl-total"><?php echo ($service->duration ?? 60) + ($service->buffer_time ?? 10); ?></strong> minutes after this booking begins.
                </p>
            </div>
        </div>

        <!-- Pricing -->
        <div class="rb-form-section">
            <div class="rb-form-section-title">💰 Pricing</div>
            <div class="rb-form-row-group">
                <div class="rb-form-row rb-col-1">
                    <label>Service Price ($)</label>
                    <div class="rb-input-prefix-wrap">
                        <span class="rb-input-prefix">$</span>
                        <input type="number" name="price" min="0" step="0.01"
                               value="<?php echo esc_attr($service->price ?? 0); ?>"
                               placeholder="0.00">
                    </div>
                    <p class="rb-hint">Set to 0 for free services (e.g. Consultation).</p>
                </div>
                <div class="rb-form-row rb-col-1">
                    <label>Booking Fee ($) <span class="rb-hint-inline">charged at booking</span></label>
                    <div class="rb-input-prefix-wrap">
                        <span class="rb-input-prefix">$</span>
                        <input type="number" id="rb-booking-fee" name="deposit" min="0" step="0.01"
                               value="<?php echo esc_attr($service->deposit ?? 20); ?>"
                               placeholder="20.00">
                    </div>
                    <p class="rb-hint">Flat fee charged per appointment. Default: $20.</p>
                </div>
                <div class="rb-form-row rb-col-1">
                    <label>Currency</label>
                    <select name="currency">
                        <?php foreach(['CAD','USD','EUR','GBP','AUD'] as $c): ?>
                        <option value="<?php echo $c; ?>" <?php selected($service->currency ?? 'CAD', $c); ?>><?php echo $c; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Options -->
        <div class="rb-form-section">
            <div class="rb-form-section-title">⚙️ Options</div>
            <div class="rb-toggle-group">
                <label class="rb-toggle-row">
                    <div class="rb-toggle-info">
                        <span class="rb-toggle-label">Requires Consultation First</span>
                        <span class="rb-toggle-desc">Client must book a consultation before this service</span>
                    </div>
                    <input type="checkbox" class="rb-toggle-input" name="requires_consultation" value="1" <?php checked($service->requires_consultation ?? 0, 1); ?>>
                    <span class="rb-toggle-switch"></span>
                </label>
                <label class="rb-toggle-row">
                    <div class="rb-toggle-info">
                        <span class="rb-toggle-label">Active (visible on booking page)</span>
                        <span class="rb-toggle-desc">Uncheck to hide this service from customers</span>
                    </div>
                    <input type="checkbox" class="rb-toggle-input" name="is_active" value="1" <?php checked($service->is_active ?? 1, 1); ?>>
                    <span class="rb-toggle-switch"></span>
                </label>
            </div>
        </div>

    </div><!-- .rb-svc-form-main -->

    <!-- ── RIGHT COLUMN ── -->
    <div class="rb-svc-form-sidebar">

        <!-- Thumbnail Upload -->
        <div class="rb-form-section">
            <div class="rb-form-section-title">🖼️ Service Thumbnail</div>

            <div class="rb-img-upload-area" id="rb-img-area">
                <?php if ( ! empty($service->thumbnail_url) ) : ?>
                    <img src="<?php echo esc_url($service->thumbnail_url); ?>"
                         id="rb-img-preview" class="rb-img-preview-thumb" alt="Thumbnail">
                <?php else : ?>
                    <div class="rb-img-placeholder" id="rb-img-placeholder">
                        <span class="rb-img-icon">🖼️</span>
                        <span>No image uploaded</span>
                    </div>
                    <img src="" id="rb-img-preview" class="rb-img-preview-thumb rb-hidden" alt="Preview">
                <?php endif; ?>
            </div>

            <!-- Hidden URL (set by WP media picker) -->
            <input type="hidden" name="thumbnail_url" id="rb-thumbnail-url"
                   value="<?php echo esc_attr($service->thumbnail_url ?? ''); ?>">

            <!-- File upload fallback -->
            <input type="file" name="thumbnail_file" id="rb-thumbnail-file"
                   accept="image/*" class="rb-hidden">

            <div class="rb-img-btns">
                <button type="button" class="button button-secondary" id="rb-open-media">
                    📁 Choose from Media Library
                </button>
                <button type="button" class="button" id="rb-upload-file-btn">
                    ⬆️ Upload New Image
                </button>
                <?php if ( ! empty($service->thumbnail_url) ) : ?>
                <button type="button" class="button rb-btn-danger" id="rb-remove-img">
                    ✕ Remove
                </button>
                <?php endif; ?>
            </div>
            <p class="rb-hint">Recommended: 300×200px JPG or PNG. This image appears on the booking page next to the service.</p>
        </div>

        <!-- Save box -->
        <div class="rb-form-section rb-save-box">
            <div class="rb-form-section-title">💾 Save</div>
            <div class="rb-sort-row">
                <label>Sort Order</label>
                <input type="number" name="sort_order" min="0"
                       value="<?php echo esc_attr($service->sort_order ?? 0); ?>"
                       style="width:80px">
                <span class="rb-hint">Lower = shown first</span>
            </div>
            <div class="rb-form-actions-vertical">
                <button type="submit" class="button button-primary button-large rb-btn-full">
                    <?php echo $service ? '✅ Update Service' : '✅ Create Service'; ?>
                </button>
                <a href="<?php echo admin_url('admin.php?page=rb-services'); ?>"
                   class="button button-secondary button-large rb-btn-full">
                    Cancel
                </a>
            </div>
        </div>

    </div><!-- .rb-svc-form-sidebar -->

</div><!-- .rb-svc-form-layout -->
</form>
</div>

<script>
(function($){
    // ── Timeline preview ────────────────────────────
    function updateTimeline() {
        var d = parseInt($('[name=duration]').val()) || 0;
        var b = parseInt($('[name=buffer_time]').val()) || 0;
        $('#tl-dur-label').text(d + ' min');
        $('#tl-buf-label').text(b + ' min');
        $('#tl-total').text(d + b);
        var total = d + b || 1;
        $('#tl-service-bar').css('flex', d);
        if (b > 0) {
            $('#tl-buffer-bar').css({'flex': b, 'display': 'flex'});
        } else {
            $('#tl-buffer-bar').hide();
        }
    }
    $('[name=duration],[name=buffer_time]').on('input', updateTimeline);
    updateTimeline();

    // ── WP Media Library picker ──────────────────────
    var mediaFrame;
    $('#rb-open-media').on('click', function(e) {
        e.preventDefault();
        if (mediaFrame) { mediaFrame.open(); return; }
        mediaFrame = wp.media({
            title: 'Choose Service Thumbnail',
            button: { text: 'Use This Image' },
            multiple: false,
            library: { type: 'image' }
        });
        mediaFrame.on('select', function() {
            var attachment = mediaFrame.state().get('selection').first().toJSON();
            var url = attachment.url;
            $('#rb-thumbnail-url').val(url);
            $('#rb-img-preview').attr('src', url).removeClass('rb-hidden');
            $('#rb-img-placeholder').hide();
            $('#rb-remove-img').show();
        });
        mediaFrame.open();
    });

    // ── Direct file upload preview ───────────────────
    $('#rb-upload-file-btn').on('click', function() {
        $('#rb-thumbnail-file').trigger('click');
    });
    $('#rb-thumbnail-file').on('change', function() {
        var file = this.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#rb-img-preview').attr('src', e.target.result).removeClass('rb-hidden');
            $('#rb-img-placeholder').hide();
            $('#rb-thumbnail-url').val(''); // will use file upload instead
        };
        reader.readAsDataURL(file);
    });

    // ── Remove image ─────────────────────────────────
    $(document).on('click', '#rb-remove-img', function() {
        $('#rb-thumbnail-url').val('');
        $('#rb-img-preview').attr('src','').addClass('rb-hidden');
        $('#rb-img-placeholder').show();
        $(this).hide();
    });

})(jQuery);
</script>
