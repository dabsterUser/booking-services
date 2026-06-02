<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RB_DB {
    public static function services_table()           { global $wpdb; return $wpdb->prefix . 'rb_services'; }
    public static function bookings_table()           { global $wpdb; return $wpdb->prefix . 'rb_bookings'; }
    public static function customers_table()          { global $wpdb; return $wpdb->prefix . 'rb_customers'; }
    public static function resources_table()          { global $wpdb; return $wpdb->prefix . 'rb_resources'; }
    public static function service_resources_table()  { global $wpdb; return $wpdb->prefix . 'rb_service_resources'; }
    public static function blocked_times_table()      { global $wpdb; return $wpdb->prefix . 'rb_blocked_times'; }
    public static function reschedule_requests_table(){ global $wpdb; return $wpdb->prefix . 'rb_reschedule_requests'; }

    /**
     * Returns the flat booking deposit amount (default $20 CAD).
     * All payment charges use this — never the service price.
     */
    public static function deposit_amount() {
        return (float) get_option( 'rb_deposit_amount', '20.00' );
    }
}
