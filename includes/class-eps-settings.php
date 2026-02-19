<?php
/**
 * Settings for Easy Post Scheduler Lite
 * @package Easy_Post_Scheduler_Lite
 * @version 2.0.4
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class EPS_Settings {

    const SUPPORT_EMAIL = 'j.azacon@gmail.com';
    private static $instance = null;
    private $faq_items = array();

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_faq();
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'wp_ajax_eps_clear_log', array( $this, 'ajax_clear_log' ) );
        add_action( 'wp_ajax_eps_export_log', array( $this, 'ajax_export_log' ) );
        add_action( 'wp_ajax_eps_send_support', array( $this, 'ajax_send_support' ) );
    }

    private function init_faq() {
        $this->faq_items = array(
            array( 'title' => 'How to schedule a post?', 'content' => 'Edit any post, look for the Content Scheduling box in the sidebar, set the date and time, and click Save Scheduling.', 'url' => 'https://azaconorsini.com/docs/eps-scheduling' ),
            array( 'title' => 'Post not publishing at scheduled time', 'content' => 'Check your WordPress timezone in Settings → General. The plugin uses your WordPress timezone for all scheduling.', 'url' => admin_url( 'options-general.php' ) ),
            array( 'title' => 'Can I schedule pages and custom post types?', 'content' => 'The Lite version only supports Posts. Upgrade to Pro for Pages, Custom Post Types, Email Notifications, and more.', 'url' => 'https://azaconorsini.com/easy-post-scheduler-pro' ),
            array( 'title' => 'Where to find scheduled events?', 'content' => 'The Scheduled tab shows all upcoming publish and unpublish events with their dates.', 'url' => '' ),
            array( 'title' => 'How to cancel scheduled publish/expire?', 'content' => 'Edit the post, clear the date/time fields, and click Save Scheduling. Or use the Clear button.', 'url' => '' ),
            array( 'title' => 'What are the Pro features?', 'content' => 'Pro includes: All post types, Email notifications, Custom email templates, Priority support, and more.', 'url' => 'https://azaconorsini.com/easy-post-scheduler-pro' ),
        );
    }

    public function add_menu() {
        add_menu_page( 'Easy Post Scheduler', 'Post Scheduler', 'manage_options', 'eps-settings', array( $this, 'render_page' ), 'dashicons-calendar-alt', 80 );
    }

    public function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        $tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'settings';
        ?>
        <div class="wrap eps-wrap">
            <div class="eps-main-header">
                <div class="eps-header-top">
                    <div class="eps-logo">
                        <div class="eps-logo-icon"><span class="dashicons dashicons-calendar-alt"></span></div>
                        <span class="eps-logo-text">Easy Post Scheduler</span>
                        <span class="eps-logo-version" style="background:var(--eps-gray-600);">Lite v<?php echo esc_html( EPS_VERSION ); ?></span>
                    </div>
                    <a href="https://azaconorsini.com/easy-post-scheduler-pro" target="_blank" class="eps-btn eps-btn-primary" style="margin-left:auto;">
                        <span class="dashicons dashicons-star-filled"></span> Upgrade to Pro
                    </a>
                </div>
                <nav class="eps-nav-tabs">
                    <a href="?page=eps-settings&tab=settings" class="eps-nav-tab <?php echo 'settings' === $tab ? 'active' : ''; ?>"><span class="dashicons dashicons-admin-generic"></span><span>Settings</span></a>
                    <a href="?page=eps-settings&tab=audit-log" class="eps-nav-tab <?php echo 'audit-log' === $tab ? 'active' : ''; ?>"><span class="dashicons dashicons-list-view"></span><span>Audit Log</span><span class="eps-nav-badge"><?php echo esc_html( EPS_Audit_Log::get_count() ); ?></span></a>
                    <a href="?page=eps-settings&tab=scheduled" class="eps-nav-tab <?php echo 'scheduled' === $tab ? 'active' : ''; ?>"><span class="dashicons dashicons-clock"></span><span>Scheduled</span></a>
                    <a href="?page=eps-settings&tab=support" class="eps-nav-tab <?php echo 'support' === $tab ? 'active' : ''; ?>"><span class="dashicons dashicons-sos"></span><span>Support</span></a>
                </nav>
            </div>
            <div class="eps-content">
                <?php 
                switch ( $tab ) {
                    case 'audit-log': $this->render_audit_log_tab(); break;
                    case 'scheduled': $this->render_scheduled_tab(); break;
                    case 'support': $this->render_support_tab(); break;
                    default: $this->render_settings_tab();
                }
                ?>
            </div>
        </div>
        <?php
    }

    private function render_settings_tab() {
        ?>
        <div class="eps-grid eps-grid-2">
            <div>
                <div class="eps-card">
                    <div class="eps-card-header">
                        <div class="eps-card-icon"><span class="dashicons dashicons-admin-post"></span></div>
                        <div><h3 class="eps-card-title">Content Types</h3><p class="eps-card-subtitle">Enable scheduling for these content types</p></div>
                    </div>
                    <div class="eps-toggle-list">
                        <div class="eps-toggle-item">
                            <label class="eps-switch"><input type="checkbox" checked disabled><span class="eps-switch-slider"></span></label>
                            <div class="eps-toggle-content"><div class="eps-toggle-title">Post <code>post</code></div><div class="eps-toggle-desc">Always enabled in Lite</div></div>
                        </div>
                        <div class="eps-toggle-item disabled">
                            <label class="eps-switch"><input type="checkbox" disabled><span class="eps-switch-slider"></span></label>
                            <div class="eps-toggle-content"><div class="eps-toggle-title">Page <code>page</code></div></div>
                            <span class="eps-pro-tag">PRO</span>
                        </div>
                        <div class="eps-toggle-item disabled">
                            <label class="eps-switch"><input type="checkbox" disabled><span class="eps-switch-slider"></span></label>
                            <div class="eps-toggle-content"><div class="eps-toggle-title">Custom Post Types</div></div>
                            <span class="eps-pro-tag">PRO</span>
                        </div>
                    </div>
                </div>
                <div class="eps-card" style="opacity:0.7;">
                    <div class="eps-card-header">
                        <div class="eps-card-icon"><span class="dashicons dashicons-email"></span></div>
                        <div><h3 class="eps-card-title">Email Notifications</h3><p class="eps-card-subtitle">Get notified when content is published</p></div>
                        <span class="eps-pro-tag">PRO</span>
                    </div>
                    <div class="eps-alert eps-alert-info">
                        <div class="eps-alert-icon"><span class="dashicons dashicons-lock"></span></div>
                        <div class="eps-alert-content">
                            <h4>Pro Feature</h4>
                            <p>Upgrade to Pro to get email notifications. <a href="https://azaconorsini.com/easy-post-scheduler-pro" target="_blank">Learn more</a></p>
                        </div>
                    </div>
                </div>
            </div>
            <div>
                <div class="eps-card" style="background:linear-gradient(135deg, #8b5cf6 0%, #6366f1 100%);color:#fff;border:none;">
                    <div class="eps-card-header" style="border-bottom-color:rgba(255,255,255,0.2);">
                        <div class="eps-card-icon" style="background:rgba(255,255,255,0.2);"><span class="dashicons dashicons-star-filled" style="color:#fbbf24;"></span></div>
                        <h3 class="eps-card-title" style="color:#fff;">Upgrade to Pro</h3>
                    </div>
                    <ul style="margin:0;padding:0 0 0 20px;font-size:14px;line-height:2;">
                        <li>Schedule Pages & Custom Post Types</li>
                        <li>Email Notifications</li>
                        <li>Custom Email Templates</li>
                        <li>Priority Support</li>
                    </ul>
                    <div style="margin-top:20px;">
                        <a href="https://azaconorsini.com/easy-post-scheduler-pro" target="_blank" class="eps-btn" style="background:#fff;color:#6366f1;width:100%;justify-content:center;">
                            <span class="dashicons dashicons-external"></span> Get Pro Now
                        </a>
                    </div>
                </div>
                <div class="eps-card">
                    <div class="eps-card-header"><div class="eps-card-icon"><span class="dashicons dashicons-clock"></span></div><h3 class="eps-card-title">Timezone</h3></div>
                    <table class="eps-system-info">
                        <tr><td>Timezone</td><td><?php echo esc_html( wp_timezone_string() ); ?></td></tr>
                        <tr class="current-time"><td>Current Time</td><td><?php echo esc_html( current_time( 'M j, Y g:i a' ) ); ?></td></tr>
                    </table>
                    <p style="margin:16px 0 0;"><a href="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>" class="eps-btn eps-btn-sm eps-btn-secondary">Change Timezone</a></p>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_audit_log_tab() {
        $entries = EPS_Audit_Log::get_entries( 20 );
        ?>
        <div class="eps-card">
            <div class="eps-card-header">
                <div class="eps-card-icon"><span class="dashicons dashicons-list-view"></span></div>
                <div style="flex:1;"><h3 class="eps-card-title">Event History</h3></div>
                <div style="display:flex;gap:10px;">
                    <button type="button" class="eps-btn eps-btn-sm eps-btn-secondary" id="eps-export-log"><span class="dashicons dashicons-download"></span> Export</button>
                    <button type="button" class="eps-btn eps-btn-sm eps-btn-secondary" id="eps-clear-log"><span class="dashicons dashicons-trash"></span> Clear</button>
                </div>
            </div>
            <?php if ( empty( $entries ) ) : ?>
            <div class="eps-empty"><span class="dashicons dashicons-clipboard"></span><p>No events recorded yet.</p></div>
            <?php else : ?>
            <table class="eps-table">
                <thead><tr><th style="width:100px;">Type</th><th style="width:160px;">Date/Time</th><th>Event</th><th style="width:60px;"></th></tr></thead>
                <tbody>
                <?php foreach ( $entries as $e ) : 
                    $bc = 'eps-badge-gray';
                    if ( 'published' === $e['type'] ) $bc = 'eps-badge-green';
                    elseif ( 'expired' === $e['type'] || 'error' === $e['type'] ) $bc = 'eps-badge-red';
                    elseif ( 'scheduled' === $e['type'] ) $bc = 'eps-badge-blue';
                ?>
                <tr>
                    <td><span class="eps-badge <?php echo esc_attr( $bc ); ?>"><?php echo esc_html( ucfirst( $e['type'] ) ); ?></span></td>
                    <td><?php echo esc_html( $e['datetime'] ); ?></td>
                    <td><?php echo esc_html( $e['message'] ); ?></td>
                    <td><?php if ( ! empty( $e['post_id'] ) && get_post( $e['post_id'] ) ) : ?><a href="<?php echo esc_url( get_edit_post_link( $e['post_id'] ) ); ?>" class="eps-btn eps-btn-sm eps-btn-secondary"><span class="dashicons dashicons-edit"></span></a><?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_scheduled_tab() {
        $events = EPS_Scheduler::get_scheduled_events();
        ?>
        <div class="eps-card">
            <div class="eps-card-header"><div class="eps-card-icon"><span class="dashicons dashicons-clock"></span></div><div><h3 class="eps-card-title">Scheduled Events</h3><p class="eps-card-subtitle">Upcoming publish and unpublish events</p></div></div>
            <?php if ( empty( $events ) ) : ?>
            <div class="eps-empty"><span class="dashicons dashicons-calendar"></span><p>No scheduled events.</p></div>
            <?php else : ?>
            <table class="eps-table">
                <thead><tr><th>Content</th><th style="width:100px;">Action</th><th style="width:180px;">Scheduled For</th><th style="width:60px;"></th></tr></thead>
                <tbody>
                <?php foreach ( $events as $e ) : ?>
                <tr>
                    <td><strong><?php echo esc_html( $e['post_title'] ); ?></strong></td>
                    <td><span class="eps-badge <?php echo 'publish' === $e['action'] ? 'eps-badge-green' : 'eps-badge-red'; ?>"><?php echo 'publish' === $e['action'] ? 'Publish' : 'Unpublish'; ?></span></td>
                    <td><?php echo esc_html( $e['datetime'] ); ?></td>
                    <td><a href="<?php echo esc_url( get_edit_post_link( $e['post_id'] ) ); ?>" class="eps-btn eps-btn-sm eps-btn-secondary"><span class="dashicons dashicons-edit"></span></a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_support_tab() {
        $admin_email = get_option( 'admin_email' );
        ?>
        <div class="eps-search-section">
            <h2 class="eps-search-title">How can we help you?</h2>
            <p class="eps-search-subtitle">Search our documentation or browse common questions below</p>
            <div class="eps-search-box">
                <input type="text" id="eps-faq-search" class="eps-search-input" placeholder="Type to search... (e.g., schedule, timezone, pro)">
                <button type="button" class="eps-search-btn"><span class="dashicons dashicons-search"></span></button>
            </div>
        </div>
        <div id="eps-inline-results" class="eps-inline-results"></div>
        <div id="eps-help-grid" class="eps-help-grid">
            <div class="eps-help-card"><h3>Getting Started</h3><ul class="eps-help-links"><li><a href="https://azaconorsini.com/docs/eps-getting-started" target="_blank">Quick Start Guide</a></li><li><a href="https://azaconorsini.com/docs/eps-scheduling" target="_blank">How to Schedule Posts</a></li><li><a href="https://azaconorsini.com/docs/eps-expiration" target="_blank">Setting Up Expiration</a></li></ul></div>
            <div class="eps-help-card"><h3>Upgrade to Pro</h3><ul class="eps-help-links"><li><a href="https://azaconorsini.com/easy-post-scheduler-pro" target="_blank">Pro Features</a></li><li><a href="https://azaconorsini.com/docs/eps-pro-comparison" target="_blank">Lite vs Pro</a></li><li><a href="https://azaconorsini.com/easy-post-scheduler-pro" target="_blank">Purchase Pro</a></li></ul></div>
            <div class="eps-help-card"><h3>Troubleshooting</h3><ul class="eps-help-links"><li><a href="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>">Check Timezone Settings</a></li><li><a href="https://azaconorsini.com/docs/eps-faq" target="_blank">FAQ</a></li><li><a href="https://azaconorsini.com/docs/eps-troubleshooting" target="_blank">Common Issues</a></li></ul></div>
        </div>
        <div class="eps-grid eps-grid-2" style="margin-top:30px;">
            <div class="eps-card">
                <div class="eps-card-header"><div class="eps-card-icon"><span class="dashicons dashicons-editor-help"></span></div><div><h3 class="eps-card-title">Contact Support</h3><p class="eps-card-subtitle">Need help? Send us a message.</p></div></div>
                <form id="eps-support-form">
                    <?php wp_nonce_field( 'eps_support_nonce', 'eps_support_nonce' ); ?>
                    <div class="eps-form-row">
                        <div class="eps-form-group"><label class="eps-form-label">Your Name</label><input type="text" name="name" class="eps-form-input" required placeholder="John Doe"></div>
                        <div class="eps-form-group"><label class="eps-form-label">Your Email</label><input type="email" name="email" class="eps-form-input" value="<?php echo esc_attr( $admin_email ); ?>" required><p class="eps-form-hint">Pre-filled from WordPress Settings</p></div>
                    </div>
                    <div class="eps-form-group"><label class="eps-form-label">Subject</label><select name="subject" class="eps-form-input"><option value="question">General Question</option><option value="bug">Bug Report</option><option value="feature">Feature Request</option><option value="pro">Pro Version Inquiry</option></select></div>
                    <div class="eps-form-group"><label class="eps-form-label">Message</label><textarea name="message" class="eps-form-input" rows="5" required placeholder="Describe your issue..."></textarea></div>
                    <button type="submit" class="eps-btn eps-btn-primary"><span class="dashicons dashicons-email-alt"></span> Send Message</button>
                    <span id="eps-support-status" class="eps-status-msg"></span>
                </form>
            </div>
            <div>
                <div class="eps-card">
                    <div class="eps-card-header"><div class="eps-card-icon warning"><span class="dashicons dashicons-info"></span></div><h3 class="eps-card-title">System Info</h3></div>
                    <table class="eps-system-info">
                        <tr><td>Plugin</td><td><?php echo esc_html( EPS_VERSION ); ?> Lite</td></tr>
                        <tr><td>WordPress</td><td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td></tr>
                        <tr><td>PHP</td><td><?php echo esc_html( phpversion() ); ?></td></tr>
                        <tr><td>Timezone</td><td><?php echo esc_html( wp_timezone_string() ); ?></td></tr>
                        <tr class="current-time"><td>Current Time</td><td><?php echo esc_html( current_time( 'M j, Y g:i a' ) ); ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($) {
            var faqData = <?php echo json_encode( $this->faq_items ); ?>;
            var $search = $('#eps-faq-search'), $helpGrid = $('#eps-help-grid'), $inlineResults = $('#eps-inline-results');
            
            $search.on('input', function() {
                var q = $(this).val().toLowerCase().trim();
                if (q.length < 2) { $helpGrid.removeClass('hidden'); $inlineResults.removeClass('active').html(''); return; }
                var matches = faqData.filter(function(i) { return i.title.toLowerCase().includes(q) || i.content.toLowerCase().includes(q); });
                $helpGrid.addClass('hidden');
                if (matches.length === 0) {
                    $inlineResults.html('<div class="eps-card" style="text-align:center;padding:40px;"><span class="dashicons dashicons-search" style="font-size:40px;color:#9ca3af;"></span><p style="margin:16px 0 0;color:#6b7280;">No results for "<strong>'+q+'</strong>"</p></div>').addClass('active');
                } else {
                    var html = '<a href="#" class="eps-back-to-help" id="eps-back-to-help"><span class="dashicons dashicons-arrow-left-alt"></span> Back to all topics</a><p style="color:#6b7280;margin-bottom:16px;">'+matches.length+' result(s) for "<strong>'+q+'</strong>"</p>';
                    matches.forEach(function(i) { html += '<a href="'+(i.url||'#')+'" class="eps-result-card"'+(i.url&&i.url.startsWith('http')?' target="_blank"':'')+'><h4>'+i.title+'</h4><p>'+i.content+'</p>'+(i.url?'<span class="eps-result-link"><span class="dashicons dashicons-external"></span> View more</span>':'')+'</a>'; });
                    $inlineResults.html(html).addClass('active');
                }
            });
            $(document).on('click', '#eps-back-to-help', function(e) { e.preventDefault(); $search.val(''); $helpGrid.removeClass('hidden'); $inlineResults.removeClass('active').html(''); });
            $('#eps-support-form').on('submit', function(e) {
                e.preventDefault();
                var $btn = $(this).find('button[type="submit"]'), $status = $('#eps-support-status');
                $btn.prop('disabled', true); $status.text('Sending...').removeClass('success error');
                $.post(epsData.ajaxUrl, $(this).serialize() + '&action=eps_send_support', function(r) {
                    $btn.prop('disabled', false); $status.text(r.data.message).addClass(r.success ? 'success' : 'error');
                    if (r.success) $('#eps-support-form')[0].reset();
                    setTimeout(function() { $status.text(''); }, 5000);
                });
            });
        });
        </script>
        <?php
    }

    public function ajax_clear_log() { check_ajax_referer( 'eps_ajax_nonce', 'nonce' ); if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error(); EPS_Audit_Log::clear_log(); wp_send_json_success(); }
    public function ajax_export_log() { check_ajax_referer( 'eps_ajax_nonce', 'nonce' ); if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error(); wp_send_json_success( array( 'csv' => EPS_Audit_Log::export_to_csv(), 'filename' => 'eps-log-' . date( 'Y-m-d' ) . '.csv' ) ); }

    public function ajax_send_support() {
        check_ajax_referer( 'eps_support_nonce', 'eps_support_nonce' );
        $name = sanitize_text_field( $_POST['name'] ?? '' );
        $email = sanitize_email( $_POST['email'] ?? '' );
        $subject = sanitize_text_field( $_POST['subject'] ?? '' );
        $message = sanitize_textarea_field( $_POST['message'] ?? '' );
        if ( empty( $name ) || empty( $email ) || empty( $message ) ) wp_send_json_error( array( 'message' => 'Please fill all fields.' ) );
        $body = "Name: $name\nEmail: $email\nSubject: $subject\nSite: " . home_url() . "\nVersion: " . EPS_VERSION . " Lite\nWordPress: " . get_bloginfo( 'version' ) . "\n\nMessage:\n$message";
        $sent = wp_mail( self::SUPPORT_EMAIL, "[EPS Lite] $subject - $name", $body, array( "Reply-To: $email" ) );
        wp_send_json_success( array( 'message' => $sent ? 'Message sent! We\'ll respond within 24-48 hours.' : 'Failed to send.' ) );
    }
}
