<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap rb-admin-wrap">
<div class="rb-admin-header"><h1>➕ New Booking <small class="rb-muted">(No payment required)</small></h1></div>
<?php if($notice==='booking_error'): ?><div class="notice notice-error is-dismissible"><p>❌ <?php echo esc_html($_GET['msg']??'Error'); ?></p></div><?php endif; ?>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" class="rb-form-card" id="rb-admin-booking-form">
<?php wp_nonce_field('rb_admin_booking'); ?>
<input type="hidden" name="action" value="rb_admin_booking">

<h3>Service & Time</h3>
<div class="rb-form-row-group">
    <div class="rb-form-row">
        <label>Service <span class="required">*</span></label>
        <select name="service_id" id="rb-svc-select" required>
            <option value="">— Select Service —</option>
            <?php foreach($services_by_cat as $cat=>$svcs): ?>
            <optgroup label="<?php echo esc_attr($cat); ?>">
                <?php foreach($svcs as $s): ?>
                <option value="<?php echo $s->id; ?>" data-duration="<?php echo $s->duration; ?>"><?php echo esc_html($s->name); ?> (<?php echo $s->duration; ?> min<?php echo $s->is_free?' — Free':' — $'.number_format($s->price,2); ?>)</option>
                <?php endforeach; ?>
            </optgroup>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="rb-form-row">
        <label>Staff Member</label>
        <select name="staff_id" id="rb-staff-select">
            <option value="0">Any Staff</option>
            <?php
            global $wpdb;
            $staff_list = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}rb_staff WHERE is_active = 1");
            foreach($staff_list as $staff):
            ?>
            <option value="<?php echo $staff->id; ?>"><?php echo esc_html($staff->name); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="rb-form-row">
        <label>Date <span class="required">*</span></label>
        <input type="date" name="booking_date" id="rb-admin-date" required min="<?php echo date('Y-m-d'); ?>">
    </div>
    <div class="rb-form-row">
        <label>Time Slot <span class="required">*</span></label>
        <select name="start_time" id="rb-admin-slot" required>
            <option value="">— Pick service & date first —</option>
        </select>
        <p class="rb-hint" id="rb-slot-hint"></p>
    </div>
</div>

<h3>Customer Details</h3>
<div class="rb-form-row-group">
    <div class="rb-form-row">
        <label>Email</label>
        <input type="email" name="customer_email" id="rb-cust-email" placeholder="Look up or enter email">
        <button type="button" id="rb-lookup-cust" class="button button-small" style="margin-top:6px">Look Up</button>
    </div>
    <div class="rb-form-row">
        <label>First Name <span class="required">*</span></label>
        <input type="text" name="customer_first_name" id="rb-first" required>
    </div>
    <div class="rb-form-row">
        <label>Last Name</label>
        <input type="text" name="customer_last_name" id="rb-last">
    </div>
    <div class="rb-form-row">
        <label>Phone</label>
        <input type="text" name="customer_phone" id="rb-phone">
    </div>
</div>
<div class="rb-form-row">
    <label>Staff Notes</label>
    <textarea name="notes" rows="3" placeholder="Internal notes, special requirements…"></textarea>
</div>

<div class="rb-form-actions">
    <button type="submit" class="button button-primary button-large">Create Booking (No Payment)</button>
    <a href="<?php echo admin_url('admin.php?page=rb-bookings'); ?>" class="button button-secondary button-large">Cancel</a>
</div>
</form>
</div>
<script>
(function($){
    function loadSlots(){
        var svc=$('#rb-svc-select').val(), date=$('#rb-admin-date').val(), staff=$('#rb-staff-select').val();
        if(!svc||!date){return;}
        $('#rb-admin-slot').html('<option>Loading…</option>');
        $('#rb-slot-hint').text('');
        $.post(RB_Admin.ajax_url,{action:'rb_admin_get_slots',nonce:RB_Admin.nonce,service_id:svc,date:date,staff_id:staff},function(r){
            if(r.success&&r.data.length){
                var html='<option value="">— Select time —</option>';
                $.each(r.data,function(_,s){html+='<option value="'+s.start+'">'+s.start+' – '+s.end+'</option>';});
                $('#rb-admin-slot').html(html);
                $('#rb-slot-hint').text(r.data.length+' slots available');
            } else {
                $('#rb-admin-slot').html('<option value="">No slots available</option>');
                $('#rb-slot-hint').text('No available slots. Check block times or try another date.');
            }
        });
    }
    $('#rb-svc-select,#rb-admin-date,#rb-staff-select').on('change',loadSlots);
    $('#rb-lookup-cust').on('click',function(){
        var email=$('#rb-cust-email').val();
        if(!email)return;
        $.post(RB_Admin.ajax_url,{action:'rb_get_customer',nonce:RB_Admin.nonce,email:email},function(r){
            if(r.success&&r.data){
                $('#rb-first').val(r.data.first_name);
                $('#rb-last').val(r.data.last_name);
                $('#rb-phone').val(r.data.phone);
            } else {alert('No customer found for that email. Fill in details manually.');}
        });
    });
})(jQuery);
</script>
