<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RB_Admin {

    public function __construct() {
        add_action( 'admin_menu',            [ $this, 'add_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'admin_init',            [ $this, 'maybe_create_tables' ] );

        add_action( 'admin_post_rb_save_service',          [ $this, 'save_service' ] );
        add_action( 'admin_post_rb_delete_service',        [ $this, 'delete_service' ] );
        add_action( 'admin_post_rb_save_category',         [ $this, 'save_category' ] );
        add_action( 'admin_post_rb_delete_category',       [ $this, 'delete_category' ] );
        add_action( 'admin_post_rb_save_staff',            [ $this, 'save_staff' ] );
        add_action( 'admin_post_rb_delete_staff',          [ $this, 'delete_staff' ] );
        add_action( 'admin_post_rb_save_settings',         [ $this, 'save_settings' ] );
        add_action( 'admin_post_rb_update_booking',        [ $this, 'update_booking' ] );
        add_action( 'admin_post_rb_admin_booking',         [ $this, 'admin_create_booking' ] );
        add_action( 'admin_post_rb_block_time',            [ $this, 'block_time' ] );
        add_action( 'admin_post_rb_delete_block',          [ $this, 'delete_block' ] );
        add_action( 'admin_post_rb_repair_tables',         [ $this, 'repair_tables' ] );
        add_action( 'admin_post_rb_approve_reschedule',    [ $this, 'approve_reschedule' ] );
        add_action( 'admin_post_rb_save_customer',         [ $this, 'save_customer' ] );
        add_action( 'wp_ajax_rb_admin_get_slots',          [ $this, 'ajax_admin_get_slots' ] );
        add_action( 'wp_ajax_rb_get_customer',             [ $this, 'ajax_get_customer' ] );
        add_action( 'wp_ajax_rb_delete_all_data',          [ $this, 'ajax_delete_all_data' ] );
    }

    public function add_menu() {
        add_menu_page( 'Booking Services', 'Booking Services', 'manage_options', 'raman-booking', [ $this, 'page_dashboard' ], 'dashicons-calendar-alt', 30 );
        add_submenu_page( 'raman-booking', 'Dashboard',        'Dashboard',        'manage_options', 'raman-booking',        [ $this, 'page_dashboard' ] );
        add_submenu_page( 'raman-booking', 'Services',         'Services',         'manage_options', 'rb-services',          [ $this, 'page_services' ] );
        add_submenu_page( 'raman-booking', 'Add Service',      'Add Service',      'manage_options', 'rb-add-service',       [ $this, 'page_add_service' ] );
        add_submenu_page( 'raman-booking', 'Categories',       'Categories',       'manage_options', 'rb-categories',        [ $this, 'page_categories' ] );
        add_submenu_page( 'raman-booking', 'Staff',            'Staff',            'manage_options', 'rb-staff',             [ $this, 'page_staff' ] );
        add_submenu_page( 'raman-booking', 'Bookings',         'Bookings',         'manage_options', 'rb-bookings',          [ $this, 'page_bookings' ] );
        add_submenu_page( 'raman-booking', 'New Booking',      '+ New Booking',    'manage_options', 'rb-new-booking',       [ $this, 'page_new_booking' ] );
        add_submenu_page( 'raman-booking', 'Customers',        'Customers',        'manage_options', 'rb-customers',         [ $this, 'page_customers' ] );
        add_submenu_page( 'raman-booking', 'Block Time',       'Block Time',       'manage_options', 'rb-block-time',        [ $this, 'page_block_time' ] );
        add_submenu_page( 'raman-booking', 'Reschedule Requests', 'Reschedules',   'manage_options', 'rb-reschedules',       [ $this, 'page_reschedules' ] );
        add_submenu_page( 'raman-booking', 'Settings',         'Settings',         'manage_options', 'rb-settings',          [ $this, 'page_settings' ] );
        add_submenu_page( 'raman-booking', 'Danger Zone',       '⚠️ Danger Zone',   'manage_options', 'rb-danger-zone',       [ $this, 'page_danger_zone' ] );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'raman-booking' ) === false
             && strpos( $hook, 'rb-' ) === false ) return;
        wp_enqueue_style(  'rb-admin', RB_PLUGIN_URL . 'admin/css/rb-admin.css', [], RB_VERSION );
        wp_enqueue_script( 'rb-admin', RB_PLUGIN_URL . 'admin/js/rb-admin.js', [ 'jquery' ], RB_VERSION, true );
        wp_localize_script( 'rb-admin', 'RB_Admin', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'rb_admin_nonce' ),
        ] );
        // WP media uploader (only needed on add/edit service page)
        if ( strpos( $hook, 'rb-add-service' ) !== false || ( isset( $_GET['page'] ) && $_GET['page'] === 'rb-add-service' ) ) {
            wp_enqueue_media();
        }
    }

    public function maybe_create_tables() {
        global $wpdb;
        $t = $wpdb->prefix . 'rb_services';
        // Table missing entirely — create + seed
        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$t}'" ) !== $t ) {
            RB_Activator::create_tables();
            RB_Activator::seed_services();
            RB_Activator::seed_resources();
            $this->migrate_categories();
            return;
        }
        // Table exists but empty (e.g. after manual data delete without plugin delete)
        if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ) === 0 ) {
            RB_Activator::seed_services();
            RB_Activator::seed_resources();
        }

        // Always check if migration is needed (column exists but might be unpopulated)
        $this->migrate_categories();
    }

    private function migrate_categories() {
        if ( get_option( 'rb_categories_migrated' ) ) return;

        global $wpdb;
        $st = $wpdb->prefix . 'rb_services';
        $ct = $wpdb->prefix . 'rb_categories';

        // Check if ct exists
        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$ct}'" ) !== $ct ) return;

        // If categories table is empty, populate from services
        if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$ct}" ) === 0 ) {
            $cats = $wpdb->get_col( "SELECT DISTINCT category FROM {$st} WHERE category != ''" );
            foreach ( $cats as $cat ) {
                $wpdb->insert( $ct, [ 'name' => $cat ] );
            }
        }

        // Update category_id in services if it's 0
        $services = $wpdb->get_results( "SELECT id, category FROM {$st} WHERE category_id = 0" );
        foreach ( $services as $s ) {
            $cat_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$ct} WHERE name = %s", $s->category ) );
            if ( $cat_id ) {
                $wpdb->update( $st, [ 'category_id' => $cat_id ], [ 'id' => $s->id ] );
            }
        }

        update_option( 'rb_categories_migrated', 1 );
    }

    public function repair_tables() {
        check_admin_referer( 'rb_repair_tables' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        RB_Activator::create_tables();
        RB_Activator::seed_services( true );   // force re-seed
        RB_Activator::seed_resources( true );  // force re-seed
        wp_redirect( admin_url( 'admin.php?page=raman-booking&rb_notice=tables_repaired' ) );
        exit;
    }

    // ── Pages ─────────────────────────────────────────────────────

    public function page_dashboard() {
        global $wpdb;
        $bt = $wpdb->prefix . 'rb_bookings';
        $st = $wpdb->prefix . 'rb_services';
        $svc_ok = $wpdb->get_var( "SHOW TABLES LIKE '{$st}'" ) === $st;
        $bk_ok  = $wpdb->get_var( "SHOW TABLES LIKE '{$bt}'" ) === $bt;

        $stats = [ 'total' => 0, 'confirmed' => 0, 'pending' => 0, 'revenue' => 0, 'services' => 0, 'customers' => 0 ];
        $recent_bookings = [];
        if ( $svc_ok && $bk_ok ) {
            $stats['total']     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$bt}" );
            $stats['confirmed'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$bt} WHERE status = 'confirmed'" );
            $stats['pending']   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$bt} WHERE status = 'pending'" );
            $stats['revenue']   = (float) $wpdb->get_var( "SELECT SUM(deposit_paid) FROM {$bt} WHERE payment_status IN ('deposit_paid','paid')" );
            $stats['services']  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$st} WHERE is_active = 1" );
            $stats['customers'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}rb_customers" );
            $recent_bookings    = RB_Booking::get_all( [ 'limit' => 8 ] );
        }
        $notice = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-dashboard.php';
    }

    public function page_services() {
        $services = RB_Service::get_all( false );
        $notice   = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        $by_cat   = [];
        foreach ( $services as $s ) $by_cat[ $s->category ][] = $s;
        include RB_PLUGIN_DIR . 'admin/views/page-services.php';
    }

    public function page_add_service() {
        $service = null;
        $edit_id = absint( $_GET['edit'] ?? 0 );
        if ( $edit_id ) $service = RB_Service::get( $edit_id );
        $notice  = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-add-service.php';
    }

    public function page_bookings() {
        $status   = sanitize_text_field( $_GET['status'] ?? '' );
        $date     = sanitize_text_field( $_GET['date'] ?? '' );
        $args     = [];
        if ( $status ) $args['status'] = $status;
        if ( $date )   $args['date']   = $date;
        $bookings = RB_Booking::get_all( $args );
        $notice   = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-bookings.php';
    }

    public function page_new_booking() {
        $services_by_cat = RB_Service::get_by_category();
        $notice          = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-new-booking.php';
    }

    public function page_customers() {
        $search    = sanitize_text_field( $_GET['s'] ?? '' );
        $customers = $search ? RB_Customer::search( $search ) : RB_Customer::get_all( 50 );
        $view_id   = absint( $_GET['view'] ?? 0 );
        $customer  = $view_id ? RB_Customer::get( $view_id ) : null;
        $cust_bookings = $customer ? RB_Customer::get_bookings( $view_id ) : [];
        $notice    = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-customers.php';
    }

    public function page_block_time() {
        global $wpdb;
        $blt    = $wpdb->prefix . 'rb_blocked_times';
        $blocks = $wpdb->get_results( "SELECT * FROM {$blt} WHERE block_date >= CURDATE() ORDER BY block_date ASC, start_time ASC LIMIT 50" );
        $notice = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-block-time.php';
    }

    public function page_reschedules() {
        global $wpdb;
        $rrt  = $wpdb->prefix . 'rb_reschedule_requests';
        $bt   = $wpdb->prefix . 'rb_bookings';
        $st   = $wpdb->prefix . 'rb_services';
        $requests = $wpdb->get_results(
            "SELECT r.*, b.customer_name, b.customer_email, b.booking_date AS original_date,
                    b.start_time AS original_time, s.name AS service_name
             FROM {$rrt} r
             LEFT JOIN {$bt} b ON r.booking_id = b.id
             LEFT JOIN {$st} s ON b.service_id = s.id
             ORDER BY r.requested_at DESC LIMIT 50"
        );
        $notice = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-reschedules.php';
    }

    public function page_settings() {
        $notice = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-settings.php';
    }

    public function page_categories() {
        $notice = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-categories.php';
    }

    public function page_staff() {
        $notice = sanitize_text_field( $_GET['rb_notice'] ?? '' );
        include RB_PLUGIN_DIR . 'admin/views/page-staff.php';
    }

    public function page_danger_zone() {
        include RB_PLUGIN_DIR . 'admin/views/page-danger-zone.php';
    }

    // ── POST Handlers ─────────────────────────────────────────────

    public function save_service() {
        check_admin_referer( 'rb_service_nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

        // Handle thumbnail upload
        $thumbnail_url = sanitize_url( $_POST['thumbnail_url'] ?? '' );
        if ( ! empty( $_FILES['thumbnail_file']['tmp_name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            $attachment_id = media_handle_upload( 'thumbnail_file', 0 );
            if ( ! is_wp_error( $attachment_id ) ) {
                $thumbnail_url = wp_get_attachment_url( $attachment_id );
            }
        }

        global $wpdb;
        $category_id = absint( $_POST['category_id'] ?? 0 );
        $category_name = '';
        if ($category_id) {
            $category_name = $wpdb->get_var($wpdb->prepare("SELECT name FROM {$wpdb->prefix}rb_categories WHERE id = %d", $category_id));
        }

        $data = [
            'name'                  => $_POST['name'] ?? '',
            'category'              => $category_name,
            'category_id'           => $category_id,
            'description'           => $_POST['description'] ?? '',
            'steps'                 => $_POST['steps'] ?? '',
            'benefits'              => $_POST['benefits'] ?? '',
            'duration'              => $_POST['duration'] ?? 60,
            'buffer_time'           => $_POST['buffer_time'] ?? 10,
            'price'                 => $_POST['price'] ?? 0,
            'deposit'               => $_POST['deposit'] ?? 0,
            'currency'              => $_POST['currency'] ?? 'CAD',
            'thumbnail_url'         => $thumbnail_url,
            'requires_consultation' => ! empty( $_POST['requires_consultation'] ) ? 1 : 0,
            'sort_order'            => $_POST['sort_order'] ?? 0,
            'is_active'             => ! empty( $_POST['is_active'] ) ? 1 : 0,
        ];

        if ( empty( $data['name'] ) ) wp_die( 'Service name is required.' );

        $edit_id = absint( $_POST['edit_id'] ?? 0 );
        if ( $edit_id ) {
            $result = RB_Service::update( $edit_id, $data );
            $notice = $result !== false ? 'service_updated' : 'service_error';
        } else {
            $result = RB_Service::insert( $data );
            $notice = $result !== false ? 'service_created' : 'service_error';
        }
        wp_redirect( admin_url( 'admin.php?page=rb-services&rb_notice=' . $notice ) );
        exit;
    }

    public function delete_service() {
        check_admin_referer( 'rb_delete_service_' . absint( $_GET['id'] ?? 0 ) );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        RB_Service::delete( absint( $_GET['id'] ) );
        wp_redirect( admin_url( 'admin.php?page=rb-services&rb_notice=service_deleted' ) );
        exit;
    }

    public function update_booking() {
        check_admin_referer( 'rb_update_booking' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

        $id     = absint( $_POST['booking_id'] ?? 0 );
        $status = sanitize_text_field( $_POST['status'] ?? '' );
        $note   = sanitize_textarea_field( $_POST['staff_note'] ?? '' );

        if ( $id && $status ) {
            if ( $status === 'completed' ) {
                RB_Booking::mark_completed( $id );
            } elseif ( $status === 'refused' ) {
                $reason = sanitize_textarea_field( $_POST['refusal_reason'] ?? 'Treatment deemed unsafe.' );
                RB_Booking::refuse( $id, $reason );
                $booking = RB_Booking::get( $id );
                if ( $booking ) RB_Mailer::send_refusal( $booking, $reason );
            } else {
                RB_Booking::update_status( $id, $status );
            }
            if ( $note ) {
                global $wpdb;
                $wpdb->update( $wpdb->prefix . 'rb_bookings', [ 'staff_note' => $note ], [ 'id' => $id ] );
            }
        }
        wp_redirect( admin_url( 'admin.php?page=rb-bookings&rb_notice=booking_updated' ) );
        exit;
    }

    /** Owner creates a booking without payment */
    public function admin_create_booking() {
        check_admin_referer( 'rb_admin_booking' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

        $data = [
            'service_id'         => absint( $_POST['service_id'] ?? 0 ),
            'booking_date'       => sanitize_text_field( $_POST['booking_date'] ?? '' ),
            'start_time'         => sanitize_text_field( $_POST['start_time'] ?? '' ),
            'customer_first_name'=> sanitize_text_field( $_POST['customer_first_name'] ?? '' ),
            'customer_last_name' => sanitize_text_field( $_POST['customer_last_name'] ?? '' ),
            'customer_email'     => sanitize_email( $_POST['customer_email'] ?? '' ),
            'customer_phone'     => sanitize_text_field( $_POST['customer_phone'] ?? '' ),
            'staff_id'           => absint( $_POST['staff_id'] ?? 0 ),
            'notes'              => sanitize_textarea_field( $_POST['notes'] ?? '' ),
        ];

        $result = RB_Booking::insert( $data, true ); // true = admin booking
        if ( is_wp_error( $result ) ) {
            wp_redirect( admin_url( 'admin.php?page=rb-new-booking&rb_notice=booking_error&msg=' . urlencode( $result->get_error_message() ) ) );
        } else {
            wp_redirect( admin_url( 'admin.php?page=rb-bookings&rb_notice=booking_created' ) );
        }
        exit;
    }

    public function block_time() {
        check_admin_referer( 'rb_block_time' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'rb_blocked_times', [
            'block_date'  => sanitize_text_field( $_POST['block_date'] ?? '' ),
            'start_time'  => sanitize_text_field( $_POST['start_time'] ?? '' ),
            'end_time'    => sanitize_text_field( $_POST['end_time'] ?? '' ),
            'reason'      => sanitize_text_field( $_POST['reason'] ?? '' ),
            'blocked_by'  => wp_get_current_user()->user_login,
        ] );
        wp_redirect( admin_url( 'admin.php?page=rb-block-time&rb_notice=block_added' ) );
        exit;
    }

    public function delete_block() {
        check_admin_referer( 'rb_delete_block_' . absint( $_GET['id'] ?? 0 ) );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'rb_blocked_times', [ 'id' => absint( $_GET['id'] ) ] );
        wp_redirect( admin_url( 'admin.php?page=rb-block-time&rb_notice=block_deleted' ) );
        exit;
    }

    public function approve_reschedule() {
        check_admin_referer( 'rb_approve_reschedule' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        $id = absint( $_POST['request_id'] ?? 0 );
        RB_Booking::approve_reschedule( $id );
        wp_redirect( admin_url( 'admin.php?page=rb-reschedules&rb_notice=reschedule_approved' ) );
        exit;
    }

    public function save_settings() {
        check_admin_referer( 'rb_settings_nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

        $fields = [
            'rb_stripe_mode', 'rb_deposit_amount', 'rb_stripe_test_pk', 'rb_stripe_test_sk',
            'rb_stripe_live_pk', 'rb_stripe_live_sk', 'rb_stripe_webhook_secret',
            'rb_currency', 'rb_time_slot_interval',
            'rb_business_start', 'rb_business_end',
            'rb_weekend_start',  'rb_weekend_end',
            'rb_email_admin', 'rb_business_name', 'rb_reschedule_hours', 'rb_cancel_hours',
            'rb_late_arrival_minutes', 'rb_deposit_default',
        ];
        foreach ( $fields as $f ) {
            if ( isset( $_POST[ $f ] ) ) update_option( $f, sanitize_text_field( $_POST[ $f ] ) );
        }
        foreach ( [ 'rb_terms_conditions', 'rb_aftercare_laser', 'rb_aftercare_facial' ] as $f ) {
            if ( isset( $_POST[ $f ] ) ) update_option( $f, sanitize_textarea_field( $_POST[ $f ] ) );
        }
        $days = isset( $_POST['rb_booking_days'] ) ? array_map( 'absint', $_POST['rb_booking_days'] ) : [];
        update_option( 'rb_booking_days', $days );
        wp_redirect( admin_url( 'admin.php?page=rb-settings&rb_notice=settings_saved' ) );
        exit;
    }

    public function save_customer() {
        check_admin_referer( 'rb_save_customer' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        $id = absint( $_POST['customer_id'] ?? 0 );
        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'rb_customers', [
            'first_name'     => sanitize_text_field( $_POST['first_name'] ?? '' ),
            'last_name'      => sanitize_text_field( $_POST['last_name'] ?? '' ),
            'phone'          => sanitize_text_field( $_POST['phone'] ?? '' ),
            'notes'          => sanitize_textarea_field( $_POST['notes'] ?? '' ),
            'medical_history'=> wp_kses_post( $_POST['medical_history'] ?? '' ),
            'patch_test_done'=> ! empty( $_POST['patch_test_done'] ) ? 1 : 0,
            'consent_form'   => sanitize_textarea_field( $_POST['consent_form'] ?? '' ),
            'updated_at'     => current_time( 'mysql' ),
        ], [ 'id' => $id ] );
        wp_redirect( admin_url( 'admin.php?page=rb-customers&view=' . $id . '&rb_notice=customer_saved' ) );
        exit;
    }

    public function save_category() {
        check_admin_referer( 'rb_category_nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'rb_categories', [
            'name'       => sanitize_text_field( $_POST['name'] ?? '' ),
            'sort_order' => absint( $_POST['sort_order'] ?? 0 ),
        ] );
        wp_redirect( admin_url( 'admin.php?page=rb-categories&rb_notice=cat_saved' ) );
        exit;
    }

    public function delete_category() {
        $id = absint( $_GET['id'] ?? 0 );
        check_admin_referer( 'rb_delete_category_' . $id );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'rb_categories', [ 'id' => $id ] );
        // Also clear category from services
        $wpdb->update( $wpdb->prefix . 'rb_services', [ 'category_id' => 0, 'category' => '' ], [ 'category_id' => $id ] );
        wp_redirect( admin_url( 'admin.php?page=rb-categories&rb_notice=cat_deleted' ) );
        exit;
    }

    public function save_staff() {
        check_admin_referer( 'rb_staff_nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        global $wpdb;
        $id = absint( $_POST['edit_id'] ?? 0 );
        $data = [
            'name'      => sanitize_text_field( $_POST['name'] ?? '' ),
            'is_active' => ! empty( $_POST['is_active'] ) ? 1 : 0,
        ];
        if ( $id ) {
            $wpdb->update( $wpdb->prefix . 'rb_staff', $data, [ 'id' => $id ] );
        } else {
            $wpdb->insert( $wpdb->prefix . 'rb_staff', $data );
        }
        wp_redirect( admin_url( 'admin.php?page=rb-staff&rb_notice=staff_saved' ) );
        exit;
    }

    public function delete_staff() {
        $id = absint( $_GET['id'] ?? 0 );
        check_admin_referer( 'rb_delete_staff_' . $id );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'rb_staff', [ 'id' => $id ] );
        wp_redirect( admin_url( 'admin.php?page=rb-staff&rb_notice=staff_deleted' ) );
        exit;
    }

    // ── AJAX ─────────────────────────────────────────────────────

    public function ajax_admin_get_slots() {
        check_ajax_referer( 'rb_admin_nonce', 'nonce' );
        $slots = RB_Booking::get_available_slots( absint( $_POST['service_id'] ), sanitize_text_field( $_POST['date'] ) );
        wp_send_json_success( $slots );
    }

    public function ajax_get_customer() {
        check_ajax_referer( 'rb_admin_nonce', 'nonce' );
        $email = sanitize_email( $_POST['email'] ?? '' );
        $c     = RB_Customer::find_by_email( $email );
        wp_send_json_success( $c ?: null );
    }

    /**
     * AJAX — Delete all plugin data from DB and options.
     * Triggered by the Danger Zone button in Settings.
     */
    public function ajax_delete_all_data() {
        check_ajax_referer( 'rb_delete_all_data', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized.' );
        }

        global $wpdb;

        // Drop all plugin tables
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

        // Delete all plugin options
        $options = [
            'rb_db_version', 'rb_table_status',
            'rb_stripe_mode', 'rb_stripe_test_pk', 'rb_stripe_test_sk',
            'rb_stripe_live_pk', 'rb_stripe_live_sk', 'rb_stripe_webhook_secret',
            'rb_currency', 'rb_time_slot_interval',
            'rb_business_start', 'rb_business_end', 'rb_booking_days',
            'rb_email_admin', 'rb_sms_enabled',
            'rb_deposit_amount', 'rb_deposit_default',
            'rb_reschedule_hours', 'rb_cancel_hours', 'rb_late_arrival_minutes',
            'rb_business_name', 'rb_terms_conditions',
            'rb_aftercare_laser', 'rb_aftercare_facial',
        ];
        foreach ( $options as $option ) {
            delete_option( $option );
            delete_site_option( $option );
        }

        // Clear scheduled cron
        wp_clear_scheduled_hook( 'rb_daily_reminders' );

        wp_send_json_success( 'All plugin data has been deleted.' );
    }
}
