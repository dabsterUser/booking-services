<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="rb-my-bookings-wrap">

    <div class="rb-lookup-box">
        <h3 class="rb-lookup-title">🔍 Find Your Bookings</h3>
        <p class="rb-lookup-desc">Enter the email address you used when booking to see all your appointments.</p>
        <div class="rb-lookup-form">
            <input type="email" id="rb-lookup-email" class="rb-input" placeholder="your@email.com">
            <button id="rb-lookup-btn" class="rb-btn rb-btn-primary">Find Bookings</button>
        </div>
        <div id="rb-lookup-error" class="rb-alert rb-alert-danger rb-hidden"></div>
    </div>

    <div id="rb-my-bookings-results" class="rb-hidden">
        <h3 class="rb-results-title">Your Bookings</h3>
        <div id="rb-bookings-list"></div>
    </div>

    <div id="rb-no-bookings" class="rb-hidden">
        <div class="rb-empty-box">
            <div class="rb-empty-icon">📭</div>
            <p>No bookings found for that email address.</p>
        </div>
    </div>

    <div id="rb-lookup-loading" class="rb-inline-loading rb-hidden">
        <div class="rb-spinner"></div> Searching…
    </div>
</div>

<script>
(function($){
    var statusColors = {
        confirmed: 'rb-badge-confirmed',
        pending:   'rb-badge-pending',
        cancelled: 'rb-badge-cancelled',
        completed: 'rb-badge-completed'
    };
    var payColors = {
        paid:     'rb-badge-confirmed',
        unpaid:   'rb-badge-pending',
        refunded: 'rb-badge-cancelled'
    };

    $('#rb-lookup-btn').on('click', function(){
        var email = $('#rb-lookup-email').val().trim();
        if ( ! email ) { showError('Please enter your email address.'); return; }

        $('#rb-lookup-error').addClass('rb-hidden');
        $('#rb-my-bookings-results, #rb-no-bookings').addClass('rb-hidden');
        $('#rb-lookup-loading').removeClass('rb-hidden');

        $.post(RB.ajax_url, {
            action: 'rb_lookup_bookings',
            nonce:  RB.nonce,
            email:  email
        }, function(res){
            $('#rb-lookup-loading').addClass('rb-hidden');
            if ( ! res.success ) { showError(res.data); return; }

            if ( ! res.data.length ) {
                $('#rb-no-bookings').removeClass('rb-hidden');
                return;
            }

            var html = '';
            $.each(res.data, function(_, b){
                var canCancel = (b.status !== 'cancelled' && b.status !== 'completed');
                html += '<div class="rb-booking-card">' +
                    '<div class="rb-bc-header">' +
                        '<span class="rb-bc-service">' + escHtml(b.service_name) + '</span>' +
                        '<span class="rb-badge ' + (statusColors[b.status]||'') + '">' + cap(b.status) + '</span>' +
                    '</div>' +
                    '<div class="rb-bc-body">' +
                        '<div class="rb-bc-row"><span>📅 Date</span><strong>' + escHtml(b.booking_date) + '</strong></div>' +
                        '<div class="rb-bc-row"><span>⏰ Time</span><strong>' + fmtTime(b.start_time) + ' – ' + fmtTime(b.end_time) + '</strong></div>' +
                        (b.buffer_time > 0
                            ? '<div class="rb-bc-row"><span>⏳ Buffer ends</span><strong>' + fmtTime(b.buffer_end_time) + '</strong></div>'
                            : '') +
                        '<div class="rb-bc-row"><span>💳 Payment</span>' +
                            '<span class="rb-badge ' + (payColors[b.payment_status]||'') + '">' + cap(b.payment_status) + '</span>' +
                        '</div>' +
                        '<div class="rb-bc-row"><span>💰 Amount</span><strong>' + escHtml(b.currency||'') + ' ' + parseFloat(b.amount_paid).toFixed(2) + '</strong></div>' +
                        (b.notes ? '<div class="rb-bc-row"><span>📝 Notes</span><em>' + escHtml(b.notes) + '</em></div>' : '') +
                        '<div class="rb-bc-row"><span>🆔 Booking ID</span><strong>#' + b.id + '</strong></div>' +
                    '</div>' +
                    (canCancel
                        ? '<div class="rb-bc-footer">' +
                            '<button class="rb-btn rb-btn-cancel" data-id="' + b.id + '" data-token="' + escHtml(b.cancel_token) + '">Cancel Booking</button>' +
                          '</div>'
                        : '') +
                '</div>';
            });

            $('#rb-bookings-list').html(html);
            $('#rb-my-bookings-results').removeClass('rb-hidden');
        });
    });

    // Allow Enter key in email field
    $('#rb-lookup-email').on('keypress', function(e){
        if (e.which === 13) $('#rb-lookup-btn').trigger('click');
    });

    // Cancel booking inline
    $(document).on('click', '.rb-btn-cancel', function(){
        if ( ! confirm('Are you sure you want to cancel this booking?') ) return;
        var $btn = $(this);
        var id   = $btn.data('id');
        var tok  = $btn.data('token');
        $btn.prop('disabled', true).text('Cancelling…');

        $.post(RB.ajax_url, {
            action:     'rb_cancel_by_token',
            nonce:      RB.nonce,
            booking_id: id,
            token:      tok
        }, function(res){
            if (res.success) {
                $btn.closest('.rb-booking-card').find('.rb-badge-confirmed, .rb-badge-pending')
                    .removeClass('rb-badge-confirmed rb-badge-pending')
                    .addClass('rb-badge-cancelled').text('Cancelled');
                $btn.closest('.rb-bc-footer').html('<span class="rb-cancelled-msg">✅ Booking cancelled.</span>');
            } else {
                alert(res.data);
                $btn.prop('disabled', false).text('Cancel Booking');
            }
        });
    });

    function showError(msg) { $('#rb-lookup-error').text(msg).removeClass('rb-hidden'); }
    function cap(s)  { return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; }
    function fmtTime(t) { return t ? t.substring(0,5) : ''; }
    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})(jQuery);
</script>
