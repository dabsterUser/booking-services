<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RB_Ajax {

    public function __construct() {
        foreach ( ['rb_get_slots','rb_create_booking','rb_create_intent','rb_confirm_payment','rb_lookup_bookings','rb_cancel_by_token','rb_request_reschedule','rb_test_stripe'] as $action ) {
            add_action( 'wp_ajax_'.$action,        [ $this, str_replace('rb_','ajax_',$action) ] );
            add_action( 'wp_ajax_nopriv_'.$action, [ $this, str_replace('rb_','ajax_',$action) ] );
        }
        add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
    }

    public function register_rest_routes() {
        register_rest_route( 'raman-booking/v1', '/webhook', [
            'methods'             => 'POST',
            'callback'            => [ $this, 'stripe_webhook' ],
            'permission_callback' => '__return_true',
        ] );
    }

    public function ajax_get_slots() {
        check_ajax_referer( 'rb_nonce', 'nonce' );
        $slots = RB_Booking::get_available_slots( absint( $_POST['service_id'] ?? 0 ), sanitize_text_field( $_POST['date'] ?? '' ), absint( $_POST['staff_id'] ?? 0 ) );
        wp_send_json_success( $slots );
    }

    public function ajax_create_booking() {
        check_ajax_referer( 'rb_nonce', 'nonce' );

        $data = [
            'service_id'          => absint( $_POST['service_id'] ?? 0 ),
            'staff_id'            => absint( $_POST['staff_id'] ?? 0 ),
            'booking_date'        => sanitize_text_field( $_POST['booking_date'] ?? '' ),
            'start_time'          => sanitize_text_field( $_POST['start_time'] ?? '' ),
            'customer_first_name' => sanitize_text_field( $_POST['customer_first_name'] ?? '' ),
            'customer_last_name'  => sanitize_text_field( $_POST['customer_last_name'] ?? '' ),
            'customer_email'      => sanitize_email( $_POST['customer_email'] ?? '' ),
            'customer_phone'      => sanitize_text_field( $_POST['customer_phone'] ?? '' ),
            'notes'               => sanitize_textarea_field( $_POST['notes'] ?? '' ),
        ];

        if ( ! $data['service_id'] || ! $data['customer_email'] || ! $data['booking_date'] || ! $data['start_time'] ) {
            wp_send_json_error( 'Required fields are missing.' );
        }

        $booking_id = RB_Booking::insert( $data );
        if ( is_wp_error( $booking_id ) ) wp_send_json_error( $booking_id->get_error_message() );

        $service  = RB_Service::get( $data['service_id'] );
        $currency = strtolower( $service->currency ?? 'cad' );
        $deposit  = RB_DB::deposit_amount(); // Always flat $20, never the service price

        // Free service (Consultation + Patch Test) — no payment needed
        if ( $service->is_free ) {
            wp_send_json_success( [
                'booking_id'      => $booking_id,
                'client_secret'   => '',
                'publishable_key' => '',
                'is_free'         => true,
                'deposit'         => 0,
                'service_price'   => 0,
                'currency'        => strtoupper( $currency ),
            ] );
        }

        $intent = RB_Stripe::create_payment_intent(
            $deposit,
            $currency,
            [ 'booking_id' => $booking_id, 'service' => $service->name, 'type' => 'deposit' ]
        );

        if ( is_wp_error( $intent ) ) {
            RB_Booking::cancel( $booking_id );
            wp_send_json_error( $intent->get_error_message() );
        }

        wp_send_json_success( [
            'booking_id'      => $booking_id,
            'client_secret'   => $intent['client_secret'],
            'publishable_key' => RB_Stripe::get_publishable_key(),
            'is_free'         => false,
            'deposit'         => $deposit,
            'service_price'   => floatval( $service->price ),
            'currency'        => strtoupper( $currency ),
        ] );
    }

    public function ajax_create_intent() { $this->ajax_create_booking(); }

    public function ajax_confirm_payment() {
        check_ajax_referer( 'rb_nonce', 'nonce' );
        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $pi_id      = sanitize_text_field( $_POST['payment_intent_id'] ?? '' );
        $is_free    = ! empty( $_POST['is_free'] );

        if ( ! $booking_id ) wp_send_json_error( 'Missing booking ID.' );

        if ( $is_free || $pi_id === 'free' ) {
            global $wpdb;
            $wpdb->update( $wpdb->prefix . 'rb_bookings', [
                'status'         => 'confirmed',
                'payment_status' => 'paid',
                'updated_at'     => current_time('mysql'),
            ], [ 'id' => $booking_id ] );
            $booking = RB_Booking::get( $booking_id );
            if ( $booking ) RB_Mailer::send_confirmation( $booking );
            wp_send_json_success( [ 'message' => 'Booking confirmed!' ] );
        }

        $intent = RB_Stripe::retrieve_payment_intent( $pi_id );
        if ( isset( $intent['error'] ) ) wp_send_json_error( $intent['error']['message'] );

        if ( $intent['status'] === 'succeeded' ) {
            $amount = $intent['amount'] / 100;
            RB_Booking::mark_paid( $booking_id, $pi_id, $amount );
            wp_send_json_success( [ 'message' => 'Booking confirmed!' ] );
        } else {
            wp_send_json_error( 'Payment not completed. Status: ' . $intent['status'] );
        }
    }

    public function ajax_lookup_bookings() {
        check_ajax_referer( 'rb_nonce', 'nonce' );
        $email = sanitize_email( $_POST['email'] ?? '' );
        if ( ! is_email( $email ) ) wp_send_json_error( 'Please enter a valid email address.' );

        global $wpdb;
        $bt = $wpdb->prefix . 'rb_bookings';
        $st = $wpdb->prefix . 'rb_services';

        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.id, b.booking_date, b.start_time, b.end_time, b.buffer_end_time,
                    b.status, b.payment_status, b.deposit_paid, b.total_amount, b.notes,
                    s.name AS service_name, s.duration, s.buffer_time, s.currency, s.category
             FROM {$bt} b LEFT JOIN {$st} s ON b.service_id = s.id
             WHERE b.customer_email = %s ORDER BY b.booking_date DESC LIMIT 20", $email
        ) );

        foreach ( $bookings as &$b ) {
            $b->can_reschedule = RB_Booking::can_reschedule( $b->id );
            $b->cancel_token   = RB_Shortcode::cancel_token( $b->id, $email );
        }
        wp_send_json_success( $bookings );
    }

    public function ajax_cancel_by_token() {
        check_ajax_referer( 'rb_nonce', 'nonce' );
        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $token      = sanitize_text_field( $_POST['token'] ?? '' );
        $booking    = RB_Booking::get( $booking_id );
        if ( ! $booking ) wp_send_json_error( 'Booking not found.' );

        $hours = (int) get_option( 'rb_cancel_hours', 48 );
        $appt_ts = strtotime( $booking->booking_date . ' ' . $booking->start_time );
        if ( ( $appt_ts - time() ) < ( $hours * 3600 ) ) {
            wp_send_json_error( 'Cancellation is not permitted within ' . $hours . ' hours of the appointment.' );
        }

        if ( ! hash_equals( RB_Shortcode::cancel_token( $booking_id, $booking->customer_email ), $token ) ) {
            wp_send_json_error( 'Invalid cancellation token.' );
        }
        if ( $booking->status === 'cancelled' ) wp_send_json_error( 'Already cancelled.' );

        RB_Booking::cancel( $booking_id );
        wp_send_json_success( 'Your booking has been cancelled.' );
    }

    public function ajax_request_reschedule() {
        check_ajax_referer( 'rb_nonce', 'nonce' );
        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $new_date   = sanitize_text_field( $_POST['new_date'] ?? '' );
        $new_time   = sanitize_text_field( $_POST['new_time'] ?? '' );
        $reason     = sanitize_textarea_field( $_POST['reason'] ?? '' );
        $result     = RB_Booking::request_reschedule( $booking_id, $new_date, $new_time, $reason );
        is_wp_error( $result ) ? wp_send_json_error( $result->get_error_message() ) : wp_send_json_success( 'Reschedule request submitted.' );
    }

    public function stripe_webhook( WP_REST_Request $request ) {
        $payload    = $request->get_body();
        $sig_header = $request->get_header( 'stripe-signature' );
        $result     = RB_Stripe::handle_webhook( $payload, $sig_header );
        if ( is_wp_error( $result ) ) return new WP_REST_Response( [ 'error' => $result->get_error_message() ], 400 );
        return new WP_REST_Response( [ 'received' => true ], 200 );
    }

    /**
     * AJAX — Test Stripe connection with current keys.
     */
    public function ajax_test_stripe() {
        check_ajax_referer( 'rb_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorized' );

        $mode = sanitize_text_field( $_POST['mode'] ?? get_option( 'rb_stripe_mode', 'test' ) );
        $sk   = sanitize_text_field( $_POST['sk'] ?? '' );

        if ( empty( $sk ) ) {
            $sk = ( $mode === 'live' ) ? get_option( 'rb_stripe_live_sk' ) : get_option( 'rb_stripe_test_sk' );
        }

        if ( empty( $sk ) ) {
            wp_send_json_error( 'Secret key is missing for ' . $mode . ' mode.' );
        }

        $response = wp_remote_get( 'https://api.stripe.com/v1/account', [
            'headers' => [ 'Authorization' => 'Bearer ' . $sk ],
        ] );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error( $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( isset( $body['error'] ) ) {
            wp_send_json_error( $body['error']['message'] );
        }

        wp_send_json_success( 'Successfully connected to Stripe account: ' . ( $body['settings']['dashboard']['display_name'] ?? $body['id'] ) );
    }
}
