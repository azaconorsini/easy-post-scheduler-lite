/**
 * Easy Post Scheduler - Admin JS
 * @version 2.0.1
 */
(function($) {
    'use strict';

    var EPS = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            // Clear scheduling
            $(document).on('click', '#eps-clear-all', this.clearScheduling);
            
            // Audit log actions
            $(document).on('click', '#eps-clear-log', this.clearLog);
            $(document).on('click', '#eps-export-log', this.exportLog);
            
            // Support form
            $(document).on('submit', '#eps-support-form', this.sendSupport);
            
            // Pro feature block (Lite only)
            if (typeof epsData !== 'undefined' && !epsData.isPro) {
                $(document).on('click', '.eps-locked input, .eps-card-locked input, .eps-card-locked button', this.blockProFeature);
            }
        },

        clearScheduling: function(e) {
            e.preventDefault();
            
            // Clear all date/time inputs
            $('#eps_publish_date, #eps_publish_time, #eps_expire_date, #eps_expire_time').val('');
            
            // Remove scheduled info displays
            $('.eps-scheduled-info').fadeOut(300, function() {
                $(this).remove();
            });
            
            // Visual feedback
            var $btn = $(this);
            var originalHtml = $btn.html();
            $btn.html('<span class="dashicons dashicons-yes"></span> <span>Cleared!</span>').prop('disabled', true);
            
            setTimeout(function() {
                $btn.html(originalHtml).prop('disabled', false);
            }, 1500);
        },

        clearLog: function(e) {
            e.preventDefault();
            
            if (!confirm(epsData.i18n.confirmClear)) {
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true);

            $.post(epsData.ajaxUrl, {
                action: 'eps_clear_log',
                nonce: epsData.nonce
            }, function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    $btn.prop('disabled', false);
                }
            });
        },

        exportLog: function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            $btn.prop('disabled', true);

            $.post(epsData.ajaxUrl, {
                action: 'eps_export_log',
                nonce: epsData.nonce
            }, function(response) {
                if (response.success) {
                    var blob = new Blob([response.data.csv], { type: 'text/csv;charset=utf-8;' });
                    var link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = response.data.filename;
                    link.click();
                }
                $btn.prop('disabled', false);
            });
        },

        sendSupport: function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $btn = $form.find('button[type="submit"]');
            var $status = $('#eps-support-status');
            
            $btn.prop('disabled', true);
            $status.text('Sending...').css('color', '#64748b');

            $.post(epsData.ajaxUrl, $form.serialize() + '&action=eps_send_support', function(response) {
                $status.text(response.data.message).css('color', response.success ? '#16a34a' : '#dc2626');
                $btn.prop('disabled', false);
                
                if (response.success) {
                    $form[0].reset();
                }
                
                setTimeout(function() {
                    $status.text('');
                }, 5000);
            });
        },

        blockProFeature: function(e) {
            e.preventDefault();
            alert(epsData.i18n.proRequired);
        }
    };

    $(document).ready(function() {
        EPS.init();
    });

})(jQuery);
