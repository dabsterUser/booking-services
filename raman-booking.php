<?php
/**
 * Plugin Name: Booking Services
 * Plugin URI:  https://github.com/raman/booking-services
 * Description: Complete booking system for laser hair removal & facial treatments. Includes resource constraints, customer profiles, medical history, consent forms, deposit payments via Stripe, and automated communications.
 * Version:     2.0.0
 * Author:      Raman
 * Author URI:  https://raman.dev
 * License:     GPL-2.0+
 * Text Domain: booking-services
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'RB_VERSION',     '2.0.0' );
define( 'RB_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'RB_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'RB_PLUGIN_FILE', __FILE__ );

require_once RB_PLUGIN_DIR . 'includes/class-rb-activator.php';
require_once RB_PLUGIN_DIR . 'includes/class-rb-db.php';
require_once RB_PLUGIN_DIR . 'includes/class-rb-service.php';
require_once RB_PLUGIN_DIR . 'includes/class-rb-customer.php';
require_once RB_PLUGIN_DIR . 'includes/class-rb-resource.php';
require_once RB_PLUGIN_DIR . 'includes/class-rb-booking.php';
require_once RB_PLUGIN_DIR . 'includes/class-rb-stripe.php';
require_once RB_PLUGIN_DIR . 'includes/class-rb-mailer.php';
require_once RB_PLUGIN_DIR . 'includes/class-rb-ajax.php';
require_once RB_PLUGIN_DIR . 'includes/class-rb-shortcode.php';
require_once RB_PLUGIN_DIR . 'admin/class-rb-admin.php';

register_activation_hook( __FILE__,  [ 'RB_Activator', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'RB_Activator', 'deactivate' ] );

add_action( 'plugins_loaded', function() {
    new RB_Admin();
    new RB_Ajax();
    new RB_Shortcode();
} );

// Daily cron: send 24-hour reminder emails
if ( ! wp_next_scheduled( 'rb_daily_reminders' ) ) {
    wp_schedule_event( strtotime( 'tomorrow 09:00:00' ), 'daily', 'rb_daily_reminders' );
}
add_action( 'rb_daily_reminders', [ 'RB_Mailer', 'send_upcoming_reminders' ] );
