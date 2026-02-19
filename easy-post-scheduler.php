<?php
/**
 * Plugin Name: Easy Post Scheduler Lite
 * Plugin URI: https://azaconorsini.com/easy-post-scheduler
 * Description: Smart scheduling for your posts. Schedule publishing and expiration with ease. Upgrade to Pro for pages, custom post types, and email notifications.
 * Version: 2.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Johan J. Azacon O.
 * Author URI: https://azaconorsini.com
 * License: GPL v2 or later
 * Text Domain: easy-post-scheduler
 *
 * @package Easy_Post_Scheduler_Lite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'EPS_VERSION', '2.0.4' );
define( 'EPS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EPS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'EPS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'EPS_IS_PRO', false );

final class Easy_Post_Scheduler {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies() {
        require_once EPS_PLUGIN_DIR . 'includes/class-eps-meta-box.php';
        require_once EPS_PLUGIN_DIR . 'includes/class-eps-scheduler.php';
        require_once EPS_PLUGIN_DIR . 'includes/class-eps-audit-log.php';
        require_once EPS_PLUGIN_DIR . 'includes/class-eps-settings.php';
    }

    private function init_hooks() {
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
        add_action( 'init', array( $this, 'init_components' ), 20 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    public function activate() {
        if ( false === get_option( 'eps_settings' ) ) {
            add_option( 'eps_settings', array( 'enabled_post_types' => array( 'post' ) ) );
        }
        if ( false === get_option( 'eps_audit_log' ) ) {
            add_option( 'eps_audit_log', array() );
        }
    }

    public function deactivate() {
        $crons = _get_cron_array();
        if ( empty( $crons ) ) return;
        foreach ( $crons as $timestamp => $cron ) {
            foreach ( $cron as $hook => $args ) {
                if ( strpos( $hook, 'eps_' ) === 0 ) {
                    foreach ( $args as $key => $arg ) {
                        wp_unschedule_event( $timestamp, $hook, $arg['args'] );
                    }
                }
            }
        }
    }

    public function init_components() {
        EPS_Meta_Box::get_instance();
        EPS_Scheduler::get_instance();
        if ( is_admin() ) {
            EPS_Settings::get_instance();
        }
    }

    public function enqueue_admin_assets( $hook ) {
        $load_on = array( 'post.php', 'post-new.php', 'toplevel_page_eps-settings' );
        if ( ! in_array( $hook, $load_on, true ) ) return;

        wp_enqueue_style( 'eps-admin', EPS_PLUGIN_URL . 'assets/css/admin.css', array(), EPS_VERSION );
        wp_enqueue_script( 'eps-admin', EPS_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), EPS_VERSION, true );
        wp_localize_script( 'eps-admin', 'epsData', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'eps_ajax_nonce' ),
            'isPro'   => EPS_IS_PRO,
            'i18n'    => array(
                'confirmClear' => __( 'Clear entire audit history?', 'easy-post-scheduler' ),
                'cleared'      => __( 'Cleared', 'easy-post-scheduler' ),
                'proRequired'  => __( 'Upgrade to Pro to unlock this feature', 'easy-post-scheduler' ),
            ),
        ) );
    }

    public static function get_enabled_post_types() {
        return array( 'post' );
    }

    public static function get_available_post_types() {
        $types = get_post_types( array( 'public' => true ), 'objects' );
        $available = array();
        foreach ( $types as $type ) {
            if ( $type->show_ui ) {
                $available[ $type->name ] = $type->labels->singular_name;
            }
        }
        return $available;
    }

    public static function is_feature_available( $feature ) {
        $pro_only = array( 'custom_post_types', 'email_notifications', 'email_templates' );
        return ! in_array( $feature, $pro_only, true );
    }
}

function eps() {
    return Easy_Post_Scheduler::get_instance();
}
eps();
