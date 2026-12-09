jQuery(document).ready(function ($) {
    // Bridge localized configurations for backwards and forwards compatibility
    window.metaforgeFieldConfig = window.metaforgeFieldConfig || window.mfeFieldConfig || {};
    window.mfeFieldConfig = window.metaforgeFieldConfig;
    var mfeFieldConfig = window.metaforgeFieldConfig;
    var metaforgeFieldConfig = window.metaforgeFieldConfig;

    // --- NOTICES CLOSE & AUTO DISMISS -----------------------------------------
    function mfeDismissNoticeElement($notice) {
        if (!$notice || !$notice.length || $notice.data('mfe-dismissing')) {
            return;
        }
        $notice.data('mfe-dismissing', true);

        if ($notice.hasClass('mfe-notice-success')) {
            $notice.css({
                'transition': 'all 0.35s ease',
                'transform': 'translateY(40px)',
                'opacity': '0'
            });
            setTimeout(function () {
                $notice.remove();
            }, 350);
        } else {
            $notice.slideUp(300, function () {
                $notice.remove();
            });
        }
    }
    window.mfeDismissNoticeElement = window.mfeDismissNoticeElement || mfeDismissNoticeElement;

    function mfeApplyNoticeDismiss($notices) {
        if (!$notices || !$notices.length) {
            return;
        }
        $notices.each(function () {
            var $notice = $(this);
            if ($notice.hasClass('mfe-dismissible-applied')) {
                return;
            }
            $notice.addClass('mfe-dismissible-applied');

            // Prepend a nice icon based on the notice class if not present
            if ($notice.find('.mfe-notice-icon').length === 0) {
                var iconClass = 'dashicons-info';
                if ($notice.hasClass('mfe-notice-success')) {
                    iconClass = 'dashicons-yes';
                } else if ($notice.hasClass('mfe-notice-error')) {
                    iconClass = 'dashicons-dismiss';
                } else if ($notice.hasClass('mfe-notice-warning')) {
                    iconClass = 'dashicons-warning';
                }

                var $icon = $('<span class="dashicons ' + iconClass + ' mfe-notice-icon" style="margin-right:10px; font-size:20px; width:20px; height:20px; display:inline-flex; align-items:center; justify-content:center; vertical-align:middle; flex-shrink:0;"></span>');
                $notice.prepend($icon);
                var $p = $notice.find('p');
                if ($p.length > 0) {
                    $p.css({
                        'margin': '0',
                        'line-height': '1.5'
                    });
                }
            }

            // Add a close button if not present
            var $closeBtn = $notice.find('.mfe-notice-close');
            if ($closeBtn.length === 0) {
                $closeBtn = $('<button type="button" class="mfe-notice-close" aria-label="Dismiss notice">&times;</button>');
                $notice.append($closeBtn);
            }
            if (!$notice.hasClass('mfe-notice-success')) {
                $notice.css('position', 'relative');
            }
            $notice.css('padding-right', '40px');

            $closeBtn.off('click.mfeNotice').on('click.mfeNotice', function (e) {
                e.preventDefault();
                e.stopPropagation();
                window.mfeDismissNoticeElement($notice);
            });

            // Auto close after 4 seconds for success toast, 10 seconds for others
            var duration = $notice.hasClass('mfe-notice-success') ? 4000 : 10000;
            var autoDismissTimer = setTimeout(function () {
                if ($notice.is(':visible')) {
                    window.mfeDismissNoticeElement($notice);
                }
            }, duration);

            // Pause auto-dismiss timer on hover
            $notice.off('mouseenter.mfeNotice mouseleave.mfeNotice')
                .on('mouseenter.mfeNotice', function () {
                    clearTimeout(autoDismissTimer);
                })
                .on('mouseleave.mfeNotice', function () {
                    clearTimeout(autoDismissTimer);
                    autoDismissTimer = setTimeout(function () {
                        if ($notice.is(':visible')) {
                            window.mfeDismissNoticeElement($notice);
                        }
                    }, 2000);
                });
        });
    }
    window.mfeApplyNoticeDismiss = window.mfeApplyNoticeDismiss || mfeApplyNoticeDismiss;

    // Delegated click handler so clicking .mfe-notice-close always works
    $(document).off('click.mfeGlobalNoticeClose', '.mfe-notice-close')
        .on('click.mfeGlobalNoticeClose', '.mfe-notice-close', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $notice = $(this).closest('.mfe-notice-success, .mfe-notice-error, .mfe-notice-warning');
            if ($notice.length) {
                window.mfeDismissNoticeElement($notice);
            }
        });

    // Apply to existing notices on page load
    window.mfeApplyNoticeDismiss($('.mfe-notice-success, .mfe-notice-error, .mfe-notice-warning'));

    // Support dynamically injected notices
    $(document).on('metaforge_notices_updated', function () {
        window.mfeApplyNoticeDismiss($('.mfe-notice-success, .mfe-notice-error, .mfe-notice-warning'));
    });

    // Clean ?saved=1 from URL so refresh doesn't keep showing the message
    try {
        if (window.history && window.history.replaceState && window.location.search.indexOf('saved=') !== -1) {
            var cleanUrl = window.location.href.replace(/([&?])saved=[^&]+(&|$)/, function (match, p1, p2) {
                return p2 === '&' ? p1 : '';
            }).replace(/[?&]$/, '');
            if (cleanUrl !== window.location.href) {
                window.history.replaceState({}, document.title, cleanUrl);
            }
        }
    } catch (e) {
        // Safe failover
    }

    // --- ICON PICKER QUICK SELECT DELEGATED HANDLER -------------------------
    $(document).on('change', '.mfe-icon-quick-select', function () {
        var val = $(this).val();
        var $wrap = $(this).closest('.mfe-icon-picker-wrap');
        $wrap.find('.mfe-icon-input').val(val).trigger('change');
        $wrap.find('.mfe-icon-preview .dashicons').attr('class', 'dashicons ' + val);
    });

    // --- RELOCATE WORDPRESS NOTICES OUT OF FLEX TOP-BAR ---
    var relocateMfeNotices = function () {
        var $topBarNotices = $('.mfe-wrap .mfe-top-bar .notice, .mfe-wrap .mfe-top-bar div.error, .mfe-wrap .mfe-top-bar div.updated, .mfe-wrap .mfe-top-bar div.notice');
        if ($topBarNotices.length > 0) {
            if ($('.mfe-nav-header').length > 0) {
                $('.mfe-nav-header').after($topBarNotices);
            } else {
                $('.mfe-wrap').prepend($topBarNotices);
            }
        }
    };

    // Prepend a hidden heading so WordPress core JS targets it instead of headers inside the flex bar
    if ($('.mfe-wrap .screen-reader-text').length === 0) {
        $('.mfe-wrap').prepend('<h2 class="screen-reader-text" style="display:none !important;"></h2>');
    }

    // Run relocation immediately and with delayed timeouts to prevent race conditions
    relocateMfeNotices();
    setTimeout(relocateMfeNotices, 50);
    setTimeout(relocateMfeNotices, 150);


    /**
     * field.js - MetaForge Field Runtime
     * Handles field interactions (Repeaters, Images, Color, Conditions)
     * at both Post Edit screen and Builder preview.
     */

    // --- SHARED HELPERS (Attached to window for global access) ---------

    /**
     * smooth sortable initialization helper
     */
    window.mfeInitSortable = function (el, options) {
        options = options || {};
        if (!el || typeof Sortable === 'undefined') return;

        var defaults = {
            animation: 150,
            handle: '.mfe-row-drag-handle',
            filter: 'input, textarea, select, button, a, .mfe-range-slider, .mfe-range-input, .mfe-action-btn',
            preventOnFilter: false,
            ghostClass: 'mfe-sortable-ghost',
            dragClass: 'mfe-sortable-drag',
            fallbackOnBody: true,
            swapThreshold: 0.65
        };

        return new Sortable(el, $.extend(defaults, options));
    };

    /**
     * Custom Confirm Modal Helper
     */
    function mfeEnsureModal() {
        if (!$('#mfe-confirm-modal').length) {
            $('body').append(
                '<div id="mfe-confirm-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:999999; align-items:center; justify-content:center;">' +
                '<div style="background:#fff; border-radius:8px; width:440px; max-width:90%; box-shadow:0 10px 25px rgba(0,0,0,0.2); overflow:hidden; font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Oxygen-Sans,Ubuntu,Cantarell,\'Helvetica Neue\',sans-serif;">' +
                '<div style="padding:20px; text-align:center;">' +
                '<div id="mfe-confirm-icon-wrap" style="width:48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 15px;">' +
                '<span id="mfe-confirm-icon" class="dashicons" style="font-size:24px; width:24px; height:24px;"></span>' +
                '</div>' +
                '<h3 id="mfe-confirm-title" style="margin:0 0 10px; font-size:18px; color:#1f2937; font-weight:600;"></h3>' +
                '<p id="mfe-confirm-text" style="margin:0; color:#4b5563; font-size:14px; line-height:1.5; white-space:pre-line; text-align:left;"></p>' +
                '<input type="text" id="mfe-confirm-input" style="display:none; width:100%; margin-top:15px; padding:8px 12px; border:1px solid #d1d5db; border-radius:4px; font-size:14px;">' +
                '</div>' +
                '<div style="background:#f9fafb; padding:15px 20px; display:flex; justify-content:center; gap:10px; border-top:1px solid #e5e7eb;">' +
                '<button id="mfe-confirm-cancel" style="background:#fff; border:1px solid #d1d5db; color:#374151; padding:6px 14px; border-radius:4px; cursor:pointer; font-size:13px; font-weight:500;">Cancel</button>' +
                '<button id="mfe-confirm-ok" style="padding:6px 14px; border-radius:4px; cursor:pointer; font-size:13px; font-weight:500; border:none; color:#fff;"></button>' +
                '</div>' +
                '</div>' +
                '</div>'
            );
        }
    }

    /**
     * Custom Confirm Modal
     */
    window.mfeConfirm = function (title, text, confirmText, isDanger, callback, promptValue, cancelCallback) {
        promptValue = (promptValue === undefined) ? null : promptValue;
        cancelCallback = cancelCallback || null;

        mfeEnsureModal();

        var modal = $('#mfe-confirm-modal');
        var inputField = $('#mfe-confirm-input');

        $('#mfe-confirm-cancel').show();
        $('#mfe-confirm-title').text(title);
        $('#mfe-confirm-text').text(text);
        $('#mfe-confirm-ok').text(confirmText || 'OK');

        if (promptValue !== null) {
            inputField.val(promptValue).show();
            setTimeout(function () { inputField.focus().select(); }, 50);
        } else {
            inputField.hide().val('');
        }

        if (isDanger) {
            var dangerIcon = (typeof isDanger === 'string') ? isDanger : 'dashicons-warning';
            $('#mfe-confirm-icon-wrap').css({ background: '#fee2e2', color: '#ef4444' });
            $('#mfe-confirm-icon').attr('class', 'dashicons ' + dangerIcon);
            $('#mfe-confirm-ok').css({ background: '#ef4444' });
        } else {
            $('#mfe-confirm-icon-wrap').css({ background: '#dcfce7', color: '#10b981' });
            $('#mfe-confirm-icon').attr('class', 'dashicons dashicons-admin-page');
            $('#mfe-confirm-ok').css({ background: '#10b981' });
        }

        modal.css('display', 'flex');

        $('#mfe-confirm-cancel').off('click').on('click', function () {
            modal.hide();
            if (typeof cancelCallback === 'function') cancelCallback();
        });

        $('#mfe-confirm-ok').off('click').on('click', function () {
            var val = inputField.val();
            modal.hide();
            if (typeof callback === 'function') callback(val);
        });

        inputField.off('keydown').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#mfe-confirm-ok').click();
            }
        });
    };

    /**
     * Custom Alert Modal
     * Replaces standard browser window.alert with a polished MetaForge modal
     */
    window.mfeAlert = function (title, text, type, callback) {
        if (text === undefined || text === null) {
            text = title;
            title = 'MetaForge Engine';
        }
        if (typeof type === 'function') {
            callback = type;
            type = 'info';
        }
        type = type || 'info';

        mfeEnsureModal();

        var modal = $('#mfe-confirm-modal');
        var inputField = $('#mfe-confirm-input');

        $('#mfe-confirm-cancel').hide();
        $('#mfe-confirm-title').text(title);
        $('#mfe-confirm-text').text(text);
        $('#mfe-confirm-ok').text('OK');
        inputField.hide().val('');

        var iconWrap = $('#mfe-confirm-icon-wrap');
        var icon = $('#mfe-confirm-icon');
        var okBtn = $('#mfe-confirm-ok');

        if (type === 'error') {
            iconWrap.css({ background: '#fee2e2', color: '#ef4444' });
            icon.attr('class', 'dashicons dashicons-dismiss');
            okBtn.css({ background: '#ef4444' });
        } else if (type === 'warning') {
            iconWrap.css({ background: '#fef3c7', color: '#d97706' });
            icon.attr('class', 'dashicons dashicons-warning');
            okBtn.css({ background: '#d97706' });
        } else if (type === 'success') {
            iconWrap.css({ background: '#dcfce7', color: '#10b981' });
            icon.attr('class', 'dashicons dashicons-yes-alt');
            okBtn.css({ background: '#10b981' });
        } else {
            iconWrap.css({ background: '#eff6ff', color: '#3b82f6' });
            icon.attr('class', 'dashicons dashicons-info-outline');
            okBtn.css({ background: '#2563eb' });
        }

        modal.css('display', 'flex');
        okBtn.focus();

        okBtn.off('click').on('click', function () {
            modal.hide();
            $('#mfe-confirm-cancel').show();
            $(document).off('keydown.mfeAlert');
            if (typeof callback === 'function') callback();
        });

        // Close on ESC or Enter
        $(document).off('keydown.mfeAlert').on('keydown.mfeAlert', function (e) {
            if (e.key === 'Escape' || e.key === 'Enter') {
                $(document).off('keydown.mfeAlert');
                okBtn.click();
            }
        });
    };

    // Redirect native window.alert to custom mfeAlert on MetaForge pages
    var _origAlert = window.alert;
    window.alert = function (message) {
        if (typeof window.mfeAlert === 'function') {
            window.mfeAlert('Notice', message, 'info');
        } else if (typeof _origAlert === 'function') {
            _origAlert(message);
        }
    };

    // --- COLOR PICKER (WordPress Iris Engine) -------------------------------
    function mfeInitColorPickers($scope) {
        $scope = $scope || $(document);
        if (typeof $.fn.wpColorPicker !== 'function') return;

        $scope.find('input.mfe-color-picker').each(function () {
            var $input = $(this);
            if ($input.closest('.wp-picker-container').length) return;
            if ($input.closest('.mfe-repeater-template, .mfe-flexible-template, template').length) return;

            var defaultColor = $input.data('default-color') || '#ffffff';

            $input.wpColorPicker({
                defaultColor: defaultColor,
                palettes: ['#ffffff', '#000000', '#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#64748b'],
                change: function (event, ui) {
                    var hex = ui.color.toString();
                    $input.val(hex).trigger('input').trigger('change');
                    $input.closest('.wp-picker-container').find('.wp-color-result').css('background-color', hex);
                },
                clear: function () {
                    $input.val('').trigger('input').trigger('change');
                    $input.closest('.wp-picker-container').find('.wp-color-result').css('background-color', '');
                }
            });

            var $container = $input.closest('.wp-picker-container');

            // Ensure picker is closed on initial load
            $container.removeClass('wp-picker-active');
            $container.find('.wp-picker-input-wrap').addClass('hidden');
            $container.find('.wp-picker-holder').hide();

            // Render initial swatch color only when value is non-empty (preserve cleared state)
            var initColor = ($input.val() || '').trim();
            if (initColor) {
                $container.find('.wp-color-result').css('background-color', initColor);
            } else {
                $container.find('.wp-color-result').css('background-color', '');
            }

            // Sync swatch button when user edits input text directly
            $input.on('input change', function () {
                var val = $(this).val();
                if (val && /^#[0-9a-fA-F]{3,6}$/.test(val)) {
                    $input.closest('.wp-picker-container').find('.wp-color-result').css('background-color', val);
                } else if (!val) {
                    $input.closest('.wp-picker-container').find('.wp-color-result').css('background-color', '');
                }
            });
        });
    }

    // Initialize on load
    mfeInitColorPickers();

    // Re-initialize on repeater row added
    $(document).on('mfe:row-added', function (e, $row) {
        mfeInitColorPickers($row || $(document));
    });

    // Smart flip, position and ancestor elevation for color picker popup
    $(document).on('click', '.mfe-color-picker-wrap .wp-color-result', function () {
        var $btn = $(this);
        var $container = $btn.closest('.wp-picker-container');
        var $ancestors = $btn.parents(
            '.mfe-field-accordion, .mfe-accordion-body, .mfe-group-card, .mfe-group-body, .mfe-group-wrap, ' +
            '.mfe-tab-panel, .mfe-tab-panels-wrap, .mfe-fc-row, .mfe-fc-row-body, .mfe-flexible-content-field, ' +
            '.mfe-repeater, .mfe-table-wrap, .mfe-repeater-row, .mfe-repeater-row-layout-row, ' +
            '.mfe-row-cell-field, .mfe-table-cell-field, .mfe-repeater-row-fields, .mfe-repeater-row-fields-wrapper, ' +
            '.mfe-condition-watcher, .mfe-field, .mfe-color-picker-wrap, .postbox, .inside'
        );

        setTimeout(function () {
            if ($container.hasClass('wp-picker-active') || $container.find('.wp-picker-holder:visible').length) {
                $('.mfe-has-active-picker, .mfe-row-has-active-picker').removeClass('mfe-has-active-picker mfe-row-has-active-picker');
                $ancestors.addClass('mfe-has-active-picker mfe-row-has-active-picker');

                var containerEl = $container[0];
                var rect = containerEl.getBoundingClientRect();
                var pickerHeight = 240;
                var pickerWidth = 260;
                var spaceBelow = window.innerHeight - rect.bottom;
                var spaceAbove = rect.top;

                // Smart flip-up if tight below and room above
                if (spaceBelow < pickerHeight && spaceAbove > pickerHeight) {
                    $container.addClass('mfe-picker-flip-up');
                } else {
                    $container.removeClass('mfe-picker-flip-up');
                    var $holder = $container.find('.wp-picker-holder:visible');
                    if ($holder.length) {
                        var holderRect = $holder[0].getBoundingClientRect();
                        if (holderRect.bottom > window.innerHeight) {
                            window.scrollBy({
                                top: holderRect.bottom - window.innerHeight + 24,
                                behavior: 'smooth'
                            });
                        }
                    }
                }

                // Horizontal smart alignment (right align if near viewport or container right edge)
                var $boundsEl = $btn.closest('.mfe-layout-table, .mfe-table-wrap, .edit-post-meta-boxes-main, .mfe-wrap');
                var boundsRect = $boundsEl.length ? $boundsEl[0].getBoundingClientRect() : null;
                var rightLimit = boundsRect ? Math.min(window.innerWidth, boundsRect.right) : window.innerWidth;
                if (rect.left + pickerWidth > rightLimit) {
                    $container.addClass('mfe-picker-align-right');
                } else {
                    $container.removeClass('mfe-picker-align-right');
                }
            } else {
                $container.removeClass('mfe-picker-flip-up mfe-picker-align-right');
                $ancestors.removeClass('mfe-has-active-picker mfe-row-has-active-picker');
            }
        }, 30);
    });

    // Close color picker popup when clicking outside (ACF behavior)
    $(document).on('mousedown touchstart', function (e) {
        if (!$(e.target).closest('.wp-picker-container').length) {
            $('.mfe-has-active-picker, .mfe-row-has-active-picker').removeClass('mfe-has-active-picker mfe-row-has-active-picker');
            $('.wp-picker-container.wp-picker-active').each(function () {
                var $container = $(this);
                var $input = $container.find('input.mfe-color-picker');
                if ($input.length && typeof $input.wpColorPicker === 'function') {
                    $input.wpColorPicker('close');
                }
                $container.removeClass('wp-picker-active mfe-picker-flip-up mfe-picker-align-right');
                $container.find('.wp-picker-input-wrap').addClass('hidden');
                $container.find('.wp-picker-holder').hide();
            });
        }
    });

    // --- DATE / TIME PICKER (Auto-open browser calendar on click) -----------
    $(document).on('click', 'input.mfe-datetime-input', function () {
        if (typeof this.showPicker === 'function') {
            try {
                this.showPicker();
            } catch (err) {
                // Browser security restriction or not supported
            }
        }
    });

    // --- RANGE / SLIDER FIELD HANDLERS ---------------------------------------
    window.mfeInitRangeSliders = function ($scope) {
        $scope = $scope || $(document);
        $scope.find('.mfe-range-slider').each(function () {
            var $slider = $(this);
            var min = parseFloat($slider.attr('min'));
            if (isNaN(min)) min = 0;
            var max = parseFloat($slider.attr('max'));
            if (isNaN(max)) max = 100;
            var val = $slider.attr('value');
            if (val === undefined || val === null || val === '') {
                val = $slider.val();
            }
            if (val === undefined || val === null || val === '' || isNaN(parseFloat(val))) {
                val = min;
            }
            this.value = val;
            $slider.val(val);
            var $wrap = $slider.closest('.mfe-range-input, .mfe-range-wrap');
            $wrap.find('.mfe-range-num').text(val);
            $wrap.find('.mfe-range-num-input').val(val);
        });
    };

    // Initialize on load
    mfeInitRangeSliders();

    // Re-initialize on repeater/flexible row added
    $(document).on('mfe:row-added', function (e, $row) {
        mfeInitRangeSliders($row || $(document));
    });

    // Delegated real-time drag/slide sync
    $(document).on('input change', '.mfe-range-slider', function () {
        var val = $(this).val();
        var $wrap = $(this).closest('.mfe-range-input, .mfe-range-wrap');
        $wrap.find('.mfe-range-num').text(val);
        $wrap.find('.mfe-range-num-input').val(val);
        if (typeof window.metaforge_evaluate_conditions === 'function') {
            window.metaforge_evaluate_conditions(false);
        }
    });

    // Direct numeric input sync
    $(document).on('input change', '.mfe-range-num-input', function () {
        var val = $(this).val();
        var $wrap = $(this).closest('.mfe-range-input, .mfe-range-wrap');
        var $slider = $wrap.find('.mfe-range-slider');
        $slider.val(val);
        if ($slider.length && $slider[0]) {
            $slider[0].value = val;
        }
        $wrap.find('.mfe-range-num').text(val);
        if (typeof window.metaforge_evaluate_conditions === 'function') {
            window.metaforge_evaluate_conditions(false);
        }
    });

    // --- IMAGE UPLOAD -------------------------------------------------------
    var frame;
    $(document).on('click', '.mfe-image-field .mfe-upload-btn', function (e) {
        e.preventDefault();
        var wrapper = $(this).closest('.mfe-image-wrap');

        frame = wp.media({ title: 'Select Image', button: { text: 'Use this image' }, multiple: false });
        frame.on('select', function () {
            var att = frame.state().get('selection').first().toJSON();
            wrapper.find('.mfe-image-id').val(att.id).trigger('change');
            wrapper.removeClass('is-empty').addClass('has-value');

            var preview = wrapper.find('.mfe-image-preview');
            var img = preview.find('img');
            if (img.length) {
                img.attr('src', att.url);
            } else {
                preview.prepend('<img src="' + att.url + '" alt="">');
            }
        });
        frame.open();
    });

    $(document).on('click', '.mfe-image-field .mfe-remove-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var wrapper = $(this).closest('.mfe-image-wrap');
        wrapper.find('.mfe-image-id').val('').trigger('change');
        wrapper.removeClass('has-value').addClass('is-empty');
        wrapper.find('.mfe-image-preview img').remove();
    });

    // Clicking image preview thumbnail directly triggers upload/edit modal (ACF standard behavior)
    $(document).on('click', '.mfe-image-field .mfe-image-preview', function (e) {
        if ($(e.target).closest('.mfe-icon-btn').length) {
            return;
        }
        e.preventDefault();
        $(this).closest('.mfe-image-wrap').find('.mfe-upload-btn').first().trigger('click');
    });

    // --- FILE UPLOAD --------------------------------------------------------
    var fileFrame;
    $(document).on('click', '.mfe-file-wrap .mfe-select-media', function (e) {
        e.preventDefault();
        var $button = $(this);
        var $wrapper = $button.closest('.mfe-file-wrap');
        var title = $button.data('title') || 'Select File';
        var btnText = $button.data('button') || 'Use File';
        var type = $button.data('type') || '';

        fileFrame = wp.media({
            title: title,
            button: { text: btnText },
            multiple: false,
            library: type ? { type: type } : {}
        });

        fileFrame.on('select', function () {
            var att = fileFrame.state().get('selection').first().toJSON();
            $wrapper.find('.mfe-file-id').val(att.id).trigger('change');

            var $preview = $wrapper.find('.mfe-file-preview');
            var displayName = att.filename || att.title || 'File';
            $preview.html('<span class="dashicons dashicons-media-default mfe-file-icon"></span><a href="' + (att.url || '') + '" target="_blank" class="mfe-filename" rel="noopener noreferrer">' + displayName + '</a>')
                .removeClass('mfe-hidden').show();

            $wrapper.removeClass('is-empty').addClass('has-file');
            $button.addClass('mfe-hidden').hide();
            $wrapper.find('.mfe-remove-media').removeClass('mfe-hidden').show();
        });

        fileFrame.open();
    });

    $(document).on('click', '.mfe-file-wrap .mfe-remove-media', function (e) {
        e.preventDefault();
        var $button = $(this);
        var $wrapper = $button.closest('.mfe-file-wrap');

        $wrapper.find('.mfe-file-id').val('').trigger('change');
        $wrapper.find('.mfe-file-preview').addClass('mfe-hidden').hide().empty();

        $wrapper.removeClass('has-file').addClass('is-empty');
        $button.addClass('mfe-hidden').hide();
        $wrapper.find('.mfe-select-media').removeClass('mfe-hidden').show();
    });

    // --- LINK PICKER ---------------------------------------------------------
    $(document).on('click', '.mfe-link-select-btn', function () {
        var fieldWrap = $(this).closest('.mfe-link-field');
        var currentUrl = fieldWrap.find('.mfe-link-url').val();
        var currentText = fieldWrap.find('.mfe-link-text').val();
        var currentTarget = fieldWrap.find('.mfe-link-target').val();

        if (typeof wpLink !== 'undefined') {
            if (!$('#mfe-tmp-link-textarea').length) {
                $('body').append('<textarea id="mfe-tmp-link-textarea" style="display:none;"></textarea>');
            }
            var tmp = $('#mfe-tmp-link-textarea');
            tmp.val('');
            tmp[0].setSelectionRange(0, 0);
            wpLink.open('mfe-tmp-link-textarea');
            wpLink.textarea = tmp;
            if (currentUrl) $('#wp-link-url').val(currentUrl);
            if (currentText) $('#wp-link-text').val(currentText);
            $('#wp-link-target').prop('checked', currentTarget === '_blank');
            $(document).one('click', '#wp-link-submit', function () {
                var url = $('#wp-link-url').val();
                var text = $('#wp-link-text').val();
                var target = $('#wp-link-target').is(':checked') ? '_blank' : '';
                fieldWrap.find('.mfe-link-url').val(url).trigger('change');
                fieldWrap.find('.mfe-link-text').val(text).trigger('change');
                fieldWrap.find('.mfe-link-target').val(target).trigger('change');
                mfeLinkUpdatePreview(fieldWrap, url, text);
                wpLink.close();
            });
            return;
        }
        mfeLinkShowFallback(fieldWrap, currentUrl, currentText, currentTarget);
    });

    function mfeLinkShowFallback(fieldWrap, currentUrl, currentText, currentTarget) {
        window.mfeConfirm(
            'Enter Link URL',
            'Please enter the destination URL:',
            'Next',
            false,
            function (url) {
                if (url) {
                    window.mfeConfirm(
                        'Enter Link Text',
                        'Please enter the text to display for the link:',
                        'Next',
                        false,
                        function (text) {
                            window.mfeConfirm(
                                'Open in New Tab?',
                                'Should this link open in a new tab?',
                                'Yes',
                                false,
                                function () {
                                    fieldWrap.find('.mfe-link-url').val(url).trigger('change');
                                    fieldWrap.find('.mfe-link-text').val(text).trigger('change');
                                    fieldWrap.find('.mfe-link-target').val('_blank').trigger('change');
                                    mfeLinkUpdatePreview(fieldWrap, url, text);
                                },
                                null,
                                function () {
                                    fieldWrap.find('.mfe-link-url').val(url).trigger('change');
                                    fieldWrap.find('.mfe-link-text').val(text).trigger('change');
                                    fieldWrap.find('.mfe-link-target').val('').trigger('change');
                                    mfeLinkUpdatePreview(fieldWrap, url, text);
                                }
                            );
                        },
                        currentText || ''
                    );
                }
            },
            currentUrl || 'https://'
        );
    }

    function mfeLinkUpdatePreview(fieldWrap, url, text) {
        if (!url) return;
        var label = text || url;
        var display = fieldWrap.find('.mfe-link-display');

        display.html(
            '<div class="mfe-link-preview">'
            + '<span class="dashicons dashicons-admin-links"></span>'
            + '<span class="mfe-link-label">' + $('<span>').text(label).html() + '</span>'
            + '<a href="' + $('<span>').text(url).html() + '" target="_blank" class="mfe-link-url-text">' + $('<span>').text(url).html() + '</a>'
            + '<div class="mfe-link-actions">'
            + '<button type="button" class="mfe-link-select-btn" title="Edit Link"><span class="dashicons dashicons-edit"></span></button>'
            + '<button type="button" class="mfe-link-remove-btn" title="Remove Link"><span class="dashicons dashicons-no-alt"></span></button>'
            + '</div>'
            + '</div>'
        );
    }

    $(document).on('click', '.mfe-link-remove-btn', function () {
        var fieldWrap = $(this).closest('.mfe-link-field');
        fieldWrap.find('.mfe-link-url, .mfe-link-text, .mfe-link-target').val('').trigger('change');
        var display = fieldWrap.find('.mfe-link-display');
        display.html('<button type="button" class="button mfe-link-select-btn">Select Link</button>');
    });

    // --- REPEATER (Runtime) ------------------------------------------------
    function getRowsContainer(repeater) {
        var rowsContainer = repeater.children('.mfe-repeater-rows');
        if (!rowsContainer.length) {
            rowsContainer = repeater.children('.mfe-table-wrap').children('.mfe-repeater-rows');
        }
        if (!rowsContainer.length) {
            rowsContainer = repeater.find('> .mfe-repeater-rows, > .mfe-table-wrap > .mfe-repeater-rows');
        }
        if (!rowsContainer.length) {
            rowsContainer = repeater.find('.mfe-repeater-rows').first();
        }
        return rowsContainer;
    }

    function getTemplateContainer(repeater) {
        var templateContainer = repeater.children('.mfe-repeater-template');
        if (!templateContainer.length) {
            templateContainer = repeater.children('.mfe-table-wrap').children('.mfe-repeater-template');
        }
        if (!templateContainer.length) {
            templateContainer = repeater.find('.mfe-repeater-template').first();
        }
        return templateContainer;
    }

    function getDirectRows(repeater) {
        var repeaterName = repeater.data('repeater-name');
        var rows = getRowsContainer(repeater).children('.mfe-repeater-row');
        if (repeaterName) {
            var owned = rows.filter('[data-repeater-owner="' + repeaterName + '"]');
            if (owned.length) return owned;
        }
        return rows;
    }

    function mfeReplaceIndexedAttributes($scope, pattern, newIndex) {
        if (!pattern) return;
        $scope.find('[name], [data-tpl-name]').each(function () {
            var $el = $(this);
            var nm = $el.attr('name');
            if (nm) $el.attr('name', nm.replace(pattern, '$1[' + newIndex + ']'));
            var tplNm = $el.attr('data-tpl-name');
            if (tplNm) $el.attr('data-tpl-name', tplNm.replace(pattern, '$1[' + newIndex + ']'));
        });
    }

    function reindexRows(repeater) {
        var repeaterName = repeater.data('repeater-name');
        var rows = getDirectRows(repeater);
        var isTable = repeater.hasClass('mfe-layout-table');
        var pattern = null;
        if (repeaterName) {
            var escaped = String(repeaterName).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            pattern = new RegExp('(\\[' + escaped + '\\])\\[(?:\\d+|__INDEX__)\\]');
        }
        rows.each(function (newIndex) {
            var row = $(this);
            row.attr('data-row-index', newIndex);
            // ONLY update index badge inside the direct handle of this row
            row.children('.mfe-repeater-row-handle').find('.mfe-row-index').text(newIndex + 1);
            mfeReplaceIndexedAttributes(row, pattern, newIndex);
        });
        // In table layout always keep remove button visible (no single-row auto-hide)
        var allowEmpty = repeater.data('allow-empty') == 1 || repeater.hasClass('mfe-allow-empty');
        if (!isTable && !allowEmpty) {
            rows.length <= 1 ? rows.first().find('.mfe-remove-row').hide() : rows.find('.mfe-remove-row').show();
        } else {
            rows.find('.mfe-remove-row').show();
        }
    }

    $(document).on('click', '.mfe-add-row', function (e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        var $btn = $(this);
        var scrollX = window.pageXOffset || document.documentElement.scrollLeft || 0;
        var scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
        var repeater = $(this).closest('.mfe-repeater');
        var repeaterName = repeater.data('repeater-name');
        var rowsContainer = getRowsContainer(repeater);
        var templateContainer = getTemplateContainer(repeater);
        var templateRow = templateContainer.children('.mfe-repeater-row[data-repeater-owner="' + repeaterName + '"]').first();

        if (!templateRow.length) {
            templateRow = templateContainer.children('.mfe-repeater-row').first();
        }
        if (!templateRow.length) return;

        var newIndex = getDirectRows(repeater).length;
        var newRow = templateRow.clone(false);

        newRow.find('[data-tpl-name]').each(function () {
            // Preserve data-tpl-name inside any nested repeater or flexible template
            if ($(this).closest('.mfe-repeater-template, .mfe-flexible-template, template').length) {
                return;
            }
            $(this).attr('name', $(this).attr('data-tpl-name')).removeAttr('data-tpl-name');
        });

        newRow.attr('data-row-index', newIndex);
        newRow.children('.mfe-repeater-row-handle').find('.mfe-row-index').text(newIndex + 1);

        if (repeaterName) {
            var escaped = String(repeaterName).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            var pattern = new RegExp('(\\[' + escaped + '\\])\\[(?:\\d+|__INDEX__)\\]');
            mfeReplaceIndexedAttributes(newRow, pattern, newIndex);
        }

        // Ensure newly added row is expanded and visible
        newRow.removeClass('mfe-row-collapsed');
        var isTable = repeater.hasClass('mfe-layout-table');
        if (isTable) {
            newRow.find('.mfe-row-table-summary').hide();
            newRow.find('.mfe-repeater-row-fields-wrapper').show();
        } else {
            newRow.children('.mfe-repeater-row-fields-wrapper').show();
        }
        setMfeCollapsedState(newRow, false);

        rowsContainer.append(newRow);
        mfeInitRangeSliders(newRow);
        repeater.find('.mfe-repeater-empty-message').addClass('mfe-hidden').hide();
        reindexRows(repeater);
        mfeInitRepeaterSortables();
        $(document).trigger('mfe:row-added', [newRow]);
        var $parentForm = repeater.closest('form');
        if ($parentForm.length && typeof syncMfePostJson === 'function') {
            syncMfePostJson($parentForm);
        }

        // Maintain scroll position to prevent jarring jumps
        window.scrollTo(scrollX, scrollY);

        setTimeout(function () {
            if (typeof window.metaforge_evaluate_conditions === 'function') {
                window.metaforge_evaluate_conditions(false);
            }
        }, 60);

        return false;
    });

    $(document).on('click', '.mfe-remove-row', function () {
        // Prevent deleting the template row!
        if ($(this).closest('.mfe-repeater-template').length) {
            return false;
        }
        var repeater = $(this).closest('.mfe-repeater');
        var allowEmpty = repeater.data('allow-empty') == 1 || repeater.hasClass('mfe-allow-empty');
        var directRows = getDirectRows(repeater);
        if (directRows.length <= 1 && !allowEmpty) return;
        var $parentForm = repeater.closest('form');
        var row = $(this).closest('.mfe-repeater-row');
        mfeDestroyAllWysiwyg(row);
        row.remove();
        reindexRows(repeater);
        if (getDirectRows(repeater).length === 0) {
            repeater.find('.mfe-repeater-empty-message').removeClass('mfe-hidden').slideDown(150);
        } else {
            repeater.find('.mfe-repeater-empty-message').addClass('mfe-hidden').hide();
        }
        if ($parentForm.length && typeof syncMfePostJson === 'function') {
            syncMfePostJson($parentForm);
        }
        setTimeout(function () { if (typeof window.metaforge_evaluate_conditions === 'function') window.metaforge_evaluate_conditions(); }, 60);
    });

    /**
     * Post Edit: Repeater Rows Sorting
     */
    window.mfeInitRepeaterSortables = function () {
        $('.mfe-repeater-rows').each(function () {
            if ($(this).data('sortable-initialized')) return;
            $(this).data('sortable-initialized', true);
            var stripper = $(this).closest('.mfe-repeater');
            mfeInitSortable(this, {
                handle: '.mfe-row-drag-handle',
                onStart: function (evt) {
                    var $repeater = $(evt.from).closest('.mfe-repeater');
                    mfeDestroyAllWysiwyg($repeater);
                },
                onEnd: function (evt) {
                    reindexRows(stripper);
                    if (typeof window.metaforge_evaluate_conditions === 'function') window.metaforge_evaluate_conditions();
                    var $repeater = $(evt.from).closest('.mfe-repeater');
                    mfeInitAllWysiwyg($repeater);
                    var $parentForm = stripper.closest('form');
                    if ($parentForm.length && typeof syncMfePostJson === 'function') {
                        syncMfePostJson($parentForm);
                    }
                }
            });
        });

        // Initialize Sortable on Flexible Content rows
        $('.mfe-fc-rows').each(function () {
            if ($(this).data('sortable-initialized')) return;
            $(this).data('sortable-initialized', true);
            var $container = $(this);
            mfeInitSortable(this, {
                handle: '.mfe-fc-row-header',
                onEnd: function () {
                    mfeReindexFlexibleRows($container);
                    var $parentForm = $container.closest('form');
                    if ($parentForm.length && typeof syncMfePostJson === 'function') {
                        syncMfePostJson($parentForm);
                    }
                }
            });
        });
    };
    mfeInitRepeaterSortables();

    function mfeSyncRepeaterEmptyMessages() {
        $('.mfe-repeater').each(function () {
            var $rep = $(this);
            if (getDirectRows($rep).length > 0) {
                $rep.find('.mfe-repeater-empty-message').addClass('mfe-hidden').hide();
            } else {
                $rep.find('.mfe-repeater-empty-message').removeClass('mfe-hidden').show();
            }
        });
    }
    mfeSyncRepeaterEmptyMessages();

    // --- HELPER: populate summary bar before collapsing ---
    function mfeUpdateTableSummary(row) {
        var summary = row.find('.mfe-row-table-summary');
        if (!summary.length) return;

        // Title: first text/textarea input value
        var titleVal = row.find('.mfe-repeater-row-fields input[type="text"], .mfe-repeater-row-fields textarea').first().val();
        summary.find('.mfe-summary-title').text(titleVal || '—');

        // Image: find the first image preview img src
        var imgEl = row.find('.mfe-repeater-row-fields .mfe-image-preview img').first();
        var imgWrap = summary.find('.mfe-summary-image');
        if (imgEl.length && imgEl.attr('src')) {
            imgWrap.html('<img src="' + imgEl.attr('src') + '" alt="">');
        } else {
            imgWrap.html('<span class="mfe-summary-img-placeholder">Click ∨ to expand</span>');
        }
    }

    // --- LOCAL STORAGE STATE HELPERS ---
    function getMfeStorageKey() {
        var pid = $('#post_ID').length ? $('#post_ID').val() : (new URLSearchParams(window.location.search).get('post') || 'global');
        return 'metaforge_collapsed_' + pid;
    }
    function setMfeCollapsedState(row, isCollapsed) {
        try {
            var key = getMfeStorageKey();
            var state = JSON.parse(localStorage.getItem(key) || '{}');
            var repName = row.closest('.mfe-repeater').data('repeater-name') || 'unknown';
            var index = row.attr('data-row-index') || '0';
            if (index === '999') return;
            var rowKey = repName + '_' + index;
            if (isCollapsed) { state[rowKey] = true; } else { delete state[rowKey]; }
            localStorage.setItem(key, JSON.stringify(state));
        } catch (e) { }
    }
    function isRowCollapsed(row) {
        try {
            var key = getMfeStorageKey();
            var state = JSON.parse(localStorage.getItem(key) || '{}');
            var repName = row.closest('.mfe-repeater').data('repeater-name') || 'unknown';
            var index = row.attr('data-row-index') || '0';
            return state[repName + '_' + index] === true;
        } catch (e) { return false; }
    }

    // --- APPLY ROW STATES ON PAGE LOAD ---
    function mfeApplyRowStates() {
        $('.mfe-repeater-row').each(function () {
            var row = $(this);
            if (row.attr('data-row-index') === '999') return;
            var isTable = row.closest('.mfe-repeater').hasClass('mfe-layout-table');
            var shouldCollapse = isRowCollapsed(row);

            if (shouldCollapse) {
                if (isTable) mfeUpdateTableSummary(row);
                row.addClass('mfe-row-collapsed');
                if (isTable) {
                    row.find('.mfe-repeater-row-fields-wrapper').hide();
                    row.find('.mfe-row-table-summary').show();
                } else {
                    row.children('.mfe-repeater-row-fields-wrapper').hide();
                }
            } else {
                row.removeClass('mfe-row-collapsed');
                if (isTable) {
                    row.find('.mfe-repeater-row-fields-wrapper').show();
                    row.find('.mfe-row-table-summary').hide();
                } else {
                    row.children('.mfe-repeater-row-fields-wrapper').show();
                }
            }
        });
    }
    mfeApplyRowStates();

    // --- INITIALIZE ROW TITLES ON PAGE LOAD ---
    function mfeInitRowTitles() {
        $('.mfe-repeater-row').each(function () {
            var row = $(this);
            if (row.attr('data-row-index') === '999') return;
            var firstInput = row.find('.mfe-repeater-row-fields input[type="text"], .mfe-repeater-row-fields input[type="url"], .mfe-repeater-row-fields input[type="email"], .mfe-repeater-row-fields textarea, .mfe-repeater-row-fields select').first();
            if (firstInput.length) {
                var val = '';
                if (firstInput.is('select')) {
                    val = firstInput.find('option:selected').text().trim();
                    if (val === firstInput.find('option').first().text().trim() && !firstInput.val()) {
                        val = '';
                    }
                } else {
                    val = firstInput.val().trim();
                }
                if (val) {
                    row.find('.mfe-row-title-text').first().text(val);
                    row.find('.mfe-summary-title').first().text(val);
                }
            }
        });
    }
    mfeInitRowTitles();

    // --- REPEATER INDIVIDUAL TOGGLE ---
    $(document).on('click', '.mfe-row-toggle', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var row = $(this).closest('.mfe-repeater-row');
        var repeater = row.closest('.mfe-repeater');
        var isTableOrRow = repeater.hasClass('mfe-layout-table') || repeater.hasClass('mfe-layout-row') || row.hasClass('mfe-repeater-row-layout-row') || row.hasClass('mfe-repeater-table-row');
        var fields = row.find('.mfe-repeater-row-fields-wrapper').first();
        var summary = row.find('.mfe-row-table-summary');

        if (row.hasClass('mfe-row-collapsed')) {
            /* EXPAND */
            row.removeClass('mfe-row-collapsed');
            setMfeCollapsedState(row, false);
            if (isTableOrRow) {
                summary.hide();
                fields.show();
            } else {
                fields.stop(true, true).slideDown(200);
            }
        } else {
            /* COLLAPSE */
            if (isTableOrRow) {
                mfeUpdateTableSummary(row);
                row.addClass('mfe-row-collapsed');
                setMfeCollapsedState(row, true);
                fields.hide();
                summary.show();
            } else {
                setMfeCollapsedState(row, true);
                fields.stop(true, true).slideUp(200, function () {
                    row.addClass('mfe-row-collapsed');
                });
            }
        }
    });


    // --- REPEATER GLOBAL ACTIONS & TITLE SYNC ---
    $(document).on('click', '.mfe-expand-all', function (e) {
        e.stopPropagation();
        var repeater = $(this).closest('.mfe-repeater');
        var isTableOrRow = repeater.hasClass('mfe-layout-table') || repeater.hasClass('mfe-layout-row');
        var rows = getDirectRows(repeater);

        rows.removeClass('mfe-row-collapsed');
        rows.each(function () { setMfeCollapsedState($(this), false); });

        if (isTableOrRow) {
            rows.children('.mfe-row-table-summary').hide();
            rows.children('.mfe-repeater-row-fields-wrapper').show();
        } else {
            rows.children('.mfe-repeater-row-fields-wrapper').stop(true, true).slideDown(200);
        }
    });

    $(document).on('click', '.mfe-collapse-all', function (e) {
        e.stopPropagation();
        var repeater = $(this).closest('.mfe-repeater');
        var isTableOrRow = repeater.hasClass('mfe-layout-table') || repeater.hasClass('mfe-layout-row');
        var rows = getDirectRows(repeater);

        if (isTableOrRow) {
            rows.each(function () {
                var r = $(this);
                mfeUpdateTableSummary(r);
                r.addClass('mfe-row-collapsed');
                setMfeCollapsedState(r, true);
            });
            rows.children('.mfe-repeater-row-fields-wrapper').hide();
            rows.children('.mfe-row-table-summary').show();
        } else {
            rows.each(function () { setMfeCollapsedState($(this), true); });
            rows.children('.mfe-repeater-row-fields-wrapper').stop(true, true).slideUp(200, function () {
                $(this).closest('.mfe-repeater-row').addClass('mfe-row-collapsed');
            });
        }
    });

    // Live Title Sync — updates block layout handle title AND table summary title
    $(document).on('input change', '.mfe-repeater-row-fields input, .mfe-repeater-row-fields textarea, .mfe-repeater-row-fields select', function () {
        var input = $(this);
        var row = input.closest('.mfe-repeater-row');
        if (row.closest('.mfe-repeater-template').length) return;
        var firstInput = row.find('.mfe-repeater-row-fields input[type="text"], .mfe-repeater-row-fields input[type="url"], .mfe-repeater-row-fields input[type="email"], .mfe-repeater-row-fields textarea, .mfe-repeater-row-fields select').first();

        if (firstInput.length) {
            var val = '';
            if (firstInput.is('select')) {
                val = firstInput.find('option:selected').text().trim();
                if (val === firstInput.find('option').first().text().trim() && !firstInput.val()) {
                    val = '';
                }
            } else {
                val = (firstInput.val() || '').trim();
            }
            var label = val || (row.closest('.mfe-repeater').attr('data-repeater-label') || 'Row');
            // Block layout: update handle title text
            row.find('.mfe-row-title-text').first().text(label);
            // Table layout: update summary title (ready for when row collapses)
            row.find('.mfe-summary-title').first().text(val || '—');
        }
    });

    $(document).on('click', '.mfe-repeater-row-handle', function (e) {
        // Table layout: drag cell click does nothing (toggle is via button only)
        var repeater = $(this).closest('.mfe-repeater');
        if (repeater.hasClass('mfe-layout-table')) return;
        if ($(e.target).closest('button, .dashicons, .mfe-row-drag-handle').length) return;
        var row = $(this).closest('.mfe-repeater-row');
        var fields = row.find('.mfe-repeater-row-fields-wrapper').first();
        var isCollapsed = row.hasClass('mfe-row-collapsed');

        if (isCollapsed) {
            row.removeClass('mfe-row-collapsed');
            setMfeCollapsedState(row, false);
            fields.stop(true, true).slideDown(150);
        } else {
            setMfeCollapsedState(row, true);
            fields.stop(true, true).slideUp(150, function () {
                row.addClass('mfe-row-collapsed');
            });
        }
    });

    // --- CONDITIONAL LOGIC ENGINE ------------------------------------------
    function getMfeFieldValue(wrapper) {
        var radios = $(wrapper).find('input[type="radio"]');
        if (radios.length) return $(wrapper).find('input[type="radio"]:checked').val() || '';
        var checkboxes = $(wrapper).find('input[type="checkbox"]');
        if (checkboxes.length) {
            var isTrueFalse = (checkboxes.length === 1 && $(wrapper).find('input[type="hidden"]').length > 0);
            if (isTrueFalse) {
                return checkboxes.is(':checked') ? '1' : '0';
            }
            return $(wrapper).find('input[type="checkbox"]:checked').map(function () { return this.value; }).get();
        }
        var id = $(wrapper).find('input.mfe-image-id, input.mfe-file-id');
        if (id.length) return id.val();
        return $(wrapper).find('select,textarea,input[type="text"],input[type="number"],input[type="email"],input[type="url"],input[type="password"],input[type="range"],input[type="date"],input[type="datetime-local"]').first().val() || '';
    }

    function mfeNormalizeConditionToken(str) {
        return String(str === null || str === undefined ? '' : str)
            .trim()
            .toLowerCase()
            .replace(/[\s_-]+/g, '');
    }

    function mfeMatchConditionValues(val, expected, operator, tw) {
        var strVal = String(val === null || val === undefined ? '' : val);
        var strExp = String(expected === null || expected === undefined ? '' : expected);
        var normVal = mfeNormalizeConditionToken(strVal);
        var normExp = mfeNormalizeConditionToken(strExp);

        // Also check selected option label text if target is a select/select2 or radio
        var selText = '';
        var normSelText = '';
        if (tw && tw.length) {
            var $selOpt = tw.find('select option:selected');
            if ($selOpt.length) {
                selText = $selOpt.text().trim();
                normSelText = mfeNormalizeConditionToken(selText);
            }
            var $checkedRadio = tw.find('input[type="radio"]:checked');
            if ($checkedRadio.length) {
                var radioLabel = $checkedRadio.closest('label').find('span').text().trim() || $checkedRadio.closest('label').text().trim();
                if (radioLabel) {
                    selText = radioLabel;
                    normSelText = mfeNormalizeConditionToken(radioLabel);
                }
            }
        }

        var isMatch = false;
        switch (operator) {
            case '==':
            case 'contains':
            case 'in':
                if (Array.isArray(val)) {
                    isMatch = (val.indexOf(expected) !== -1) || (val.indexOf(strExp) !== -1);
                    if (!isMatch) {
                        isMatch = val.some(function (item) {
                            return mfeNormalizeConditionToken(item) === normExp;
                        });
                    }
                } else {
                    isMatch = (strVal === strExp)
                        || (strVal.toLowerCase() === strExp.toLowerCase())
                        || (normVal === normExp)
                        || (normSelText && (normSelText === normExp));
                }
                break;
            case '!=':
            case 'not_contains':
            case 'not_in':
                if (Array.isArray(val)) {
                    isMatch = (val.indexOf(expected) === -1) && (val.indexOf(strExp) === -1);
                } else {
                    isMatch = (strVal !== strExp)
                        && (strVal.toLowerCase() !== strExp.toLowerCase())
                        && (normVal !== normExp)
                        && (!normSelText || (normSelText !== normExp));
                }
                break;
            case '>':
                isMatch = parseFloat(val) > parseFloat(expected);
                break;
            case '<':
                isMatch = parseFloat(val) < parseFloat(expected);
                break;
            case 'has_any_value':
                isMatch = (val !== '' && val !== null && val !== undefined && (!Array.isArray(val) || val.length > 0));
                break;
            case 'is_empty':
                isMatch = (val === '' || val === null || val === undefined || (Array.isArray(val) && val.length === 0));
                break;
        }
        return isMatch;
    }

    window.metaforge_evaluate_conditions = function (animate) {
        animate = (animate === undefined) ? true : animate;
        $('.mfe-condition-watcher[data-conditions]').each(function () {
            var watcher = $(this);
            // Skip template rows used for cloning
            if (watcher.closest('.mfe-repeater-template, .mfe-flexible-template, template').length) {
                return;
            }

            var condStr = watcher.attr('data-conditions');
            if (!condStr) return;

            var conditions;
            try {
                conditions = typeof condStr === 'string' ? JSON.parse(condStr) : condStr;
            } catch (e) {
                return;
            }
            if (!conditions) return;
            if (!Array.isArray(conditions)) {
                conditions = Object.values(conditions);
            }
            if (!conditions.length) return;

            var show = true;
            conditions.forEach(function (rule) {
                if (!rule || !rule.field) return;
                var tw = $();

                // --- Scope resolution: walk up to the nearest bounding context ---
                var scope = watcher.closest('.mfe-repeater-row, .mfe-group-wrap, .mfe-post-edit-group');

                while (scope.length) {
                    var candidates = scope.find('.mfe-condition-watcher[data-field-name="' + rule.field + '"], .mfe-condition-watcher[data-field-name="' + rule.field.replace(/-/g, '_') + '"], .mfe-condition-watcher[data-field-name="' + rule.field.replace(/_/g, '-') + '"]');
                    candidates.each(function () {
                        if ($(this).closest('.mfe-repeater-row, .mfe-group-wrap, .mfe-post-edit-group').is(scope)) {
                            tw = $(this);
                            return false; // break .each()
                        }
                    });
                    if (!tw.length && candidates.length) {
                        tw = candidates.first();
                    }
                    if (tw.length) break;
                    scope = scope.parent().closest('.mfe-repeater-row, .mfe-group-wrap, .mfe-post-edit-group');
                }

                // Final fallback: page-wide search
                if (!tw.length) {
                    tw = $('.mfe-condition-watcher[data-field-name="' + rule.field + '"], .mfe-condition-watcher[data-field-name="' + rule.field.replace(/-/g, '_') + '"], .mfe-condition-watcher[data-field-name="' + rule.field.replace(/_/g, '-') + '"]').filter(function () {
                        return !$(this).closest('.mfe-repeater-template, .mfe-flexible-template, template').length;
                    }).first();
                }

                if (!tw.length) {
                    show = false;
                    return;
                }

                var val = getMfeFieldValue(tw);
                var expected = rule.value;
                var match = mfeMatchConditionValues(val, expected, rule.operator, tw);
                if (!match) show = false;
            });

            var fieldName = watcher.attr('data-field-name') || '';
            var fnUnderscore = fieldName ? fieldName.replace(/-/g, '_') : '';
            var fnDash = fieldName ? fieldName.replace(/_/g, '-') : '';

            var rowCell = watcher.closest('.mfe-row-cell-field, .mfe-row-cell-nested');
            if (!rowCell.length && fieldName) {
                rowCell = watcher.parents('.mfe-layout-row, .mfe-group-wrap, .mfe-group-body').find(
                    '.mfe-row-cell-field[data-field-name="' + fieldName + '"], ' +
                    '.mfe-row-cell-field[data-field-name="' + fnUnderscore + '"], ' +
                    '.mfe-row-cell-field[data-field-name="' + fnDash + '"], ' +
                    '.mfe-row-cell-nested[data-field-name="' + fieldName + '"], ' +
                    '.mfe-row-cell-nested[data-field-name="' + fnUnderscore + '"], ' +
                    '.mfe-row-cell-nested[data-field-name="' + fnDash + '"]'
                );
            }
            var tableCell = watcher.closest('.mfe-table-cell-field, .mfe-table-cell-nested');
            if (!tableCell.length && fieldName) {
                tableCell = watcher.parents('.mfe-layout-table, .mfe-group-wrap, .mfe-group-body').find(
                    '.mfe-table-cell-field[data-field-name="' + fieldName + '"], ' +
                    '.mfe-table-cell-field[data-field-name="' + fnUnderscore + '"], ' +
                    '.mfe-table-cell-field[data-field-name="' + fnDash + '"], ' +
                    '.mfe-table-cell-nested[data-field-name="' + fieldName + '"], ' +
                    '.mfe-table-cell-nested[data-field-name="' + fnUnderscore + '"], ' +
                    '.mfe-table-cell-nested[data-field-name="' + fnDash + '"]'
                );
            }
            var tableWrap = watcher.closest('.mfe-layout-table, .mfe-group-wrap, .mfe-group-body');
            if (!tableWrap.length && tableCell.length) {
                tableWrap = tableCell.closest('.mfe-layout-table, .mfe-group-wrap, .mfe-group-body');
            }
            var tableCol = $();
            if (tableWrap.length && fieldName) {
                tableCol = tableWrap.find(
                    '.mfe-table-header .mfe-table-col[data-field-name="' + fieldName + '"], ' +
                    '.mfe-table-header .mfe-table-col[data-field-name="' + fnUnderscore + '"], ' +
                    '.mfe-table-header .mfe-table-col[data-field-name="' + fnDash + '"]'
                );
            }

            if (show) {
                watcher.removeClass('mfe-condition-hidden');
                watcher.each(function () {
                    this.style.removeProperty('display');
                });

                if (rowCell.length) {
                    rowCell.removeClass('mfe-condition-hidden');
                    rowCell.each(function () {
                        this.style.removeProperty('display');
                        this.style.removeProperty('border');
                        this.style.removeProperty('min-height');
                        this.style.removeProperty('height');
                        this.style.removeProperty('padding');
                        this.style.removeProperty('margin');
                    });
                    if (animate) {
                        rowCell.stop(true, true).slideDown(200);
                    } else {
                        rowCell.show();
                    }
                }
                if (animate && !tableCell.length && !rowCell.length) {
                    watcher.stop(true, true).slideDown(200);
                } else {
                    watcher.show();
                }
            } else {
                watcher.addClass('mfe-condition-hidden');
                watcher.each(function () {
                    this.style.setProperty('display', 'none', 'important');
                });

                if (rowCell.length) {
                    var hideRowCell = function (el) {
                        el.classList.add('mfe-condition-hidden');
                        el.style.setProperty('display', 'none', 'important');
                        el.style.setProperty('border', 'none', 'important');
                        el.style.setProperty('min-height', '0', 'important');
                        el.style.setProperty('height', '0', 'important');
                        el.style.setProperty('padding', '0', 'important');
                        el.style.setProperty('margin', '0', 'important');
                    };
                    if (animate) {
                        rowCell.stop(true, true).slideUp(200, function () {
                            hideRowCell(this);
                        });
                    } else {
                        rowCell.each(function () {
                            hideRowCell(this);
                        });
                    }
                }
            }
        });

        // Synchronize all table layouts so only enabled columns appear in the header and cells align accurately
        mfe_sync_table_layouts();
    };

    function mfe_sync_table_layouts() {
        $('.mfe-table-wrap, .mfe-layout-table').each(function () {
            var tableWrap = $(this);
            var header = tableWrap.find('.mfe-table-header').first();
            if (!header.length) return;

            var repeater = tableWrap.closest('.mfe-repeater');
            var rows;
            if (repeater.length && typeof getDirectRows === 'function') {
                rows = getDirectRows(repeater);
            } else {
                rows = tableWrap.find('.mfe-group-table-row');
            }

            header.find('.mfe-table-col[data-field-name]').each(function () {
                var col = $(this);
                var fieldName = col.attr('data-field-name');
                if (!fieldName) return;

                var fnUnderscore = fieldName.replace(/-/g, '_');
                var fnDash = fieldName.replace(/_/g, '-');

                var getCell = function (r) {
                    var cell = r.children('.mfe-repeater-row-fields-wrapper').children('.mfe-repeater-row-fields').children(
                        '.mfe-table-cell-field[data-field-name="' + fieldName + '"], ' +
                        '.mfe-table-cell-field[data-field-name="' + fnUnderscore + '"], ' +
                        '.mfe-table-cell-field[data-field-name="' + fnDash + '"]'
                    );
                    if (!cell.length) {
                        cell = r.children('.mfe-repeater-row-fields').children(
                            '.mfe-table-cell-field[data-field-name="' + fieldName + '"], ' +
                            '.mfe-table-cell-field[data-field-name="' + fnUnderscore + '"], ' +
                            '.mfe-table-cell-field[data-field-name="' + fnDash + '"]'
                        );
                    }
                    if (!cell.length) {
                        cell = r.find(
                            '> .mfe-repeater-row-fields-wrapper > .mfe-repeater-row-fields > .mfe-table-cell-field[data-field-name="' + fieldName + '"], ' +
                            '> .mfe-repeater-row-fields > .mfe-table-cell-field[data-field-name="' + fieldName + '"], ' +
                            '> .mfe-repeater-row-fields-wrapper > .mfe-repeater-row-fields > .mfe-table-cell-field[data-field-name="' + fnUnderscore + '"], ' +
                            '> .mfe-repeater-row-fields > .mfe-table-cell-field[data-field-name="' + fnUnderscore + '"]'
                        );
                    }
                    return cell;
                };

                var isConditional = col.attr('data-has-conditions') === '1' ||
                    col.hasClass('mfe-condition-hidden') ||
                    rows.find('.mfe-condition-watcher[data-field-name="' + fieldName + '"][data-conditions], ' +
                        '.mfe-condition-watcher[data-field-name="' + fnUnderscore + '"][data-conditions], ' +
                        '.mfe-condition-watcher[data-field-name="' + fnDash + '"][data-conditions]').length > 0;

                if (!isConditional) {
                    col.removeClass('mfe-condition-hidden');
                    col.css('display', '');
                    rows.each(function () {
                        var cell = getCell($(this));
                        if (cell.length) {
                            cell.removeClass('mfe-condition-hidden mfe-cell-placeholder');
                            cell.css('display', '');
                        }
                    });
                    return;
                }

                var isColActiveInAnyRow = false;
                if (rows.length > 0) {
                    rows.each(function () {
                        var cell = getCell($(this));
                        if (!cell.length) return;
                        var watcher = cell.find('> .mfe-condition-watcher');
                        var isVisible = false;
                        if (watcher.length) {
                            isVisible = !watcher.hasClass('mfe-condition-hidden');
                        } else {
                            isVisible = !cell.hasClass('mfe-condition-hidden');
                        }
                        if (isVisible) {
                            isColActiveInAnyRow = true;
                            return false;
                        }
                    });
                }

                if (isColActiveInAnyRow) {
                    col.removeClass('mfe-condition-hidden');
                    col.css('display', '');

                    rows.each(function () {
                        var cell = getCell($(this));
                        if (!cell.length) return;
                        var watcher = cell.find('> .mfe-condition-watcher');
                        var isVisible = watcher.length ? !watcher.hasClass('mfe-condition-hidden') : !cell.hasClass('mfe-condition-hidden');

                        if (isVisible) {
                            cell.removeClass('mfe-condition-hidden mfe-cell-placeholder');
                            cell.css('display', '');
                            if (watcher.length) {
                                watcher.removeClass('mfe-condition-hidden').show();
                            }
                        } else {
                            cell.removeClass('mfe-condition-hidden');
                            cell.addClass('mfe-cell-placeholder');
                            cell.css('display', '');
                            if (watcher.length) {
                                watcher.addClass('mfe-condition-hidden').hide();
                            }
                        }
                    });
                } else {
                    col.addClass('mfe-condition-hidden');
                    col.css('display', 'none');

                    rows.each(function () {
                        var cell = getCell($(this));
                        if (cell.length) {
                            cell.addClass('mfe-condition-hidden').removeClass('mfe-cell-placeholder');
                            cell.css('display', 'none');
                            var watcher = cell.find('> .mfe-condition-watcher');
                            if (watcher.length) {
                                watcher.addClass('mfe-condition-hidden').hide();
                            }
                        }
                    });
                }
            });
        });
    }

    if ($('.mfe-condition-watcher, .mfe-table-wrap').length) {
        window.metaforge_evaluate_conditions(false);
        $(document).on('change click select2:select select2:unselect select2:clear keyup input', '.mfe-condition-watcher input, .mfe-condition-watcher select, .mfe-condition-watcher textarea, .mfe-table-wrap input, .mfe-table-wrap select, select.mfe-select2', function () {
            window.metaforge_evaluate_conditions(true);
        });
    }

    // --- DYNAMIC TAXONOMY ENGINE -------------------------------------------
    /**
     * Finds taxonomy fields with data-dynamic-source and wires them to the
     * corresponding post_type_selector field. When the post type selector
     * changes, an AJAX call fetches taxonomies for that post type and
     * rebuilds the taxonomy <select> with <optgroup> elements.
     */
    function mfeFetchAndPopulateTaxonomy($taxField, postTypeSlug, selectedTerm) {
        var appearance = $taxField.data('appearance') || 'select';
        var isMultiple = ['checkbox', 'multi_select'].indexOf(appearance) !== -1;
        var nameAttr = $taxField.data('name-attr');
        var $target = $taxField.find('.mfe-tax-target');

        if (!postTypeSlug) {
            if (appearance === 'select' || appearance === 'multi_select') {
                var fieldLabel = $taxField.find('label').first().text().trim() || 'Option';
                $target.html('<option value="">— Select ' + fieldLabel + ' —</option>');
            } else {
                $target.empty();
            }
            $taxField.hide(); // Hide if no post type selected
            return;
        }

        if (typeof mfeFieldConfig === 'undefined' || !mfeFieldConfig.ajaxUrl) return;

        var $loading = $taxField.find('.mfe-tax-loading');
        $target.prop('disabled', true).css('opacity', '0.5');
        $loading.show();

        $.ajax({
            url: mfeFieldConfig.ajaxUrl,
            method: 'POST',
            data: {
                action: 'metaforge_get_dynamic_taxonomies',
                nonce: mfeFieldConfig.nonce,
                post_type: postTypeSlug
            },
            success: function (response) {
                // Destroy any existing Select2 instance before replacing content
                if (typeof $.fn.select2 !== 'undefined' && $target.data('select2')) {
                    $target.select2('destroy');
                }
                $target.empty();
                if (appearance === 'select') {
                    var fieldLabel = $taxField.find('label').first().text().trim() || 'Option';
                    $target.append('<option value="">— Select ' + fieldLabel + ' —</option>');
                }

                if (response.success && response.data && response.data.groups.length) {
                    $taxField.show(); // Show the field if taxonomies exist
                    $.each(response.data.groups, function (i, group) {
                        if (appearance === 'checkbox' || appearance === 'radio') {
                            var $groupLabel = $('<strong>').text(group.label);
                            $target.append($groupLabel);
                            $.each(group.terms, function (j, term) {
                                var isSelected = false;
                                if (Array.isArray(selectedTerm)) {
                                    isSelected = selectedTerm.map(String).indexOf(String(term.id)) !== -1;
                                } else {
                                    isSelected = String(term.id) === String(selectedTerm);
                                }
                                var inputType = appearance === 'checkbox' ? 'checkbox' : 'radio';
                                var $label = $('<label>');
                                var $input = $('<input type="' + inputType + '">').attr('name', nameAttr).val(term.id).prop('checked', isSelected);
                                var $span = $('<span>').text(term.name);
                                $label.append($input).append($span);
                                $target.append($label);
                            });

                        } else {
                            var $optgroup = $('<optgroup>').attr('label', group.label);
                            $.each(group.terms, function (j, term) {
                                var $opt = $('<option>').val(term.id).text(term.name);
                                var isSelected = false;
                                if (Array.isArray(selectedTerm)) {
                                    isSelected = selectedTerm.map(String).indexOf(String(term.id)) !== -1;
                                } else {
                                    isSelected = String(term.id) === String(selectedTerm);
                                }
                                if (isSelected) {
                                    $opt.prop('selected', true);
                                }
                                $optgroup.append($opt);
                            });
                            $target.append($optgroup);
                        }
                    });
                } else {
                    $taxField.hide(); // Hide the field if no taxonomies exist
                }
            },
            error: function () {
                if (appearance === 'select' || appearance === 'multi_select') {
                    $target.html('<option value="">- Error loading terms -</option>');
                } else {
                    $target.html('<em>Error loading terms</em>');
                }
                $taxField.hide(); // Hide the field on error
            },
            complete: function () {
                $target.prop('disabled', false).css('opacity', '1');
                $loading.hide();
                // Re-initialize Select2 on the freshly-populated select if the field is visible
                if ($taxField.is(':visible') && (appearance === 'select' || appearance === 'multi_select') && typeof $.fn.select2 !== 'undefined') {
                    var placeholder = $target.data('placeholder') || '\u2014 Select \u2014';
                    var isMultiple = (appearance === 'multi_select');
                    $target.select2({
                        width: '100%',
                        placeholder: placeholder,
                        allowClear: !isMultiple,
                        closeOnSelect: !isMultiple,
                        minimumResultsForSearch: 8
                    });
                }
            }
        });
    }

    function mfeInitDynamicTaxonomies() {
        $('.mfe-taxonomy-dynamic[data-dynamic-source]').each(function () {
            var $taxField = $(this);
            var sourceName = $taxField.data('dynamic-source');
            var selectedTerm = $taxField.find('.mfe-tax-target').data('selected-term') || '';

            // Find the post type selector by its field-name data attribute (scope locally first if inside repeater/group)
            var $sourceWatcher = $taxField.closest('.mfe-repeater-row, .mfe-group-wrap').find('.mfe-condition-watcher[data-field-name="' + sourceName + '"]');
            if (!$sourceWatcher.length) {
                $sourceWatcher = $('.mfe-condition-watcher[data-field-name="' + sourceName + '"]');
            }
            if (!$sourceWatcher.length) {
                // Fallback: try to find a select whose name contains the field name
                $sourceWatcher = $('[name*="[' + sourceName + ']"]').closest('.mfe-field');
            }
            var $sourceSelect = $sourceWatcher.find('select, input[type="radio"], input[type="checkbox"]').first();
            if (!$sourceSelect.length) return;

            // Handle select (single and multiple) and checkbox sources
            function getSourceValue() {
                var $selects = $sourceWatcher.find('select');
                if ($selects.length) {
                    var val = $selects.first().val(); // jQuery returns array for select[multiple], string for single
                    if (Array.isArray(val)) {
                        return val.length === 1 ? val[0] : (val.length > 1 ? val : '');
                    }
                    return val || '';
                }
                // Fallback: checkboxes/radios
                var checked = [];
                $sourceWatcher.find('input[type="radio"]:checked, input[type="checkbox"]:checked').each(function () {
                    var v = $(this).val();
                    if (v) checked.push(v);
                });
                return checked.length === 1 ? checked[0] : (checked.length > 1 ? checked : '');
            }

            var currentPostType = getSourceValue();
            mfeFetchAndPopulateTaxonomy($taxField, currentPostType, selectedTerm);

            // Re-populate whenever the post type changes
            $sourceWatcher.on('change.mfe-dyntax', 'select, input[type="radio"], input[type="checkbox"]', function () {
                mfeFetchAndPopulateTaxonomy($taxField, getSourceValue(), '');
            });
        });
    }

    mfeInitDynamicTaxonomies();
    // Re-run after repeater rows are added (in case taxonomy fields live in repeaters)
    $(document).on('mfe:row-added', mfeInitDynamicTaxonomies);

    // --- ENHANCED SELECTS (Select2) ----------------------------------------
    /**
     * Initialize Select2 on .mfe-select2 elements if the library is available.
     * Works whether Select2 is loaded by WooCommerce, ACF, or any other plugin.
     */
    function mfeInitEnhancedSelects($scope) {
        $scope = $scope || $(document);
        if (typeof $.fn.select2 === 'undefined') return;

        $scope.find('select.mfe-select2').each(function () {
            var $el = $(this);
            // Skip already initialized selects and template selects (used for cloning)
            if ($el.data('select2') || $el.attr('data-tpl-name')) return;
            if ($el.closest('.mfe-repeater-template, .mfe-flexible-template, template').length) return;

            // Ensure cloned row selects have a unique DOM id so Select2 dropdown/ARIA IDs never collide across rows.
            var curId = $el.attr('id');
            if (curId && document.querySelectorAll('[id="' + curId.replace(/"/g, '\\"') + '"]').length > 1) {
                var newSelectId = 'mfe-s2-' + Math.random().toString(36).substr(2, 9);
                var $prevLabel = $el.closest('.mfe-field').find('label[for="' + curId.replace(/"/g, '\\"') + '"]').first();
                $el.attr('id', newSelectId);
                if ($prevLabel.length) {
                    $prevLabel.attr('for', newSelectId);
                }
            }

            // Remove orphaned Select2 containers copied by DOM cloning before re-initializing
            $el.next('.select2-container').remove();
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden');
                $el.find('option[data-select2-id]').removeAttr('data-select2-id');
            }

            var placeholder = $el.data('placeholder') || '\u2014 Select \u2014';
            var isMultiple = $el.prop('multiple');

            $el.select2({
                width: '100%',
                placeholder: placeholder,
                allowClear: !isMultiple,
                closeOnSelect: !isMultiple,
                minimumResultsForSearch: 8
            });
        });
    }

    // Run on page load
    mfeInitEnhancedSelects();
    // Re-run when repeater adds a new row
    $(document).on('mfe:row-added', function (e, $row) {
        mfeInitEnhancedSelects($row || $(document));
    });


    function mfeShouldSyncTinymce(ed) {
        if (!ed) return false;
        var el = typeof ed.getElement === 'function' ? ed.getElement() : null;
        var wrap = el && typeof el.closest === 'function' ? el.closest('.wp-editor-wrap') : null;
        if (wrap) {
            return !wrap.classList.contains('html-active');
        }
        return typeof ed.isHidden === 'function' ? !ed.isHidden() : true;
    }

    // --- WYSIWYG EDITOR (TinyMCE) DYNAMIC INITIALIZATION ---------------------
    var mfeEditorSettings = {
        tinymce: {
            wpautop: true,
            verify_html: false,
            invalid_elements: '',
            cleanup: false,
            convert_urls: false,
            keep_styles: true,
            paste_webkit_styles: 'all',
            paste_retain_style_properties: 'all',
            paste_remove_styles_if_webkit: false,
            paste_merge_formats: false,
            paste_data_images: true,
            plugins: 'charmap,colorpicker,hr,lists,media,paste,tabfocus,textcolor,fullscreen,wordpress,wpautoresize,wpeditimage,wplink,wpdialogs,wptextpattern',
            toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,wp_more,fullscreen,wp_adv',
            toolbar2: 'strikethrough,hr,forecolor,pastetext,removeformat,charmap,outdent,indent,undo,redo,wp_help',
            valid_elements: '*[*]',
            extended_valid_elements: '*[*],+span[*],#span[*]',
            schema: 'html5',
            valid_children: '+body[style|script|span],+pre[script],+div[script|iframe|style|span],+p[span],+li[span],+a[span],+h1[span],+h2[span],+h3[span],+h4[span],+h5[span],+h6[span],+span[*]',
            forced_root_block: 'p',
            setup: function (editor) {
                editor.on('change keyup blur ExecCommand SetContent NodeChange PastePostProcess', function () {
                    if (mfeShouldSyncTinymce(editor)) {
                        editor.save();
                        $(editor.getElement()).trigger('input');
                    }
                });
            }
        },
        quicktags: {
            buttons: 'strong,em,link,block,del,ins,img,ul,ol,li,code,more,close'
        },
        mediaButtons: true
    };

    function mfeInitWysiwyg(textarea) {
        var $ta = $(textarea);
        if ($ta.hasClass('mfe-editor-initialized')) return;
        if ($ta.closest('.mfe-repeater-template, .mfe-flexible-template, template').length) return;

        var row = $ta.closest('.mfe-repeater-row');
        if (row.length && row.attr('data-row-index') === '999') {
            return;
        }

        var id = $ta.attr('id');
        if (!id) {
            id = 'metaforge_editor_' + Math.random().toString(36).substr(2, 9);
            $ta.attr('id', id);
        }

        if (typeof wp !== 'undefined' && wp.editor && wp.editor.initialize) {
            $ta.addClass('mfe-editor-initialized');
            wp.editor.initialize(id, mfeEditorSettings);
        }
    }

    function mfeDestroyWysiwyg(textarea) {
        var $ta = $(textarea);
        if (!$ta.hasClass('mfe-editor-initialized')) return;

        var id = $ta.attr('id');
        if (id && typeof wp !== 'undefined' && wp.editor && wp.editor.remove) {
            var ed = typeof tinymce !== 'undefined' ? tinymce.get(id) : null;
            if (mfeShouldSyncTinymce(ed)) {
                ed.save();
            }
            wp.editor.remove(id);
            $ta.removeClass('mfe-editor-initialized');
            $ta.show().css({
                display: '',
                visibility: '',
                height: ''
            });
        }
    }

    window.mfeInitAllWysiwyg = function ($scope) {
        $scope = $scope || $(document);
        $scope.find('.mfe-wysiwyg-textarea').each(function () {
            mfeInitWysiwyg(this);
        });
    };

    window.mfeDestroyAllWysiwyg = function ($scope) {
        $scope = $scope || $(document);
        $scope.find('.mfe-wysiwyg-textarea').each(function () {
            mfeDestroyWysiwyg(this);
        });
    };

    // Initialize editors on load
    setTimeout(function () {
        window.mfeInitAllWysiwyg();
    }, 100);

    // Initialize newly added repeater row editors
    $(document).on('mfe:row-added', function (e, $row) {
        $row.find('.mfe-wysiwyg-textarea').each(function () {
            var $ta = $(this);
            if ($ta.closest('.mfe-repeater-template, .mfe-flexible-template, template').length) return;
            $ta.removeClass('mfe-editor-initialized');

            var newId = 'metaforge_editor_' + Math.random().toString(36).substr(2, 9);
            $ta.attr('id', newId);

            mfeInitWysiwyg(this);
        });
    });

    // Make sure we trigger active TinyMCE save on form submit without overwriting Text-tab edits
    $(document).on('submit', 'form', function () {
        syncActiveTinymceEditors();
    });

    // --- OEMBED PREVIEW ------------------------------------------------------
    var oembedTimeout;
    $(document).on('input change', '.mfe-oembed-input', function () {
        var $input = $(this);
        var url = $input.val().trim();
        var $preview = $input.closest('.mfe-oembed-field').find('.mfe-oembed-preview');
        if (!$preview.length) {
            $preview = $input.siblings('.mfe-oembed-preview');
        }
        if (!$preview.length) {
            $preview = $input.closest('.mfe-field, .mfe-oembed-wrap, .mfe-input').find('.mfe-oembed-preview');
        }

        clearTimeout(oembedTimeout);
        if (!url) {
            $preview.addClass('mfe-hidden').hide().html('');
            return;
        }

        oembedTimeout = setTimeout(function () {
            $preview.removeClass('mfe-hidden').show().html('<span class="spinner is-active" style="float:none; margin:10px auto; display:block;"></span>');

            $.post(ajaxurl, {
                action: 'metaforge_get_oembed_preview',
                url: url,
                nonce: (typeof mfeFieldConfig !== 'undefined') ? mfeFieldConfig.oembedNonce : ''
            }, function (response) {
                if (response.success && response.data) {
                    $preview.removeClass('mfe-hidden').show().html(response.data);
                } else {
                    $preview.removeClass('mfe-hidden').show().html('<div style="color:#ef4444; font-size:12px;">Preview not available for this URL or embed code.</div>');
                }
            });
        }, 600);
    });

    // --- RELATIONSHIP FIELD --------------------------------------------------
    var relTimeout;
    $(document).on('input', '.mfe-relationship-search', function () {
        var $search = $(this);
        var query = $search.val().trim();
        var $wrap = $search.closest('.mfe-relationship-field-wrap');
        var $list = $wrap.find('.mfe-relationship-available-list');
        var nonce = $wrap.data('nonce');
        var postTypes = $wrap.data('post-types');

        clearTimeout(relTimeout);
        relTimeout = setTimeout(function () {
            $list.html('<li style="padding:10px; font-size:12px; color:#9ca3af; text-align:center;">Searching...</li>');

            $.post(ajaxurl, {
                action: 'metaforge_relationship_search',
                search: query,
                post_types: postTypes,
                nonce: nonce
            }, function (response) {
                if (response.success && response.data) {
                    $list.empty();
                    if (response.data.length === 0) {
                        $list.html('<li style="padding:10px; font-size:12px; color:#9ca3af; text-align:center;">No posts found.</li>');
                        return;
                    }

                    var selectedVal = $wrap.find('.mfe-relationship-value').val() || '';
                    var selectedIds = selectedVal.split(',').map(function (id) { return parseInt(id, 10); });

                    $.each(response.data, function (i, item) {
                        var isSelected = selectedIds.indexOf(parseInt(item.id, 10)) !== -1;
                        var selClass = isSelected ? ' is-selected' : '';
                        $list.append(
                            '<li class="mfe-relationship-item' + selClass + '" data-id="' + item.id + '" data-title="' + escapeHtml(item.title) + '" data-type="' + escapeHtml(item.post_type) + '">' +
                            '<span class="mfe-relationship-item-title">' + escapeHtml(item.title) + '</span>' +
                            '<span class="mfe-relationship-item-type">' + escapeHtml(item.post_type) + '</span>' +
                            '</li>'
                        );
                    });
                } else {
                    $list.html('<li class="mfe-relationship-error">Error loading posts.</li>');
                }
            });
        }, 400);
    });

    function escapeHtml(str) {
        if (!str) return '';
        return str
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    $(document).on('click', '.mfe-relationship-item', function () {
        var $item = $(this);
        if ($item.hasClass('is-selected')) return;

        var id = $item.data('id');
        var title = $item.data('title');
        var type = $item.data('type');
        var $wrap = $item.closest('.mfe-relationship-field-wrap');
        var $selectedList = $wrap.find('.mfe-relationship-selected-list');

        $item.addClass('is-selected');

        $selectedList.append(
            '<li class="mfe-relationship-item-selected" data-id="' + id + '">' +
            '<div class="mfe-relationship-selected-left">' +
            '<span class="dashicons dashicons-menu"></span>' +
            '<span class="mfe-relationship-item-title">' + escapeHtml(title) + '</span>' +
            '</div>' +
            '<div class="mfe-relationship-selected-right">' +
            '<span class="mfe-relationship-item-type">' + escapeHtml(type) + '</span>' +
            '<span class="dashicons dashicons-dismiss mfe-relationship-remove" title="Remove"></span>' +
            '</div>' +
            '</li>'
        );

        updateRelationshipValue($wrap);
    });

    $(document).on('click', '.mfe-relationship-remove', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        var $selectedItem = $btn.closest('.mfe-relationship-item-selected');
        var id = $selectedItem.data('id');
        var $wrap = $btn.closest('.mfe-relationship-field-wrap');

        $selectedItem.remove();
        $wrap.find('.mfe-relationship-item[data-id="' + id + '"]').removeClass('is-selected');

        updateRelationshipValue($wrap);
    });

    function updateRelationshipValue($wrap) {
        var ids = [];
        $wrap.find('.mfe-relationship-item-selected').each(function () {
            ids.push($(this).data('id'));
        });
        $wrap.find('.mfe-relationship-value').val(ids.join(',')).trigger('change');
    }

    window.mfeInitRelationshipSortable = function ($scope) {
        $scope = $scope || $(document);
        $scope.find('.mfe-relationship-selected-list').each(function () {
            var listEl = this;
            if (typeof Sortable !== 'undefined') {
                new Sortable(listEl, {
                    animation: 150,
                    handle: '.dashicons-menu',
                    ghostClass: 'mfe-sortable-ghost',
                    dragClass: 'mfe-sortable-drag',
                    onEnd: function () {
                        updateRelationshipValue($(listEl).closest('.mfe-relationship-field-wrap'));
                    }
                });
            }
        });
    };

    window.mfeInitRelationshipSortable();

    $(document).on('mfe:row-added', function (e, $row) {
        window.mfeInitRelationshipSortable($row);
    });

    // --- BYPASS max_input_vars VIA JSON SERIALIZATION ---
    function serializeInputsWithPrefix($form, prefix) {
        var data = {};
        var selector = 'input[name^="' + prefix + '["], select[name^="' + prefix + '["], textarea[name^="' + prefix + '["]';
        $form.find(selector).each(function () {
            var $input = $(this);
            if ($input.prop('disabled')) return;
            if ($input.closest('.mfe-repeater-template, .mfe-flexible-template, template').length) return;

            var name = $input.attr('name');
            if (!name) return;
            var value = $input.val();

            if ($input.is(':checkbox')) {
                if (!$input.is(':checked')) {
                    return;
                }
            }
            if ($input.is(':radio') && !$input.is(':checked')) {
                return;
            }

            var parts = name.match(/[^\[\]]+/g);
            if (!parts || parts[0] !== prefix) return;
            if (parts.indexOf('999') !== -1 || parts.indexOf('__INDEX__') !== -1) return; // Skip repeater/layout templates

            var current = data;
            for (var i = 1; i < parts.length; i++) {
                var part = parts[i];
                var isLast = (i === parts.length - 1);

                if (isLast) {
                    if ($input.is(':checkbox') && name.slice(-2) === '[]') {
                        if (!Array.isArray(current[part])) {
                            current[part] = [];
                        }
                        current[part].push(value);
                    } else if ($input.is('select[multiple]')) {
                        current[part] = Array.isArray(value) ? value : (value ? [value] : []);
                    } else {
                        current[part] = value;
                    }
                } else {
                    if (!current[part] || typeof current[part] !== 'object' || Array.isArray(current[part])) {
                        current[part] = {};
                    }
                    current = current[part];
                }
            }
        });
        return data;
    }

    function serializeMfeInputs($form) {
        var data = serializeInputsWithPrefix($form, 'metaforge');
        var legacy = serializeInputsWithPrefix($form, 'mfe');
        return $.extend(true, {}, legacy, data);
    }

    function serializeMfeOptionInputs($form) {
        return serializeInputsWithPrefix($form, 'metaforge_option');
    }

    function syncActiveTinymceEditors() {
        if (typeof tinymce !== 'undefined' && Array.isArray(tinymce.editors)) {
            try {
                tinymce.editors.forEach(function (ed) {
                    if (mfeShouldSyncTinymce(ed)) {
                        ed.save();
                    }
                });
            } catch (e) { }
        }
    }

    function ensureFormJsonFields($form) {
        var hasMfe = $form.find('input[name^="metaforge["], select[name^="metaforge["], textarea[name^="metaforge["], input[name^="mfe["], select[name^="mfe["], textarea[name^="mfe["]').length;
        var hasMetaForgeOption = $form.find('input[name^="metaforge_option["], select[name^="metaforge_option["], textarea[name^="metaforge_option["]').length;

        if (hasMfe && !$form.find('.mfe-post-json-field').length) {
            $form.prepend('<input type="hidden" name="metaforge_post_json" class="mfe-post-json-field" value="" />');
        }
        if (hasMfe && $form.find('.mfe-post-edit-group').length && !$form.find('.mfe-post-groups-json-field').length) {
            $form.prepend('<input type="hidden" name="metaforge_post_groups_json" class="mfe-post-groups-json-field" value="" />');
        }
        if (hasMetaForgeOption && !$form.find('.mfe-opts-json-field').length) {
            $form.prepend('<input type="hidden" name="metaforge_opts_json" class="mfe-opts-json-field" value="" />');
        }
        return !!(hasMfe || hasMetaForgeOption);
    }

    function syncMfePostJson($form) {
        if (!$form || !$form.length) return;
        syncActiveTinymceEditors();
        var $jsonField = $form.find('.mfe-post-json-field');
        if ($jsonField.length) {
            var serialized = serializeMfeInputs($form);
            if (serialized && Object.keys(serialized).length > 0) {
                $jsonField.val(JSON.stringify(serialized));
            } else {
                $jsonField.val('');
            }
        }
        var $groupsJsonField = $form.find('.mfe-post-groups-json-field');
        if ($groupsJsonField.length) {
            var groupsPayload = {};
            $form.find('.mfe-post-edit-group').each(function (idx) {
                var $group = $(this);
                var token = $group.find('input[name="metaforge_rendered_groups[]"]').first().val() || ('group_' + idx);
                var groupSerialized = serializeMfeInputs($group);
                groupsPayload[token] = groupSerialized;
            });
            $groupsJsonField.val(Object.keys(groupsPayload).length > 0 ? JSON.stringify(groupsPayload) : '');
        }
        var $optsJsonField = $form.find('.mfe-opts-json-field');
        if ($optsJsonField.length) {
            var serializedOpts = serializeMfeOptionInputs($form);
            if (serializedOpts && Object.keys(serializedOpts).length > 0) {
                $optsJsonField.val(JSON.stringify(serializedOpts));
            } else {
                $optsJsonField.val('');
            }
        }
    }

    function syncAllMfeFormsPostJson() {
        $('form').each(function () {
            var $form = $(this);
            if (ensureFormJsonFields($form)) {
                syncMfePostJson($form);
            }
        });
    }

    var mfeSaveTimeout;
    function updateMfePostJson($form) {
        clearTimeout(mfeSaveTimeout);
        mfeSaveTimeout = setTimeout(function () {
            syncMfePostJson($form);
        }, 50);
    }

    function initMfePostJson() {
        $('form').each(function () {
            ensureFormJsonFields($(this));
        });
    }

    // Inject hidden JSON fields on load without pre-seeding a stale empty snapshot
    setTimeout(initMfePostJson, 200);

    // Watch for row changes and row added (including Select2 events)
    $(document).on('change input select2:select select2:unselect select2:clear', 'input[name^="metaforge["], select[name^="metaforge["], textarea[name^="metaforge["], input[name^="mfe["], select[name^="mfe["], textarea[name^="mfe["], input[name^="metaforge_option["], select[name^="metaforge_option["], textarea[name^="metaforge_option["]', function () {
        var $form = $(this).closest('form');
        if ($form.length) {
            ensureFormJsonFields($form);
            updateMfePostJson($form);
        }
    });

    $(document).on('mfe:row-added', function () {
        syncAllMfeFormsPostJson();
    });

    $(document).on('click', '.mfe-remove-row', function () {
        var $form = $(this).closest('form');
        if ($form.length) {
            setTimeout(function () {
                syncMfePostJson($form);
            }, 0);
        }
    });

    // Sync synchronously before Classic Editor submit or Gutenberg Block Editor save (both native capture & jQuery)
    document.addEventListener('submit', function (e) {
        if (e && e.target && e.target.tagName === 'FORM') {
            var $f = $(e.target);
            if (ensureFormJsonFields($f)) {
                syncMfePostJson($f);
            }
        }
    }, true);

    $(document).on('submit', 'form', function () {
        var $f = $(this);
        if (ensureFormJsonFields($f)) {
            syncMfePostJson($f);
        }
    });

    $(document).on('mousedown pointerdown', '.editor-post-publish-button, .editor-post-publish-panel__toggle, .editor-post-save-draft, input#publish, input#save-post', function () {
        syncAllMfeFormsPostJson();
    });

    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
            syncAllMfeFormsPostJson();
        }
    });

    if (typeof wp !== 'undefined' && wp.data && typeof wp.data.subscribe === 'function') {
        var mfeWasSavingMeta = false;
        wp.data.subscribe(function () {
            try {
                var editor = wp.data.select('core/editor');
                var isSaving = editor && typeof editor.isSavingPost === 'function' ? editor.isSavingPost() : false;
                if (isSaving && !mfeWasSavingMeta) {
                    syncAllMfeFormsPostJson();
                }
                mfeWasSavingMeta = !!isSaving;
            } catch (err) { }
        });
    }

    // --- GALLERY FIELD MULTI-MEDIA FRAME HANDLER -------------------------------
    $(document).on('click', '.mfe-gallery-add-btn', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var $wrap = $btn.closest('.mfe-gallery-wrap');
        var $idsInput = $wrap.find('.mfe-gallery-ids');
        var $thumbsContainer = $wrap.find('.mfe-gallery-thumbnails');

        var currentIds = $idsInput.val() ? $idsInput.val().split(',').map(function (id) { return parseInt(id, 10); }).filter(Boolean) : [];

        // Build a pre-populated selection from existing IDs
        var selection = wp.media.query({ post__in: currentIds, orderby: 'post__in', order: 'ASC', posts_per_page: -1 });

        var frame = wp.media({
            title: 'Select / Add Gallery Images',
            button: { text: 'Use Selected Images' },
            multiple: true,
            selection: new wp.media.model.Selection(selection.models, {
                props: selection.props.toJSON(),
                multiple: true
            })
        });

        // Pre-select already-chosen attachments once library is ready
        frame.on('open', function () {
            var state = frame.state();
            var sel = state.get('selection');
            if (currentIds.length > 0) {
                currentIds.forEach(function (id) {
                    var attachment = wp.media.attachment(id);
                    attachment.fetch();
                    sel.add(attachment ? [attachment] : []);
                });
            }
        });

        frame.on('select', function () {
            // Rebuild entirely from the final selection (supports untick/deselect)
            var newIds = [];
            var newThumbs = '';

            frame.state().get('selection').map(function (attachment) {
                attachment = attachment.toJSON();
                var id = attachment.id.toString();
                newIds.push(id);
                var thumbUrl = (attachment.sizes && attachment.sizes.thumbnail) ? attachment.sizes.thumbnail.url : attachment.url;
                newThumbs += '<div class="mfe-gallery-thumb" data-id="' + id + '" style="position:relative; width:80px; height:80px; border-radius:6px; overflow:hidden; border:1px solid #cbd5e1; background:#f8fafc;">' +
                    '<img src="' + thumbUrl + '" style="width:100%; height:100%; object-fit:cover;">' +
                    '<a href="#" class="mfe-gallery-remove" title="Remove" style="position:absolute; top:2px; right:2px; background:rgba(0,0,0,0.6); color:#fff; border-radius:50%; width:18px; height:18px; display:flex; align-items:center; justify-content:center; text-decoration:none; font-size:12px;">&times;</a>' +
                    '</div>';
            });

            // Fully replace the thumbnail grid
            $thumbsContainer.html(newThumbs);
            $idsInput.val(newIds.join(',')).trigger('change');

            if (newIds.length > 0) {
                $wrap.removeClass('is-empty').addClass('has-value');
            } else {
                $wrap.removeClass('has-value').addClass('is-empty');
            }
        });

        frame.open();
    });

    $(document).on('click', '.mfe-gallery-remove', function (e) {
        e.preventDefault();
        var $thumb = $(this).closest('.mfe-gallery-thumb');
        var $wrap = $thumb.closest('.mfe-gallery-wrap');
        var $idsInput = $wrap.find('.mfe-gallery-ids');
        var removeId = $thumb.data('id').toString();

        $thumb.remove();

        var currentIds = $idsInput.val() ? $idsInput.val().split(',') : [];
        currentIds = currentIds.filter(function (id) { return id !== removeId; });
        $idsInput.val(currentIds.join(',')).trigger('change');

        if (currentIds.length === 0) {
            $wrap.removeClass('has-value').addClass('is-empty');
        }
    });

    $(document).on('click', '.mfe-gallery-clear-btn', function (e) {
        e.preventDefault();
        var $wrap = $(this).closest('.mfe-gallery-wrap');
        $wrap.find('.mfe-gallery-thumbnails').empty();
        $wrap.find('.mfe-gallery-ids').val('').trigger('change');
        $wrap.removeClass('has-value').addClass('is-empty');
    });

    // --- FLEXIBLE CONTENT FIELD HANDLERS ------------------------------------
    function mfeReindexFlexibleRows($container) {
        if (!$container || !$container.length) return;
        var $fieldWrap = $container.closest('.mfe-flexible-content-field');
        var fieldName = $fieldWrap.data('field-name') || '';
        var pattern = null;
        if (fieldName) {
            var escaped = String(fieldName).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            pattern = new RegExp('(\\[' + escaped + '\\])\\[(?:\\d+|__INDEX__)\\]');
        }
        $container.children('.mfe-fc-row').each(function (idx) {
            var order = idx + 1;
            var $row = $(this);
            // Update sequence index badge inside the direct row header
            var $idxBadge = $row.find('> .mfe-fc-row-header .mfe-fc-row-index');
            if ($idxBadge.length) {
                $idxBadge.text(order);
            }
            var $title = $row.find('> .mfe-fc-row-header .mfe-fc-layout-title');
            if ($title.length) {
                var curText = $title.text();
                if (/^Layout(\s*\d+)?$/i.test(curText.trim())) {
                    $title.text('Layout ' + order);
                }
            }

            // Renumber both live input names and nested repeater template names
            if (pattern) {
                mfeReplaceIndexedAttributes($row, pattern, idx);
            } else {
                $row.find('[name], [data-tpl-name]').each(function () {
                    var $el = $(this);
                    var name = $el.attr('name');
                    if (name) {
                        $el.attr('name', name.replace(/\[\d+\]/, '[' + idx + ']').replace(/\[__INDEX__\]/, '[' + idx + ']'));
                    }
                    var tplName = $el.attr('data-tpl-name');
                    if (tplName) {
                        $el.attr('data-tpl-name', tplName.replace(/\[\d+\]/, '[' + idx + ']').replace(/\[__INDEX__\]/, '[' + idx + ']'));
                    }
                });
            }
        });
    }

    $(document).on('click', '.mfe-fc-add-layout-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        var scrollX = window.pageXOffset || document.documentElement.scrollLeft || 0;
        var scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
        var layoutSlug = $btn.data('layout');
        var $fieldWrap = $btn.closest('.mfe-flexible-content-field');
        var $rowsContainer = $fieldWrap.find('.mfe-fc-rows').first();
        var rowIndex = $rowsContainer.children('.mfe-fc-row').length;
        var displayOrder = rowIndex + 1;

        // Look for pre-rendered template tag
        var $template = $fieldWrap.find('template.mfe-fc-template[data-layout="' + layoutSlug + '"]');

        var rowHtml = '';
        if ($template.length && $template[0].content) {
            var clone = document.importNode($template[0].content, true);
            var $tempDiv = $('<div>').append(clone);
            rowHtml = $tempDiv.html().replace(/__INDEX__/g, rowIndex).replace(/__ORDER__/g, displayOrder);
        } else if ($template.length) {
            rowHtml = $template.html().replace(/__INDEX__/g, rowIndex).replace(/__ORDER__/g, displayOrder);
        } else {
            // Fallback empty row
            var fieldName = $fieldWrap.data('field-name') || 'flexible_content';
            var inputPrefix = 'metaforge[' + fieldName + '][' + rowIndex + ']';
            var btnText = $btn.find('.mfe-fc-btn-text').text() || layoutSlug;
            var layoutTitle = (/^Layout(\s*\d+)?$/i.test(btnText.trim())) ? ('Layout ' + displayOrder) : btnText;
            rowHtml = '<div class="mfe-fc-row" data-layout="' + layoutSlug + '" style="border:1px solid #cbd5e1; border-radius:6px; background:#fff; overflow:hidden;">' +
                '<input type="hidden" name="' + inputPrefix + '[metaforge_layout]" value="' + layoutSlug + '">' +
                '<input type="hidden" class="mfe-fc-collapsed-input" name="' + inputPrefix + '[metaforge_collapsed]" value="0">' +
                '<div class="mfe-fc-row-header" style="background:#f1f5f9; padding:8px 12px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; cursor:grab;">' +
                '<div class="mfe-fc-row-title-wrap" style="display:flex; align-items:center; gap:8px;">' +
                '<span class="dashicons dashicons-menu mfe-fc-drag-handle" style="font-size:16px; width:16px; height:16px; color:#94a3b8; flex-shrink:0;"></span>' +
                '<span class="mfe-row-index mfe-fc-row-index">' + displayOrder + '</span>' +
                '<strong class="mfe-fc-layout-title" style="font-size:13px; color:#334155;">' + $('<div>').text(layoutTitle).html() + '</strong>' +
                '</div>' +
                '<div class="mfe-fc-row-actions">' +
                '<a href="#" class="mfe-fc-remove-row" style="color:#ef4444; text-decoration:none; display:inline-flex; align-items:center;" title="Remove"><span class="dashicons dashicons-trash" style="font-size:16px; width:16px; height:16px;"></span></a>' +
                '<button type="button" class="mfe-fc-toggle-row" title="Toggle Layout"><span class="dashicons dashicons-arrow-down-alt2"></span></button>' +
                '</div>' +
                '</div>' +
                '<div class="mfe-fc-row-body" style="padding:12px;"></div>' +
                '</div>';
        }

        var $newRow = $(rowHtml).hide();
        $rowsContainer.append($newRow);
        $newRow.slideDown(200);
        mfeReindexFlexibleRows($rowsContainer);
        mfeInitRepeaterSortables();
        $(document).trigger('mfe:row-added', [$newRow]);
        var $parentForm = $rowsContainer.closest('form');
        if ($parentForm.length && typeof syncMfePostJson === 'function') {
            syncMfePostJson($parentForm);
        }

        // Keep view stable without scroll jump
        window.scrollTo(scrollX, scrollY);
        return false;
    });

    $(document).on('click', '.mfe-fc-remove-row', function (e) {
        e.preventDefault();
        var $row = $(this).closest('.mfe-fc-row');
        var $container = $row.closest('.mfe-fc-rows');
        var $parentForm = $container.closest('form');
        mfeDestroyAllWysiwyg($row);
        $row.slideUp(200, function () {
            $(this).remove();
            mfeReindexFlexibleRows($container);
            if ($parentForm.length && typeof syncMfePostJson === 'function') {
                syncMfePostJson($parentForm);
            }
        });
    });

    // Flexible Content row toggle (click header or chevron toggle)
    $(document).on('click', '.mfe-fc-toggle-row, .mfe-fc-row-header', function (e) {
        if ($(e.target).closest('.mfe-fc-remove-row, input, select, textarea, button:not(.mfe-fc-toggle-row), a').length) return;
        e.preventDefault();
        var $row = $(this).closest('.mfe-fc-row');
        var $body = $row.find('> .mfe-fc-row-body');
        var $icon = $row.find('.mfe-fc-toggle-row .dashicons');
        var $collapsedInput = $row.children('input.mfe-fc-collapsed-input');
        if (!$collapsedInput.length) {
            $collapsedInput = $row.find('input.mfe-fc-collapsed-input').first();
        }

        if ($row.hasClass('mfe-fc-row-collapsed') || $body.is(':hidden')) {
            // Expand
            $row.removeClass('mfe-fc-row-collapsed');
            $icon.removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
            if ($collapsedInput.length) {
                $collapsedInput.val('0');
            }
            $body.hide().slideDown(180);
        } else {
            // Collapse
            $icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-right-alt2');
            if ($collapsedInput.length) {
                $collapsedInput.val('1');
            }
            $body.slideUp(180, function () {
                $row.addClass('mfe-fc-row-collapsed');
            });
        }
    });

    // Container Accordion Toggle (direct delegation)
    $(document).on('click', '.mfe-field-accordion > .mfe-accordion-header', function (e) {
        if ($(e.target).closest('input, select, textarea, button, a').length) return;
        e.preventDefault();
        e.stopPropagation();
        var $header = $(this);
        var $acc = $header.closest('.mfe-field-accordion');
        var $body = $acc.find('> .mfe-accordion-body');
        var $arrow = $header.find('.mfe-accordion-icon, .dashicons');
        var $openInput = $acc.children('.mfe-accordion-open-input');
        if (!$openInput.length) {
            $openInput = $acc.find('.mfe-accordion-open-input').first();
        }
        var fieldName = $acc.data('field-name') || '';

        if ($acc.hasClass('mfe-accordion-closed') || $body.is(':hidden')) {
            // Expand
            $acc.removeClass('mfe-accordion-closed').addClass('mfe-accordion-open');
            $arrow.removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
            if ($openInput.length) {
                $openInput.val('1');
            }
            if (fieldName) {
                try { localStorage.setItem('mfe_acc_state_' + fieldName, '1'); } catch (err) { }
            }
            $body.hide().slideDown(200);
        } else {
            // Collapse
            $arrow.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-right-alt2');
            if ($openInput.length) {
                $openInput.val('0');
            }
            if (fieldName) {
                try { localStorage.setItem('mfe_acc_state_' + fieldName, '0'); } catch (err) { }
            }
            $body.slideUp(200, function () {
                $acc.removeClass('mfe-accordion-open').addClass('mfe-accordion-closed');
            });
        }
        return false;
    });

    // --- POST-EDIT TABS & ACCORDIONS ORCHESTRATION ---------------------------
    function isDirectTabDivider($el) {
        if (!$el || !$el.length) return false;
        if ($el.hasClass('mfe-tab-field-divider') || $el.is('[data-type="tab"]')) {
            return true;
        }
        if ($el.children('.mfe-tab-field-divider, [data-type="tab"]').length > 0) {
            return true;
        }
        var $found = $el.find('.mfe-tab-field-divider, [data-type="tab"]').first();
        if ($found.length) {
            var $inner = $found.closest('.mfe-field-group, .mfe-field-repeater, .mfe-field-flexible_content');
            if ($inner.length && $.contains($el[0], $inner[0])) {
                return false;
            }
            return true;
        }
        return false;
    }

    function isDirectAccordionDivider($el) {
        if (!$el || !$el.length) return false;
        if ($el.hasClass('mfe-accordion-field-divider') || $el.is('[data-type="accordion"]')) {
            return true;
        }
        if ($el.children('.mfe-accordion-field-divider, [data-type="accordion"]').length > 0) {
            return true;
        }
        var $found = $el.find('.mfe-accordion-field-divider, [data-type="accordion"]').first();
        if ($found.length) {
            var $inner = $found.closest('.mfe-field-group, .mfe-field-repeater, .mfe-field-flexible_content');
            if ($inner.length && $.contains($el[0], $inner[0])) {
                return false;
            }
            return true;
        }
        return false;
    }

    function mfeProcessTabsInContainer($container) {
        if (!$container || !$container.length) return;
        // Never process templates (cloned on row-added)
        if ($container.closest('.mfe-repeater-template, .mfe-flexible-template, template').length) return;
        if ($container.hasClass('mfe-tabs-initialized')) return;

        // Direct children fields only!
        var $directChildren = $container.children('.mfe-condition-watcher, .mfe-field, .mfe-table-cell-field, .mfe-row-cell-field');
        if (!$directChildren.length) return;

        // Check if there are any DIRECT tab dividers in this container
        var hasDirectTabs = false;
        $directChildren.each(function () {
            if (isDirectTabDivider($(this))) {
                hasDirectTabs = true;
                return false; // break
            }
        });

        if (!hasDirectTabs) return;

        $container.addClass('mfe-tabs-initialized');

        var $tabNav = $('<div class="mfe-tabs-nav-wrap"><ul class="mfe-tabs-nav-list"></ul></div>');
        var tabs = [];
        var currentTab = null;
        var globalFields = [];
        var footerFields = [];
        var inFooter = false;

        $directChildren.each(function () {
            var $el = $(this);

            if (isDirectTabDivider($el)) {
                var $tabDivider = ($el.hasClass('mfe-tab-field-divider') || $el.is('[data-type="tab"]'))
                    ? $el
                    : $el.find('.mfe-tab-field-divider, [data-type="tab"]').first();

                var isEndpoint = (
                    $tabDivider.data('endpoint') == 1 ||
                    $tabDivider.attr('data-endpoint') == '1' ||
                    $tabDivider.hasClass('mfe-tab-endpoint') ||
                    $el.data('endpoint') == 1 ||
                    $el.attr('data-endpoint') == '1' ||
                    $el.hasClass('mfe-tab-endpoint') ||
                    $el.find('.mfe-tab-endpoint, [data-endpoint="1"]').length > 0
                );

                // Hide divider wrapper completely so it doesn't appear inside panels or container
                $el.hide().addClass('mfe-tab-hidden-divider');
                if ($el[0]) {
                    $el[0].style.setProperty('display', 'none', 'important');
                    $el[0].style.setProperty('border', 'none', 'important');
                    $el[0].style.setProperty('height', '0', 'important');
                    $el[0].style.setProperty('min-height', '0', 'important');
                    $el[0].style.setProperty('padding', '0', 'important');
                    $el[0].style.setProperty('margin', '0', 'important');
                }

                var tabLabel = $tabDivider.attr('data-tab-label') ||
                    $tabDivider.data('tab-label') ||
                    $el.attr('data-tab-label') ||
                    $el.data('tab-label') ||
                    $tabDivider.find('.mfe-tab-title').text().trim() ||
                    $el.find('.mfe-tab-title').text().trim() ||
                    $tabDivider.find('h4').text().trim() ||
                    $el.find('h4').text().trim() || '';

                var isPureEndpoint = isEndpoint && (!tabLabel || tabLabel.toLowerCase() === 'endpoint');

                if (isPureEndpoint) {
                    // Close active tab group so all following fields appear below the tabs!
                    currentTab = null;
                    inFooter = true;
                } else {
                    inFooter = false;
                    currentTab = {
                        label: tabLabel || ('Tab ' + (tabs.length + 1)),
                        fields: []
                    };
                    tabs.push(currentTab);
                }
            } else {
                if (inFooter) {
                    footerFields.push($el);
                } else if (currentTab) {
                    currentTab.fields.push($el);
                } else {
                    globalFields.push($el);
                }
            }
        });

        if (tabs.length > 0) {
            if (globalFields.length > 0) {
                globalFields[globalFields.length - 1].after($tabNav);
                $tabNav.addClass("mfe-tabs-has-preceding-fields");
            } else {
                $container.prepend($tabNav);
                $tabNav.addClass("mfe-tabs-top");
            }

            var $panelsContainer = $('<div class="mfe-tab-panels-wrap"></div>');
            $tabNav.after($panelsContainer);

            tabs.forEach(function (tabObj, tabIdx) {
                // Create tab navigation button
                var $tabBtn = $('<li><button type="button" class="mfe-tab-nav-btn" data-tab-index="' + tabIdx + '"><span class="dashicons dashicons-category"></span>' + $('<div>').text(tabObj.label).html() + '</button></li>');
                $tabNav.find('.mfe-tabs-nav-list').append($tabBtn);

                // Create tab panel
                var $panel = $('<div class="mfe-tab-panel" data-tab-index="' + tabIdx + '" style="display:none;"></div>');
                $panelsContainer.append($panel);

                // Move fields belonging to this tab into the panel
                tabObj.fields.forEach(function ($fieldEl) {
                    $panel.append($fieldEl);
                });
            });

            // Position footer fields below the tabs container
            if (footerFields.length > 0) {
                var $lastNode = $panelsContainer;
                footerFields.forEach(function ($footerEl) {
                    $lastNode.after($footerEl);
                    $lastNode = $footerEl;
                });
            }

            // Tab switching
            $tabNav.on('click', '.mfe-tab-nav-btn', function (e) {
                e.preventDefault();
                e.stopPropagation();

                var $btn = $(this);
                var idx = $btn.data('tab-index');

                // Preserve vertical scroll anchor so clicking a tab never jumps to page top
                var scrollX = window.pageXOffset || document.documentElement.scrollLeft || 0;
                var scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
                var btnOffsetTop = $btn.offset().top;
                var btnViewportDiff = btnOffsetTop - scrollY;

                // Temporarily lock container min-height to prevent document height collapse
                var currHeight = $panelsContainer.outerHeight();
                if (currHeight > 0) {
                    $panelsContainer.css('min-height', currHeight + 'px');
                }

                $tabNav.find('.mfe-tab-nav-btn').removeClass('active');
                $btn.addClass('active');

                $panelsContainer.children('.mfe-tab-panel').hide();
                var $activePanel = $panelsContainer.children('.mfe-tab-panel[data-tab-index="' + idx + '"]');
                $activePanel.show();
                if ($container.hasClass('mfe-group-row-fields') || $container.closest('.mfe-layout-row, .mfe-repeater-row-layout').length) {
                    $activePanel.css('display', 'flex');
                }

                // Unlock min-height
                $panelsContainer.css('min-height', '');

                // Restore exact scroll position anchored to tab button
                var newBtnTop = $btn.offset().top;
                var targetScrollY = Math.max(0, newBtnTop - btnViewportDiff);
                window.scrollTo(scrollX, targetScrollY);
                if (window.requestAnimationFrame) {
                    window.requestAnimationFrame(function () {
                        window.scrollTo(scrollX, targetScrollY);
                    });
                }

                // Safely refresh embedded CodeMirror instances inside the newly visible panel
                $activePanel.find('.CodeMirror').each(function () {
                    if (this.CodeMirror && typeof this.CodeMirror.refresh === 'function') {
                        this.CodeMirror.refresh();
                    }
                });

                if (typeof window.metaforge_evaluate_conditions === 'function') {
                    window.metaforge_evaluate_conditions();
                }

                return false;
            });

            // Activate first tab
            $tabNav.find('.mfe-tab-nav-btn').first().trigger('click');
        }
    }

    function mfeInitTabsAndAccordions(context) {
        var $root = context ? $(context) : $(document);

        // 1. Process top-level post edit groups
        var $groups = $root.hasClass('mfe-post-edit-group') ? $root : $root.find('.mfe-post-edit-group');
        $groups.each(function () {
            mfeProcessTabsInContainer($(this));
        });

        // 2. Process nested groups (.mfe-group-block-fields, .mfe-group-row-fields)
        var $nestedGroups = $root.hasClass('mfe-group-block-fields') || $root.hasClass('mfe-group-row-fields')
            ? $root
            : $root.find('.mfe-group-block-fields, .mfe-group-row-fields');
        $nestedGroups.each(function () {
            mfeProcessTabsInContainer($(this));
        });

        // 3. Process repeater rows and flexible content layouts
        var $repeaterRows = $root.hasClass('mfe-repeater-row-fields') || $root.hasClass('mfe-flexible-layout-fields')
            ? $root
            : $root.find('.mfe-repeater-row-fields, .mfe-flexible-layout-fields');
        $repeaterRows.each(function () {
            mfeProcessTabsInContainer($(this));
        });

        // 4. Container Accordion processing (.mfe-field-accordion)
        $root.find('.mfe-field-accordion').each(function () {
            var $acc = $(this);
            if ($acc.closest('.mfe-repeater-template, .mfe-flexible-template, template').length) return;
            if ($acc.data('accordion-initialized')) return;
            $acc.data('accordion-initialized', true);

            var $header = $acc.find('> .mfe-accordion-header');
            var $arrow = $header.find('.mfe-accordion-icon, .dashicons');
            var $body = $acc.find('> .mfe-accordion-body');
            var $openInput = $acc.children('.mfe-accordion-open-input');
            if (!$openInput.length) {
                $openInput = $acc.find('.mfe-accordion-open-input').first();
            }
            var fieldName = $acc.data('field-name') || '';

            // Check if open state was remembered in localStorage if input is missing
            if (fieldName && (!$openInput.length || $openInput.val() === '')) {
                try {
                    var localState = localStorage.getItem('mfe_acc_state_' + fieldName);
                    if (localState === '0') {
                        $acc.removeClass('mfe-accordion-open').addClass('mfe-accordion-closed');
                        $body.hide();
                        if ($openInput.length) $openInput.val('0');
                    } else if (localState === '1') {
                        $acc.removeClass('mfe-accordion-closed').addClass('mfe-accordion-open');
                        $body.show();
                        if ($openInput.length) $openInput.val('1');
                    }
                } catch (err) { }
            }

            if ($acc.hasClass('mfe-accordion-closed') || $body.is(':hidden')) {
                $arrow.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-right-alt2');
            } else {
                $arrow.removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
            }
        });

        // 4b. Re-index Flexible Content rows if present
        $root.find('.mfe-fc-rows').each(function () {
            mfeReindexFlexibleRows($(this));
        });

        // 4b. Legacy Accordion dividers processing (.mfe-accordion-field-divider)
        var $allAccordions = $root.find('.mfe-accordion-field-divider');
        $allAccordions.each(function () {
            var $accDivider = $(this);
            if ($accDivider.closest('.mfe-repeater-template, .mfe-flexible-template, template').length) return;

            var $accWrap = $accDivider.closest('.mfe-condition-watcher');
            if (!$accWrap.length) $accWrap = $accDivider;

            if ($accWrap.data('accordion-initialized')) return;
            $accWrap.data('accordion-initialized', true);

            var $accBody = $('<div class="mfe-accordion-body" style="padding:16px; border:1px solid #cbd5e1; border-top:none; border-radius:0 0 8px 8px; background:#fff; margin-bottom:16px; width:100%; box-sizing:border-box;"></div>');

            var $next = $accWrap.next();
            var $elementsToMove = $();
            while ($next.length && !isDirectAccordionDivider($next) && !isDirectTabDivider($next)) {
                var $curr = $next;
                $next = $next.next();
                $elementsToMove = $elementsToMove.add($curr);
            }

            if ($elementsToMove.length) {
                $accWrap.after($accBody);
                $accBody.append($elementsToMove);
            }

            $accDivider.off('click.mfeAcc').on('click.mfeAcc', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var $arrow = $accDivider.find('.dashicons-arrow-down-alt2, .dashicons-arrow-right-alt2');
                $accBody.slideToggle(200, function () {
                    if ($accBody.is(':visible')) {
                        $arrow.removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
                        $accDivider.css('border-radius', '6px 6px 0 0');
                    } else {
                        $arrow.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-right-alt2');
                        $accDivider.css('border-radius', '6px');
                    }
                });
                return false;
            });
        });
    }

    mfeInitTabsAndAccordions();

    // Re-initialize tabs/accordions when repeater rows are added
    $(document).on('mfe:row-added', function (e, newRow) {
        if (newRow && $(newRow).length) {
            var scrollX = window.pageXOffset || document.documentElement.scrollLeft || 0;
            var scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
            setTimeout(function () {
                mfeInitTabsAndAccordions(newRow);
                window.scrollTo(scrollX, scrollY);
            }, 60);
        }
    });

});

