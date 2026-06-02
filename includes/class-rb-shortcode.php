<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * All public shortcodes for Booking Services plugin.
 *
 * Shortcode reference
 * ─────────────────────────────────────────────────────────────
 * [book_services]                              Full booking form — all services
 * [book_services service_name="Haircut"]       Form filtered to one service by name
 *
 * [book_service service_name="Haircut"]        Booking form for a single named service
 *
 * [book_services_list]                         Services catalogue cards
 *
 * [book_my_bookings]                           Customer looks up their bookings by e-mail
 *
 * [book_summary id="42"]                       Single booking detail card
 *
 * [book_upcoming limit="5"]                    Next N confirmed upcoming bookings
 * [book_upcoming service_name="Haircut" limit="3"]
 *
 * [book_count]                                 Total confirmed booking count (inline number)
 * [book_count service_name="Haircut"]          Count for one service
 *
 * [book_cancel]                                Self-service cancellation form (token link)
 * ─────────────────────────────────────────────────────────────
 */
class RB_Shortcode {

    private $js_shortcodes = [
        'book_services',
        'book_service',
        'book_my_bookings',
        'book_cancel',
    ];

    public function __construct() {
        add_shortcode( 'book_services',     [ $this, 'render_booking_form' ] );
        add_shortcode( 'book_service',      [ $this, 'render_single_service_form' ] );
        add_shortcode( 'book_services_list',[ $this, 'render_services_list' ] );
        add_shortcode( 'book_my_bookings',  [ $this, 'render_my_bookings' ] );
        add_shortcode( 'book_summary',      [ $this, 'render_booking_summary' ] );
        add_shortcode( 'book_upcoming',     [ $this, 'render_upcoming_bookings' ] );
        add_shortcode( 'book_count',        [ $this, 'render_booking_count' ] );
        add_shortcode( 'book_cancel',       [ $this, 'render_cancel_booking' ] );

        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );

