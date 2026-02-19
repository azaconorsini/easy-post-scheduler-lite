<?php
/**
 * Audit Log for Easy Post Scheduler Lite
 * @package Easy_Post_Scheduler_Lite
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class EPS_Audit_Log {

    const OPTION_NAME = 'eps_audit_log';
    const MAX_ENTRIES = 100;

    public static function add_entry( $message, $type = 'info', $post_id = 0 ) {
        $log = get_option( self::OPTION_NAME, array() );
        
        $entry = array(
            'datetime' => current_time( 'Y-m-d H:i:s' ),
            'message'  => $message,
            'type'     => $type,
            'post_id'  => $post_id,
        );

        array_unshift( $log, $entry );

        if ( count( $log ) > self::MAX_ENTRIES ) {
            $log = array_slice( $log, 0, self::MAX_ENTRIES );
        }

        update_option( self::OPTION_NAME, $log );
    }

    public static function get_entries( $limit = 20 ) {
        $log = get_option( self::OPTION_NAME, array() );
        return array_slice( $log, 0, $limit );
    }

    public static function get_count() {
        $log = get_option( self::OPTION_NAME, array() );
        return count( $log );
    }

    public static function clear_log() {
        update_option( self::OPTION_NAME, array() );
        self::add_entry( __( 'Audit log cleared', 'easy-post-scheduler' ), 'cleared' );
    }

    public static function export_to_csv() {
        $log = get_option( self::OPTION_NAME, array() );
        
        $csv = "Date/Time,Type,Message,Post ID\n";
        
        foreach ( $log as $entry ) {
            $csv .= sprintf(
                '"%s","%s","%s",%d' . "\n",
                $entry['datetime'],
                $entry['type'],
                str_replace( '"', '""', $entry['message'] ),
                $entry['post_id']
            );
        }

        return $csv;
    }
}
