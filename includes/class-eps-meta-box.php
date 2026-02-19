<?php
/**
 * Meta Box for Easy Post Scheduler
 * @package Easy_Post_Scheduler
 * @version 2.0.4
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class EPS_Meta_Box {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_meta_box' ), 10, 2 );
        add_action( 'wp_ajax_eps_save_scheduling', array( $this, 'ajax_save_scheduling' ) );
    }

    public function register_meta_boxes() {
        $post_types = Easy_Post_Scheduler::get_enabled_post_types();
        foreach ( $post_types as $post_type ) {
            add_meta_box(
                'eps_scheduling_meta_box',
                '📅 ' . __( 'Content Scheduling', 'easy-post-scheduler' ),
                array( $this, 'render_meta_box' ),
                $post_type,
                'side',
                'high'
            );
        }
    }

    private function format_display_time( $date, $time ) {
        if ( empty( $date ) || empty( $time ) ) return '';
        $date_parts = explode( '-', $date );
        $time_parts = explode( ':', $time );
        if ( count( $date_parts ) !== 3 || count( $time_parts ) < 2 ) return '';
        $timestamp = mktime( intval( $time_parts[0] ), intval( $time_parts[1] ), 0, intval( $date_parts[1] ), intval( $date_parts[2] ), intval( $date_parts[0] ) );
        return date_i18n( 'M j, Y g:i a', $timestamp );
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'eps_meta_box_nonce', 'eps_meta_box_nonce' );

        $publish_date = get_post_meta( $post->ID, '_eps_publish_date', true );
        $publish_time = get_post_meta( $post->ID, '_eps_publish_time', true );
        $expire_date = get_post_meta( $post->ID, '_eps_expire_date', true );
        $expire_time = get_post_meta( $post->ID, '_eps_expire_time', true );

        $publish_scheduled = wp_next_scheduled( 'eps_scheduled_publish', array( $post->ID ) );
        $expire_scheduled = wp_next_scheduled( 'eps_scheduled_expire', array( $post->ID ) );
        
        $publish_display = $this->format_display_time( $publish_date, $publish_time );
        $expire_display = $this->format_display_time( $expire_date, $expire_time );
        ?>
        <div class="eps-metabox">
            <!-- Timezone Info -->
            <div class="eps-metabox-timezone">
                <span class="dashicons dashicons-clock"></span>
                <div class="eps-metabox-timezone-text">
                    <strong><?php echo esc_html( wp_timezone_string() ); ?></strong>
                    <span><?php echo esc_html( current_time( 'M j, Y - g:i a' ) ); ?></span>
                </div>
            </div>

            <!-- Publish Section -->
            <div class="eps-metabox-section">
                <h4 class="eps-metabox-section-title">
                    <span class="dashicons dashicons-calendar-alt"></span>
                    <?php esc_html_e( 'Scheduled Publish', 'easy-post-scheduler' ); ?>
                </h4>
                <p class="description"><?php esc_html_e( 'Content will be automatically published at this date and time.', 'easy-post-scheduler' ); ?></p>
                
                <div class="eps-metabox-field">
                    <label><?php esc_html_e( 'Date:', 'easy-post-scheduler' ); ?></label>
                    <input type="date" id="eps_publish_date" name="eps_publish_date" value="<?php echo esc_attr( $publish_date ); ?>">
                </div>
                <div class="eps-metabox-field">
                    <label><?php esc_html_e( 'Time:', 'easy-post-scheduler' ); ?></label>
                    <input type="time" id="eps_publish_time" name="eps_publish_time" value="<?php echo esc_attr( $publish_time ); ?>">
                </div>

                <div id="eps-publish-status">
                    <?php if ( $publish_scheduled && $publish_display ) : ?>
                    <div class="eps-metabox-status eps-metabox-status-success">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <span><?php printf( __( 'Scheduled: %s', 'easy-post-scheduler' ), '<strong>' . esc_html( $publish_display ) . '</strong>' ); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Expire Section -->
            <div class="eps-metabox-section">
                <h4 class="eps-metabox-section-title">
                    <span class="dashicons dashicons-hidden"></span>
                    <?php esc_html_e( 'Expiration (Unpublish)', 'easy-post-scheduler' ); ?>
                </h4>
                <p class="description"><?php esc_html_e( 'Content will be automatically moved to draft at this date and time.', 'easy-post-scheduler' ); ?></p>
                
                <div class="eps-metabox-field">
                    <label><?php esc_html_e( 'Date:', 'easy-post-scheduler' ); ?></label>
                    <input type="date" id="eps_expire_date" name="eps_expire_date" value="<?php echo esc_attr( $expire_date ); ?>">
                </div>
                <div class="eps-metabox-field">
                    <label><?php esc_html_e( 'Time:', 'easy-post-scheduler' ); ?></label>
                    <input type="time" id="eps_expire_time" name="eps_expire_time" value="<?php echo esc_attr( $expire_time ); ?>">
                </div>

                <div id="eps-expire-status">
                    <?php if ( $expire_scheduled && $expire_display ) : ?>
                    <div class="eps-metabox-status eps-metabox-status-error">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <span><?php printf( __( 'Scheduled: %s', 'easy-post-scheduler' ), '<strong>' . esc_html( $expire_display ) . '</strong>' ); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <div class="eps-metabox-actions">
                <button type="button" id="eps-save-scheduling" class="button eps-metabox-btn eps-metabox-btn-primary" data-post-id="<?php echo esc_attr( $post->ID ); ?>">
                    <span class="dashicons dashicons-saved"></span>
                    <?php esc_html_e( 'Save Scheduling', 'easy-post-scheduler' ); ?>
                </button>
                <button type="button" id="eps-clear-all" class="button eps-metabox-btn eps-metabox-btn-secondary">
                    <span class="dashicons dashicons-no-alt"></span>
                    <?php esc_html_e( 'Clear', 'easy-post-scheduler' ); ?>
                </button>
            </div>
            
            <div id="eps-save-message" class="eps-metabox-message" style="display:none;"></div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#eps-save-scheduling').on('click', function() {
                var $btn = $(this);
                var postId = $btn.data('post-id');
                var $message = $('#eps-save-message');
                
                $btn.prop('disabled', true).find('.dashicons').removeClass('dashicons-saved').addClass('dashicons-update spin');
                
                $.post(ajaxurl, {
                    action: 'eps_save_scheduling',
                    nonce: $('#eps_meta_box_nonce').val(),
                    post_id: postId,
                    publish_date: $('#eps_publish_date').val(),
                    publish_time: $('#eps_publish_time').val(),
                    expire_date: $('#eps_expire_date').val(),
                    expire_time: $('#eps_expire_time').val()
                }, function(response) {
                    $btn.prop('disabled', false).find('.dashicons').removeClass('dashicons-update spin').addClass('dashicons-saved');
                    
                    if (response.success) {
                        if (response.data.publish_display) {
                            $('#eps-publish-status').html('<div class="eps-metabox-status eps-metabox-status-success"><span class="dashicons dashicons-yes-alt"></span><span>Scheduled: <strong>' + response.data.publish_display + '</strong></span></div>');
                        } else {
                            $('#eps-publish-status').html('');
                        }
                        if (response.data.expire_display) {
                            $('#eps-expire-status').html('<div class="eps-metabox-status eps-metabox-status-error"><span class="dashicons dashicons-yes-alt"></span><span>Scheduled: <strong>' + response.data.expire_display + '</strong></span></div>');
                        } else {
                            $('#eps-expire-status').html('');
                        }
                        $message.css({'background': '#dcfce7', 'color': '#166534', 'border': '1px solid #86efac'}).text('Saved!').fadeIn();
                    } else {
                        $message.css({'background': '#fee2e2', 'color': '#991b1b', 'border': '1px solid #fca5a5'}).text(response.data.message || 'Error').fadeIn();
                    }
                    setTimeout(function() { $message.fadeOut(); }, 2500);
                });
            });
            
            $('#eps-clear-all').on('click', function() {
                $('#eps_publish_date, #eps_publish_time, #eps_expire_date, #eps_expire_time').val('');
                $('#eps-publish-status, #eps-expire-status').html('');
            });
        });
        </script>
        <style>
        .spin { animation: eps-spin 1s linear infinite; }
        @keyframes eps-spin { 100% { transform: rotate(360deg); } }
        </style>
        <?php
    }

    public function ajax_save_scheduling() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'eps_meta_box_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed.' ) );
        }

        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied.' ) );
        }

        $pub_date = sanitize_text_field( $_POST['publish_date'] ?? '' );
        $pub_time = sanitize_text_field( $_POST['publish_time'] ?? '' );
        $exp_date = sanitize_text_field( $_POST['expire_date'] ?? '' );
        $exp_time = sanitize_text_field( $_POST['expire_time'] ?? '' );

        // Clear existing events
        $existing_publish = wp_next_scheduled( 'eps_scheduled_publish', array( $post_id ) );
        if ( $existing_publish ) wp_unschedule_event( $existing_publish, 'eps_scheduled_publish', array( $post_id ) );
        $existing_expire = wp_next_scheduled( 'eps_scheduled_expire', array( $post_id ) );
        if ( $existing_expire ) wp_unschedule_event( $existing_expire, 'eps_scheduled_expire', array( $post_id ) );

        $publish_display = '';
        $expire_display = '';

        if ( ! empty( $pub_date ) && ! empty( $pub_time ) ) {
            update_post_meta( $post_id, '_eps_publish_date', $pub_date );
            update_post_meta( $post_id, '_eps_publish_time', $pub_time );
            EPS_Scheduler::schedule_publish( $post_id, $pub_date, $pub_time );
            $publish_display = $this->format_display_time( $pub_date, $pub_time );
        } else {
            delete_post_meta( $post_id, '_eps_publish_date' );
            delete_post_meta( $post_id, '_eps_publish_time' );
        }

        if ( ! empty( $exp_date ) && ! empty( $exp_time ) ) {
            update_post_meta( $post_id, '_eps_expire_date', $exp_date );
            update_post_meta( $post_id, '_eps_expire_time', $exp_time );
            EPS_Scheduler::schedule_expire( $post_id, $exp_date, $exp_time );
            $expire_display = $this->format_display_time( $exp_date, $exp_time );
        } else {
            delete_post_meta( $post_id, '_eps_expire_date' );
            delete_post_meta( $post_id, '_eps_expire_time' );
        }

        wp_send_json_success( array( 'publish_display' => $publish_display, 'expire_display' => $expire_display ) );
    }

    public function save_meta_box( $post_id, $post ) {
        if ( ! isset( $_POST['eps_meta_box_nonce'] ) || ! wp_verify_nonce( $_POST['eps_meta_box_nonce'], 'eps_meta_box_nonce' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;

        $supported = Easy_Post_Scheduler::get_enabled_post_types();
        if ( ! in_array( $post->post_type, $supported, true ) ) return;

        $pub_date = sanitize_text_field( $_POST['eps_publish_date'] ?? '' );
        $pub_time = sanitize_text_field( $_POST['eps_publish_time'] ?? '' );

        $existing = wp_next_scheduled( 'eps_scheduled_publish', array( $post_id ) );
        if ( $existing ) wp_unschedule_event( $existing, 'eps_scheduled_publish', array( $post_id ) );

        if ( ! empty( $pub_date ) && ! empty( $pub_time ) ) {
            update_post_meta( $post_id, '_eps_publish_date', $pub_date );
            update_post_meta( $post_id, '_eps_publish_time', $pub_time );
            EPS_Scheduler::schedule_publish( $post_id, $pub_date, $pub_time );
        } else {
            delete_post_meta( $post_id, '_eps_publish_date' );
            delete_post_meta( $post_id, '_eps_publish_time' );
        }

        $exp_date = sanitize_text_field( $_POST['eps_expire_date'] ?? '' );
        $exp_time = sanitize_text_field( $_POST['eps_expire_time'] ?? '' );

        $existing_exp = wp_next_scheduled( 'eps_scheduled_expire', array( $post_id ) );
        if ( $existing_exp ) wp_unschedule_event( $existing_exp, 'eps_scheduled_expire', array( $post_id ) );

        if ( ! empty( $exp_date ) && ! empty( $exp_time ) ) {
            update_post_meta( $post_id, '_eps_expire_date', $exp_date );
            update_post_meta( $post_id, '_eps_expire_time', $exp_time );
            EPS_Scheduler::schedule_expire( $post_id, $exp_date, $exp_time );
        } else {
            delete_post_meta( $post_id, '_eps_expire_date' );
            delete_post_meta( $post_id, '_eps_expire_time' );
        }
    }
}
