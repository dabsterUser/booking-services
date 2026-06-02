<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header"><h1>⚙️ Settings</h1></div>
<?php if($notice==='settings_saved'): ?><div class="notice notice-success is-dismissible"><p>✅ Settings saved!</p></div><?php endif; ?>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
<?php wp_nonce_field('rb_settings_nonce'); ?>
<input type="hidden" name="action" value="rb_save_settings">

<div class="rb-settings-section">
<h2>🏢 Business</h2>
<div class="rb-form-row-group">
    <div class="rb-form-row"><label>Business Name</label><input type="text" name="rb_business_name" value="<?php echo esc_attr(get_option('rb_business_name','Booking Services')); ?>"></div>
    <div class="rb-form-row"><label>Admin Email</label><input type="email" name="rb_email_admin" value="<?php echo esc_attr(get_option('rb_email_admin',get_option('admin_email'))); ?>"></div>
    <div class="rb-form-row"><label>Currency</label>
        <select name="rb_currency"><?php foreach(['CAD','USD','EUR','GBP','AUD'] as $c): ?><option value="<?php echo $c; ?>" <?php selected(get_option('rb_currency','CAD'),$c); ?>><?php echo $c; ?></option><?php endforeach; ?></select>
    </div>
</div>
</div>

<div class="rb-settings-section">
<h2>💳 Stripe Payment</h2>
<div class="rb-form-row-group">
    <div class="rb-form-row"><label>Mode</label>
        <select name="rb_stripe_mode" id="rb_stripe_mode">
            <option value="test" <?php selected(get_option('rb_stripe_mode', 'test'), 'test'); ?>>Test (Simulation)</option>
            <option value="live" <?php selected(get_option('rb_stripe_mode'), 'live'); ?>>Live (Real Payments)</option>
        </select>
        <p class="rb-hint">Currently using <strong><?php echo (get_option('rb_stripe_mode') === 'live') ? 'LIVE' : 'TEST'; ?></strong> keys.</p>
    </div>
    <div class="rb-form-row"><label>Booking Fee per Appointment (CAD)</label><input type="number" name="rb_deposit_amount" min="0" step="0.01" value="<?php echo esc_attr(get_option('rb_deposit_amount','20.00')); ?>"></div>
</div>

<div class="rb-stripe-status-card">
    <div style="display:flex;align-items:center;justify-content:space-between">
        <div>
            <strong>Status:</strong>
            <span id="rb-stripe-status-badge" class="rb-badge">Checking...</span>
        </div>
        <button type="button" class="button" id="rb-test-stripe-btn">🔌 Test Connection</button>
    </div>
    <div id="rb-stripe-status-msg" style="margin-top:8px;font-size:13px;color:#64748b"></div>
</div>

<h3>🧪 Test Keys</h3>
<div class="rb-form-row-group">
    <div class="rb-form-row"><label>Test Publishable Key</label><input type="text"     name="rb_stripe_test_pk" value="<?php echo esc_attr(get_option('rb_stripe_test_pk')); ?>" placeholder="pk_test_…"></div>
    <div class="rb-form-row"><label>Test Secret Key</label>    <input type="password" name="rb_stripe_test_sk" value="<?php echo esc_attr(get_option('rb_stripe_test_sk')); ?>" placeholder="sk_test_…"></div>
</div>
<h3>🔴 Live Keys</h3>
<div class="rb-form-row-group">
    <div class="rb-form-row"><label>Live Publishable Key</label><input type="text"     name="rb_stripe_live_pk" value="<?php echo esc_attr(get_option('rb_stripe_live_pk')); ?>" placeholder="pk_live_…"></div>
    <div class="rb-form-row"><label>Live Secret Key</label>    <input type="password" name="rb_stripe_live_sk" value="<?php echo esc_attr(get_option('rb_stripe_live_sk')); ?>" placeholder="sk_live_…"></div>
