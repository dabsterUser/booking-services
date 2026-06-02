<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="rb-cancel-wrap">
    <?php if ( $message === 'invalid_token' ) : ?>
        <div class="rb-alert rb-alert-danger">
            ❌ <strong>Invalid or expired cancellation link.</strong><br>
            Please use the link from your confirmation email, or <a href="<?php echo esc_url( remove_query_arg( ['rb_cancel','rb_bid'] ) ); ?>">look up your bookings</a> to cancel.
        </div>

    <?php elseif ( $message === 'already_cancelled' ) : ?>
        <div class="rb-alert rb-alert-info">
            ℹ️ This booking has already been cancelled.
        </div>

    <?php elseif ( $valid && $booking ) : ?>
        <div class="rb-cancel-card" id="rb-cancel-confirm-box">
            <div class="rb-cancel-icon">⚠️</div>
            <h3>Cancel Your Booking?</h3>
            <div class="rb-summary-grid" style="margin: 16px 0;">
                <div class="rb-summary-row">
                    <span class="rb-summary-label">🛎️ Service</span>
                    <span class="rb-summary-value"><?php echo esc_html( $booking->service_name ); ?></span>
                </div>
                <div class="rb-summary-row">
                    <span class="rb-summary-label">📅 Date</span>
                    <span class="rb-summary-value"><?php echo esc_html( date( 'l, F j, Y', strtotime( $booking->booking_date ) ) ); ?></span>
                </div>
                <div class="rb-summary-row">
                    <span class="rb-summary-label">⏰ Time</span>
                    <span class="rb-summary-value"><?php echo esc_html( substr( $booking->start_time, 0, 5 ) . ' – ' . substr( $booking->end_time, 0, 5 ) ); ?></span>
                </div>
                <div class="rb-summary-row">
                    <span class="rb-summary-label">👤 Name</span>
                    <span class="rb-summary-value"><?php echo esc_html( $booking->customer_name ); ?></span>
                </div>
            </div>
            <p class="rb-muted" style="font-size:13px;">This action cannot be undone. Please contact us if you want to reschedule instead.</p>
            <div class="rb-cancel-actions">
                <button id="rb-do-cancel-btn" class="rb-btn rb-btn-danger-solid"
                        data-id="<?php echo esc_attr( $booking_id ); ?>"
                        data-token="<?php echo esc_attr( $token ); ?>">
                    Yes, Cancel My Booking
                </button>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="rb-btn rb-btn-back">No, Go Back</a>
            </div>
            <div id="rb-cancel-msg" class="rb-hidden"></div>
        </div>

    <?php else : ?>
        <!-- No token in URL — show a self-service lookup instead -->
        <div class="rb-lookup-box">
            <h3 class="rb-lookup-title">❌ Cancel a Booking</h3>
            <p class="rb-lookup-desc">Enter your email to find your bookings and cancel one.</p>
            <div class="rb-lookup-form">
                <input type="email" id="rb-cancel-email" class="rb-input" placeholder="your@email.com">
                <button id="rb-cancel-lookup-btn" class="rb-btn rb-btn-primary">Find My Bookings</button>
            </div>
            <div id="rb-cancel-lookup-error" class="rb-alert rb-alert-danger rb-hidden"></div>
        </div>
        <div id="rb-cancel-results" class="rb-hidden">
            <h3 class="rb-results-title">Select a booking to cancel</h3>
            <div id="rb-cancel-list"></div>
        </div>
        <div id="rb-cancel-done" class="rb-hidden">
            <div class="rb-alert rb-alert-success">✅ Your booking has been cancelled.</div>
        </div>
    <?php endif; ?>
</div>

<script>
(function($){

    // ── Confirm-page cancel button ─────────────────────────
    $('#rb-do-cancel-btn').on('click', function(){
        var $btn = $(this);
        if ( ! confirm('Are you sure you want to cancel this booking?') ) return;
        $btn.prop('disabled', true).text('Cancelling…');

        $.post(RB.ajax_url, {
            action:     'rb_cancel_by_token',
            nonce:      RB.nonce,
            booking_id: $btn.data('id'),
            token:      $btn.data('token')
        }, function(res){
            $('#rb-cancel-confirm-box').addClass('rb-hidden');
            $('#rb-cancel-msg').removeClass('rb-hidden');
            if (res.success) {
                $('#rb-cancel-msg').html('<div class="rb-alert rb-alert-success">✅ Your booking has been successfully cancelled.</div>');
            } else {
                $('#rb-cancel-msg').html('<div class="rb-alert rb-alert-danger">❌ ' + res.data + '</div>');
            }
        });
    });

    // ── Self-service lookup ────────────────────────────────
    $('#rb-cancel-lookup-btn').on('click', function(){
        var email = $('#rb-cancel-email').val().trim();
        if (!email) { $('#rb-cancel-lookup-error').text('Please enter your email.').removeClass('rb-hidden'); return; }
        $('#rb-cancel-lookup-error').addClass('rb-hidden');

        $.post(RB.ajax_url, {
            action: 'rb_lookup_bookings',
            nonce:  RB.nonce,
            email:  email
        }, function(res){
            if (!res.success || !res.data.length) {
                $('#rb-cancel-lookup-error').text('No bookings found for that email.').removeClass('rb-hidden');
                return;
            }
            var html = '';
            $.each(res.data, function(_, b){
                if (b.status === 'cancelled' || b.status === 'completed') return;
                html += '<div class="rb-booking-card">' +
                    '<div class="rb-bc-header">' +
                        '<span class="rb-bc-service">' + b.service_name + '</span>' +
                        '<span class="rb-badge rb-badge-' + b.status + '">' + cap(b.status) + '</span>' +
                    '</div>' +
                    '<div class="rb-bc-body">' +
                        '<div class="rb-bc-row"><span>📅</span><strong>' + b.booking_date + '</strong></div>' +
                        '<div class="rb-bc-row"><span>⏰</span><strong>' + b.start_time.substring(0,5) + ' – ' + b.end_time.substring(0,5) + '</strong></div>' +
                    '</div>' +
                    '<div class="rb-bc-footer">' +
                        '<button class="rb-btn rb-btn-cancel rb-btn-danger-outline" data-id="' + b.id + '" data-token="' + b.cancel_token + '">Cancel This Booking</button>' +
                    '</div>' +
                '</div>';
            });
            if (!html) {
                $('#rb-cancel-lookup-error').text('No cancellable bookings found.').removeClass('rb-hidden');
                return;
            }
            $('#rb-cancel-list').html(html);
            $('#rb-cancel-results').removeClass('rb-hidden');
        });
    });

    $(document).on('click', '.rb-btn-cancel', function(){
        if (!confirm('Cancel this booking?')) return;
        var $btn = $(this);
        $btn.prop('disabled',true).text('Cancelling…');
        $.post(RB.ajax_url, {
            action:     'rb_cancel_by_token',
            nonce:      RB.nonce,
            booking_id: $btn.data('id'),
            token:      $btn.data('token')
        }, function(res){
            if (res.success) {
                $('#rb-cancel-results').addClass('rb-hidden');
                $('#rb-cancel-done').removeClass('rb-hidden');
            } else {
                alert(res.data);
                $btn.prop('disabled',false).text('Cancel This Booking');
            }
        });
    });

    function cap(s){ return s ? s.charAt(0).toUpperCase()+s.slice(1) : ''; }
})(jQuery);
</script>
