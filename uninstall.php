<?php
/**
 * Booking Services — Uninstall
 *
 * This file runs automatically when the plugin is deleted via
 * WordPress Admin → Plugins → Delete.
 *
 * It removes ALL plugin data:
 *   - 7 custom database tables
 *   - All wp_options entries added by the plugin
 *   - Scheduled cron events
 */

// WordPress security check — must be called by WP uninstall process
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// ── 1. Drop all plugin tables ──────────────────────────────────────────────
$tables = [
    $wpdb->prefix . 'rb_services',
    $wpdb->prefix . 'rb_bookings',
    $wpdb->prefix . 'rb_customers',
    $wpdb->prefix . 'rb_resources',
    $wpdb->prefix . 'rb_service_resources',
    $wpdb->prefix . 'rb_blocked_times',
    $wpdb->prefix . 'rb_reschedule_requests',
];

foreach ( $tables as $table ) {
    $wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
}

// ── 2. Delete all plugin options ───────────────────────────────────────────
$options = [
    'rb_db_version',
    'rb_table_status',
    'rb_stripe_mode',
    'rb_stripe_test_pk',
    'rb_stripe_test_sk',
    'rb_stripe_live_pk',
    'rb_stripe_live_sk',
    'rb_stripe_webhook_secret',
    'rb_currency',
    'rb_time_slot_interval',
    'rb_business_start',
    'rb_business_end',
    'rb_weekend_start',
    'rb_weekend_end',
    'rb_booking_days',
    'rb_email_admin',
    'rb_sms_enabled',
    'rb_deposit_amount',
    'rb_deposit_default',
    'rb_reschedule_hours',
    'rb_cancel_hours',
    'rb_late_arrival_minutes',
    'rb_business_name',
    'rb_terms_conditions',
    'rb_aftercare_laser',
    'rb_aftercare_facial',
];

foreach ( $options as $option ) {
    delete_option( $option );
    // Also delete site-wide options in multisite
    delete_site_option( $option );
}

// ── 3. Clear scheduled cron events ────────────────────────────────────────
wp_clear_scheduled_hook( 'rb_daily_reminders' );