</div>
<div class="rb-form-row"><label>Webhook Secret</label><input type="password" name="rb_stripe_webhook_secret" value="<?php echo esc_attr(get_option('rb_stripe_webhook_secret')); ?>" placeholder="whsec_…">
<p class="rb-hint">Stripe Webhook URL: <code><?php echo esc_url(rest_url('raman-booking/v1/webhook')); ?></code></p></div>
</div>

<div class="rb-settings-section">
<h2>🕒 Business Hours & Availability</h2>
<div class="rb-hours-grid">
    <div class="rb-hours-group">
        <div class="rb-hours-label">📅 Monday – Friday</div>
        <div class="rb-form-row-group">
            <div class="rb-form-row"><label>Open</label><input type="time" name="rb_business_start" value="<?php echo esc_attr(get_option('rb_business_start','09:00')); ?>"></div>
            <div class="rb-form-row"><label>Close</label><input type="time" name="rb_business_end" value="<?php echo esc_attr(get_option('rb_business_end','19:00')); ?>"></div>
        </div>
    </div>
    <div class="rb-hours-group">
        <div class="rb-hours-label">🗓️ Saturday – Sunday</div>
        <div class="rb-form-row-group">
            <div class="rb-form-row"><label>Open</label><input type="time" name="rb_weekend_start" value="<?php echo esc_attr(get_option('rb_weekend_start','10:00')); ?>"></div>
            <div class="rb-form-row"><label>Close</label><input type="time" name="rb_weekend_end" value="<?php echo esc_attr(get_option('rb_weekend_end','19:00')); ?>"></div>
        </div>
    </div>
</div>
<div class="rb-form-row" style="margin-top:16px">
    <label>Time Slot Interval (minutes)</label>
    <input type="number" name="rb_time_slot_interval" min="5" step="5" style="max-width:100px" value="<?php echo esc_attr(get_option('rb_time_slot_interval',15)); ?>">
    <p class="rb-hint">How often to offer available slots (e.g. every 15 min).</p>
</div>
<div class="rb-form-row"><label>Open Days</label>
<div class="rb-checkbox-group">
<?php $days=get_option('rb_booking_days',[1,2,3,4,5,6,7]); foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $i=>$d): ?>
<label class="rb-day-check"><input type="checkbox" name="rb_booking_days[]" value="<?php echo $i+1; ?>" <?php checked(in_array($i+1,$days)); ?>><?php echo $d; ?></label>
<?php endforeach; ?></div></div>
</div>

<div class="rb-settings-section">
<h2>📋 Booking Policies</h2>
<div class="rb-form-row-group">
    <div class="rb-form-row"><label>Reschedule/Cancel Window (hours)</label><input type="number" name="rb_reschedule_hours" min="1" value="<?php echo esc_attr(get_option('rb_reschedule_hours',48)); ?>"><p class="rb-hint">Minimum hours notice required.</p></div>
    <div class="rb-form-row"><label>Late Arrival Forgiveness (minutes)</label><input type="number" name="rb_late_arrival_minutes" min="0" value="<?php echo esc_attr(get_option('rb_late_arrival_minutes',15)); ?>"></div>
</div>
</div>

<div class="rb-settings-section">
<h2>📧 Email Templates</h2>
<div class="rb-form-row"><label>Terms & Conditions (sent with confirmation)</label><textarea name="rb_terms_conditions" rows="10" style="font-family:monospace;font-size:13px"><?php echo esc_textarea(get_option('rb_terms_conditions','')); ?></textarea></div>
<div class="rb-form-row"><label>Laser Aftercare Instructions</label><textarea name="rb_aftercare_laser" rows="8" style="font-family:monospace;font-size:13px"><?php echo esc_textarea(get_option('rb_aftercare_laser','')); ?></textarea></div>
<div class="rb-form-row"><label>Facial Aftercare Instructions</label><textarea name="rb_aftercare_facial" rows="8" style="font-family:monospace;font-size:13px"><?php echo esc_textarea(get_option('rb_aftercare_facial','')); ?></textarea></div>
</div>

<div class="rb-form-actions"><button type="submit" class="button button-primary button-large">Save All Settings</button></div>
</form>
</div>