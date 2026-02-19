<?php
/**
 * Scheduler for Easy Post Scheduler Lite
 * @package Easy_Post_Scheduler_Lite
 * @version 2.0.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class EPS_Scheduler {

    const PUBLISH_HOOK = 'eps_scheduled_publish';
    const EXPIRE_HOOK = 'eps_scheduled_expire';

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( self::PUBLISH_HOOK, array( $this, 'execute_publish' ), 10, 1 );
        add_action( self::EXPIRE_HOOK, array( $this, 'execute_expire' ), 10, 1 );
        add_action( 'before_delete_post', array( __CLASS__, 'clear_scheduled_events' ) );
        add_action( 'wp_trash_post', array( __CLASS__, 'clear_scheduled_events' ) );
    }

    public static function schedule_publish( $post_id, $date, $time ) {
        $timestamp = self::get_timestamp( $date, $time );
        if ( ! $timestamp || $timestamp <= time() ) {
            return false;
        }

        self::clear_event( self::PUBLISH_HOOK, $post_id );
        $result = wp_schedule_single_event( $timestamp, self::PUBLISH_HOOK, array( $post_id ) );

        if ( false !== $result ) {
            $post = get_post( $post_id );
            if ( $post ) {
                EPS_Audit_Log::add_entry(
                    sprintf( __( 'Publish scheduled: "%1$s" for %2$s', 'easy-post-scheduler' ), $post->post_title, self::format_datetime( $date, $time ) ),
                    'scheduled',
                    $post_id
                );
            }
        }

        return false !== $result;
    }

    public static function schedule_expire( $post_id, $date, $time ) {
        $timestamp = self::get_timestamp( $date, $time );
        if ( ! $timestamp || $timestamp <= time() ) {
            return false;
        }

        self::clear_event( self::EXPIRE_HOOK, $post_id );
        $result = wp_schedule_single_event( $timestamp, self::EXPIRE_HOOK, array( $post_id ) );

        if ( false !== $result ) {
            $post = get_post( $post_id );
            if ( $post ) {
                EPS_Audit_Log::add_entry(
                    sprintf( __( 'Expiration scheduled: "%1$s" for %2$s', 'easy-post-scheduler' ), $post->post_title, self::format_datetime( $date, $time ) ),
                    'scheduled',
                    $post_id
                );
            }
        }

        return false !== $result;
    }

    public function execute_publish( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) return;

        $allowed = array( 'draft', 'pending', 'future', 'private' );
        if ( ! in_array( $post->post_status, $allowed, true ) ) return;

        $result = wp_update_post( array( 'ID' => $post_id, 'post_status' => 'publish' ), true );

        if ( is_wp_error( $result ) ) {
            EPS_Audit_Log::add_entry(
                sprintf( __( 'Error publishing "%1$s": %2$s', 'easy-post-scheduler' ), $post->post_title, $result->get_error_message() ),
                'error',
                $post_id
            );
            return;
        }

        $type_obj = get_post_type_object( $post->post_type );
        $type_name = $type_obj ? $type_obj->labels->singular_name : $post->post_type;

        EPS_Audit_Log::add_entry(
            sprintf( __( '%1$s "%2$s" automatically published', 'easy-post-scheduler' ), $type_name, $post->post_title ),
            'published',
            $post_id
        );

        delete_post_meta( $post_id, '_eps_publish_date' );
        delete_post_meta( $post_id, '_eps_publish_time' );
    }

    public function execute_expire( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) return;
        if ( 'publish' !== $post->post_status ) return;

        $result = wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ), true );

        if ( is_wp_error( $result ) ) {
            EPS_Audit_Log::add_entry(
                sprintf( __( 'Error unpublishing "%1$s": %2$s', 'easy-post-scheduler' ), $post->post_title, $result->get_error_message() ),
                'error',
                $post_id
            );
            return;
        }

        $type_obj = get_post_type_object( $post->post_type );
        $type_name = $type_obj ? $type_obj->labels->singular_name : $post->post_type;

        EPS_Audit_Log::add_entry(
            sprintf( __( '%1$s "%2$s" automatically unpublished', 'easy-post-scheduler' ), $type_name, $post->post_title ),
            'expired',
            $post_id
        );

        delete_post_meta( $post_id, '_eps_expire_date' );
        delete_post_meta( $post_id, '_eps_expire_time' );
    }

    public static function clear_scheduled_events( $post_id ) {
        self::clear_event( self::PUBLISH_HOOK, $post_id );
        self::clear_event( self::EXPIRE_HOOK, $post_id );
    }

    private static function clear_event( $hook, $post_id ) {
        $timestamp = wp_next_scheduled( $hook, array( $post_id ) );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, $hook, array( $post_id ) );
        }
    }

    private static function get_timestamp( $date, $time ) {
        $datetime_string = $date . ' ' . $time . ':00';
        $timezone = wp_timezone();
        
        try {
            $datetime = new DateTime( $datetime_string, $timezone );
            return $datetime->getTimestamp();
        } catch ( Exception $e ) {
            return false;
        }
    }

    private static function format_datetime( $date, $time ) {
        $timestamp = strtotime( $date . ' ' . $time );
        return date_i18n( 'M j, Y g:i a', $timestamp );
    }

    public static function get_scheduled_events() {
        $events = array();
        $crons = _get_cron_array();
        if ( empty( $crons ) ) return $events;

        foreach ( $crons as $timestamp => $cron ) {
            foreach ( array( self::PUBLISH_HOOK, self::EXPIRE_HOOK ) as $hook ) {
                if ( isset( $cron[ $hook ] ) ) {
                    foreach ( $cron[ $hook ] as $data ) {
                        $post_id = isset( $data['args'][0] ) ? $data['args'][0] : 0;
                        $post = get_post( $post_id );
                        if ( $post ) {
                            $events[] = array(
                                'post_id'    => $post_id,
                                'post_title' => $post->post_title,
                                'action'     => $hook === self::PUBLISH_HOOK ? 'publish' : 'expire',
                                'timestamp'  => $timestamp,
                                'datetime'   => date_i18n( 'M j, Y g:i a', $timestamp ),
                            );
                        }
                    }
                }
            }
        }

        usort( $events, function( $a, $b ) { return $a['timestamp'] - $b['timestamp']; } );
        return $events;
    }
}