        add_action( 'wp_ajax_rb_lookup_bookings',        [ $this, 'ajax_lookup_bookings' ] );
        add_action( 'wp_ajax_nopriv_rb_lookup_bookings', [ $this, 'ajax_lookup_bookings' ] );
        add_action( 'wp_ajax_rb_cancel_by_token',        [ $this, 'ajax_cancel_by_token' ] );
        add_action( 'wp_ajax_nopriv_rb_cancel_by_token', [ $this, 'ajax_cancel_by_token' ] );
    }

    /* ---------------------------------------------------------------
     * Asset enqueue
     * ------------------------------------------------------------- */
    public function enqueue_assets() {
        global $post;
        if ( ! is_a( $post, 'WP_Post' ) ) return;

        $needs_js = false;
        foreach ( $this->js_shortcodes as $sc ) {
            if ( has_shortcode( $post->post_content, $sc ) ) { $needs_js = true; break; }
        }

        wp_enqueue_style( 'rb-public', RB_PLUGIN_URL . 'public/css/rb-public.css', [], RB_VERSION );

        if ( $needs_js ) {
            wp_enqueue_script( 'stripe-js', 'https://js.stripe.com/v3/', [], null, true );
            wp_enqueue_script( 'rb-public', RB_PLUGIN_URL . 'public/js/rb-public.js', [ 'jquery', 'stripe-js' ], RB_VERSION, true );
            wp_localize_script( 'rb-public', 'RB', [
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'rb_nonce' ),
            ] );
        }
    }

    /* ---------------------------------------------------------------
     * Helper — find a service by name (case-insensitive)
     * ------------------------------------------------------------- */
    private function get_service_by_name( $name ) {
        global $wpdb;
        $table = RB_DB::services_table();
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE LOWER(name) = LOWER(%s) AND is_active = 1 LIMIT 1",
            $name
        ) );
    }

    /* ---------------------------------------------------------------
     * [book_services]
     * [book_services service_name="Haircut"]
     * Full booking form — shows all services, or pre-filters to one.
     * ------------------------------------------------------------- */
    public function render_booking_form( $atts ) {
        $atts     = shortcode_atts( [ 'service_name' => '' ], $atts );
        $services = RB_Service::get_all();

        // If service_name given, pre-filter the list
        $preselect_id = 0;
        if ( ! empty( $atts['service_name'] ) ) {
            $svc = $this->get_service_by_name( $atts['service_name'] );
            if ( $svc ) {
                $preselect_id = $svc->id;
                $services     = [ $svc ];   // show only that service
            }
        }

        ob_start();
        include RB_PLUGIN_DIR . 'templates/booking-form.php';
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------
     * [book_service service_name="Haircut"]
     * Booking form locked to a single named service.
     * ------------------------------------------------------------- */
    public function render_single_service_form( $atts ) {
        $atts = shortcode_atts( [ 'service_name' => '' ], $atts );

        if ( empty( $atts['service_name'] ) ) {
            return '<p class="rb-alert rb-alert-info">Please specify a service name: <code>[book_service service_name="Your Service"]</code></p>';
        }

        $svc = $this->get_service_by_name( $atts['service_name'] );

        if ( ! $svc ) {
            return '<p class="rb-alert rb-alert-info">Service "<strong>' . esc_html( $atts['service_name'] ) . '</strong>" not found or is inactive.</p>';
        }

        $services     = [ $svc ];
        $preselect_id = $svc->id;

        ob_start();
        include RB_PLUGIN_DIR . 'templates/booking-form.php';
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------
     * [book_services_list]
     * Services catalogue cards.
     * ------------------------------------------------------------- */
    public function render_services_list( $atts ) {
        $services = RB_Service::get_all();
        ob_start();
        include RB_PLUGIN_DIR . 'templates/services-list.php';
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------
     * [book_my_bookings]
     * Customer looks up bookings by e-mail.
     * ------------------------------------------------------------- */
    public function render_my_bookings( $atts ) {
        ob_start();
        include RB_PLUGIN_DIR . 'templates/my-bookings.php';
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------
     * [book_summary id="42"]
     * Single booking detail card.
     * ------------------------------------------------------------- */
    public function render_booking_summary( $atts ) {
        $atts    = shortcode_atts( [ 'id' => 0 ], $atts );
        $booking = RB_Booking::get( absint( $atts['id'] ) );
        ob_start();
        include RB_PLUGIN_DIR . 'templates/booking-summary.php';
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------
     * [book_upcoming limit="5" service_name="" status="confirmed"]
     * Next N upcoming confirmed bookings.
     * ------------------------------------------------------------- */
    public function render_upcoming_bookings( $atts ) {
        $atts = shortcode_atts( [
            'limit'        => 5,
            'service_name' => '',
            'status'       => 'confirmed',
            'show_email'   => 'no',
        ], $atts );

        global $wpdb;
        $bt      = RB_DB::bookings_table();
        $st      = RB_DB::services_table();
        $status  = sanitize_text_field( $atts['status'] );
        $limit   = absint( $atts['limit'] );
        $svc_sql = '';

        if ( ! empty( $atts['service_name'] ) ) {
            $svc = $this->get_service_by_name( $atts['service_name'] );
            if ( $svc ) {
                $svc_sql = $wpdb->prepare( 'AND b.service_id = %d', $svc->id );
            }
        }

        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, s.name AS service_name, s.buffer_time
             FROM {$bt} b
             LEFT JOIN {$st} s ON b.service_id = s.id
             WHERE b.status = %s
               AND b.booking_date >= CURDATE()
               {$svc_sql}
             ORDER BY b.booking_date ASC, b.start_time ASC
             LIMIT %d",
            $status, $limit
        ) );

        $show_email = $atts['show_email'] === 'yes';
        ob_start();
        include RB_PLUGIN_DIR . 'templates/upcoming-bookings.php';
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------
     * [book_count]
     * [book_count service_name="Haircut"]
     * Inline confirmed booking count.
     * ------------------------------------------------------------- */
    public function render_booking_count( $atts ) {
        $atts = shortcode_atts( [
            'service_name' => '',
            'status'       => 'confirmed',
        ], $atts );

        global $wpdb;
        $bt      = RB_DB::bookings_table();
        $status  = sanitize_text_field( $atts['status'] );
        $svc_sql = '';

        if ( ! empty( $atts['service_name'] ) ) {
            $svc = $this->get_service_by_name( $atts['service_name'] );
            if ( $svc ) {
                $svc_sql = $wpdb->prepare( 'AND service_id = %d', $svc->id );
            }
        }

        $count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$bt} WHERE status = %s {$svc_sql}", $status
        ) );

        return '<span class="rb-booking-count">' . esc_html( $count ) . '</span>';
    }

    /* ---------------------------------------------------------------
     * [book_cancel]
     * Self-service cancellation via token link.
     * ------------------------------------------------------------- */
    public function render_cancel_booking( $atts ) {
        $token      = sanitize_text_field( $_GET['rb_cancel'] ?? '' );
        $booking_id = absint( $_GET['rb_bid'] ?? 0 );
        $booking    = $booking_id ? RB_Booking::get( $booking_id ) : null;
        $valid      = false;
        $message    = '';

        if ( $booking && $token ) {
            $expected = self::cancel_token( $booking_id, $booking->customer_email );
            if ( hash_equals( $expected, $token ) ) {
                $valid = true;
                if ( $booking->status === 'cancelled' ) {
                    $message = 'already_cancelled';
                }
            } else {
                $message = 'invalid_token';
            }
        }

        ob_start();
        include RB_PLUGIN_DIR . 'templates/cancel-booking.php';
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------
     * AJAX — Lookup bookings by email
     * ------------------------------------------------------------- */
    public function ajax_lookup_bookings() {
        check_ajax_referer( 'rb_nonce', 'nonce' );
        $email = sanitize_email( $_POST['email'] ?? '' );
        if ( ! is_email( $email ) ) {
            wp_send_json_error( 'Please enter a valid email address.' );
        }

        global $wpdb;
        $bt = RB_DB::bookings_table();
        $st = RB_DB::services_table();

        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.id, b.booking_date, b.start_time, b.end_time, b.buffer_end_time,
                    b.status, b.payment_status, b.amount_paid, b.notes,
                    s.name AS service_name, s.duration, s.buffer_time, s.currency
             FROM {$bt} b
             LEFT JOIN {$st} s ON b.service_id = s.id
             WHERE b.customer_email = %s
             ORDER BY b.booking_date DESC, b.start_time DESC
             LIMIT 20",
            $email
        ) );

        foreach ( $bookings as &$b ) {
            $b->cancel_token = self::cancel_token( $b->id, $email );
            $b->cancel_url   = add_query_arg( [ 'rb_cancel' => $b->cancel_token, 'rb_bid' => $b->id ], get_permalink() );
        }

        wp_send_json_success( $bookings );
    }

    /* ---------------------------------------------------------------
     * AJAX — Cancel booking by token
     * ------------------------------------------------------------- */
    public function ajax_cancel_by_token() {
        check_ajax_referer( 'rb_nonce', 'nonce' );
        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $token      = sanitize_text_field( $_POST['token'] ?? '' );

        $booking = RB_Booking::get( $booking_id );
        if ( ! $booking ) wp_send_json_error( 'Booking not found.' );

        $expected = self::cancel_token( $booking_id, $booking->customer_email );
        if ( ! hash_equals( $expected, $token ) ) {
            wp_send_json_error( 'Invalid cancellation token.' );
        }
        if ( $booking->status === 'cancelled' ) {
            wp_send_json_error( 'This booking is already cancelled.' );
        }

        RB_Booking::cancel( $booking_id );
        wp_send_json_success( 'Your booking has been cancelled.' );
    }

    /* ---------------------------------------------------------------
     * Helper — generate a cancellation token
     * ------------------------------------------------------------- */
    public static function cancel_token( $booking_id, $email ) {
        return md5( $booking_id . strtolower( $email ) . wp_salt( 'auth' ) );
    }
}
