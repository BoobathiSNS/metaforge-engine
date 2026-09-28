(function ($) {
    'use strict';

    // Bridge localized configurations for backwards and forwards compatibility
    var metaforgeOrderConfig = window.metaforgeOrderConfig || window.mfeOrderConfig || {};
    var mfeOrderConfig = metaforgeOrderConfig;

    $(document).ready(function () {
        var $list = $('#mfe-reorder-list');
        if (!$list.length) return;

        // Initialize Sortable.js
        var sortable = new Sortable($list[0], {
            animation: 150,
            handle: '.mfe-sortable-handle',
            ghostClass: 'sortable-ghost',
            onEnd: function () {
                // Show that changes were made but not saved?
                // For now we just let them click the Save button
            }
        });

        // Save Order Button
        $('#mfe-save-order-btn').on('click', function () {
            var $btn = $(this);
            var order = [];

            $list.find('.mfe-sortable-item').each(function () {
                order.push($(this).data('id'));
            });

            if (order.length === 0) return;

            // Visual feedback
            $btn.prop('disabled', true).addClass('loading').text('Saving...');

            $.ajax({
                url: mfeOrderConfig.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'metaforge_update_post_order',
                    nonce: mfeOrderConfig.nonce,
                    order: order
                },
                success: function (response) {
                    if (response.success) {
                        $btn.text('Saved!').addClass('mfe-btn-success');
                        $('<div class="mfe-notice-success"><p>Order saved successfully!</p></div>').appendTo('.mfe-wrap');
                        $(document).trigger('metaforge_notices_updated');
                        setTimeout(function () {
                            $btn.prop('disabled', false).removeClass('loading mfe-btn-success').html('<span class="dashicons dashicons-saved" style="margin-top:4px;"></span> Save Order');
                        }, 2000);
                    } else {
                        var errMsg = response.data && response.data.message ? response.data.message : 'Unknown error';
                        if (typeof window.mfeAlert === 'function') {
                            window.mfeAlert('Post Order', 'Error: ' + errMsg, 'error');
                        } else {
                            alert('Error: ' + errMsg);
                        }
                        $btn.prop('disabled', false).removeClass('loading').html('<span class="dashicons dashicons-saved" style="margin-top:4px;"></span> Save Order');
                    }
                },
                error: function () {
                    if (typeof window.mfeAlert === 'function') {
                        window.mfeAlert('Post Order', 'Server error occurred while saving.', 'error');
                    } else {
                        alert('Server error occurred while saving.');
                    }
                    $btn.prop('disabled', false).removeClass('loading').html('<span class="dashicons dashicons-saved" style="margin-top:4px;"></span> Save Order');
                }
            });
        });
    });

})(jQuery);
