/* Booking Services – Admin JS */
(function($){
    // Dismiss notices
    $(document).on('click', '.notice-dismiss', function(){
        $(this).closest('.notice').fadeOut(200);
    });

    // Confirm dangerous actions
    $(document).on('click', '[data-confirm]', function(e){
        if (!confirm($(this).data('confirm'))) e.preventDefault();
    });

    // Settings: Test Stripe Connection
    $(document).on('click', '#rb-test-stripe-btn', function() {
        var $btn = $(this);
        var $msg = $('#rb-stripe-status-msg');
        var $badge = $('#rb-stripe-status-badge');

        var mode = $('#rb_stripe_mode').val();
        var sk = (mode === 'live') ? $('input[name="rb_stripe_live_sk"]').val() : $('input[name="rb_stripe_test_sk"]').val();

        $btn.prop('disabled', true).text('⌛ Testing...');
        $msg.text('Connecting to Stripe API...');

        $.post(RB_Admin.ajax_url, {
            action: 'rb_test_stripe',
            nonce:  RB_Admin.nonce,
            mode:   mode,
            sk:     sk
        }, function(res) {
            $btn.prop('disabled', false).text('🔌 Test Connection');
            if (res.success) {
                $badge.text('Connected').css('background', '#22c55e').css('color', '#fff');
                $msg.text(res.data).css('color', '#16a34a');
            } else {
                $badge.text('Disconnected').css('background', '#ef4444').css('color', '#fff');
                $msg.text('Error: ' + res.data).css('color', '#dc2626');
            }
        });
    });

})(jQuery);
