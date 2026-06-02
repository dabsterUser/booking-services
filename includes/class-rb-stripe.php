<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RB_Stripe {

    private static function get_secret_key() {
        $mode = get_option( 'rb_stripe_mode', 'test' );
        if ( $mode === 'live' ) {
            return get_option( 'rb_stripe_live_sk', '' );
        }
        return get_option( 'rb_stripe_test_sk', '' );
    }

    public static function get_publishable_key() {
        $mode = get_option( 'rb_stripe_mode', 'test' );
        if ( $mode === 'live' ) {
            return get_option( 'rb_stripe_live_pk', '' );
        }
        return get_option( 'rb_stripe_test_pk', '' );
    }

    /**
     * Create a Stripe PaymentIntent and return client_secret.
     *
     * @param float  $amount    Amount in major currency unit (e.g. 25.00)
     * @param string $currency  e.g. 'usd'
     * @param array  $metadata  Optional metadata to attach.
     * @return array|WP_Error
     */
    public static function create_payment_intent( $amount, $currency = 'usd', $metadata = [] ) {
        $mode = get_option( 'rb_stripe_mode', 'test' );
        $secret_key = self::get_secret_key();
        if ( empty( $secret_key ) ) {
            return new WP_Error( 'no_key', 'Stripe secret key is not configured for ' . $mode . ' mode.' );
        }

        // Convert to cents
        $amount_cents = (int) round( $amount * 100 );

        $body = [
            'amount'   => $amount_cents,
            'currency' => strtolower( $currency ),
        ];
        if ( ! empty( $metadata ) ) {
            foreach ( $metadata as $k => $v ) {
                $body[ "metadata[{$k}]" ] = $v;
            }
        }

        $response = wp_remote_post(
            'https://api.stripe.com/v1/payment_intents',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $secret_key,
                    'Content-Type'  => 'application/x-www-form-urlencoded',
                ],
                'body'    => $body,
                'timeout' => 30,
            ]
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $body_decoded = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( isset( $body_decoded['error'] ) ) {
            return new WP_Error( 'stripe_error', $body_decoded['error']['message'] );
        }

        return $body_decoded;
    }

    /**
     * Retrieve a PaymentIntent from Stripe.
     */
    public static function retrieve_payment_intent( $payment_intent_id ) {
        $secret_key = self::get_secret_key();
        $response   = wp_remote_get(
            'https://api.stripe.com/v1/payment_intents/' . sanitize_text_field( $payment_intent_id ),
            [
                'headers' => [ 'Authorization' => 'Bearer ' . $secret_key ],
                'timeout' => 30,
            ]
        );
        if ( is_wp_error( $response ) ) return $response;
        return json_decode( wp_remote_retrieve_body( $response ), true );
    }

    /**
     * Handle Stripe webhook (call from a dedicated REST route).
     */
    public static function handle_webhook( $payload, $sig_header ) {
        $secret = get_option( 'rb_stripe_webhook_secret', '' );
        if ( empty( $secret ) ) {
            return new WP_Error( 'no_webhook_secret', 'Webhook secret not configured.' );
        }

        // Verify signature
        if ( ! self::verify_webhook_signature( $payload, $sig_header, $secret ) ) {
            return new WP_Error( 'invalid_signature', 'Webhook signature verification failed.' );
        }

        $event = json_decode( $payload, true );
        if ( $event['type'] === 'payment_intent.succeeded' ) {
            $pi         = $event['data']['object'];
            $booking_id = $pi['metadata']['booking_id'] ?? 0;
            if ( $booking_id ) {
                RB_Booking::mark_paid( $booking_id, $pi['id'] );
                // Send confirmation email
                $booking = RB_Booking::get( $booking_id );
                if ( $booking ) {
                    self::send_confirmation_email( $booking );
                }
            }
        }

        return true;
    }

    private static function verify_webhook_signature( $payload, $sig_header, $secret ) {
        $parts     = explode( ',', $sig_header );
        $timestamp = null;
        $sigs      = [];
        foreach ( $parts as $part ) {
            [ $k, $v ] = explode( '=', trim( $part ), 2 );
            if ( $k === 't' ) $timestamp = $v;
            if ( $k === 'v1' ) $sigs[] = $v;
        }
        if ( ! $timestamp || empty( $sigs ) ) return false;
        $signed  = $timestamp . '.' . $payload;
        $expected = hash_hmac( 'sha256', $signed, $secret );
        foreach ( $sigs as $sig ) {
            if ( hash_equals( $expected, $sig ) ) return true;
        }
        return false;
    }

    private static function send_confirmation_email( $booking ) {
        $to      = $booking->customer_email;
        $subject = sprintf( '[Booking Confirmed] %s on %s', $booking->service_name, $booking->booking_date );
        $body    = sprintf(
            "Hi %s,\n\nYour booking has been confirmed!\n\nService: %s\nDate: %s\nTime: %s – %s\n\nThank you!",
            $booking->customer_name,
            $booking->service_name,
            $booking->booking_date,
            $booking->start_time,
            $booking->end_time
        );
        wp_mail( $to, $subject, $body );

        // Notify admin
        $admin_email = get_option( 'rb_email_admin', get_option( 'admin_email' ) );
        wp_mail( $admin_email, 'New Booking: ' . $booking->service_name, $body );
    }
}
