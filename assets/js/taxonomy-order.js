(function ($) {
    'use strict';

    // Bridge localized configurations for backwards and forwards compatibility
    var metaforgeTaxOrderConfig = window.metaforgeTaxOrderConfig || window.mfeTaxOrderConfig || {};
    var mfeTaxOrderConfig = metaforgeTaxOrderConfig;

    $(document).ready(function () {
        var $list = $('#mfe-term-reorder-list');
        if (!$list.length) return;

        new Sortable($list[0], {
            animation: 150,
            handle: '.mfe-sortable-handle',
            ghostClass: 'sortable-ghost',
        });

        $('#mfe-save-term-order-btn').on('click', function () {
            var $btn     = $(this);
            var taxonomy = $btn.data('taxonomy');
            var order    = [];

            $list.find('.mfe-sortable-item').each(function () {
                order.push($(this).data('id'));
            });

            if (!order.length) return;

            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update" style="margin-top:4px;"></span> Saving...');

            $.ajax({
                url:  mfeTaxOrderConfig.ajaxUrl,
                type: 'POST',
                data: { action: 'metaforge_save_term_order', nonce: mfeTaxOrderConfig.nonce, taxonomy: taxonomy, order: order },
                success: function (response) {
                    if (response.success) {
                        $btn.html('<span class="dashicons dashicons-yes" style="margin-top:4px;"></span> Saved!');
                        $('<div class="mfe-notice-success"><p>Order saved successfully!</p></div>').appendTo('.mfe-wrap');
                        $(document).trigger('metaforge_notices_updated');
                        setTimeout(function () {
                            $btn.prop('disabled', false).html('<span class="dashicons dashicons-saved" style="margin-top:4px;"></span> Save Order');
                        }, 2500);
                    } else {
                        var errMsg = (response.data && response.data.message) || 'Unknown error.';
                        if (typeof window.mfeAlert === 'function') {
                            window.mfeAlert('Taxonomy Order', 'Error: ' + errMsg, 'error');
                        } else {
                            alert('Error: ' + errMsg);
                        }
                        $btn.prop('disabled', false).html('<span class="dashicons dashicons-saved" style="margin-top:4px;"></span> Save Order');
                    }
                },
                error: function () {
                    if (typeof window.mfeAlert === 'function') {
                        window.mfeAlert('Taxonomy Order', 'Server error. Please try again.', 'error');
                    } else {
                        alert('Server error. Please try again.');
                    }
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-saved" style="margin-top:4px;"></span> Save Order');
                }
            });
        });
    });

})(jQuery);
