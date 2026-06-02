/* Booking Services – Public JS v2 */
(function($) {
    'use strict';

    var state = {
        service: null, staff: { id: 0, name: 'Any Staff' }, date: null, slot: null,
        bookingId: null, stripe: null, cardElement: null, clientSecret: null,
    };

    function showStep(n) { $('.rb-step').addClass('rb-hidden'); $('#rb-step-'+n).removeClass('rb-hidden'); $('html,body').animate({scrollTop: $('#rb-booking-app').offset().top - 60}, 300); }
    function showLoading(on) { on ? $('#rb-loading').removeClass('rb-hidden') : $('#rb-loading').addClass('rb-hidden'); }

    function summaryHTML( dep, servicePrice, isFree ) {
        dep          = dep          || state.deposit       || 0;
        servicePrice = servicePrice || state.service.price || 0;
        isFree       = ( isFree !== undefined ) ? isFree : ( state.service.is_free == '1' );
        var priceRow = isFree
            ? '<div class="rb-recap-row"><span>Price</span><strong class="rb-recap-free">Free</strong></div>'
            : '<div class="rb-recap-row"><span>Service Price</span><strong>' + state.service.currency + ' $' + parseFloat(servicePrice).toFixed(2) + '</strong></div>';
        return '<div class="rb-recap-service">' + state.service.name + '</div>' +
               '<div class="rb-recap-rows">' +
               '<div class="rb-recap-row"><span>📅 Date</span><strong>' + state.date + '</strong></div>' +
               '<div class="rb-recap-row"><span>⏰ Time</span><strong>' + state.slot.start + ' – ' + state.slot.end +
               ( state.service.buffer > 0 ? ' <small>(+' + state.service.buffer + ' min buffer)</small>' : '' ) + '</strong></div>' +
               priceRow +
               '</div>';
    }

    /* ── Step 1: Service selection ─────────────────── */
    // Click anywhere on the row OR the Book button
    $(document).on('click', '.rb-svc-row .rb-btn-select, .rb-svc-row', function(e) {
        e.preventDefault(); e.stopPropagation();
        var $row = $(this).closest('.rb-svc-row').length ? $(this).closest('.rb-svc-row') : $(this);
        if ( ! $row.data('id') ) return; // safety guard
        $('.rb-svc-row').removeClass('rb-svc-selected');
        $row.addClass('rb-svc-selected');
        state.service = {
            id:       $row.data('id'),
            name:     $row.data('name'),
            price:    $row.data('price'),
            currency: $row.data('currency'),
            duration: $row.data('duration'),
            buffer:   $row.data('buffer'),
            is_free:  $row.data('free'),
            requires_patch: $row.data('patch'),
        };
        showStep('1-5');
        $('#rb-selected-banner').html(
            '🛎️ <strong>' + state.service.name + '</strong> — ' + state.service.duration + ' min' +
            ( state.service.buffer > 0 ? ' + ' + state.service.buffer + ' min buffer' : '' ) +
            ( state.service.is_free == '1'
                ? ' | <strong style="color:#16a34a">FREE</strong>'
                : ' | $' + parseFloat(state.service.price).toFixed(0) + ' ' + state.service.currency )
        );
        var today = new Date();
        var min = today.getFullYear() + '-' + String(today.getMonth()+1).padStart(2,'0') + '-' + String(today.getDate()).padStart(2,'0');
        $('#rb-date-picker').attr('min', min).val('');
        $('#rb-slots-wrap, #rb-no-slots').addClass('rb-hidden');
    });

    /* ── Step 1.5: Staff Selection ─────────────────── */
    $(document).on('click', '.rb-staff-card', function() {
        $('.rb-staff-card').removeClass('rb-staff-selected');
        $(this).addClass('rb-staff-selected');
        state.staff = {
            id:   $(this).data('id'),
            name: $(this).find('.rb-staff-name').text()
        };
    });

    $('#rb-proceed-to-2').on('click', function() {
        showStep(2);
    });

    $(document).on('click', '#rb-step-1-5 #rb-back-to-1', function() {
        showStep(1);
    });

    /* ── Step 2: Date & Slots ───────────────────────── */
    $('#rb-date-picker').on('change', function() {
        state.date = $(this).val(); state.slot = null;
        $('#rb-slots-wrap, #rb-no-slots').addClass('rb-hidden');
        $('#rb-slots-placeholder').addClass('rb-hidden');
        if (!state.date) return;
        $('#rb-slots-loading').removeClass('rb-hidden');
        $.post(RB.ajax_url, { action:'rb_get_slots', nonce:RB.nonce, service_id:state.service.id, date:state.date, staff_id:state.staff.id }, function(res) {
            $('#rb-slots-loading').addClass('rb-hidden');
            if (res.success && res.data.length) {
                var html = '';
                $.each(res.data, function(_,s) { html += '<button type="button" class="rb-slot" data-start="'+s.start+'" data-end="'+s.end+'" data-block="'+s.block_end+'">'+s.start+'</button>'; });
                $('#rb-slots').html(html);
                $('#rb-slots-wrap').removeClass('rb-hidden');
            } else {
                $('#rb-no-slots').removeClass('rb-hidden');
            }
        });
    });

    $(document).on('click', '.rb-slot', function() {
        $('.rb-slot').removeClass('rb-slot-selected'); $(this).addClass('rb-slot-selected');
        state.slot = { start: $(this).data('start'), end: $(this).data('end'), block_end: $(this).data('block') };
        setTimeout(function() { showStep(3); $('#rb-booking-summary').html(summaryHTML()); }, 280);
    });

    $('#rb-back-to-1').on('click', function() { showStep(1); });

    /* ── Step 3: Customer details ───────────────────── */
    $('#rb-back-to-2').on('click', function() { showStep(2); });

    $('#rb-proceed-payment').on('click', function() {
        var firstName = $('#rb-first-name').val().trim();
        var lastName  = $('#rb-last-name').val().trim();
        var email     = $('#rb-email').val().trim();
        var phone     = $('#rb-phone').val().trim();
        if (!firstName || !email || !phone) { alert('Please fill in all required fields.'); return; }
        if (!$('#rb-policy-agree').is(':checked')) { alert('Please agree to the booking policy to continue.'); return; }
        createBooking();
    });

    function createBooking() {
        showLoading(true);
        $.post(RB.ajax_url, {
            action:               'rb_create_booking',
            nonce:                RB.nonce,
            service_id:           state.service.id,
            staff_id:             state.staff.id,
            booking_date:         state.date,
            start_time:           state.slot.start,
            customer_first_name:  $('#rb-first-name').val(),
            customer_last_name:   $('#rb-last-name').val(),
            customer_email:       $('#rb-email').val(),
            customer_phone:       $('#rb-phone').val(),
            notes:                $('#rb-notes').val(),
        }, function(res) {
            showLoading(false);
            if (res.success) {
                state.bookingId    = res.data.booking_id;
                state.clientSecret = res.data.client_secret;
                state.deposit      = res.data.deposit;
                state.servicePrice = res.data.service_price;
                state.isFree       = res.data.is_free;

                showStep(4);
                $('#rb-payment-summary').html( summaryHTML( state.deposit, state.servicePrice, state.isFree ) );

                if ( state.isFree ) {
                    $('#rb-stripe-wrap').addClass('rb-hidden');
                    $('#rb-free-booking-note').removeClass('rb-hidden');
                    $('#rb-booking-fee-note').addClass('rb-hidden');
                    $('#rb-pay-label').text('Confirm Free Booking');
                } else {
                    var dep = parseFloat(state.deposit);
                    var bal = (parseFloat(state.servicePrice) - dep).toFixed(2);
                    $('#rb-fee-amount').text('$' + dep.toFixed(2) + ' ' + res.data.currency + ' booking fee charged now.');
                    $('#rb-fee-desc').text('Remaining $' + bal + ' ' + res.data.currency + ' is due at time of service.');
                    $('#rb-booking-fee-note').removeClass('rb-hidden');
                    $('#rb-free-booking-note').addClass('rb-hidden');
                    $('#rb-stripe-wrap').removeClass('rb-hidden');
                    $('#rb-pay-label').text('Pay $' + dep.toFixed(2) + ' Booking Fee');
                    initStripe(res.data.publishable_key);
                }
            } else {
                alert('Error: ' + res.data);
            }
        });
    }

    /* ── Step 4: Payment ────────────────────────────── */
    $('#rb-back-to-3').on('click', function() { showStep(3); });

    function initStripe(pk) {
        if (!pk) {
            $('#rb-card-errors').text('Payment system configuration error: Stripe key is missing. Please contact support.').removeClass('rb-hidden');
            $('#rb-pay-btn').prop('disabled', true);
            return;
        }
        if (state.stripe && state.cardElement) { state.cardElement.mount('#rb-card-element'); return; }
        try {
            state.stripe = Stripe(pk);
        } catch(e) {
            $('#rb-card-errors').text('Payment system error: ' + e.message).removeClass('rb-hidden');
            $('#rb-pay-btn').prop('disabled', true);
            return;
        }
        var elements = state.stripe.elements();
        state.cardElement = elements.create('card', {
            style: { base: { fontSize:'15px', color:'#1e293b', fontFamily:'-apple-system,sans-serif', '::placeholder':{color:'#94a3b8'} }, invalid:{color:'#dc2626'} }
        });
        state.cardElement.mount('#rb-card-element');
        state.cardElement.on('change', function(e) {
            e.error ? $('#rb-card-errors').text(e.error.message).removeClass('rb-hidden') : $('#rb-card-errors').addClass('rb-hidden');
        });
    }

    $('#rb-pay-btn').on('click', function() {
        $(this).prop('disabled', true);
        $('#rb-pay-label').addClass('rb-hidden'); $('#rb-pay-spinner').removeClass('rb-hidden');

        if (state.service.is_free == '1') {
            // Free service — confirm without payment
            $.post(RB.ajax_url, { action:'rb_confirm_payment', nonce:RB.nonce, booking_id:state.bookingId, payment_intent_id:'free', is_free:1 }, function(res) {
                res.success ? showConfirmation() : showPayError(res.data);
            });
            return;
        }

        state.stripe.confirmCardPayment(state.clientSecret, {
            payment_method: { card: state.cardElement }
        }).then(function(result) {
            if (result.error) {
                showPayError(result.error.message);
            } else if (result.paymentIntent.status === 'succeeded') {
                $.post(RB.ajax_url, { action:'rb_confirm_payment', nonce:RB.nonce, booking_id:state.bookingId, payment_intent_id:result.paymentIntent.id }, function(res) {
                    res.success ? showConfirmation() : showPayError(res.data);
                });
            }
        });
    });

    function showPayError(msg) {
        $('#rb-card-errors').text(msg).removeClass('rb-hidden');
        $('#rb-pay-btn').prop('disabled',false);
        $('#rb-pay-label').removeClass('rb-hidden'); $('#rb-pay-spinner').addClass('rb-hidden');
    }

    /* ── Step 5: Confirmation ───────────────────────── */
    function showConfirmation() {
        showStep(5);
        var dep   = parseFloat(state.deposit || 0);
        var price = parseFloat(state.servicePrice || state.service.price || 0);
        $('#rb-confirm-email').text($('#rb-email').val());
        $('#rb-confirm-details').html(
            '<div class="rb-confirmed-row"><span>🛎️ Service</span><strong>' + state.service.name + '</strong></div>' +
            '<div class="rb-confirmed-row"><span>📅 Date</span><strong>' + state.date + '</strong></div>' +
            '<div class="rb-confirmed-row"><span>⏰ Time</span><strong>' + state.slot.start + ' – ' + state.slot.end + '</strong></div>' +
            ( state.isFree
                ? '<div class="rb-confirmed-row"><span>💰 Price</span><strong style="color:#16a34a">Free</strong></div>'
                : '<div class="rb-confirmed-row"><span>💳 Booking Fee Paid</span><strong>' + state.service.currency + ' $' + dep.toFixed(2) + '</strong></div>' +
                  '<div class="rb-confirmed-row"><span>💵 Balance at Service</span><strong>$' + (price - dep).toFixed(2) + ' ' + state.service.currency + '</strong></div>'
            ) +
            '<div class="rb-confirmed-row"><span>🆔 Booking ID</span><strong>#' + state.bookingId + '</strong></div>'
        );
    }

    /* ── DOM ready ─────────────────────────────────── */
    $(function() {
        var preselect = parseInt($('#rb-booking-app').data('preselect')) || 0;
        if (preselect) {
            var $row = $('.rb-svc-row[data-id="' + preselect + '"]');
            if ($row.length) $row.trigger('click');
        }
    });

})(jQuery);
