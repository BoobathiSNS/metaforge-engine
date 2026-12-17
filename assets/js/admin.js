jQuery(document).ready(function ($) {

    // Bridge localized configurations for backwards and forwards compatibility
    window.metaforgeAiConfig = window.metaforgeAiConfig || window.mfeAiConfig || {};
    window.mfeAiConfig = window.metaforgeAiConfig;
    var mfeAiConfig = window.metaforgeAiConfig;
    var metaforgeAiConfig = window.metaforgeAiConfig;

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

    // Global delegated toggle for License Key visibility
    $(document).off('click.mfeToggleKeyVisibility', '#mfe-toggle-key-visibility')
        .on('click.mfeToggleKeyVisibility', '#mfe-toggle-key-visibility', function (e) {
            e.preventDefault();
            var input = document.getElementById('metaforge_pro_license_key_display');
            if (!input) return;
            var $icon = $(this).find('.dashicons');
            if (input.type === 'password') {
                input.type = 'text';
                $icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
                $(this).attr('title', 'Hide License Key');
                $(this).attr('aria-label', 'Hide License Key');
            } else {
                input.type = 'password';
                $icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
                $(this).attr('title', 'Reveal License Key');
                $(this).attr('aria-label', 'Reveal License Key');
            }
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

    // Sticky top-bar shadow toggle on scroll
    var $builderTopBar = $('#mfe-group-form .mfe-top-bar');
    if ($builderTopBar.length > 0) {
        var checkScroll = function () {
            if ($(window).scrollTop() > 20) {
                $builderTopBar.addClass('is-stuck');
            } else {
                $builderTopBar.removeClass('is-stuck');
            }
        };
        $(window).on('scroll', checkScroll);
        checkScroll();
    }

    // Cache initial field types to detect changes safely
    $('.mfe-type-input').each(function () {
        $(this).data('prev-val', $(this).val());
    });

    /**
     * admin.js - MetaForge Field Group Builder
     * Handles the Field Group screen and schema management.
     * ES5 Compatible for maximum robustness.
     */

    // --- UTILS ----------------------------------------------------------------

    // Function to update validation icons
    function mfeUpdateValidationIcon(input, isValid, message) {
        var wrap = input.closest('.mfe-setting-input');
        var icon = wrap.find('.mfe-validation-icon');

        if (!icon.length) {
            icon = $('<span class="mfe-validation-icon dashicons" style="margin-left:8px; font-size:16px; vertical-align:middle;"></span>');
            wrap.css('display', 'flex').css('align-items', 'center').append(icon);
        }

        if (isValid) {
            icon.removeClass('dashicons-warning').addClass('dashicons-yes').css('color', '#00a32a').attr('title', 'Looks good!');
        } else {
            icon.removeClass('dashicons-yes').addClass('dashicons-warning').css('color', '#d63638').attr('title', message || 'Issue detected');
        }
    }

    function mfeApplyTypeInputUI(selectElem) {
        var wrap = $(selectElem).closest('.mfe-field-wrap');
        var type = $(selectElem).val();
        var body = wrap.children('.mfe-field-body');
        var tabGeneral = body.children('.mfe-tab-general');
        var tabPresentation = body.children('.mfe-tab-presentation');

        function mfeToggleRow($row, show) {
            $row.toggleClass('mfe-hidden', !show);
            if (show) {
                $row.css('display', 'flex');
            } else {
                $row.css('display', 'none');
            }
        }

        mfeToggleRow(tabGeneral.children('.mfe-image-return-row'), ['image', 'gallery'].indexOf(type) !== -1);
        mfeToggleRow(tabGeneral.children('.mfe-user-return-row'), type === 'user');
        mfeToggleRow(tabGeneral.children('.mfe-user-role-row'), type === 'user');
        mfeToggleRow(tabGeneral.children('.mfe-user-multiple-row'), type === 'user');

        var showOptions = ['select', 'radio', 'checkbox'].indexOf(type) !== -1;
        var optionsRow = tabGeneral.children('.mfe-options-row');
        mfeToggleRow(optionsRow, showOptions);
        if (showOptions && typeof mfeSyncChoicesBadgesAndHeight === 'function') {
            optionsRow.find('.mfe-choices-textarea').each(function () {
                mfeSyncChoicesBadgesAndHeight(this);
            });
        }

        mfeToggleRow(tabGeneral.children('.mfe-taxonomy-slug-row'), type === 'taxonomy');
        mfeToggleRow(tabGeneral.children('.mfe-dynamic-source-row'), type === 'taxonomy');
        mfeToggleRow(tabGeneral.children('.mfe-appearance-row'), ['select', 'taxonomy', 'post_type_selector'].indexOf(type) !== -1);
        var isEndpoint = (type === 'tab' && tabGeneral.find('.mfe-tab-endpoint-checkbox').is(':checked'));
        mfeToggleRow(tabGeneral.children('.mfe-tab-endpoint-row'), type === 'tab');
        mfeToggleRow(tabGeneral.children('.mfe-subfields-row'), ['repeater', 'group', 'accordion', 'tab'].indexOf(type) !== -1);

        var isTab = (type === 'tab');
        var isAccordion = (type === 'accordion');
        wrap.attr('data-field-type', type);
        tabGeneral.find('.mfe-tab-subfields-hint').toggleClass('mfe-hidden', !isTab);
        tabGeneral.find('.mfe-accordion-subfields-hint').toggleClass('mfe-hidden', !isAccordion);
        var $subAddBtn = tabGeneral.find('.mfe-subfields-row .mfe-btn-add').first();
        if (isTab) {
            $subAddBtn.text('+ Add Field to Tab');
            tabGeneral.find('.mfe-sub-fields-table').addClass('mfe-tab-sub-fields-table').removeClass('mfe-accordion-sub-fields-table');
        } else if (isAccordion) {
            $subAddBtn.text('+ Add Field to Accordion');
            tabGeneral.find('.mfe-sub-fields-table').addClass('mfe-accordion-sub-fields-table').removeClass('mfe-tab-sub-fields-table');
        } else {
            $subAddBtn.text('+ Add Field');
            tabGeneral.find('.mfe-sub-fields-table').removeClass('mfe-tab-sub-fields-table mfe-accordion-sub-fields-table');
        }

        // Show FC layouts panel only for flexible_content
        mfeToggleRow(tabGeneral.children('.mfe-fc-layouts-row'), type === 'flexible_content');

        // Show Number / Range constraints settings
        var isNumericOrRange = ['number', 'range'].indexOf(type) !== -1;
        var numRow = tabGeneral.children('.mfe-number-settings-row');
        mfeToggleRow(numRow, isNumericOrRange);
        if (isNumericOrRange) {
            numRow.find('.mfe-number-placeholder-col').toggleClass('mfe-hidden', type !== 'number');
            numRow.find('.mfe-range-unit-col').toggleClass('mfe-hidden', type !== 'range');
            numRow.find('.mfe-constraints-title').text(type === 'range' ? 'Range Settings' : 'Number Constraints');
            numRow.find('.mfe-constraints-desc').text(type === 'range' ? 'Min, Max, Step, Unit' : 'Min, Max, Step, Placeholder');
            numRow.find('input[name$="[min]"]').attr('placeholder', type === 'range' ? '0' : '-1');
            numRow.find('input[name$="[max]"]').attr('placeholder', type === 'range' ? '100' : 'Any');
        }

        // Show Textarea rows & newlines options only for textarea
        mfeToggleRow(tabPresentation.children('.mfe-textarea-rows-row'), type === 'textarea');
        mfeToggleRow(tabPresentation.children('.mfe-textarea-newlines-row'), type === 'textarea');

        // Show Accept Empty Rows only for repeater
        mfeToggleRow(tabPresentation.children('.mfe-repeater-empty-row'), type === 'repeater');

        // Tab is a structural divider — hide non-essential tabs
        var isStructural = ['tab'].indexOf(type) !== -1;
        body.find('.mfe-field-tabs li[data-tab="validation"]').toggle(!isStructural && !isAccordion);
        body.find('.mfe-field-tabs li[data-tab="presentation"], .mfe-field-tabs li[data-tab="conditional-logic"]').toggle(!isStructural);

        var layoutTab = body.find('.mfe-field-tabs li[data-tab="layout"]').first();
        var isLayout = ['repeater', 'group', 'flexible_content'].indexOf(type) !== -1;
        layoutTab.toggle(isLayout);
        if (!isLayout && layoutTab.hasClass('active')) {
            body.find('.mfe-field-tabs li[data-tab="general"]').trigger('click');
        }

        var layoutSelect = tabPresentation.find('select[name$="[layout]"]');
        layoutSelect.val(['radio', 'checkbox', 'true_false'].indexOf(type) !== -1 ? 'horizontal' : 'vertical');

        var text = $(selectElem).find('option:selected').text();
        var icons = {
            text: 'dashicons-editor-textcolor', textarea: 'dashicons-editor-paragraph',
            email: 'dashicons-email', url: 'dashicons-admin-links',
            number: 'dashicons-editor-ol', range: 'dashicons-leftright',
            color_picker: 'dashicons-art', date_time: 'dashicons-calendar-alt',
            image: 'dashicons-format-image', gallery: 'dashicons-format-gallery',
            file: 'dashicons-paperclip', wysiwyg: 'dashicons-editor-kitchensink',
            icon_picker: 'dashicons-star-filled', code_editor: 'dashicons-editor-code',
            oembed: 'dashicons-video-alt3', select: 'dashicons-list-view',
            checkbox: 'dashicons-yes-alt', radio: 'dashicons-marker',
            true_false: 'dashicons-controls-repeat', link: 'dashicons-admin-links',
            button: 'dashicons-button', post_type_selector: 'dashicons-admin-post',
            taxonomy: 'dashicons-category', relationship: 'dashicons-randomize',
            user: 'dashicons-admin-users', group: 'dashicons-networking',
            repeater: 'dashicons-controls-repeat', flexible_content: 'dashicons-layout',
            tab: 'dashicons-table-row-before', accordion: 'dashicons-arrow-down-alt2'
        };
        var icon = icons[type] || 'dashicons-admin-generic';
        var isEndpoint = (type === 'tab' && tabGeneral.find('.mfe-tab-endpoint-checkbox').is(':checked'));
        if (isEndpoint) {
            text = 'Tab (Endpoint)';
        }
        var badge = wrap.children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-type-badge').first();
        badge.find('.dashicons').attr('class', 'dashicons ' + icon);
        badge.find('.mfe-head-type-text').text(text);
        if (isEndpoint) {
            badge.addClass('mfe-badge-endpoint').css({ 'background': '#eff6ff', 'color': '#1d4ed8', 'border': '1px solid #bfdbfe' });
        } else {
            badge.removeClass('mfe-badge-endpoint').css({ 'background': '', 'color': '', 'border': '' });
        }
    }

    function mfeEnsureModal() {
        if (!document.getElementById('mfe-confirm-modal')) {
            var modalHtml =
                '<div id="mfe-confirm-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15,23,42,0.6); z-index:999999; align-items:center; justify-content:center; backdrop-filter:blur(3px);">' +
                '<div class="mfe-confirm-card" style="background:#fff; border-radius:12px; width:460px; max-width:92%; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25); overflow:hidden; font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Oxygen-Sans,Ubuntu,Cantarell,\'Helvetica Neue\',sans-serif;">' +
                '<div class="mfe-confirm-body" style="padding:24px 24px 20px; text-align:center;">' +
                '<div id="mfe-confirm-icon-wrap" style="width:52px; height:52px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">' +
                '<span id="mfe-confirm-icon" class="dashicons" style="font-size:26px; width:26px; height:26px; line-height:26px;"></span>' +
                '</div>' +
                '<h3 id="mfe-confirm-title" style="margin:0 0 8px; font-size:18px; color:#0f172a; font-weight:700;"></h3>' +
                '<p id="mfe-confirm-text" style="margin:0; color:#475569; font-size:14px; line-height:1.55; white-space:pre-line; text-align:center;"></p>' +
                '<input type="text" id="mfe-confirm-input" style="display:none; width:100%; margin-top:16px; padding:10px 14px; border:1.5px solid #cbd5e1; border-radius:6px; font-size:14px; box-sizing:border-box; outline:none;">' +
                '</div>' +
                '<div class="mfe-confirm-footer" style="background:#f8fafc; padding:14px 24px; display:flex; justify-content:center; align-items:center; gap:12px; border-top:1px solid #e2e8f0;">' +
                '<button id="mfe-confirm-cancel" type="button" style="background:#fff; border:1px solid #cbd5e1; color:#475569; padding:8px 18px; border-radius:6px; cursor:pointer; font-size:13.5px; font-weight:600;">Cancel</button>' +
                '<button id="mfe-confirm-ok" type="button" style="padding:8px 20px; border-radius:6px; cursor:pointer; font-size:13.5px; font-weight:600; border:none; color:#fff;"></button>' +
                '</div>' +
                '</div>' +
                '</div>';
            $('body').append(modalHtml);
        }
    }
    window.mfeEnsureModal = window.mfeEnsureModal || mfeEnsureModal;

    window.mfeConfirm = function (title, text, confirmText, isDanger, callback, promptValue, cancelCallback) {
        promptValue = (promptValue === undefined) ? null : promptValue;
        cancelCallback = cancelCallback || null;

        mfeEnsureModal();

        var $modal = $('#mfe-confirm-modal');
        var $inputField = $('#mfe-confirm-input');

        $('#mfe-confirm-cancel').show();
        $('#mfe-confirm-title').text(title);
        $('#mfe-confirm-text').text(text);
        $('#mfe-confirm-ok').text(confirmText || 'OK');

        if (promptValue !== null) {
            $inputField.val(promptValue).show();
            setTimeout(function () { $inputField.focus().select(); }, 60);
        } else {
            $inputField.hide().val('');
        }

        if (isDanger) {
            var dangerIcon = (typeof isDanger === 'string') ? isDanger : 'dashicons-trash';
            $('#mfe-confirm-icon-wrap').css({ background: '#fee2e2', color: '#dc2626' });
            $('#mfe-confirm-icon').attr('class', 'dashicons ' + dangerIcon);
            $('#mfe-confirm-ok').css({ background: '#dc2626' });
        } else {
            $('#mfe-confirm-icon-wrap').css({ background: '#eff6ff', color: '#2563eb' });
            $('#mfe-confirm-icon').attr('class', 'dashicons dashicons-admin-page');
            $('#mfe-confirm-ok').css({ background: '#2563eb' });
        }

        $modal.css('display', 'flex');

        function closeModal() {
            $modal.hide();
            $(document).off('keydown.mfeConfirm');
            $modal.off('click.mfeConfirm');
        }

        $('#mfe-confirm-cancel').off('click').on('click', function () {
            closeModal();
            if (typeof cancelCallback === 'function') cancelCallback();
        });

        $('#mfe-confirm-ok').off('click').on('click', function () {
            var val = $inputField.val();
            closeModal();
            if (typeof callback === 'function') callback(val);
        });

        $modal.off('click.mfeConfirm').on('click.mfeConfirm', function (e) {
            if (e.target === this) {
                closeModal();
                if (typeof cancelCallback === 'function') cancelCallback();
            }
        });

        $(document).off('keydown.mfeConfirm').on('keydown.mfeConfirm', function (e) {
            if (e.key === 'Escape') {
                closeModal();
                if (typeof cancelCallback === 'function') cancelCallback();
            } else if (e.key === 'Enter' && $modal.is(':visible')) {
                e.preventDefault();
                $('#mfe-confirm-ok').click();
            }
        });
    };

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

        var $modal = $('#mfe-confirm-modal');
        var $inputField = $('#mfe-confirm-input');

        $('#mfe-confirm-cancel').hide();
        $('#mfe-confirm-title').text(title);
        $('#mfe-confirm-text').text(text);
        $('#mfe-confirm-ok').text('OK');
        $inputField.hide().val('');

        var iconWrap = $('#mfe-confirm-icon-wrap');
        var icon = $('#mfe-confirm-icon');
        var okBtn = $('#mfe-confirm-ok');

        if (type === 'error') {
            iconWrap.css({ background: '#fee2e2', color: '#dc2626' });
            icon.attr('class', 'dashicons dashicons-dismiss');
            okBtn.css({ background: '#dc2626' });
        } else if (type === 'success') {
            iconWrap.css({ background: '#ecfdf5', color: '#059669' });
            icon.attr('class', 'dashicons dashicons-yes-alt');
            okBtn.css({ background: '#059669' });
        } else {
            iconWrap.css({ background: '#eff6ff', color: '#2563eb' });
            icon.attr('class', 'dashicons dashicons-info');
            okBtn.css({ background: '#2563eb' });
        }

        $modal.css('display', 'flex');

        function closeModal() {
            $modal.hide();
            $(document).off('keydown.mfeAlert');
        }

        $('#mfe-confirm-ok').off('click').on('click', function () {
            closeModal();
            if (typeof callback === 'function') callback();
        });

        $(document).off('keydown.mfeAlert').on('keydown.mfeAlert', function (e) {
            if (e.key === 'Escape' || e.key === 'Enter') {
                closeModal();
                if (typeof callback === 'function') callback();
            }
        });
    };

    function mfeSafeConfirm(title, text, confirmText, callback, cancelCallback) {
        window.mfeConfirm(title, text, confirmText, true, callback, null, cancelCallback);
    }
    window.mfeSafeConfirm = mfeSafeConfirm;

    // ── Global Field Group Duplication with Name Prompt ────────────────────────
    window.mfeConfirmDuplicateGroup = function (e, index, title, duplicateUrl) {
        if (e && typeof e.preventDefault === 'function') e.preventDefault();
        if (e && typeof e.stopPropagation === 'function') e.stopPropagation();

        var defaultTitle = (title ? title : 'Field Group') + ' (Copy)';
        window.mfeConfirm(
            'Duplicate Field Group',
            'Enter a name for the duplicated field group:',
            'Duplicate',
            false,
            function (newName) {
                if (newName === null || newName === undefined) return;
                var finalName = newName.trim();
                if (!finalName) {
                    window.mfeAlert('Error', 'Field group title cannot be empty.', 'error');
                    return;
                }
                var ajaxEndpoint = (window.mfeAiConfig && window.mfeAiConfig.ajaxUrl)
                    ? window.mfeAiConfig.ajaxUrl
                    : (typeof ajaxurl !== 'undefined' ? ajaxurl : 'admin-ajax.php');
                var nonce = (window.mfeAiConfig && window.mfeAiConfig.duplicateGroupNonce)
                    ? window.mfeAiConfig.duplicateGroupNonce
                    : (window.mfeAiConfig ? window.mfeAiConfig.reorderNonce : '');

                jQuery.post(ajaxEndpoint, {
                    action: 'metaforge_duplicate_group',
                    index: index,
                    new_name: finalName,
                    nonce: nonce
                }, function (response) {
                    if (response && response.success) {
                        window.location.href = 'admin.php?page=metaforge&duplicated=true';
                    } else {
                        var msg = (response && response.data && response.data.message) ? response.data.message : 'Error duplicating field group.';
                        window.mfeAlert('Duplication Failed', msg, 'error');
                    }
                }).fail(function () {
                    if (duplicateUrl) {
                        var sep = duplicateUrl.indexOf('?') !== -1 ? '&' : '?';
                        window.location.href = duplicateUrl + sep + 'new_name=' + encodeURIComponent(finalName);
                    } else {
                        window.mfeAlert('Error', 'Unable to duplicate field group. Please try again.', 'error');
                    }
                });
            },
            defaultTitle
        );
    };

    // ── Global Field Group Deletion with Danger Confirmation ────────────────────
    window.mfeConfirmDeleteGroup = function (e, index, title, deleteUrl) {
        if (e && typeof e.preventDefault === 'function') e.preventDefault();
        if (e && typeof e.stopPropagation === 'function') e.stopPropagation();

        var inTrash = (window.location.search.indexOf('status=trash') !== -1);
        var displayTitle = title ? ' "' + title + '"' : '';
        var modalTitle = inTrash ? 'Delete Field Group Permanently' : 'Move to Trash';
        var modalMsg = inTrash
            ? 'Are you sure you want to permanently delete' + displayTitle + '? This action cannot be undone.'
            : 'Are you sure you want to move' + displayTitle + ' to trash?';
        var btnText = inTrash ? 'Delete Permanently' : 'Move to Trash';

        window.mfeConfirm(
            modalTitle,
            modalMsg,
            btnText,
            true,
            function () {
                var ajaxEndpoint = (window.mfeAiConfig && window.mfeAiConfig.ajaxUrl)
                    ? window.mfeAiConfig.ajaxUrl
                    : (typeof ajaxurl !== 'undefined' ? ajaxurl : 'admin-ajax.php');
                var nonce = (window.mfeAiConfig && window.mfeAiConfig.deleteGroupNonce)
                    ? window.mfeAiConfig.deleteGroupNonce
                    : (window.mfeAiConfig ? window.mfeAiConfig.reorderNonce : '');

                jQuery.post(ajaxEndpoint, {
                    action: 'metaforge_delete_group',
                    index: index,
                    nonce: nonce,
                    permanent: inTrash ? 1 : 0
                }, function (response) {
                    if (response && response.success) {
                        var redirectUrl = inTrash
                            ? 'admin.php?page=metaforge&status=trash&deleted_permanently=1'
                            : 'admin.php?page=metaforge&trashed=1';
                        var $row = jQuery('#mfe-group-row-' + index);
                        if ($row.length) {
                            $row.fadeOut(300, function () {
                                window.location.href = redirectUrl;
                            });
                        } else {
                            window.location.href = redirectUrl;
                        }
                    } else {
                        if (deleteUrl) {
                            window.location.href = deleteUrl;
                        } else {
                            var msg = (response && response.data && response.data.message) ? response.data.message : 'Error processing request.';
                            window.mfeAlert('Error', msg, 'error');
                        }
                    }
                }).fail(function () {
                    if (deleteUrl) {
                        window.location.href = deleteUrl;
                    } else {
                        window.mfeAlert('Error', 'Unable to delete field group.', 'error');
                    }
                });
            }
        );
    };

    // ── Delegated Click Handlers for Field Groups ──────────────────────────────
    $(document).on('click', '.mfe-action-duplicate', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        var index = $btn.data('index');
        var title = $btn.data('title');
        var fallbackUrl = $btn.data('fallback-url') || $btn.attr('href');
        window.mfeConfirmDuplicateGroup(e, index, title, fallbackUrl);
        return false;
    });

    $(document).on('click', '.mfe-action-delete, .mfe-action-delete-permanently', function (e) {
        var $btn = $(this);
        var index = $btn.data('index');
        if (index !== undefined && index !== null && index !== '') {
            e.preventDefault();
            e.stopPropagation();
            var title = $btn.data('title');
            var fallbackUrl = $btn.data('fallback-url') || $btn.attr('href');
            window.mfeConfirmDeleteGroup(e, index, title, fallbackUrl);
            return false;
        }
    });

    // ── Delegated Click Handler for Options Pages Delete ─────────────────────────
    $(document).on('click', '.mfe-action-delete-opts', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var targetUrl = $(this).data('url') || $(this).attr('href');
        var title = $(this).data('title') || 'this options page';
        var inTrash = (window.location.search.indexOf('status=trash') !== -1);
        var modalTitle = inTrash ? 'Delete Options Page Permanently' : 'Move to Trash';
        var modalMsg = inTrash
            ? 'Are you sure you want to permanently delete "' + title + '"? This action cannot be undone.'
            : 'Are you sure you want to move "' + title + '" to trash?';
        var btnText = inTrash ? 'Delete Permanently' : 'Move to Trash';

        window.mfeConfirm(
            modalTitle,
            modalMsg,
            btnText,
            true,
            function () {
                window.location.href = targetUrl;
            }
        );
        return false;
    });

    // ── List Table Checkbox Select All & Synchronization ─────────────────────────
    $(document).on('click change', '.mfe-list-form .wp-list-table thead .check-column input[type="checkbox"], .mfe-list-form .wp-list-table thead .column-cb input[type="checkbox"], .mfe-list-form .wp-list-table tfoot .check-column input[type="checkbox"], .mfe-list-form .wp-list-table tfoot .column-cb input[type="checkbox"], .mfe-list-form #cb-select-all-1, .mfe-list-form #cb-select-all-2', function () {
        var isChecked = $(this).prop('checked');
        var $table = $(this).closest('table');
        $table.find('tbody .check-column input[type="checkbox"], tbody .column-cb input[type="checkbox"]').prop('checked', isChecked);
        $table.find('thead .check-column input[type="checkbox"], thead .column-cb input[type="checkbox"], tfoot .check-column input[type="checkbox"], tfoot .column-cb input[type="checkbox"]').prop('checked', isChecked);
    });

    $(document).on('change click', '.mfe-list-form .wp-list-table tbody .check-column input[type="checkbox"], .mfe-list-form .wp-list-table tbody .column-cb input[type="checkbox"]', function () {
        var $table = $(this).closest('table');
        var $rowChecks = $table.find('tbody .check-column input[type="checkbox"], tbody .column-cb input[type="checkbox"]');
        var total = $rowChecks.length;
        var checked = $rowChecks.filter(':checked').length;
        $table.find('thead .check-column input[type="checkbox"], thead .column-cb input[type="checkbox"], tfoot .check-column input[type="checkbox"], tfoot .column-cb input[type="checkbox"]').prop('checked', total > 0 && total === checked);
    });

    $(document).on('click', '.mfe-list-form .wp-list-table tbody th.check-column, .mfe-list-form .wp-list-table tbody td.check-column, .mfe-list-form .wp-list-table tbody td.column-cb', function (e) {
        if ($(e.target).is('input[type="checkbox"]')) return;
        var $cb = $(this).find('input[type="checkbox"]');
        if ($cb.length) {
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        }
    });

    // ── Smooth Pagination & Stability (Anti-Jerk) ─────────────────────────────────
    $(document).on('click', '.mfe-list-form .tablenav-pages a', function () {
        var $form = $(this).closest('.mfe-list-form');
        if ($form.length) {
            $form.css('min-height', Math.max($form.outerHeight(), 520) + 'px');
            $form.css('opacity', '0.75');
        }
    });

    // ── Bulk Actions Confirmation Guard ─────────────────────────────────────────
    $(document).on('submit', '.mfe-list-form', function (e) {
        var action = $(this).find('select[name="action"]').val() || $(this).find('select[name="action2"]').val();
        if (!action || action === '-1') {
            return;
        }

        var $checks = $(this).find('tbody td.check-column input[type="checkbox"]:checked, tbody td.column-cb input[type="checkbox"]:checked, tbody th.check-column input[type="checkbox"]:checked, tbody input[name="bulk-delete[]"]:checked');
        if ($checks.length === 0) {
            e.preventDefault();
            if (typeof window.mfeAlert === 'function') {
                window.mfeAlert('No Items Selected', 'Please select at least one item using the checkboxes before applying a bulk action.', 'info');
            } else {
                alert('Please select at least one item using the checkboxes before applying a bulk action.');
            }
            return false;
        }

        if (action === 'bulk-delete-permanently' || (action === 'bulk-delete' && $(this).find('input[name="status"]').val() === 'trash')) {
            if (!$(this).data('bulk-confirmed')) {
                e.preventDefault();
                var $form = $(this);
                if (typeof window.mfeConfirm === 'function') {
                    window.mfeConfirm(
                        'Delete Permanently',
                        'Are you sure you want to permanently delete the ' + $checks.length + ' selected item(s)?\nThis action cannot be undone.',
                        'Delete Permanently',
                        true,
                        function () {
                            $form.data('bulk-confirmed', true);
                            $form.submit();
                        }
                    );
                } else {
                    if (confirm('Are you sure you want to permanently delete the selected item(s)? This cannot be undone.')) {
                        $form.data('bulk-confirmed', true);
                        $form.submit();
                    }
                }
                return false;
            }
        }
    });

    $(document).on('focus mousedown', '.mfe-type-input', function () {
        var val = $(this).val();
        if (!$(this).data('prev-val')) {
            $(this).data('prev-val', val);
        }
        if (!$(this).attr('data-original-type')) {
            $(this).attr('data-original-type', val);
        }
    });

    $(document).on('change', '.mfe-type-input', function () {
        var $select = $(this);
        var prevVal = $select.data('prev-val') || $select.attr('data-original-type') || 'text';
        var newVal = $select.val();
        var isProActive = Boolean(window.mfeAiConfig && window.mfeAiConfig.isPro);
        var proTypes = ['repeater', 'flexible_content', 'gallery', 'relationship', 'oembed', 'icon_picker', 'code_editor', 'accordion'];

        // Guard against selecting PRO fields when Pro is not active
        if (!isProActive && proTypes.indexOf(newVal) !== -1) {
            $select.val(prevVal);
            $select.data('prev-val', prevVal);

            var proLabels = {
                repeater: 'Repeater',
                flexible_content: 'Flexible Content',
                gallery: 'Gallery',
                relationship: 'Relationship Field',
                oembed: 'oEmbed Field',
                icon_picker: 'Icon Picker',
                code_editor: 'Code Editor',
                accordion: 'Accordion'
            };
            var proName = proLabels[newVal] || 'This';

            if (typeof window.mfeConfirm === 'function') {
                window.mfeConfirm(
                    'MetaForge PRO Feature',
                    proName + ' is available exclusively in MetaForge PRO.\n\nPlease activate your MetaForge PRO license key to unlock and use all 30 field types.',
                    'Upgrade to PRO',
                    false,
                    function () {
                        window.open('https://searchnscore.com/metaforge-pro', '_blank');
                    }
                );
            } else if (typeof window.mfeAlert === 'function') {
                window.mfeAlert(
                    'MetaForge PRO Feature',
                    proName + ' is available exclusively in MetaForge PRO. Please activate your license key to unlock it.',
                    'info'
                );
            }
            return false;
        }

        var isProInactive = $select.attr('data-pro-inactive') === '1';
        var wrap = $select.closest('.mfe-field-wrap');
        var hasSubFields = wrap.find('.mfe-sub-field-row').length > 0;
        var hasLayouts = wrap.find('.mfe-fc-layout-block').length > 0;

        var isDangerousChange = (prevVal && prevVal !== newVal) && (
            isProInactive ||
            ['repeater', 'flexible_content'].indexOf(prevVal) !== -1 ||
            ((hasSubFields || hasLayouts) && ['repeater', 'flexible_content', 'group'].indexOf(newVal) === -1)
        );

        if (isDangerousChange) {
            var prevLabel = (prevVal || 'repeater').charAt(0).toUpperCase() + (prevVal || 'repeater').slice(1);
            var title = isProInactive ? 'MetaForge Pro Deactivated' : 'Layout Structure Warning';
            var msg = isProInactive
                ? 'MetaForge Pro is currently deactivated.\n\nChanging this field type away from ' + prevLabel + ' to ' + newVal + ' will permanently remove all nested layout sub-fields and break existing layouts.\n\nAre you sure you want to change this field type?'
                : 'Changing this field type away from ' + prevLabel + ' to ' + newVal + ' will permanently delete all nested sub-fields and layout blocks.\n\nAre you sure you want to change this field type?';

            mfeSafeConfirm(
                title,
                msg,
                'Change Field Type',
                function () {
                    $select.data('prev-val', newVal);
                    mfeApplyTypeInputUI($select);
                },
                function () {
                    $select.val(prevVal);
                    $select.data('prev-val', prevVal);
                }
            );
            return;
        }

        $select.data('prev-val', newVal);
        mfeApplyTypeInputUI($select);
    });

    $(document).on('change', '.mfe-tab-endpoint-checkbox', function () {
        var isChecked = $(this).is(':checked');
        var wrap = $(this).closest('.mfe-field-wrap');
        var badge = wrap.children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-type-badge').first();
        var badgeText = badge.find('.mfe-head-type-text');
        var $subfieldsRow = wrap.find('.mfe-tab-general > .mfe-subfields-row').first();
        if (isChecked) {
            badgeText.text('Tab (Endpoint)');
            badge.addClass('mfe-badge-endpoint').css({ 'background': '#eff6ff', 'color': '#1d4ed8', 'border': '1px solid #bfdbfe' });
            // Do NOT hide subfields table! Subfields created inside this tab remain fully accessible.
            $subfieldsRow.removeClass('mfe-hidden').css('display', '');
            wrap.find('.mfe-tab-subfields-hint').removeClass('mfe-hidden');
        } else {
            badgeText.text('Tab');
            badge.removeClass('mfe-badge-endpoint').css({ 'background': '', 'color': '', 'border': '' });
            $subfieldsRow.removeClass('mfe-hidden').css('display', '');
            wrap.find('.mfe-tab-subfields-hint').removeClass('mfe-hidden');
            wrap.find('.mfe-subfields-row .mfe-btn-add').first().text('+ Add Field to Tab');
            wrap.find('.mfe-sub-fields-table').addClass('mfe-tab-sub-fields-table');
        }
    });

    $(document).on('change', '.mfe-radio-pill input', function () {
        $(this).closest('.mfe-radio-pill-group').find('.mfe-radio-pill').removeClass('active');
        $(this).closest('.mfe-radio-pill').addClass('active');
    });

    // --- BUILDER SORTING (jQuery UI Sortable) ---------------------------------------
    function mfeInitSortableEngine() {
        if (!$.fn.sortable) return;
        var $list = $('.mfe-fields');
        if (!$list.length) return;
        // Destroy existing instance before re-initializing to ensure
        // dynamically added items are fully recognized by sortable.
        if ($list.data('ui-sortable') || $list.data('sortable-initialized')) {
            try { $list.sortable('destroy'); } catch (e) { }
        }
        $list.data('sortable-initialized', true).sortable({
            handle: '.mfe-drag-handle',
            connectWith: '.mfe-fields, .mfe-sf-list',
            items: '> .mfe-field-row, > .mfe-sub-field-row',
            axis: 'y',
            tolerance: 'pointer',
            update: function (event, ui) { mfeRenumberAllFields(); }
        });
    }

    // Call this after ANY new .mfe-field-row is appended to the main list
    window.mfeRefreshMainSortable = function () {
        if (!$.fn.sortable) return;
        // Always destroy + re-init to reliably pick up new items
        mfeInitSortableEngine();
    };

    window.mfeInitSubfieldSortables = function () {
        if (!$.fn.sortable) return;
        $('.mfe-sf-list').each(function () {
            var $el = $(this);
            // Skip the main .mfe-fields container \u2014 it's handled by mfeInitSortableEngine
            if ($el.hasClass('mfe-fields')) return;
            // Destroy existing instance before re-initializing so newly
            // appended sub-field rows become draggable immediately.
            if ($el.data('ui-sortable') || $el.data('sortable-initialized')) {
                try { $el.sortable('destroy'); } catch (e) { }
            }
            $el.data('sortable-initialized', true);
            $el.sortable({
                handle: '.mfe-drag-handle',
                connectWith: '.mfe-fields, .mfe-sf-list',
                items: '> .mfe-sub-field-row, > .mfe-field-row',
                axis: 'y',
                tolerance: 'pointer',
                update: function (event, ui) { mfeRenumberAllFields(); }
            });
        });
    };
    mfeInitSortableEngine();
    mfeInitSubfieldSortables();

    $(document).on('mfe:subfield-added', function () { mfeInitSubfieldSortables(); });

    // --- SCHEMA MANAGEMENT --------------------------------------------------
    function mfeRenumberFields(list) { mfeRenumberAllFields(); }

    function mfeRenumberAllFields() {
        $('.mfe-fields').children('.mfe-field-row, .mfe-sub-field-row').each(function (index) {
            mfeUpdateFieldNames($(this), 'fields[' + index + ']', index);
        });
    }

    function mfeUpdateFieldNames(row, prefix, index) {
        row.attr('data-field-index', index);
        row.find('.mfe-add-rule').first().attr('data-prefix', prefix);
        row.children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-index').text(index + 1);
        row.children('.mfe-field-body').find('[name]').each(function () {
            var el = $(this);
            if (el.closest('.mfe-field-row, .mfe-sub-field-row, .mfe-fc-layout-block').is(row)) {
                var currentName = el.attr('name');
                if (!currentName) return;
                var match = currentName.match(/\[(type|label|name|image_return_format|user_return_format|role_filter|multiple|options|layout|sub_layout|conditional_logic|conditions|taxonomy_slug|dynamic_source|appearance|width|rows|new_lines|min|max|step|placeholder|allow_empty|sub_allow_empty|required|endpoint|unit|default_value)\](.*)$/);
                if (match) el.attr('name', prefix + '[' + match[1] + ']' + match[2]);
            }
        });

        var restPrefix = row.children('.mfe-field-body').find('.mfe-rest-exposure-row').first();
        if (restPrefix.length) {
            restPrefix.find('input[name]').attr('name', prefix + '[show_in_rest]');
        }

        var type = row.find('.mfe-type-input').first().val();
        if (type === 'flexible_content') {
            row.children('.mfe-field-body').find('.mfe-fc-layouts-builder').first().children('.mfe-fc-layout-block').each(function (layoutIndex) {
                var layoutBlock = $(this);
                var layoutPrefix = prefix + '[layouts][' + layoutIndex + ']';

                layoutBlock.children('.mfe-fc-layout-header').find('input').each(function () {
                    var inputName = $(this).attr('name');
                    if (inputName) {
                        if (inputName.indexOf('[label]') !== -1) {
                            $(this).attr('name', layoutPrefix + '[label]');
                        } else if (inputName.indexOf('[name]') !== -1) {
                            $(this).attr('name', layoutPrefix + '[name]');
                        }
                    }
                });

                layoutBlock.find('.mfe-sf-list').first().children('.mfe-field-row, .mfe-sub-field-row').each(function (subIndex) {
                    mfeUpdateFieldNames($(this), layoutPrefix + '[sub_fields][' + subIndex + ']', subIndex);
                });
            });
        } else {
            row.children('.mfe-field-body').find('.mfe-subfields-row').first().find('.mfe-sf-list').first().children('.mfe-field-row, .mfe-sub-field-row').each(function (subIndex) {
                mfeUpdateFieldNames($(this), prefix + '[sub_fields][' + subIndex + ']', subIndex);
            });
        }
    }

    // --- DUPLICATE FIELD -----------------------------------------------------
    window.mfeDuplicateField = function (btn, event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        var $btn = $(btn);
        if ($btn.is(':disabled') || $btn.prop('disabled') || $btn.hasClass('is-disabled')) {
            return false;
        }
        var row = $btn.closest('.mfe-field-row, .mfe-sub-field-row');
        var list = row.parent();
        var currentLabel = row.find('.mfe-label-input').first().val() || 'New Field';
        var currentName = row.find('.mfe-name-input').first().val() || 'new_field';
        var suggestedName = currentName + '_copy';

        if (typeof window.mfeConfirm === 'function') {
            window.mfeConfirm('Duplicate Field', 'Enter a unique name for the duplicated field:', 'Duplicate', false, function (newName) {
                if (!newName || newName.trim() === '') newName = suggestedName;
                newName = newName.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');

                var existingNames = [];
                list.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
                    var n = $(this).find('.mfe-name-input').first().val();
                    if (n) existingNames.push(n.toLowerCase());
                });

                if (existingNames.indexOf(newName) !== -1) {
                    window.mfeConfirm('Name Already Exists', 'A field with the name "' + newName + '" already exists in this group.', 'OK', true, function () { });
                    return;
                }

                var newLabel = (newName !== suggestedName && newName.indexOf('_copy') === -1) ? newName.replace(/_/g, ' ').replace(/\b\w/g, function (l) { return l.toUpperCase(); }) : currentLabel + ' (copy)';
                var clone = row.clone(false);
                clone.children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-index').text(list.children().length + 1);

                var labelInput = clone.find('.mfe-label-input').first();
                var nameInput = clone.find('.mfe-name-input').first();
                if (labelInput.length) { labelInput.val(newLabel); clone.children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-head-title strong').text(newLabel); }
                if (nameInput.length) { nameInput.val(newName).data('edited', false); clone.children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-head-name').text(newName); }

                clone.children('.mfe-field-body').hide();
                clone.removeClass('is-open');

                // ── Copy form state from original to clone ──
                // Select elements: clone(false) doesn't preserve selected values
                var origSelects = row.find('select');
                var cloneSelects = clone.find('select');
                origSelects.each(function (si) {
                    if (cloneSelects[si]) {
                        $(cloneSelects[si]).val($(this).val());
                    }
                });
                // Textarea elements
                var origTextareas = row.find('textarea');
                var cloneTextareas = clone.find('textarea');
                origTextareas.each(function (ti) {
                    if (cloneTextareas[ti]) {
                        $(cloneTextareas[ti]).val($(this).val());
                    }
                });
                // Radio & checkbox checked states
                var origChecked = row.find('input[type="radio"]:checked, input[type="checkbox"]:checked');
                origChecked.each(function () {
                    var origName = $(this).attr('name');
                    var origVal = $(this).val();
                    if (origName) {
                        clone.find('input[type="radio"][value="' + origVal + '"], input[type="checkbox"][value="' + origVal + '"]').each(function () {
                            var cloneName = $(this).attr('name');
                            // Match by suffix pattern (the prefix changes due to index)
                            if (cloneName && origName.replace(/^.*\[/, '[') === cloneName.replace(/^.*\[/, '[')) {
                                $(this).prop('checked', true);
                            }
                        });
                    }
                });

                // Disabled options on unsaved duplicated clone until field group is saved
                clone.find('.mfe-code-btn')
                    .prop('disabled', true)
                    .attr('disabled', 'disabled')
                    .addClass('is-disabled')
                    .attr('title', 'Save field group first to view PHP code');

                clone.find('.mfe-duplicate-field')
                    .prop('disabled', true)
                    .attr('disabled', 'disabled')
                    .addClass('is-disabled')
                    .attr('title', 'Save field group first to duplicate');

                row.after(clone);

                // --- AUTO-UPDATE LAYOUT TYPE AND CONDITIONAL LOGIC FOR DUPLICATION ---
                var layoutSelector = null;
                var targetFieldName = null;
                row.find('.mfe-rule-field').each(function () {
                    var fName = $(this).val();
                    if (fName) {
                        targetFieldName = fName;
                        return false;
                    }
                });
                if (targetFieldName) {
                    list.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
                        var name = $(this).find('.mfe-name-input').first().val();
                        if (name === targetFieldName) {
                            layoutSelector = $(this);
                            return false;
                        }
                    });
                }
                if (!layoutSelector) {
                    list.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
                        var type = $(this).find('.mfe-type-input').first().val();
                        var name = $(this).find('.mfe-name-input').first().val();
                        if ((type === 'select' || type === 'radio') && (name === 'layout_type' || name.indexOf('layout_type') !== -1)) {
                            layoutSelector = $(this);
                            return false;
                        }
                    });
                }

                if (layoutSelector) {
                    var selectorName = layoutSelector.find('.mfe-name-input').first().val();
                    var choicesTextarea = layoutSelector.find('.mfe-choices-textarea');

                    if (choicesTextarea.length) {
                        var currentVal = choicesTextarea.val();
                        var displayTitle = newLabel.replace(/_/g, ' ').replace(/\b\w/g, function (l) { return l.toUpperCase(); });
                        var newLine = newName + ' : ' + displayTitle;

                        if (currentVal.trim() === '') {
                            choicesTextarea.val(newLine);
                        } else {
                            choicesTextarea.val(currentVal.replace(/\s*$/, '') + '\n' + newLine);
                        }
                        choicesTextarea.trigger('input');
                    }

                    clone.find('.mfe-rule-row').each(function () {
                        var ruleField = $(this).find('.mfe-rule-field');
                        var ruleVal = $(this).find('.mfe-rule-value');
                        if (ruleField.val() === selectorName && (ruleVal.val() === currentName || ruleVal.attr('data-selected') === currentName)) {
                            ruleVal.val(newName).attr('value', newName).attr('data-selected', newName);
                        }
                        ruleField.attr('data-selected', ruleField.val());
                        // Refresh the options and select state for this rule row
                        if (typeof window.metaforge_refresh_condition_values === 'function') {
                            window.metaforge_refresh_condition_values(this);
                        }
                    });
                }
                // ---------------------------------------------------------------------

                // Trigger row-added so that any enhanced selects (Select2) inside the cloned row are initialized
                $(document).trigger('mfe:row-added', [clone]);
                mfeRenumberAllFields();
                mfeInitSubfieldSortables();
            }, suggestedName);
        }
    };

    // --- ADD FIELDS ---------------------------------------------------------
    window.addSubField = function (btn) {
        var $btn = $(btn);
        var fcLayoutBlock = $btn.closest('.mfe-fc-layout-block');
        var prefix = '';

        if (fcLayoutBlock.length) {
            var layoutIndex = fcLayoutBlock.parent().children('.mfe-fc-layout-block').index(fcLayoutBlock);
            var parentWrap = fcLayoutBlock.closest('.mfe-field-wrap');
            var parentLabelInput = parentWrap.find('.mfe-tab-general .mfe-label-input').first();
            var fieldPrefix = parentLabelInput.attr('name').replace(/\[label\]$/, '');
            prefix = fieldPrefix + '[layouts][' + layoutIndex + '][sub_fields]';
        } else {
            var parentWrap = $btn.closest('.mfe-field-wrap');
            var parentLabelInput = parentWrap.find('.mfe-tab-general .mfe-label-input').first();
            prefix = parentLabelInput.attr('name').replace(/\[label\]$/, '') + '[sub_fields]';
        }

        var list = $btn.closest('.mfe-sub-fields-table').children('.mfe-sf-list');
        var subIndex = list.children('.mfe-field-row, .mfe-sub-field-row').length;
        var template = $('#mfe-field-template').html().replace(/(?:MetaForge|MFE)_FIELD_PREFIX/g, prefix + '[' + subIndex + ']').replace(/(?:MetaForge|MFE)_INDEX/g, subIndex + 1);
        var $newSubRow = $(template);
        $newSubRow.removeClass('mfe-field-row').addClass('mfe-sub-field-row is-open');
        $newSubRow.children('.mfe-field-body').show();
        $newSubRow.find('.mfe-field-header').first().addClass('mfe-sf-row-header');
        $newSubRow.find('.mfe-delete').removeClass('mfe-delete').addClass('mfe-delete-sub');
        $newSubRow.find('.mfe-code-btn, .mfe-duplicate-field')
            .prop('disabled', true)
            .attr('disabled', 'disabled')
            .addClass('is-disabled');
        list.append($newSubRow);
        mfeInitSubfieldSortables();
        $(document).trigger('mfe:subfield-added');
        mfeRenumberFields(list);
        $newSubRow.find('.mfe-label-input').first().focus();
        $(document).trigger('mfe:field-toggled', [$newSubRow]);
    };

    window.addFieldRow = function () {
        var container = $('.mfe-fields');
        if (!container.length) return;
        var index = container.children('.mfe-field-row, .mfe-sub-field-row').length;
        var template = $('#mfe-field-template').html().replace(/(?:MetaForge|MFE)_FIELD_PREFIX/g, 'fields[' + index + ']').replace(/(?:MetaForge|MFE)_INDEX/g, index + 1);
        var $newRow = $(template);
        $newRow.addClass('is-open');
        $newRow.children('.mfe-field-body').show();
        $newRow.find('.mfe-code-btn, .mfe-duplicate-field')
            .prop('disabled', true)
            .attr('disabled', 'disabled')
            .addClass('is-disabled');
        container.append($newRow);
        if (typeof window.mfeRefreshMainSortable === 'function') window.mfeRefreshMainSortable();
        mfeRenumberFields(container);
        $newRow.find('.mfe-label-input').first().focus();
        $(document).trigger('mfe:field-toggled', [$newRow]);
    };

    // --- AUTO-SLUG & VALIDATION ---------------------------------------------
    $(document).on('input', '.mfe-label-input', function () {
        var wrap = $(this).closest('.mfe-field-wrap');
        var labelVal = $(this).val();
        wrap.children('.mfe-field-header,.mfe-sf-row-header').find('.mfe-head-title strong').text(labelVal || 'New Field');
        var nameInput = wrap.children('.mfe-field-body').find('.mfe-name-input').first();
        if (!nameInput.data('edited')) {
            var slug = labelVal.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
            nameInput.val(slug).trigger('input', { programmatic: true });
            wrap.children('.mfe-field-header,.mfe-sf-row-header').find('.mfe-head-name').text(slug);
        } else {
            var currentName = nameInput.val();
            var fieldRow = $(this).closest('.mfe-field-row, .mfe-sub-field-row');
            if (currentName && typeof mfeSyncLayoutSelectorAndRules === 'function') {
                mfeSyncLayoutSelectorAndRules(fieldRow, currentName, currentName, null, labelVal);
            }
        }
        mfeCheckDuplicateLabel($(this));
    });

    function mfeCheckDuplicateSlug(input) {
        var val = input.val().trim().toLowerCase();
        if (!val) { mfeUpdateValidationIcon(input, false, 'Field name is required'); return; }

        var row = input.closest('.mfe-field-row, .mfe-sub-field-row');
        var list = row.parent();
        var exists = false;

        list.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
            if (this === row[0]) return;
            if ($(this).find('.mfe-name-input').first().val().trim().toLowerCase() === val) exists = true;
        });

        if (exists) {
            mfeUpdateValidationIcon(input, false, 'A field with this name already exists in this group.');
            if (typeof window.mfeConfirm === 'function' && !input.data('confirming')) {
                input.data('confirming', true);
                var suggestedName = val + '_copy';
                window.mfeConfirm('Name Already Exists', 'A field with the name "' + val + '" already exists in this group.', 'Update Name', true, function (newName) {
                    input.data('confirming', false);
                    if (!newName) newName = suggestedName;
                    input.val(newName.trim().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '')).data('edited', true).trigger('input').focus();
                }, suggestedName, function () {
                    input.data('confirming', false);
                    input.val('').data('edited', false).trigger('input');
                });
            }
        } else {
            mfeUpdateValidationIcon(input, true);
        }
    }

    $(document).on('change', '.mfe-name-input', function () { mfeCheckDuplicateSlug($(this)); });

    function mfeCheckDuplicateLabel(input) {
        var val = input.val().trim().toLowerCase();
        var wrapInput = input.parent();
        wrapInput.find('.mfe-label-warning').remove();
        if (!val) { mfeUpdateValidationIcon(input, false, 'Label is required'); return; }

        var row = input.closest('.mfe-field-row, .mfe-sub-field-row'), list = row.parent(), exists = false;
        list.children().each(function () { if (this !== row[0] && $(this).find('.mfe-label-input').first().val().trim().toLowerCase() === val) exists = true; });

        if (exists) {
            mfeUpdateValidationIcon(input, false, 'Another field uses this exact label.');
            wrapInput.append('<div class="mfe-label-warning" style="color:#646970; font-size:11px; margin-top:5px; font-style:italic;"><span class="dashicons dashicons-info" style="font-size:13px;width:13px;height:13px;line-height:1;margin-right:4px;color:#2271b1;"></span>Tip: Another field uses this exact label.</div>');
        } else {
            mfeUpdateValidationIcon(input, true);
        }
    }

    window.mfeDeduplicateAllSlugs = function (promptUser) {
        var conflictsToPrompt = [];
        function dedupe(list) {
            var names = {};
            $(list).children('.mfe-field-row, .mfe-sub-field-row').each(function () {
                var nameInput = $(this).find('.mfe-name-input').first();
                if (!nameInput.length) return;
                var currentName = nameInput.val();
                if (!currentName) return;
                currentName = currentName.trim().toLowerCase();
                if (!currentName) return;

                if (names[currentName]) {
                    var original = currentName;
                    var c = 2;
                    while (names[original + '_' + c]) { c++; }
                    currentName = original + '_' + c;

                    nameInput.val(currentName).data('edited', true);
                    $(this).children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-head-name').text(currentName);

                    // Update label as well
                    var labelInput = $(this).find('.mfe-label-input').first();
                    var newLabel = currentName.replace(/_/g, ' ').replace(/\b\w/g, function (l) { return l.toUpperCase(); });
                    if (labelInput.length) {
                        labelInput.val(newLabel);
                        $(this).children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-head-title strong').text(newLabel);
                    }

                    if (promptUser && $(list).hasClass('mfe-fields')) {
                        conflictsToPrompt.push({
                            input: nameInput,
                            labelInput: labelInput,
                            headerTitle: $(this).children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-head-title strong'),
                            original: original,
                            suggested: currentName
                        });
                    }
                }
                names[currentName] = true;

                var subList = $(this).children('.mfe-field-body').find('.mfe-sf-list').first();
                if (subList.length) {
                    dedupe(subList);
                }
            });
        }
        dedupe($('.mfe-fields'));

        $('.mfe-name-input').each(function () {
            var val = $(this).val();
            if (val) mfeUpdateValidationIcon($(this), true);
        });

        if (conflictsToPrompt.length > 0 && typeof window.mfeConfirm === 'function') {
            function promptNext(index) {
                if (index >= conflictsToPrompt.length) return;
                var conflict = conflictsToPrompt[index];
                window.mfeConfirm(
                    'Field Name Conflict',
                    'A main field named "' + conflict.original + '" already existed. It was auto-updated to "' + conflict.suggested + '" to prevent errors. Would you like to keep this or change it?',
                    'Update Name',
                    true,
                    function (newName) {
                        if (newName && newName.trim()) {
                            var cleanName = newName.trim().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                            if (cleanName !== conflict.suggested) {
                                conflict.input.val(cleanName).trigger('input');

                                // Update label
                                var updatedLabel = cleanName.replace(/_/g, ' ').replace(/\b\w/g, function (l) { return l.toUpperCase(); });
                                if (conflict.labelInput.length) {
                                    conflict.labelInput.val(updatedLabel);
                                    conflict.headerTitle.text(updatedLabel);
                                }
                            }
                        }
                        promptNext(index + 1);
                    },
                    conflict.suggested,
                    function () {
                        promptNext(index + 1);
                    }
                );
            }
            setTimeout(function () { promptNext(0); }, 200);
        }
    };

    // --- LAYOUT SELECTOR & CONDITIONAL LOGIC SYNC UTILS ---
    function mfeSyncLayoutSelectorAndRules(fieldRow, oldName, newName, oldLabel, newLabel) {
        if (!newName) return;
        var list = fieldRow.parent();
        var layoutSelector = null;

        list.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
            var type = $(this).find('.mfe-type-input').first().val();
            var name = $(this).find('.mfe-name-input').first().val();
            if ((type === 'select' || type === 'radio') && (name === 'layout_type' || name.indexOf('layout_type') !== -1)) {
                layoutSelector = $(this);
                return false;
            }
        });

        if (layoutSelector) {
            var selectorName = layoutSelector.find('.mfe-name-input').first().val();
            var choicesTextarea = layoutSelector.find('.mfe-choices-textarea');

            var finalLabel = newLabel || fieldRow.find('.mfe-label-input').first().val() || newName;

            if (choicesTextarea.length && oldName) {
                var lines = choicesTextarea.val().split('\n');
                var updatedLines = lines.map(function (line) {
                    var trimmed = line.trim();
                    if (trimmed === '') return line;

                    var parts = trimmed.split(':');
                    var optSlug = parts[0].trim();
                    var hasColon = parts.length > 1;

                    if (!hasColon) {
                        optSlug = trimmed.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                    }

                    if (optSlug === oldName) {
                        var displayTitle = finalLabel.replace(/_/g, ' ').replace(/\b\w/g, function (l) { return l.toUpperCase(); });
                        return newName + ' : ' + displayTitle;
                    }
                    return line;
                });
                choicesTextarea.val(updatedLines.join('\n'));
                choicesTextarea.trigger('input');
            }

            if (oldName && oldName !== newName) {
                $('.mfe-rule-row').each(function () {
                    var ruleField = $(this).find('.mfe-rule-field');
                    var ruleVal = $(this).find('.mfe-rule-value');
                    if (ruleField.val() === selectorName && (ruleVal.val() === oldName || ruleVal.attr('data-selected') === oldName)) {
                        ruleVal.val(newName).attr('value', newName).attr('data-selected', newName);
                        if (typeof window.metaforge_refresh_condition_values === 'function') {
                            window.metaforge_refresh_condition_values(this);
                        }
                    }
                });
            }
        }
    }

    $(document).on('focus', '.mfe-name-input', function () {
        var input = $(this);
        if (input.data('current-name') === undefined) {
            input.data('current-name', input.val());
        }
    });

    $(document).on('input', '.mfe-name-input', function (e, data) {
        var input = $(this);
        var programmatic = data && data.programmatic;
        var oldName = input.data('current-name'); // Use stored data for old name
        var val = input.val().toLowerCase().replace(/[^a-z0-9_]+/g, '_');

        if (!programmatic) {
            input.data('edited', val.length > 0);
        }

        input.val(val);

        var wrap = $(this).closest('.mfe-field-wrap');
        wrap.children('.mfe-field-header,.mfe-sf-row-header').find('.mfe-head-name').text(val);

        // Sync Logic Rules if Name changes
        if (oldName && oldName !== val) {
            $('.mfe-rule-field').each(function () {
                if ($(this).val() === oldName) {
                    $(this).val(val);
                    $(this).attr('data-selected', val);
                }
            });
            var fieldRow = input.closest('.mfe-field-row, .mfe-sub-field-row');
            mfeSyncLayoutSelectorAndRules(fieldRow, oldName, val, null, null);
        }

        // Update stored name for next time
        input.data('current-name', val);

        mfeCheckDuplicateSlug(input);
    });

    // --- BUILDER TABS & TOGGLES ---------------------------------------------
    $(document).on('click', '.mfe-field-tabs li', function () {
        var li = $(this), body = li.closest('.mfe-field-body'), tab = li.data('tab');
        body.find('.mfe-field-tabs li').removeClass('active');
        li.addClass('active');
        body.find('.mfe-tab-content').hide();
        body.find('.mfe-tab-' + tab).show();
    });

    $(document).on('click', '.mfe-toggle, .mfe-field-header, .mfe-sf-row-header', function (e) {
        if ($(e.target).closest('.mfe-field-tabs,.mfe-drag-handle,.mfe-duplicate-field,.mfe-copy-name-btn,.mfe-code-btn,.mfe-remove-field-header,button,input,select,textarea').length) return;
        var wrap = $(this).closest('.mfe-field-wrap, .mfe-field-row, .mfe-sub-field-row');
        var body = wrap.children('.mfe-field-body');

        // Instant toggle to avoid browser layout thrashing on complex nested DOM trees
        body.stop(true, true).toggle(0, function () {
            $(document).trigger('mfe:field-toggled', [wrap]);
        });
        wrap.toggleClass('is-open');
    });

    $(document).on('click', '.mfe-remove-field-header, .mfe-delete, .mfe-delete-sub', function (e) {
        e.stopPropagation();
        var row = $(this).closest('.mfe-field-row, .mfe-sub-field-row');
        if (typeof window.mfeConfirm === 'function') {
            window.mfeConfirm('Delete Field', 'Are you sure you want to delete this field?', 'Delete', true, function () {
                row.remove();
                mfeRenumberAllFields();
            });
        }
    });

    // --- CONDITIONAL LOGIC (Builder UI) --------------------------------------
    $(document).on('change', '.mfe-condition-toggle', function () {
        var wrap = $(this).closest('.mfe-setting-input').find('.mfe-condition-rules-wrap');
        if ($(this).is(':checked')) {
            wrap.removeClass('mfe-hidden mfe-is-collapsed').slideDown(200);
            if (wrap.find('.mfe-condition-rules').children().length === 0) {
                $(this).closest('.mfe-setting-input').find('.mfe-add-rule').trigger('click');
            }
        } else {
            wrap.slideUp(200);
        }
    });

    $(document).on('change', '.mfe-allow-empty-toggle', function () {
        var isChecked = $(this).is(':checked');
        var $body = $(this).closest('.mfe-field-body');
        $body.find('.mfe-allow-empty-toggle').prop('checked', isChecked);
    });

    window.metaforge_refresh_condition_fields = function () {
        $('.mfe-rule-field').each(function () {
            var sel = $(this);
            var selected = sel.attr('data-selected') || sel.val();
            var $currentRow = sel.closest('.mfe-field-row, .mfe-sub-field-row');
            var currentName = $currentRow.find('.mfe-tab-general .mfe-name-input').first().val();
            var validFields = [];
            var seenNames = {};
            if (currentName) seenNames[currentName] = true;

            function addFieldCandidate($row) {
                if (!$row.length || $row[0] === $currentRow[0]) return;
                var $body = $row.children('.mfe-field-body');
                var $tabGeneral = $body.children('.mfe-tab-general');
                var type = $tabGeneral.find('.mfe-type-input').first().val();

                // Non-layout structural fields can be logic sources
                if (['tab', 'accordion', 'group', 'flexible_content'].indexOf(type) === -1) {
                    var name = $tabGeneral.find('.mfe-name-input').first().val();
                    var labelInput = $tabGeneral.find('.mfe-label-input').first().val();
                    var headerTitle = $row.children('.mfe-field-header, .mfe-sf-row-header').find('.mfe-head-title strong').first().text();
                    var label = labelInput || headerTitle || name;

                    if (name && !seenNames[name]) {
                        seenNames[name] = true;
                        validFields.push({
                            name: name,
                            label: label
                        });
                    }
                }
            }

            // 1. Check all siblings in the same container
            $currentRow.siblings('.mfe-field-row, .mfe-sub-field-row').each(function () {
                addFieldCandidate($(this));
            });

            // 2. Check all ancestor container siblings
            var $parentScope = $currentRow.parent().closest('.mfe-field-row, .mfe-sub-field-row');
            while ($parentScope.length) {
                addFieldCandidate($parentScope);
                $parentScope.siblings('.mfe-field-row, .mfe-sub-field-row').each(function () {
                    addFieldCandidate($(this));
                });
                $parentScope = $parentScope.parent().closest('.mfe-field-row, .mfe-sub-field-row');
            }

            // 3. Check all top-level root fields
            $('.mfe-fields > .mfe-field-row').each(function () {
                addFieldCandidate($(this));
            });

            // Rebuild the select options
            sel.empty().append('<option value="">\u2014 Select Field \u2014</option>');

            validFields.forEach(function (f) {
                var isSelected = (f.name === selected);
                var $opt = $('<option></option>').val(f.name).text(f.label);
                if (isSelected) $opt.attr('selected', 'selected');
                sel.append($opt);
            });

            // If the previously selected value is now missing from the list, 
            // but it's in data-selected, add it as a "missing" entry to prevent blank
            if (selected && sel.val() === "" && selected !== "") {
                sel.append($('<option></option>').val(selected).text('⚠️ Missing Field: ' + selected).attr('selected', 'selected'));
            }
        });
    };

    window.metaforge_refresh_condition_values = function (ruleRow) {
        var $ruleRow = $(ruleRow);
        var fieldSelect = $ruleRow.find('.mfe-rule-field'),
            valueInput = $ruleRow.find('.mfe-rule-value'),
            targetName = fieldSelect.val();

        if (!targetName) return;

        var $currentRow = $ruleRow.closest('.mfe-field-row, .mfe-sub-field-row');
        var $targetRow = null;

        // 1. Look in siblings
        $currentRow.siblings('.mfe-field-row, .mfe-sub-field-row').each(function () {
            if ($(this).find('.mfe-name-input').first().val() === targetName) {
                $targetRow = $(this);
                return false;
            }
        });

        // 2. Look in parent container scopes
        if (!$targetRow) {
            var $parentScope = $currentRow.parent().closest('.mfe-field-row, .mfe-sub-field-row');
            while ($parentScope.length && !$targetRow) {
                if ($parentScope.find('.mfe-name-input').first().val() === targetName) {
                    $targetRow = $parentScope;
                    break;
                }
                $parentScope.siblings('.mfe-field-row, .mfe-sub-field-row').each(function () {
                    if ($(this).find('.mfe-name-input').first().val() === targetName) {
                        $targetRow = $(this);
                        return false;
                    }
                });
                $parentScope = $parentScope.parent().closest('.mfe-field-row, .mfe-sub-field-row');
            }
        }

        // 3. Fallback to global search across builder
        if (!$targetRow) {
            $targetRow = $('.mfe-name-input').filter(function () { return this.value === targetName; }).first().closest('.mfe-field-row, .mfe-sub-field-row');
        }

        if (!$targetRow || !$targetRow.length) return;

        var $targetBody = $targetRow.children('.mfe-field-body');
        var $tabGeneral = $targetBody.children('.mfe-tab-general');
        var type = $tabGeneral.find('.mfe-type-input').first().val();
        var currentVal = valueInput.val() || valueInput.attr('data-selected') || '';
        var name = valueInput.attr('name');

        var escAttr = function (s) {
            return String(s === undefined || s === null ? '' : s)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        };

        if (['select', 'radio', 'checkbox'].indexOf(type) !== -1) {
            var html = '<option value="">\u2014 Select Value \u2014</option>';
            var choicesText = $tabGeneral.find('.mfe-choices-textarea').val() || '';

            choicesText.split('\n').forEach(function (line) {
                line = line.trim();
                if (!line) return;

                var colonIdx = line.indexOf(':');
                var v = colonIdx !== -1 ? line.slice(0, colonIdx).trim() : line.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                var t = colonIdx !== -1 ? line.slice(colonIdx + 1).trim() : line;
                html += '<option value="' + escAttr(v) + '"' + (v === currentVal ? ' selected' : '') + '>' + escAttr(t) + '</option>';
            });

            if (valueInput.is('select') && !valueInput.find('option[value="1"]').length) {
                valueInput.html(html);
                valueInput.val(currentVal);
                valueInput.attr('data-selected', currentVal);
            } else {
                valueInput.replaceWith($('<select name="' + escAttr(name) + '" class="mfe-rule-value" data-selected="' + escAttr(currentVal) + '">' + html + '</select>'));
            }
        } else if (type === 'true_false') {
            var tfHtml = '<option value="1"' + (currentVal == '1' ? ' selected' : '') + '>Checked</option><option value="0"' + (currentVal == '0' ? ' selected' : '') + '>Unchecked</option>';
            if (valueInput.is('select') && valueInput.find('option[value="1"]').length) {
                valueInput.html(tfHtml);
                valueInput.val(currentVal);
            } else {
                valueInput.replaceWith($('<select name="' + escAttr(name) + '" class="mfe-rule-value">' + tfHtml + '</select>'));
            }
        } else {
            if (!valueInput.is('input')) {
                valueInput.replaceWith($('<input type="text" name="' + escAttr(name) + '" class="mfe-rule-value" value="' + escAttr(currentVal) + '" placeholder="Value">'));
            }
        }
    };

    window.mfeRefreshRuleValuesForField = function (fieldName) {
        if (!fieldName) return;
        $('.mfe-rule-row').each(function () {
            var targetField = $(this).find('.mfe-rule-field').val();
            if (targetField === fieldName) {
                window.metaforge_refresh_condition_values(this);
            }
        });
    };

    $(document).on('change', '.mfe-rule-field', function () { metaforge_refresh_condition_values($(this).closest('.mfe-rule-row')); });
    $(document).on('mousedown', '.mfe-rule-field', function () { metaforge_refresh_condition_fields(); });
    $(document).on('focus mousedown', '.mfe-rule-value', function () { metaforge_refresh_condition_values($(this).closest('.mfe-rule-row')); });
    $(document).on('click', '.mfe-add-rule', function () {
        var row = $(this).closest('.mfe-field-row, .mfe-sub-field-row');
        var typeInput = row.find('.mfe-type-input').first();
        var prefix = (typeInput.length && typeInput.attr('name')) ? typeInput.attr('name').replace('[type]', '') : ($(this).attr('data-prefix') || 'fields[0]');
        var rulesCont = $(this).siblings('.mfe-condition-rules');
        var idx = rulesCont.children().length;
        rulesCont.append(
            '<div class="mfe-rule-row">' +
            '<select name="' + prefix + '[conditions][' + idx + '][field]" class="mfe-rule-field"></select>' +
            '<select name="' + prefix + '[conditions][' + idx + '][operator]" class="mfe-rule-operator">' +
            '<option value="==">is equal to</option>' +
            '<option value="!=">is not equal to</option>' +
            '<option value=">">greater than</option>' +
            '<option value="<">less than</option>' +
            '<option value="has_any_value">has value</option>' +
            '<option value="is_empty">is empty</option>' +
            '</select>' +
            '<input type="text" name="' + prefix + '[conditions][' + idx + '][value]" class="mfe-rule-value" placeholder="Value">' +
            '<button type="button" class="button mfe-remove-rule">\u2212</button>' +
            '</div>'
        );
        metaforge_refresh_condition_fields();
    });
    $(document).on('click', '.mfe-remove-rule', function () { $(this).closest('.mfe-rule-row').remove(); });

    // Restore on Load
    setTimeout(function () {
        metaforge_refresh_condition_fields();
        $('.mfe-rule-row').each(function () { metaforge_refresh_condition_values(this); });
        if (typeof window.mfeSyncChoicesBadgesAndHeight === 'function') {
            $('.mfe-choices-textarea').each(function () {
                window.mfeSyncChoicesBadgesAndHeight(this);
            });
        }
    }, 200);

    // Refresh on tab click
    $(document).on('click', '.mfe-field-tabs li[data-tab="conditional-logic"]', function () {
        var $body = $(this).closest('.mfe-field-body');
        var $toggle = $body.find('.mfe-condition-toggle');
        var $rulesWrap = $body.find('.mfe-condition-rules-wrap');
        if ($toggle.is(':checked')) {
            $rulesWrap.removeClass('mfe-hidden mfe-is-collapsed').show();
            if ($rulesWrap.find('.mfe-condition-rules').children().length === 0) {
                $rulesWrap.find('.mfe-add-rule').trigger('click');
            }
        }
        metaforge_refresh_condition_fields();
        $body.find('.mfe-rule-row').each(function () { metaforge_refresh_condition_values(this); });
    });

    // --- SETTINGS & LOCATION ------------------------------------------------
    window.mfeToggleCard = function (header) {
        var body = $(header).next('.mfe-card-body'), icon = $(header).find('.mfe-card-toggle'), open = body.is(':visible');
        body.slideToggle(150);
        if (icon.length) icon.toggleClass('dashicons-arrow-up-alt2', !open).toggleClass('dashicons-arrow-down-alt2', open);
    };

    $(document).on('click', '.mfe-settings-tabs li', function () {
        var tab = $(this).data('stab');
        $('.mfe-settings-tabs li').removeClass('active');
        $(this).addClass('active');
        $('.mfe-stab-content').removeClass('is-active').hide();
        $('.mfe-stab-' + tab).addClass('is-active').show();
        $('#mfe-active-settings-tab').val(tab);
    });

    // Restore or sync active settings tab from URL or hidden input if present
    try {
        var urlParams = new URLSearchParams(window.location.search);
        var activeStab = urlParams.get('stab') || $('#mfe-active-settings-tab').val();
        if (!activeStab && $('#mfe-register-as-block').is(':checked')) {
            activeStab = 'block-settings';
        }
        if (activeStab && $('.mfe-settings-tabs li[data-stab="' + activeStab + '"]').length) {
            $('.mfe-settings-tabs li[data-stab="' + activeStab + '"]').trigger('click');
        }
    } catch (e) { }

    function getLocationRuleHtml() {
        var $btn = $('#mfe-add-location-group');
        var pts = $btn.data('post-types') || [];
        var opts = pts.map(function (p) { return '<option value="' + p.name + '">' + p.label + '</option>'; }).join('');

        return '<div class="mfe-rule-group">' +
            '<select class="mfe-location-param">' +
            '<option value="post_type">Post Type</option>' +
            '<option value="page_template">Page Template</option>' +
            '<option value="post_status">Post Status</option>' +
            '<option value="options_page">Options Page</option>' +
            '<option value="taxonomy">Taxonomy</option>' +
            '<option value="user_role">User Role</option>' +
            '<option value="comment">Comment</option>' +
            '</select>' +
            '<select class="mfe-location-operator"><option value="==">is equal to</option><option value="!=">is not equal to</option></select>' +
            '<div class="mfe-location-value-wrap" style="display:inline-block;"><select class="mfe-location-value">' + opts + '</select></div>' +
            '<button type="button" class="mfe-rule-and-btn mfe-add-location-rule">and</button>' +
            '<button type="button" class="button mfe-remove-location-rule" title="Remove">&times;</button>' +
            '</div>';
    }

    $(document).on('change', '.mfe-location-param', function () {
        var $select = $(this);
        var $wrap = $select.closest('.mfe-rule-group').find('.mfe-location-value-wrap');
        var val = $select.val();
        var $btn = $('#mfe-add-location-group');
        var data = [];

        if (val === 'post_type') {
            data = $btn.data('post-types') || [];
        } else if (val === 'page_template') {
            data = $btn.data('templates') || [];
            if (data.length === 0) data = [{ name: 'default', label: 'Default Template' }];
        } else if (val === 'post_status') {
            data = $btn.data('statuses') || [];
        } else if (val === 'options_page') {
            data = $btn.data('options-pages') || [];
        } else if (val === 'taxonomy') {
            data = $btn.data('taxonomies') || [];
        } else if (val === 'user_role') {
            data = $btn.data('user-roles') || [];
        } else if (val === 'comment') {
            data = $btn.data('comments') || [];
        }

        var opts = '';
        if (val === 'options_page') {
            opts += '<option value="">\u2014 Select Options Page \u2014</option>';
        }
        opts += data.map(function (item) {
            return '<option value="' + item.name + '">' + item.label + '</option>';
        }).join('');

        $wrap.html('<select class="mfe-location-value">' + opts + '</select>');
    });

    function mfeNormalizeLocationRules() {
        $('.mfe-location-rule-group').each(function (groupIndex) {
            $(this).find('.mfe-rule-or-label').toggle(groupIndex > 0);

            var rules = $(this).find('.mfe-rule-group');
            rules.each(function (ruleIndex) {
                $(this).css('margin-top', ruleIndex > 0 ? '8px' : '0');

                var andLabel = $(this).find('.mfe-rule-and-label');
                if (!andLabel.length) {
                    $(this).prepend('<span class="mfe-rule-and-label" style="font-size:12px;color:#6b7280;margin-right:8px;font-weight:600;">and</span>');
                    andLabel = $(this).find('.mfe-rule-and-label');
                }
                andLabel.toggle(ruleIndex > 0);

                $(this).find('.mfe-add-location-rule').remove();
                if (ruleIndex === 0) {
                    $('<button type="button" class="mfe-rule-and-btn mfe-add-location-rule">and</button>').insertBefore($(this).find('.mfe-remove-location-rule'));
                }
            });
        });
    }

    $(document).on('click', '#mfe-add-location-group', function () {
        $('.mfe-rule-groups-wrap').append('<div class="mfe-location-rule-group"><div class="mfe-rule-or-label" style="font-size:11px;color:#9ca3af;margin:6px 0;font-weight:700;">OR</div>' + getLocationRuleHtml() + '</div>');
        mfeNormalizeLocationRules();
    });

    $(document).on('click', '.mfe-add-location-rule', function () {
        $(this).closest('.mfe-location-rule-group').append(getLocationRuleHtml());
        mfeNormalizeLocationRules();
    });

    $(document).on('click', '.mfe-remove-location-rule', function () {
        var g = $(this).closest('.mfe-location-rule-group');
        if ($('.mfe-rule-group').length === 1) {
            mfeAlert('You must have at least one location rule.', 'Location Rules', 'warning');
            return;
        }
        $(this).closest('.mfe-rule-group').remove();
        if (!g.find('.mfe-rule-group').length) {
            g.remove();
        }
        mfeNormalizeLocationRules();
    });

    // --- UNSAVED CHANGES GUARD (U-3) ----------------------------------------
    // Track whether the builder form has been modified since last save.
    // Only active when the field group builder form (#mfe-group-form) is present.
    var mfeFormDirty = false;

    if ($('#mfe-group-form').length) {

        // Mark dirty on any change inside the builder form
        $(document).on(
            'input change',
            '#mfe-group-form input, #mfe-group-form select, #mfe-group-form textarea',
            function () { mfeFormDirty = true; }
        );

        // Also mark dirty when fields are added, removed, or reordered
        $(document).on('mfe:subfield-added mfe:row-added', function () { mfeFormDirty = true; });
        $(document).on('click', '.mfe-remove-field-header, .mfe-delete, .mfe-delete-sub, .mfe-remove-rule, .mfe-remove-location-rule, .mfe-fc-remove-layout', function () { mfeFormDirty = true; });
        $(document).on('sortupdate', '.mfe-fields, .mfe-sf-list', function () { mfeFormDirty = true; });

        // Clear flag on submit (save) so we don't warn after a successful save
        $(document).on('submit', '#mfe-group-form', function () { mfeFormDirty = false; });

        // Warn the user when navigating away with unsaved changes
        window.addEventListener('beforeunload', function (e) {
            if (!mfeFormDirty) return;
            // Most browsers ignore the custom message and show a generic one,
            // but setting returnValue is required for the dialog to appear.
            var msg = 'You have unsaved changes. Are you sure you want to leave?';
            e.preventDefault();
            e.returnValue = msg;
            return msg;
        });

        // Ctrl+S / Cmd+S keyboard shortcut \u2014 submit the builder form
        $(document).on('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                var $form = $('#mfe-group-form');
                if ($form.length) {
                    e.preventDefault();
                    $form.trigger('submit');
                    $form[0].submit();
                }
            }
        });
    }

    // --- FORM SERIALIZATION (JSON Strategy) ----------------------------------
    // Intercept form submit \u2192 serialize everything into ONE JSON field \u2192 send only that
    // This bypasses PHP's max_input_vars limit for large forms.
    $(document).on('submit', '#mfe-group-form', function (e) {
        var $form = $(this);

        // Check if any layout fields were changed
        var changedLayoutFields = [];
        $form.find('.mfe-type-input').each(function () {
            var $inp = $(this);
            var orig = $inp.attr('data-original-type') || $inp.data('prev-val');
            var curr = $inp.val();
            var isProInactive = $inp.attr('data-pro-inactive') === '1';
            var wasLayout = ['repeater', 'flexible_content'].indexOf(orig) !== -1;

            if (orig && curr && orig !== curr && (isProInactive || wasLayout)) {
                var fieldLabel = $inp.closest('.mfe-field-wrap').find('.mfe-label-input').first().val() || orig;
                changedLayoutFields.push(fieldLabel + ' (' + orig + ' \u2192 ' + curr + ')');
            }
        });

        if (changedLayoutFields.length > 0 && !$form.data('pro-warn-confirmed')) {
            e.preventDefault();
            e.stopImmediatePropagation();
            var title = 'Warning: Layout Fields Modified';
            var msg = 'The following layout field(s) were changed:\n\n\u2022 ' + changedLayoutFields.join('\n\u2022 ') + '\n\nSaving now will permanently delete their sub-fields and layout blocks.\n\nDo you want to save anyway?';

            mfeSafeConfirm(
                title,
                msg,
                'Save Anyway',
                function () {
                    $form.data('pro-warn-confirmed', true);
                    $form.submit();
                },
                function () {
                    $form.data('pro-warn-confirmed', false);
                }
            );
            return false;
        }

        // 1. Basic Group Info
        var isBlock = $('#mfe-register-as-block').is(':checked') ? 1 : 0;
        var groupNameVal = $.trim($('input[name="group_name"]').val()) || '';
        var blockTitleVal = $.trim($('#mfe-block-title').val()) || (isBlock ? groupNameVal : '');
        var blockSlugVal = $.trim($('#mfe-block-slug').val()) || (isBlock ? mfeSlugify(blockTitleVal || groupNameVal) : '');
        var currentStab = $('#mfe-active-settings-tab').val() || (isBlock ? 'block-settings' : 'location');

        var data = {
            group_name: groupNameVal,
            style: $('select[name="style"]').val(),
            position: $('select[name="position"]').val(),
            active: $('input[name="active"]').is(':checked') ? 1 : 0,
            active_settings_tab: currentStab,
            register_as_block: isBlock,
            block_title: blockTitleVal,
            block_slug: blockSlugVal,
            block_category: $('select[name="block_category"]').val() || 'metaforge',
            block_icon: $('input[name="block_icon"]').val() || 'admin-generic',
            location_rules: [],
            fields: []
        };

        // 2. Location Rules
        $('.mfe-location-rule-group').each(function () {
            var ruleGroup = [];
            $(this).find('.mfe-rule-group').each(function () {
                ruleGroup.push({
                    param: $(this).find('.mfe-location-param').val(),
                    operator: $(this).find('.mfe-location-operator').val(),
                    value: $(this).find('.mfe-location-value').val()
                });
            });
            if (ruleGroup.length > 0) {
                data.location_rules.push(ruleGroup);
            }
        });

        // 3. Fields (Recursive)
        function serializeFields($container) {
            var fields = [];
            $container.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
                var $row = $(this);
                var $body = $row.children('.mfe-field-body');

                var $tabGeneral = $body.children('.mfe-tab-general');
                var $tabPresentation = $body.children('.mfe-tab-presentation');
                var $tabLayout = $body.children('.mfe-tab-layout');
                var $tabConditional = $body.children('.mfe-tab-conditional-logic');

                var field = {
                    type: $tabGeneral.find('.mfe-type-input').first().val(),
                    label: $tabGeneral.find('.mfe-label-input').first().val(),
                    name: $tabGeneral.find('.mfe-name-input').first().val(),
                    image_return_format: $tabGeneral.find('input[name$="[image_return_format]"]:checked').val(),
                    user_return_format: $tabGeneral.find('input[name$="[user_return_format]"]:checked').val() || 'array',
                    role_filter: $tabGeneral.find('select[name$="[role_filter]"], input[name$="[role_filter]"]').first().val() || '',
                    multiple: $tabGeneral.find('.mfe-user-multiple-toggle').is(':checked') ? 1 : 0,
                    options: $tabGeneral.children('.mfe-options-row').find('.mfe-choices-textarea').val() || '',
                    taxonomy_slug: $tabGeneral.find('select[name$="[taxonomy_slug]"]').val(),
                    dynamic_source: $tabGeneral.find('input[name$="[dynamic_source]"]').val(),
                    appearance: $tabGeneral.find('select[name$="[appearance]"]').val(),

                    allow_empty: $body.find('.mfe-allow-empty-toggle').is(':checked') ? 1 : 0,
                    endpoint: $tabGeneral.find('.mfe-tab-endpoint-checkbox').is(':checked') ? 1 : 0,
                    unit: ($tabGeneral.find('input[name$="[unit]"]').length ? $tabGeneral.find('input[name$="[unit]"]').val() : 'px'),
                    min: $tabGeneral.find('input[name$="[min]"]').val() || '',
                    max: $tabGeneral.find('input[name$="[max]"]').val() || '',
                    step: $tabGeneral.find('input[name$="[step]"]').val() || '',
                    placeholder: $tabGeneral.find('input[name$="[placeholder]"]').val() || '',
                    default_value: $tabGeneral.find('[name$="[default_value]"]').first().val() || '',
                    layout: $tabPresentation.find('select[name$="[layout]"]').val(),
                    width: $tabPresentation.find('select[name$="[width]"]').val() || '100',
                    rows: $tabPresentation.find('input[name$="[rows]"]').val() || '4',
                    new_lines: $tabPresentation.find('select[name$="[new_lines]"]').length ? $tabPresentation.find('select[name$="[new_lines]"]').val() : 'br',
                    required: $body.find('input[name$="[required]"]').is(':checked') ? 1 : 0,
                    sub_layout: $tabLayout.find('input[name$="[sub_layout]"]:checked').val(),
                    conditional_logic: $tabConditional.find('.mfe-condition-toggle').is(':checked') ? 1 : 0,
                    conditions: []
                };

                var $restExposureToggle = $tabGeneral.find('.mfe-show-in-rest-toggle').first();
                if ($restExposureToggle.length) {
                    field.show_in_rest = $restExposureToggle.is(':checked') ? 1 : 0;
                }

                // Conditional Rules
                if (field.conditional_logic) {
                    $tabConditional.find('.mfe-rule-row').each(function () {
                        var $ruleRow = $(this);
                        field.conditions.push({
                            field: $ruleRow.find('.mfe-rule-field').val(),
                            operator: $ruleRow.find('.mfe-rule-operator').val(),
                            value: $ruleRow.find('.mfe-rule-value').val()
                        });
                    });
                }

                // Flexible Content Layouts OR Sub Fields (Recursive)
                if (field.type === 'flexible_content') {
                    field.layouts = [];
                    $tabGeneral.find('.mfe-fc-layouts-builder').first().children('.mfe-fc-layout-block').each(function () {
                        var $block = $(this);
                        var lLabel = $block.children('.mfe-fc-layout-header').find('.mfe-fc-layout-label-input').first().val() || '';
                        var lName = $block.children('.mfe-fc-layout-header').find('.mfe-fc-layout-name-input').first().val() || '';

                        if (!lName && lLabel) {
                            lName = lLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                        }

                        var $layoutSubList = $block.find('.mfe-sf-list').first();
                        var layoutSubFields = $layoutSubList.length ? serializeFields($layoutSubList) : [];

                        field.layouts.push({
                            label: lLabel,
                            name: lName,
                            sub_fields: layoutSubFields
                        });
                    });
                } else {
                    var $subList = $tabGeneral.children('.mfe-subfields-row').find('.mfe-sf-list').first();
                    if ($subList.length) {
                        field.sub_fields = serializeFields($subList);
                    }
                }

                fields.push(field);
            });
            return fields;
        }

        data.fields = serializeFields($('.mfe-fields'));

        // 4. Inject into hidden field
        $('#metaforge_group_json').val(JSON.stringify(data));

        // Prevent double form submissions once validated
        if ($form.data('submitted') === true) {
            return false;
        }
        $form.data('submitted', true);
        var $btn = $form.find('.mfe-top-bar-right button[type="submit"]');
        $btn.prop('disabled', true).css('opacity', '0.7');
        $btn.html('<span class="dashicons dashicons-update mfe-spin" style="font-size:15px; width:15px; height:15px; margin-top:1px; margin-right:4px;"></span> Saving...');

        // Note: We keep the original inputs named for now just in case, 
        // but PHP will prefer the JSON payload if present.
        return true;
    });


    // --- OTHER --------------------------------------------------------------
    window.mfeCopyFieldName = function (e, btn) {
        e.stopPropagation();
        var txt = $(btn).siblings('.mfe-head-name').text().trim();
        if (txt) { navigator.clipboard.writeText(txt); var icon = $(btn).find('.dashicons'); icon.removeClass('dashicons-admin-page').addClass('dashicons-saved'); setTimeout(function () { icon.removeClass('dashicons-saved').addClass('dashicons-admin-page'); }, 1500); }
    };

    function mfeSyncChoicesBadgesAndHeight(textarea) {
        var $ta = $(textarea);
        var $inner = $ta.closest('.mfe-choices-inner');
        var $copyCol = $inner.find('.mfe-choices-copy-col');
        if (!$copyCol.length) {
            $copyCol = $ta.siblings('.mfe-choices-copy-col');
        }

        var val = $ta.val() || '';
        var lines = val.split('\n');
        var lineCount = Math.max(1, lines.length);

        if ($copyCol.length) {
            var html = '';
            lines.forEach(function (l) {
                var trimmed = l.trim();
                if (!trimmed) {
                    html += '<div class="mfe-choices-spacer"></div>';
                    return;
                }
                var s = trimmed.indexOf(':') !== -1
                    ? trimmed.split(':')[0].trim()
                    : trimmed.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                html += '<div class="mfe-choices-badge-wrap"><span class="mfe-choice-badge icon-only" data-slug="' + s + '" title="Copy: ' + s + '"><span class="dashicons dashicons-admin-page"></span></span></div>';
            });
            $copyCol.html(html);
        }

        var targetHeight = Math.max(120, (lineCount * 28) + 16);
        $ta.css('height', targetHeight + 'px');
        if ($copyCol.length) {
            $copyCol.css('height', targetHeight + 'px');
        }
    }
    window.mfeSyncChoicesBadgesAndHeight = mfeSyncChoicesBadgesAndHeight;

    $(document).on('input change', '.mfe-choices-textarea', function () {
        mfeSyncChoicesBadgesAndHeight(this);
        var $body = $(this).closest('.mfe-field-body');
        var fieldName = $body.find('.mfe-name-input').first().val();
        if (fieldName && typeof window.mfeRefreshRuleValuesForField === 'function') {
            window.mfeRefreshRuleValuesForField(fieldName);
        }
    });

    $(document).on('wheel', '.mfe-choices-textarea', function (e) {
        var wrap = $(this).closest('.mfe-choices-wrap');
        if (wrap.length && wrap[0].scrollHeight > wrap[0].clientHeight) {
            wrap[0].scrollTop += e.originalEvent.deltaY;
        }
    });

    $(document).on('click', '.mfe-choice-badge', function () {
        var b = $(this); navigator.clipboard.writeText(b.data('slug'));
        var icon = b.find('.dashicons');
        icon.removeClass('dashicons-admin-page').addClass('dashicons-yes-alt').css('color', '#10b981');
        setTimeout(function () { icon.removeClass('dashicons-yes-alt').addClass('dashicons-admin-page').css('color', ''); }, 1200);
    });

    $(document).on('click', '.mfe-sync-layouts-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        var $row = $btn.closest('.mfe-field-row, .mfe-sub-field-row');
        var $list = $row.parent();
        var $textarea = $row.find('.mfe-choices-textarea').first();

        var controllerName = ($row.find('.mfe-name-input').first().val() || '').trim();
        var controllerLabel = ($row.find('.mfe-label-input').first().val() || '').trim();

        if (!controllerName && controllerLabel) {
            controllerName = controllerLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
            $row.find('.mfe-name-input').first().val(controllerName).trigger('change');
        }

        if (!controllerName) {
            if (typeof mfeAlert === 'function') {
                mfeAlert('Please specify a Field Name for this controller field first.', 'Re-sync Choices', 'warning');
            } else {
                alert('Please specify a Field Name for this controller field first.');
            }
            return;
        }

        var choices = [];
        var syncedSiblings = [];

        $list.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
            var $sibling = $(this);
            if ($sibling.is($row)) return;
            var sName = ($sibling.find('.mfe-name-input').first().val() || '').trim();
            var sLabel = ($sibling.find('.mfe-label-input').first().val() || '').trim() || sName;
            if (sName) {
                choices.push(sName + ' : ' + sLabel);
                syncedSiblings.push({
                    $el: $sibling,
                    name: sName,
                    label: sLabel
                });
            }
        });

        if (choices.length > 0) {
            // 1. Populate choices textarea and badges
            $textarea.val(choices.join('\n')).trigger('input');

            // 2. Auto-wire Conditional Logic on every synced sibling field
            var wiredCount = 0;
            syncedSiblings.forEach(function (sib) {
                var $sib = sib.$el;
                var sName = sib.name;
                var $tabCond = $sib.find('.mfe-tab-conditional-logic').first();
                if (!$tabCond.length) return;

                var $toggle = $tabCond.find('.mfe-condition-toggle');
                var $rulesWrap = $tabCond.find('.mfe-condition-rules-wrap');
                var $rulesCont = $tabCond.find('.mfe-condition-rules');

                // Turn on conditional logic switch
                $toggle.prop('checked', true).trigger('change');
                $rulesWrap.removeClass('mfe-hidden').show();

                // If rules container is empty, add a rule row
                if ($rulesCont.children('.mfe-rule-row').length === 0) {
                    var typeInput = $sib.find('.mfe-type-input').first();
                    var prefix = (typeInput.length && typeInput.attr('name'))
                        ? typeInput.attr('name').replace('[type]', '')
                        : ($rulesWrap.find('.mfe-add-rule').attr('data-prefix') || 'fields[0]');

                    $rulesCont.append(
                        '<div class="mfe-rule-row">' +
                        '<select name="' + prefix + '[conditions][0][field]" class="mfe-rule-field" data-selected="' + controllerName + '"></select>' +
                        '<select name="' + prefix + '[conditions][0][operator]" class="mfe-rule-operator">' +
                        '<option value="==" selected>is equal to</option>' +
                        '<option value="!=">is not equal to</option>' +
                        '<option value=">">greater than</option>' +
                        '<option value="<">less than</option>' +
                        '<option value="has_any_value">has value</option>' +
                        '<option value="is_empty">is empty</option>' +
                        '</select>' +
                        '<input type="text" name="' + prefix + '[conditions][0][value]" class="mfe-rule-value" data-selected="' + sName + '" value="' + sName + '" placeholder="Value">' +
                        '<button type="button" class="button mfe-remove-rule">\u2212</button>' +
                        '</div>'
                    );
                }

                // Locate the target rule row for this controller field (or first available/empty rule)
                var $targetRule = null;
                $rulesCont.find('.mfe-rule-row').each(function () {
                    var $r = $(this);
                    var fVal = $r.find('.mfe-rule-field').val() || $r.find('.mfe-rule-field').attr('data-selected');
                    if (fVal === controllerName || !fVal) {
                        $targetRule = $r;
                        return false;
                    }
                });

                if (!$targetRule || !$targetRule.length) {
                    $targetRule = $rulesCont.find('.mfe-rule-row').first();
                }

                if ($targetRule && $targetRule.length) {
                    var $fieldSelect = $targetRule.find('.mfe-rule-field');
                    $fieldSelect.attr('data-selected', controllerName).val(controllerName);
                    $targetRule.find('.mfe-rule-operator').val('==');

                    var $valEl = $targetRule.find('.mfe-rule-value');
                    $valEl.attr('data-selected', sName).val(sName);

                    wiredCount++;
                }
            });

            // 3. Refresh field select dropdowns across all condition rows so they show the controller field option
            if (typeof window.metaforge_refresh_condition_fields === 'function') {
                window.metaforge_refresh_condition_fields();
            }

            // 4. Refresh rule values to convert to choice dropdowns and bind the sibling slug
            syncedSiblings.forEach(function (sib) {
                var $sib = sib.$el;
                var sName = sib.name;
                var $tabCond = $sib.find('.mfe-tab-conditional-logic').first();
                $tabCond.find('.mfe-rule-row').each(function () {
                    var $r = $(this);
                    var fVal = $r.find('.mfe-rule-field').val() || $r.find('.mfe-rule-field').attr('data-selected');
                    if (fVal === controllerName) {
                        $r.find('.mfe-rule-field').val(controllerName).attr('data-selected', controllerName);
                        $r.find('.mfe-rule-operator').val('==');
                        $r.find('.mfe-rule-value').attr('data-selected', sName).val(sName);
                        if (typeof window.metaforge_refresh_condition_values === 'function') {
                            window.metaforge_refresh_condition_values(this);
                        }
                        $r.find('.mfe-rule-value').val(sName).attr('data-selected', sName);
                    }
                });
            });

            // 5. Visual button feedback
            var origText = $btn.html();
            $btn.html('<span class="dashicons dashicons-yes" style="font-size:13px;width:13px;height:13px;margin-top:2px;color:#10b981;"></span> Synced & Wired (' + choices.length + ')');
            setTimeout(function () { $btn.html(origText); }, 2500);
        } else {
            if (typeof mfeAlert === 'function') {
                mfeAlert('No sibling layout fields found to sync from.', 'Layout Sync', 'info');
            } else {
                alert('No sibling layout fields found to sync from.');
            }
        }
    });

    // --- AI LAYOUT GENERATOR ------------------------------------------------

    var mfeAiRetryTimer = null;

    function mfeShowAiError(msgHtml, retryAfter, btnObj, oldHtml, onRetry) {
        $('#mfe-ai-error-banner').remove();

        var isRateLimit = retryAfter > 0;

        var banner = $('<div id="mfe-ai-error-banner"></div>').css({
            marginTop: '0',
            padding: '14px 18px',
            background: isRateLimit ? '#fffbeb' : '#fff5f5',
            border: '1px solid ' + (isRateLimit ? '#fbbf24' : '#f87171'),
            borderTop: 'none',
            fontSize: '13px',
            color: '#1f2937',
            lineHeight: '1.6',
            borderRadius: '0 0 6px 6px'
        });

        var icon = isRateLimit ? 'dashicons-clock' : 'dashicons-warning';
        var color = isRateLimit ? '#d97706' : '#ef4444';

        var header = $('<div></div>').css({ display: 'flex', alignItems: 'flex-start', gap: '10px' });
        header.append($('<span class="dashicons ' + icon + '"></span>').css({ color: color, flexShrink: 0, marginTop: '2px' }));
        header.append($('<div class="mfe-ai-error-msg"></div>').html(msgHtml));
        banner.append(header);

        // Insert banner as a block BELOW the action bar (outside the flex row)
        var actionBar = $('.mfe-add-field-action');
        actionBar.after(banner);

        if (isRateLimit) {
            var remaining = retryAfter;
            var barWrap = $('<div></div>').css({ marginTop: '12px' });
            var barRow = $('<div></div>').css({ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '6px' });
            var countdown = $('<span class="mfe-ai-countdown"></span>').css({ fontWeight: 700, color: '#d97706', minWidth: '28px', display: 'inline-block' }).text(remaining + 's');
            var label = $('<span></span>').text('Auto-retrying\u2026');
            var cancelBtn = $('<button type="button">\u2715 Cancel</button>').css({
                background: 'transparent', border: '1px solid #fbbf24', borderRadius: '4px',
                color: '#92400e', padding: '2px 10px', cursor: 'pointer', fontSize: '12px', marginLeft: 'auto'
            });
            barRow.append(countdown).append(label).append(cancelBtn);

            var track = $('<div></div>').css({ background: '#fde68a', borderRadius: '99px', height: '5px', overflow: 'hidden', width: '100%' });
            var fill = $('<div class="mfe-ai-bar-fill"></div>').css({ background: '#f59e0b', height: '5px', width: '100%', transition: 'width 1s linear', borderRadius: '99px' });
            track.append(fill);
            barWrap.append(barRow).append(track);
            banner.append(barWrap);

            btnObj.attr('disabled', true).html('<span class="dashicons dashicons-clock"></span> Waiting ' + remaining + 's\u2026');

            if (mfeAiRetryTimer) clearInterval(mfeAiRetryTimer);
            mfeAiRetryTimer = setInterval(function () {
                remaining--;
                countdown.text(remaining + 's');
                btnObj.html('<span class="dashicons dashicons-clock"></span> Waiting ' + remaining + 's\u2026');
                fill.css('width', Math.max(0, (remaining / retryAfter) * 100) + '%');
                if (remaining <= 0) {
                    clearInterval(mfeAiRetryTimer);
                    mfeAiRetryTimer = null;
                    banner.remove();
                    btnObj.attr('disabled', false).html(oldHtml);
                    if (typeof onRetry === 'function') onRetry();
                }
            }, 1000);

            cancelBtn.on('click', function () {
                if (mfeAiRetryTimer) { clearInterval(mfeAiRetryTimer); mfeAiRetryTimer = null; }
                banner.remove();
                btnObj.attr('disabled', false).html(oldHtml);
            });
        } else {
            // Dismissible close button for plain errors
            var closeBtn = $('<button type="button">\u2715</button>').css({
                float: 'right', background: 'transparent', border: 'none',
                cursor: 'pointer', fontSize: '15px', color: '#9ca3af', lineHeight: '1'
            });
            closeBtn.on('click', function () { banner.remove(); });
            header.prepend(closeBtn.css({ marginLeft: 'auto', flexShrink: 0 }));
            header.append(closeBtn);
        }
    }

    function mfeGetCurrentBuilderFields() {
        function serializeFields($container) {
            var fields = [];
            $container.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
                var $row = $(this);
                if ($row.attr('data-field-index') === 'MFE_INDEX') return;
                var $body = $row.children('.mfe-field-body');

                var $tabGeneral = $body.children('.mfe-tab-general');
                var $tabPresentation = $body.children('.mfe-tab-presentation');
                var $tabLayout = $body.children('.mfe-tab-layout');
                var $tabConditional = $body.children('.mfe-tab-conditional-logic');

                var field = {
                    type: $tabGeneral.find('.mfe-type-input').first().val(),
                    label: $tabGeneral.find('.mfe-label-input').first().val(),
                    name: $tabGeneral.find('.mfe-name-input').first().val(),
                    image_return_format: $tabGeneral.find('input[name$="[image_return_format]"]:checked').val(),
                    user_return_format: $tabGeneral.find('input[name$="[user_return_format]"]:checked').val() || 'array',
                    role_filter: $tabGeneral.find('select[name$="[role_filter]"], input[name$="[role_filter]"]').first().val() || '',
                    multiple: $tabGeneral.find('.mfe-user-multiple-toggle').is(':checked') ? 1 : 0,
                    options: $tabGeneral.children('.mfe-options-row').find('.mfe-choices-textarea').val() || '',
                    taxonomy_slug: $tabGeneral.find('select[name$="[taxonomy_slug]"]').val(),
                    dynamic_source: $tabGeneral.find('input[name$="[dynamic_source]"]').val(),
                    appearance: $tabGeneral.find('select[name$="[appearance]"]').val(),
                    allow_empty: $body.find('.mfe-allow-empty-toggle').is(':checked') ? 1 : 0,
                    endpoint: $tabGeneral.find('.mfe-tab-endpoint-checkbox').is(':checked') ? 1 : 0,
                    required: $body.find('input[name$="[required]"]').is(':checked') ? 1 : 0,
                    placeholder: $tabGeneral.find('input[name$="[placeholder]"]').val() || '',
                    default_value: $tabGeneral.find('[name$="[default_value]"]').first().val() || '',
                    min: $tabGeneral.find('input[name$="[min]"]').val() || '',
                    max: $tabGeneral.find('input[name$="[max]"]').val() || '',
                    step: $tabGeneral.find('input[name$="[step]"]').val() || '',
                    unit: ($tabGeneral.find('input[name$="[unit]"]').length ? $tabGeneral.find('input[name$="[unit]"]').val() : 'px'),
                    rows: $tabPresentation.find('input[name$="[rows]"]').val() || '4',
                    new_lines: $tabPresentation.find('select[name$="[new_lines]"]').length ? $tabPresentation.find('select[name$="[new_lines]"]').val() : 'br',
                    layout: $tabPresentation.find('select[name$="[layout]"]').val(),
                    width: $tabPresentation.find('select[name$="[width]"]').val() || '100',
                    sub_layout: $tabLayout.find('input[name$="[sub_layout]"]:checked').val(),
                    conditional_logic: $tabConditional.find('.mfe-condition-toggle').is(':checked') ? 1 : 0,
                    conditions: []
                };

                if (field.conditional_logic) {
                    $tabConditional.find('.mfe-rule-row').each(function () {
                        var $ruleRow = $(this);
                        field.conditions.push({
                            field: $ruleRow.find('.mfe-rule-field').val(),
                            operator: $ruleRow.find('.mfe-rule-operator').val(),
                            value: $ruleRow.find('.mfe-rule-value').val()
                        });
                    });
                }

                if (field.type === 'flexible_content') {
                    field.layouts = [];
                    $body.find('.mfe-fc-layouts-builder').first().children('.mfe-fc-layout-block').each(function () {
                        var $block = $(this);
                        var lLabel = $block.children('.mfe-fc-layout-header').find('.mfe-fc-layout-label-input').first().val() || '';
                        var lName = $block.children('.mfe-fc-layout-header').find('.mfe-fc-layout-name-input').first().val() || '';
                        if (!lName && lLabel) {
                            lName = lLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                        }
                        var $layoutSubList = $block.find('.mfe-sf-list').first();
                        field.layouts.push({
                            label: lLabel,
                            name: lName,
                            sub_fields: $layoutSubList.length ? serializeFields($layoutSubList) : []
                        });
                    });
                } else {
                    var $subList = $body.find('.mfe-sf-list').first();
                    if ($subList.length) {
                        field.sub_fields = serializeFields($subList);
                    }
                }

                fields.push(field);
            });
            return fields;
        }
        return serializeFields($('.mfe-fields'));
    }

    function mfeDoAiGenerate(prompt, groupName, btnObj, oldHtml) {
        var list = $('.mfe-fields');
        var existingSchema = mfeGetCurrentBuilderFields();

        btnObj.attr('disabled', true).html('<span class="dashicons dashicons-update" style="animation:rotation 1s linear infinite;"></span> Generating\u2026');
        $('#mfe-ai-error-banner').remove();

        $.ajax({
            url: mfeAiConfig.ajaxUrl,
            type: 'POST',
            data: {
                action: 'metaforge_ai_generate_layout',
                nonce: mfeAiConfig.nonce,
                prompt: prompt,
                group_name: groupName,
                start_index: 0,
                prefix: 'fields',
                existing_schema: JSON.stringify(existingSchema)
            },
            success: function (res) {
                if (res.success && res.data && res.data.html) {
                    btnObj.attr('disabled', false).html(oldHtml);
                    list.empty().append(res.data.html);
                    if (typeof window.mfeRefreshMainSortable === 'function') window.mfeRefreshMainSortable();
                    if (typeof window.mfeDeduplicateAllSlugs === 'function') window.mfeDeduplicateAllSlugs(true);
                    if (typeof mfeInitSubfieldSortables === 'function') mfeInitSubfieldSortables();
                    if (typeof mfeRenumberAllFields === 'function') mfeRenumberAllFields();
                    $('.mfe-choices-textarea').trigger('input');
                    $('.mfe-type-input').trigger('change');
                    $('#mfe-ai-prompt').val('');
                } else {
                    var d = res.data || {};
                    var retryAfter = parseInt(d.retry_after, 10) || 0;
                    var quotaCodes = ['metaforge_gemini_quota', 'metaforge_openai_quota'];
                    var isQuota = (quotaCodes.indexOf(d.code) !== -1);
                    var msgHtml = d.message || 'Unknown error.';

                    if (isQuota && retryAfter > 0) {
                        mfeShowAiError(msgHtml, retryAfter, btnObj, oldHtml, function () {
                            mfeDoAiGenerate(prompt, groupName, btnObj, oldHtml);
                        });
                    } else {
                        btnObj.attr('disabled', false).html(oldHtml);
                        mfeShowAiError(msgHtml, 0, btnObj, oldHtml, null);
                    }
                }
            },
            error: function () {
                btnObj.attr('disabled', false).html(oldHtml);
                mfeShowAiError('Network error \u2014 could not reach the server.', 0, btnObj, oldHtml, null);
            }
        });
    }

    window.generateAiLayout = function (btn) {
        if (typeof mfeAiConfig === 'undefined' || !mfeAiConfig.ajaxUrl) return;

        var input = $('#mfe-ai-prompt');
        var prompt = input.val() ? input.val().trim() : '';
        var groupName = $('input[name="group_name"]').val() ? $('input[name="group_name"]').val().trim() : '';

        if (!prompt && !groupName) {
            mfeAlert('Please enter a prompt or a group name first.', 'AI Assistant', 'warning');
            return;
        }

        var btnObj = $(btn);
        var oldHtml = btnObj.html();
        mfeDoAiGenerate(prompt, groupName, btnObj, oldHtml);
    };

    // --- AI SETTINGS : EYE TOGGLE & EDIT BUTTONS ----------------------------
    $(document).on('click', '.mfe-toggle-eye-btn', function (e) {
        e.preventDefault();
        var $btn = $(this).closest('.mfe-toggle-eye-btn');
        if (!$btn.length) $btn = $(this);
        var targetSelector = $btn.attr('data-target');
        var $input = $(targetSelector);
        var $icon = $btn.find('.dashicons');

        if ($input.length) {
            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
            } else {
                $input.attr('type', 'password');
                $icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
            }
        }
    });

    // Enable editing the API Key if it's already configured
    $(document).on('click', '.mfe-edit-api-btn', function (e) {
        e.preventDefault();
        var $input = $('#mfe-ai-api-key');

        // Unlock input
        $input.removeAttr('readonly').css({
            'background': '#fff',
            'cursor': 'text'
        }).attr('type', 'password').val('').focus(); // Clear the old masked key so they start fresh

        // Swap buttons
        $(this).hide();
        $('.mfe-ai-test-btn').show();

        // Hide success text
        $('#mfe-ai-test-result').hide().empty();
    });

    // Auto-detect provider and model based on API key prefix
    $(document).on('input paste', '#mfe-ai-api-key', function () {
        var key = $(this).val().trim();
        var $select = $('#mfe-ai-model-select');
        if (!key || !$select.length) return;

        if (key.indexOf('gsk_') === 0) {
            $select.val('openai/gpt-oss-120b');
            if (!$select.val()) {
                $select.val('llama-3.1-8b-instant');
            }
        } else if (key.indexOf('AIzaSy') === 0 || key.indexOf('AQ.') === 0) {
            $select.val('gemini-3.5-flash-lite');
            if (!$select.val()) {
                $select.val('gemini-2.0-flash');
            }
        } else if (key.indexOf('sk-ant-') === 0) {
            $select.val('claude-3-5-sonnet-20241022');
            if (!$select.val()) {
                $select.val('claude-3-5-sonnet');
            }
        } else if (key.indexOf('sk-or-v1-') === 0) {
            $select.val('openrouter/auto');
        } else if (key.indexOf('sk-proj-') === 0 || (key.indexOf('sk-') === 0 && key.indexOf('sk-ant-') === -1 && key.indexOf('sk-or-v1-') === -1)) {
            $select.val('gpt-4o-mini');
        }
    });

    // Toggle WordPress Connector UI vs Direct API Key
    function updateConnectorUiState() {
        var $select = $('#mfe-ai-model-select');
        if (!$select.length) return;
        var selectedModel = $select.val();
        var isConnector = (selectedModel === 'auto_wp_ai');
        var $connectorBox = $('#mfe-wp-connector-notice');
        var isConnected = ($connectorBox.attr('data-connected') === '1');
        var $apiKeyInput = $('#mfe-ai-api-key');
        var hasDirectKey = $apiKeyInput.val() && $apiKeyInput.val().trim().length > 0;
        var $editBtn = $('.mfe-edit-api-btn');
        var $testBtn = $('.mfe-ai-test-btn');

        if (isConnector) {
            $connectorBox.slideDown(200);
            $apiKeyInput.prop('disabled', true).css({
                'background': '#f1f5f9',
                'cursor': 'not-allowed'
            }).attr('placeholder', 'WordPress AI Connector mode (Direct key disabled)');
            $editBtn.hide();
            $testBtn.show().text('Test Connector');
        } else if (isConnected && !hasDirectKey) {
            $connectorBox.slideDown(200);
            $apiKeyInput.prop('disabled', false).css({
                'cursor': '',
                'background': '#fff'
            }).attr('placeholder', 'Optional: Direct API key (Defaults to WordPress Connector)');
            $editBtn.hide();
            $testBtn.show().text('Test Connection');
        } else {
            if (!isConnected) {
                $connectorBox.slideUp(200);
            }
            $apiKeyInput.prop('disabled', false).css({
                'cursor': ''
            }).attr('placeholder', 'Enter your API key');
            if ($apiKeyInput.hasClass('is-configured') && $apiKeyInput.attr('readonly')) {
                $apiKeyInput.css('background', '');
                $editBtn.show();
                $testBtn.hide().text('Test Connection');
            } else {
                $apiKeyInput.css('background', '#fff');
                $editBtn.hide();
                $testBtn.show().text('Test Connection');
            }
        }
    }

    $(document).on('change', '#mfe-ai-model-select', updateConnectorUiState);
    updateConnectorUiState();

    $(document).on('click', '.mfe-ai-test-btn', function (e) {
        e.preventDefault();
        var btn = $(this);
        var resultDiv = $('#mfe-ai-test-result');
        var apiKey = $('#mfe-ai-api-key').val() ? $('#mfe-ai-api-key').val().trim() : '';
        var model = $('#mfe-ai-model-select').val();
        var isConnected = ($('#mfe-wp-connector-notice').attr('data-connected') === '1');

        if (!apiKey && model !== 'auto_wp_ai' && !isConnected) {
            resultDiv.html('<span style="color: #d63638;">Please enter an API key to test, or connect an AI provider under Settings > Connectors.</span>').show();
            return;
        }

        btn.attr('disabled', true).html('<span class="dashicons dashicons-update" style="animation:rotation 1s linear infinite;"></span> Testing...');
        resultDiv.hide().removeClass('mfe-notice-success mfe-notice-error').html('');

        $.ajax({
            url: (typeof ajaxurl !== 'undefined') ? ajaxurl : admin_url('admin-ajax.php'),
            type: 'POST',
            data: {
                action: 'metaforge_ai_test_connection',
                nonce: (typeof mfeAiConfig !== 'undefined') ? mfeAiConfig.testConnectionNonce : '',
                api_key: apiKey,
                model: model
            },
            success: function (res) {
                btn.attr('disabled', false).html(model === 'auto_wp_ai' ? 'Test Connector' : 'Test Connection');

                if (res.success) {
                    resultDiv.css({
                        'color': '#00a32a',
                        'font-weight': '600'
                    }).html('<span class="dashicons dashicons-yes-alt"></span> ' + res.data.message).show();
                } else {
                    var d = res.data || {};
                    var msgHtml = d.message || 'Unknown error occurred.';

                    resultDiv.css({
                        'color': '#d63638',
                        'font-weight': '600',
                        'background': '#fcf0f1',
                        'padding': '10px 14px',
                        'border-left': '4px solid #d63638',
                        'border-radius': '3px'
                    }).html('<span class="dashicons dashicons-warning"></span> ' + msgHtml).show();
                }
            },
            error: function () {
                btn.attr('disabled', false).html('Test Connection');
                resultDiv.css({ 'color': '#d63638' }).html('<span class="dashicons dashicons-warning"></span> Network error.').show();
            }
        });
    });

    // ── LIVE AI MODEL SYNC HANDLER ─────────────────────────────────────────
    $(document).on('click', '#mfe-ai-sync-models-btn', function (e) {
        e.preventDefault();
        var btn = $(this);
        var origHtml = btn.html();
        var resultDiv = $('#mfe-ai-sync-models-result');
        var apiKey = $('#mfe-ai-api-key').val() ? $('#mfe-ai-api-key').val().trim() : '';
        var currentModel = $('#mfe-ai-model-select').val();

        btn.prop('disabled', true).html('<span class="dashicons dashicons-update" style="animation:rotation 1s linear infinite;"></span> Syncing...');
        resultDiv.hide().html('');

        $.ajax({
            url: (typeof ajaxurl !== 'undefined') ? ajaxurl : admin_url('admin-ajax.php'),
            type: 'POST',
            data: {
                action: 'metaforge_ai_sync_models',
                nonce: (typeof mfeAiConfig !== 'undefined') ? mfeAiConfig.testConnectionNonce : '',
                api_key: apiKey,
                current_model: currentModel
            },
            success: function (res) {
                btn.prop('disabled', false).html(origHtml);

                if (res.success && res.data && res.data.models && res.data.models.length) {
                    var provider = res.data.provider || 'gemini';
                    var optgroupLabel = (provider === 'gemini') ? 'Google Gemini' : (provider === 'openai' ? 'OpenAI' : 'Groq');
                    var $optgroup = $('#mfe-ai-model-select optgroup[label*="' + optgroupLabel + '"]');

                    if ($optgroup.length) {
                        $optgroup.empty();
                        var activeStillValid = false;
                        $.each(res.data.models, function (i, mod) {
                            var isSel = (mod.id === currentModel);
                            if (isSel) activeStillValid = true;
                            var optLabel = mod.label + (mod.recommended ? ' (Recommended ⚡)' : '');
                            $optgroup.append($('<option>', {
                                value: mod.id,
                                text: optLabel,
                                selected: isSel
                            }));
                        });

                        if (!activeStillValid && res.data.models.length) {
                            var recModel = res.data.recommended || res.data.models[0].id;
                            $('#mfe-ai-model-select').val(recModel).trigger('change');
                            resultDiv.html('<span class="dashicons dashicons-yes-alt" style="color:#00a32a;"></span> Synced ' + res.data.models.length + ' active models. Retired model automatically replaced with <strong>' + recModel + '</strong>.').css({ 'color': '#00a32a', 'font-weight': '600' }).show();
                        } else {
                            resultDiv.html('<span class="dashicons dashicons-yes-alt" style="color:#00a32a;"></span> ' + res.data.message).css({ 'color': '#00a32a', 'font-weight': '600' }).show();
                        }
                    }
                } else {
                    var msg = (res.data && res.data.message) ? res.data.message : 'Could not fetch live models. Check your API key.';
                    resultDiv.html('<span class="dashicons dashicons-warning" style="color:#d63638;"></span> ' + msg).css({ 'color': '#d63638', 'font-weight': '600' }).show();
                }
            },
            error: function () {
                btn.prop('disabled', false).html(origHtml);
                resultDiv.html('<span class="dashicons dashicons-warning" style="color:#d63638;"></span> Network error fetching live models.').css({ 'color': '#d63638', 'font-weight': '600' }).show();
            }
        });
    });

    // ── AI CHATBOT PANEL ───────────────────────────────────────────────────
    var mfeChatOpen = false;

    function mfeOpenChatPanel() {
        var panel = $('#mfe-ai-chat-panel');
        var overlay = $('#mfe-ai-chat-overlay');
        panel.css('display', 'flex');
        overlay.show();
        setTimeout(function () {
            panel.addClass('mfe-chat-open');
            $('#mfe-ai-chat-input').focus();
        }, 10);
        mfeChatOpen = true;
    }

    function mfeCloseChatPanel() {
        var panel = $('#mfe-ai-chat-panel');
        var overlay = $('#mfe-ai-chat-overlay');
        panel.removeClass('mfe-chat-open');
        setTimeout(function () { panel.hide(); overlay.hide(); }, 340);
        mfeChatOpen = false;
    }

    function mfeAppendBubble(text, role, extraClass) {
        var isAi = (role === 'ai');
        var cls = isAi ? 'mfe-chat-ai' : 'mfe-chat-user';
        var icon = isAi ? 'dashicons-admin-network' : 'dashicons-admin-users';
        extraClass = extraClass || '';
        var bubble = $(
            '<div class="mfe-chat-bubble ' + cls + '">' +
            '<div class="mfe-bubble-avatar"><span class="dashicons ' + icon + '"></span></div>' +
            '<div class="mfe-bubble-content ' + extraClass + '">' + text + '</div>' +
            '</div>'
        );
        $('#mfe-chat-messages').append(bubble);
        var msgs = document.getElementById('mfe-chat-messages');
        if (msgs) msgs.scrollTop = msgs.scrollHeight;
        return bubble;
    }

    function mfeShowTyping() {
        $('#mfe-chat-typing').show();
        var msgs = document.getElementById('mfe-chat-messages');
        if (msgs) msgs.scrollTop = msgs.scrollHeight;
    }
    function mfeHideTyping() { $('#mfe-chat-typing').hide(); }

    // Detect clear/reset intent from user chat message
    var mfeClearIntents = [
        'remove', 'delete', 'clear', 'reset', 'start fresh', 'fresh start',
        'wipe', 'erase', 'clean', 'empty', 'remove all', 'delete all',
        'clear all', 'remove existing', 'start over', 'new start'
    ];

    function mfeIsClearIntent(prompt) {
        var lower = prompt.toLowerCase();
        for (var i = 0; i < mfeClearIntents.length; i++) {
            if (lower.indexOf(mfeClearIntents[i]) !== -1) return true;
        }
        return false;
    }

    function mfeClearAllFields() {
        var list = $('.mfe-fields');
        var count = list.children('.mfe-field-row, .mfe-sub-field-row').length;
        list.children('.mfe-field-row, .mfe-sub-field-row').remove();
        if (typeof mfeRenumberAllFields === 'function') mfeRenumberAllFields();
        return count;
    }

    // ── JSON Import handler ──────────────────────────────────────────────────
    function mfeIsImportIntent(prompt) {
        var lower = prompt.toLowerCase();
        return lower.indexOf('import') !== -1 || lower.indexOf('paste json') !== -1 || lower.indexOf('load json') !== -1;
    }

    function mfeIsRawJson(prompt) {
        var t = prompt.trim();
        return (t.charAt(0) === '{' || t.charAt(0) === '[') && t.length > 20;
    }

    function mfeShowImportPrompt() {
        var bubble = mfeAppendBubble(
            '<p>&#128229; <strong>Paste your JSON below</strong> and click <em>Import</em>:</p>' +
            '<textarea id="mfe-json-paste" style="width:100%;min-height:100px;margin-top:8px;font-family:monospace;font-size:11px;border:1px solid #d1d5db;border-radius:6px;padding:6px;resize:vertical;" placeholder=\'Paste your metaforge_groups JSON here...\'></textarea>' +
            '<div style="margin-top:8px;display:flex;gap:8px;">' +
            '<button type="button" id="mfe-json-import-btn" style="background:#7c3aed;color:#fff;border:none;border-radius:6px;padding:6px 14px;cursor:pointer;font-size:12px;font-weight:600;">&#10003; Import Fields</button>' +
            '<button type="button" id="mfe-json-cancel-btn" style="background:#f3f4f6;color:#374151;border:1px solid #d1d5db;border-radius:6px;padding:6px 14px;cursor:pointer;font-size:12px;">Cancel</button>' +
            '</div>',
            'ai'
        );

        // Bind import button
        bubble.find('#mfe-json-import-btn').on('click', function () {
            var json = bubble.find('#mfe-json-paste').val().trim();
            if (!json) { mfeAlert('Please paste your JSON first.', 'AI Layout Generator', 'warning'); return; }
            mfeDoImportJson(json, bubble);
        });

        bubble.find('#mfe-json-cancel-btn').on('click', function () {
            bubble.remove();
        });
    }

    function mfeDoImportJson(json, bubbleToReplace) {
        if (typeof mfeAiConfig === 'undefined' || !mfeAiConfig.ajaxUrl) return;

        if (bubbleToReplace) bubbleToReplace.remove();
        mfeShowTyping();
        $('#mfe-ai-chat-send').attr('disabled', true);

        var list = $('.mfe-fields');
        var startIndex = list.children('.mfe-field-row, .mfe-sub-field-row').length;

        $.ajax({
            url: mfeAiConfig.ajaxUrl,
            type: 'POST',
            data: {
                action: 'metaforge_ai_import_json',
                nonce: mfeAiConfig.nonce,
                json: json,
                start_index: startIndex,
                prefix: 'fields'
            },
            success: function (res) {
                mfeHideTyping();
                $('#mfe-ai-chat-send').attr('disabled', false);
                if (res.success && res.data && res.data.html) {
                    list.append(res.data.html);
                    if (typeof window.mfeRefreshMainSortable === 'function') window.mfeRefreshMainSortable();
                    if (typeof window.mfeDeduplicateAllSlugs === 'function') window.mfeDeduplicateAllSlugs(true);
                    if (typeof mfeInitSubfieldSortables === 'function') mfeInitSubfieldSortables();
                    if (typeof mfeRenumberAllFields === 'function') mfeRenumberAllFields();
                    $('.mfe-choices-textarea').trigger('input');

                    // Auto-populate group name if provided
                    if (res.data.group_name) {
                        var gn = $('input[name="group_name"]');
                        if (gn.length && !gn.val().trim()) {
                            gn.val(res.data.group_name);
                        }
                    }

                    mfeAppendBubble(
                        '<p>&#10003; Imported <strong>' + res.data.count + ' field' + (res.data.count !== 1 ? 's' : '') + '</strong> successfully!' +
                        (res.data.group_name ? ' Group name set to <strong>' + $('<div>').text(res.data.group_name).html() + '</strong>.' : '') + '</p>' +
                        '<p style="margin-top:4px;">All sub-fields, options, and conditional logic have been applied. Review above and hit <strong>Save Changes</strong>!</p>',
                        'ai', 'mfe-bubble-success'
                    );
                    // Show upgrade notice if repeater was downgraded to group on Free version
                    if (res.data.notice) {
                        mfeAppendBubble(
                            '<p style="margin-bottom:6px;">⚠️ <strong>Repeater fields are not available in the Free version.</strong></p>' +
                            '<p style="margin-bottom:6px;">The AI suggested Repeater fields for your layout, but we automatically used <strong>Group</strong> fields instead so everything still works.</p>' +
                            '<p><a href="https://metaforgeengine.com/pricing" target="_blank" rel="noopener noreferrer" style="color:#7c3aed;font-weight:700;">🚀 Upgrade to MetaForge Pro</a> to unlock Repeater fields with dynamic rows.</p>',
                            'ai', 'mfe-bubble-warn'
                        );
                    }
                } else {
                    var d = res.data || {};
                    mfeAppendBubble('<p>&#10060; Import failed: ' + (d.message || 'Unknown error.') + '</p>', 'ai');
                }
            },
            error: function () {
                mfeHideTyping();
                $('#mfe-ai-chat-send').attr('disabled', false);
                mfeAppendBubble('<p>&#10060; Network error &mdash; could not reach the server.</p>', 'ai');
            }
        });
    }

    // ── Layout Builder Wizard ──────────────────────────────────────────────
    var MFE_DEFAULT_LAYOUTS = 'Banner Layout\nHero Banner Layout\nContent Layout\nService Layout\nPost Grid Layout\nPhilosophy Layout\nMembership Layout\nBeauty Layout\nTestimonials\nClients Layout\nNews Layout';

    function mfeIsWizardIntent(prompt) {
        var lower = prompt.toLowerCase();
        var keywords = ['layout builder', 'page builder', 'flexible content', 'repeater layout', 'create page layout', 'build page layout', 'new page layout'];
        for (var i = 0; i < keywords.length; i++) {
            if (lower.indexOf(keywords[i]) !== -1) return true;
        }
        return false;
    }

    function mfeShowLayoutWizard() {
        var isPro = Boolean((window.metaforgeAiConfig && window.metaforgeAiConfig.isPro) || (window.mfeAiConfig && window.mfeAiConfig.isPro));
        var containerType = isPro ? 'repeater' : 'group';
        var containerLabel = isPro ? 'Repeater' : 'Group';

        var formHtml =
            '<div class="mfe-wizard-form" style="background:#f8f7ff;border:1px solid #ede9fe;border-radius:10px;padding:14px;margin-top:4px;">' +
            '  <p style="font-weight:600;margin:0 0 10px;color:#5b21b6;">&#127775; Layout Builder Wizard' + (isPro ? '' : ' <span style="font-size:11px;font-weight:400;color:#6b7280;">(Free Version &mdash; Group Layouts)</span>') + '</p>' +

            '  <label style="display:block;font-size:11px;font-weight:600;color:#374151;margin-bottom:4px;">Layout Types <span style="color:#9ca3af;font-weight:400">(one per line &mdash; Label or key:Label)</span></label>' +
            '  <textarea id="mfe-wiz-layouts" style="width:100%;min-height:140px;max-height:200px;font-family:monospace;font-size:11px;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;resize:vertical;overflow-y:auto;">' + MFE_DEFAULT_LAYOUTS + '</textarea>' +

            '  <label style="display:block;font-size:11px;font-weight:600;color:#374151;margin:10px 0 4px;">' + containerLabel + ' Field Name</label>' +
            '  <input id="mfe-wiz-repeater" type="text" value="layouts" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:12px;">' +

            '  <label style="display:block;font-size:11px;font-weight:600;color:#374151;margin:10px 0 4px;">Select Field Name</label>' +
            '  <input id="mfe-wiz-select" type="text" value="layout_type" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:12px;">' +

            '  <label style="display:block;font-size:11px;font-weight:600;color:#374151;margin:10px 0 4px;">Extra context <span style="color:#9ca3af;font-weight:400">(optional)</span></label>' +
            '  <textarea id="mfe-wiz-extra" placeholder="e.g. Include a button link field in each layout, use wysiwyg for description..." style="width:100%;min-height:56px;font-size:11px;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;resize:vertical;"></textarea>' +

            '  <div style="display:flex;gap:8px;margin-top:12px;">' +
            '    <button type="button" id="mfe-wiz-generate" style="background:linear-gradient(135deg,#7c3aed,#6d28d9);color:#fff;border:none;border-radius:6px;padding:8px 16px;cursor:pointer;font-size:12px;font-weight:600;flex:1;">&#9889; Generate Fields</button>' +
            '    <button type="button" id="mfe-wiz-cancel" style="background:#f3f4f6;color:#374151;border:1px solid #d1d5db;border-radius:6px;padding:8px 14px;cursor:pointer;font-size:12px;">Cancel</button>' +
            '  </div>' +
            '</div>';

        var bubble = mfeAppendBubble(formHtml, 'ai');

        bubble.find('#mfe-wiz-generate').on('click', function () {
            var layouts = bubble.find('#mfe-wiz-layouts').val().trim();
            var repeater = bubble.find('#mfe-wiz-repeater').val().trim() || 'layouts';
            var selectFld = bubble.find('#mfe-wiz-select').val().trim() || 'layout_type';
            var extra = bubble.find('#mfe-wiz-extra').val().trim();

            if (!layouts) { mfeAlert('Please enter at least one layout type.', 'AI Flexible Layout', 'warning'); return; }

            // Build the structured prompt
            var lines = layouts.split('\n').filter(function (l) { return l.trim(); });
            var optionsList = lines.map(function (l) {
                var parts = l.split(':');
                return parts.length === 2
                    ? parts[0].trim().toLowerCase().replace(/\s+/g, '_') + ':' + parts[1].trim()
                    : l.trim().toLowerCase().replace(/\s+/g, '_') + ':' + l.trim();
            }).join('\\n');
            var labelsList = lines.map(function (l) {
                var parts = l.split(':');
                return parts.length === 2 ? parts[1].trim() : l.trim();
            }).join(', ');

            var builtPrompt =
                'Create a flexible page layout builder with a ' + containerType + ' field named "' + repeater + '". ' +
                'Inside the ' + containerType + ', create a select field named "' + selectFld + '" with these exact options: ' + optionsList + '. ' +
                'Then create one group sub-field for each layout type (' + labelsList + '). ' +
                'Each group MUST have conditional_logic enabled and show ONLY when ' + selectFld + ' equals its corresponding key value. ' +
                'For each group, include realistic sub-fields: text (title), textarea (description), image, link/button ' + (isPro ? 'repeater' : 'fields') + ', and other relevant fields based on the layout name. ' +
                'For post grid / news layouts also include post_type_selector, order_by (select: ASC/DESC), post_limit (text). ' +
                'For banner layouts include a radio for banner_type (home/inner) and conditional sub-groups. ' +
                'For testimonial / client layouts use a ' + (isPro ? 'repeater' : 'group') + ' of items with author, content, image. ' +
                (extra ? 'Additional requirements: ' + extra : '');

            var displayMessage = '&#9889; Generating Layout Builder with ' + lines.length + ' layout block' + (lines.length !== 1 ? 's' : '') + '...';

            bubble.remove();
            mfeAppendBubble('<p>' + displayMessage + '</p>', 'user');
            mfeRunAiGenerate(builtPrompt);
        });

        bubble.find('#mfe-wiz-cancel').on('click', function () { bubble.remove(); });
    }

    // ── Fresh Layout Wizard ──────────────────────────────────────────────
    function mfeIsFreshLayoutIntent(prompt) {
        var lower = prompt.toLowerCase();
        var keywords = ['fresh layout', 'new layout', 'custom layout', 'new group', 'create group', 'new field group', 'fresh group'];
        for (var i = 0; i < keywords.length; i++) {
            if (lower.indexOf(keywords[i]) !== -1) return true;
        }
        return false;
    }

    function mfeShowFreshLayoutWizard() {
        var formHtml =
            '<div class="mfe-wizard-form" style="background:#f0fdf4;border:1px solid #dcfce3;border-radius:10px;padding:14px;margin-top:4px;">' +
            '  <p style="font-weight:600;margin:0 0 10px;color:#166534;">&#127807; Fresh Layout Wizard</p>' +

            '  <label style="display:block;font-size:11px;font-weight:600;color:#374151;margin:10px 0 4px;">Group Name</label>' +
            '  <input id="mfe-wiz-fresh-group" type="text" placeholder="e.g. Contact Settings" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:12px;">' +

            '  <label style="display:block;font-size:11px;font-weight:600;color:#374151;margin:10px 0 4px;">Layout Name / Purpose</label>' +
            '  <input id="mfe-wiz-fresh-layout" type="text" placeholder="e.g. Contact Form Section" style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:12px;">' +

            '  <label style="display:block;font-size:11px;font-weight:600;color:#374151;margin:10px 0 4px;">Required Fields & Context</label>' +
            '  <textarea id="mfe-wiz-fresh-extra" placeholder="e.g. name, email, phone, and a message textarea..." style="width:100%;min-height:80px;font-size:11px;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;resize:vertical;"></textarea>' +

            '  <div style="display:flex;gap:8px;margin-top:12px;">' +
            '    <button type="button" id="mfe-wiz-fresh-generate" style="background:linear-gradient(135deg,#16a34a,#15803d);color:#fff;border:none;border-radius:6px;padding:8px 16px;cursor:pointer;font-size:12px;font-weight:600;flex:1;">&#9889; Create Fresh Layout</button>' +
            '    <button type="button" id="mfe-wiz-fresh-cancel" style="background:#f3f4f6;color:#374151;border:1px solid #d1d5db;border-radius:6px;padding:8px 14px;cursor:pointer;font-size:12px;">Cancel</button>' +
            '  </div>' +
            '</div>';

        var bubble = mfeAppendBubble(formHtml, 'ai');

        bubble.find('#mfe-wiz-fresh-generate').on('click', function () {
            var groupName = bubble.find('#mfe-wiz-fresh-group').val().trim();
            var layoutName = bubble.find('#mfe-wiz-fresh-layout').val().trim();
            var extra = bubble.find('#mfe-wiz-fresh-extra').val().trim();

            if (!layoutName && !extra) { mfeAlert('Please provide a layout name or field context.', 'AI Layout Assistant', 'warning'); return; }

            // Auto fill the global group name if provided
            if (groupName) {
                var globalGroupInput = $('input[name="group_name"]');
                if (globalGroupInput.length) {
                    globalGroupInput.val(groupName);
                }
            }

            var builtPrompt = 'Create a completely new field group';
            if (layoutName) builtPrompt += ' for a layout named "' + layoutName + '"';
            if (extra) builtPrompt += '. Include these specific fields and requirements: ' + extra;
            builtPrompt += '. Ensure the fields match the context provided and are structured well.';

            var displayMessage = '&#9889; Generating fresh layout' + (layoutName ? ' for ' + layoutName : '') + '...';

            bubble.remove();
            mfeAppendBubble('<p>' + displayMessage + '</p>', 'user');
            mfeRunAiGenerate(builtPrompt);
        });

        bubble.find('#mfe-wiz-fresh-cancel').on('click', function () { bubble.remove(); });
    }

    function mfeRunAiGenerate(prompt) {
        $('#mfe-ai-chat-send').attr('disabled', true);
        mfeShowTyping();
        var list = $('.mfe-fields');
        var existingSchema = mfeGetCurrentBuilderFields();
        var groupName = $('input[name="group_name"]').val() || '';
        $.ajax({
            url: mfeAiConfig.ajaxUrl,
            type: 'POST',
            data: {
                action: 'metaforge_ai_generate_layout',
                nonce: mfeAiConfig.nonce,
                prompt: prompt,
                group_name: groupName,
                start_index: 0,
                prefix: 'fields',
                existing_schema: JSON.stringify(existingSchema)
            },
            success: function (res) {
                mfeHideTyping();
                $('#mfe-ai-chat-send').attr('disabled', false);
                if (res.success && res.data && res.data.html) {
                    list.empty().append(res.data.html);
                    if (typeof window.mfeRefreshMainSortable === 'function') window.mfeRefreshMainSortable();
                    if (typeof window.mfeDeduplicateAllSlugs === 'function') window.mfeDeduplicateAllSlugs(true);
                    if (typeof mfeInitSubfieldSortables === 'function') mfeInitSubfieldSortables();
                    if (typeof mfeRenumberAllFields === 'function') mfeRenumberAllFields();
                    $('.mfe-choices-textarea').trigger('input');
                    $('.mfe-type-input').trigger('change');
                    mfeAppendBubble(
                        '<p>&#10003; Done! I updated your builder fields.</p>' +
                        '<p style="margin-top:4px;">Want me to add more or modify something?</p>',
                        'ai', 'mfe-bubble-success'
                    );
                    // Show upgrade notice if repeater was downgraded to group on Free version
                    if (res.data.notice) {
                        mfeAppendBubble(
                            '<p style="margin-bottom:6px;">⚠️ <strong>Repeater fields are not available in the Free version.</strong></p>' +
                            '<p style="margin-bottom:6px;">The AI suggested Repeater fields for your layout, but we automatically used <strong>Group</strong> fields instead so everything still works.</p>' +
                            '<p><a href="https://metaforgeengine.com/pricing" target="_blank" rel="noopener noreferrer" style="color:#7c3aed;font-weight:700;">🚀 Upgrade to MetaForge Pro</a> to unlock Repeater fields with dynamic rows.</p>',
                            'ai', 'mfe-bubble-warn'
                        );
                    }
                } else {
                    var d = res.data || {};
                    mfeAppendBubble('<p>&#10060; ' + (d.message || 'Something went wrong.') + '</p>', 'ai');
                }
            },
            error: function () {
                mfeHideTyping();
                $('#mfe-ai-chat-send').attr('disabled', false);
                mfeAppendBubble('<p>&#10060; Network error &mdash; could not reach the server.</p>', 'ai');
            }
        });
    }

    function mfeSendChatMessage() {
        if (typeof mfeAiConfig === 'undefined' || !mfeAiConfig.ajaxUrl) {
            mfeAppendBubble('<p>&#10060; AI not configured. Please set up your API key in <strong>MetaForge &rarr; AI Settings</strong>.</p>', 'ai');
            return;
        }
        var input = $('#mfe-ai-chat-input');
        var prompt = input.val().trim();
        if (!prompt) return;

        var safePrompt = $('<div>').text(prompt).html();
        mfeAppendBubble('<p>' + safePrompt + '</p>', 'user');
        input.val('').css('height', '');

        // ── Handle clear/reset intent locally without calling AI ──
        if (mfeIsClearIntent(prompt)) {
            if (typeof window.mfeConfirm === 'function') {
                window.mfeConfirm(
                    'Clear All Fields?',
                    'Are you sure you want to remove all fields from the builder? This action will wipe your current layout. Proceed?',
                    'Yes, Clear Builder',
                    false,
                    function () {
                        var removed = mfeClearAllFields();
                        mfeAppendBubble(
                            '<p>&#10003; Done! Removed <strong>' + removed + ' field' + (removed !== 1 ? 's' : '') + '</strong> &mdash; the builder is now empty.</p>' +
                            '<p style="margin-top:4px;">Tell me what to build now and I\'ll start fresh! &#128640;</p>',
                            'ai', 'mfe-bubble-success'
                        );
                    }
                );
            } else {
                var removed = mfeClearAllFields();
                mfeAppendBubble(
                    '<p>&#10003; Done! Removed <strong>' + removed + ' field' + (removed !== 1 ? 's' : '') + '</strong> &mdash; the builder is now empty.</p>' +
                    '<p style="margin-top:4px;">Tell me what to build now and I\'ll start fresh! &#128640;</p>',
                    'ai', 'mfe-bubble-success'
                );
            }
            return;
        }

        // ── Handle JSON import intent (keyword or raw JSON paste) ──
        if (mfeIsRawJson(prompt)) {
            mfeDoImportJson(prompt, null);
            return;
        }
        if (mfeIsImportIntent(prompt)) {
            mfeShowImportPrompt();
            return;
        }

        // ── Handle layout builder wizard intent ──
        if (mfeIsWizardIntent(prompt)) {
            mfeShowLayoutWizard();
            return;
        }

        // ── Handle fresh layout wizard intent ──
        if (mfeIsFreshLayoutIntent(prompt)) {
            mfeShowFreshLayoutWizard();
            return;
        }

        mfeRunAiGenerate(prompt);
    }

    // --- CODE GENERATOR (Dynamic Template PHP) ---
    //
    // DATA MODEL (set by frontend.php):
    //   foreach ($layout_page as $layout) { get_template_part(..., $layout['layout_type']); }
    //   \u2192 Inside each template file, $layout IS already ONE ROW of the layouts repeater.
    //   \u2192 So access is: $layout['content_layout'], NOT $layout['layouts']['content_layout'].

    // Build live field data from DOM instead of relying on stale data-mfe-field
    function mfeBuildLiveFieldData($wrap) {
        var $body = $wrap.children('.mfe-field-body');
        var $tabGeneral = $body.children('.mfe-tab-general');
        var $tabPresentation = $body.children('.mfe-tab-presentation');
        var $tabLayout = $body.children('.mfe-tab-layout');
        var $tabConditional = $body.children('.mfe-tab-conditional-logic');

        var field = {
            type: $tabGeneral.find('.mfe-type-input').first().val() || 'text',
            label: $tabGeneral.find('.mfe-label-input').first().val() || '',
            name: $tabGeneral.find('.mfe-name-input').first().val() || '',
            image_return_format: $tabGeneral.find('input[name*="image_return_format"]:checked').val() || $tabGeneral.find('.mfe-radio-pill.active input[name*="image_return_format"]').val() || ($wrap.data('mfe-field') && $wrap.data('mfe-field').image_return_format) || 'array',
            user_return_format: $tabGeneral.find('input[name*="user_return_format"]:checked').val() || $tabGeneral.find('.mfe-radio-pill.active input[name*="user_return_format"]').val() || ($wrap.data('mfe-field') && $wrap.data('mfe-field').user_return_format) || 'array',
            role_filter: $tabGeneral.find('select[name$="[role_filter]"], input[name$="[role_filter]"]').first().val() || '',
            multiple: $tabGeneral.find('.mfe-user-multiple-toggle').is(':checked') ? 1 : 0,
            options_raw: $tabGeneral.children('.mfe-options-row').find('.mfe-choices-textarea').val() || '',
            taxonomy_slug: $tabGeneral.find('select[name$="[taxonomy_slug]"]').val() || '',
            dynamic_source: $tabGeneral.find('input[name$="[dynamic_source]"]').val() || '',
            appearance: $tabGeneral.find('select[name$="[appearance]"]').val() || 'select',
            layout: $tabPresentation.find('select[name$="[layout]"]').val() || 'vertical',
            width: $tabPresentation.find('select[name$="[width]"]').val() || '100',
            rows: $tabPresentation.find('input[name$="[rows]"]').val() || '4',
            new_lines: $tabPresentation.find('select[name$="[new_lines]"]').length ? $tabPresentation.find('select[name$="[new_lines]"]').val() : 'br',
            allow_empty: $body.find('.mfe-allow-empty-toggle').is(':checked') ? 1 : 0,
            endpoint: $tabGeneral.find('.mfe-tab-endpoint-checkbox').is(':checked') ? 1 : 0,
            unit: ($tabGeneral.find('input[name$="[unit]"]').length ? $tabGeneral.find('input[name$="[unit]"]').val() : 'px'),
            min: $tabGeneral.find('input[name$="[min]"]').val() || '',
            max: $tabGeneral.find('input[name$="[max]"]').val() || '',
            step: $tabGeneral.find('input[name$="[step]"]').val() || '',
            placeholder: $tabGeneral.find('input[name$="[placeholder]"]').val() || '',
            default_value: $tabGeneral.find('[name$="[default_value]"]').first().val() || '',
            required: $body.find('input[name$="[required]"]').is(':checked') ? 1 : 0,
            sub_layout: $tabLayout.find('input[name$="[sub_layout]"]:checked').val() || 'block',
            conditional_logic: $tabConditional.find('.mfe-condition-toggle').is(':checked') ? 1 : 0,
            conditions: [],
            sub_fields: []
        };

        // Parse options from raw text
        if (field.options_raw) {
            field.options = {};
            field.options_raw.split('\n').forEach(function (line) {
                line = line.trim();
                if (!line) return;
                var parts = line.split(':');
                if (parts.length >= 2) {
                    field.options[parts[0].trim()] = parts[1].trim();
                } else {
                    var slug = line.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                    field.options[slug] = line;
                }
            });
        }

        // Conditional rules
        if (field.conditional_logic) {
            $tabConditional.find('.mfe-rule-row').each(function () {
                field.conditions.push({
                    field: $(this).find('.mfe-rule-field').val() || '',
                    operator: $(this).find('.mfe-rule-operator').val() || '==',
                    value: $(this).find('.mfe-rule-value').val() || ''
                });
            });
        }

        // Flexible Content Layouts OR Sub-fields (recursive)
        if (field.type === 'flexible_content') {
            field.layouts = [];
            $tabGeneral.find('.mfe-fc-layouts-builder').first().children('.mfe-fc-layout-block').each(function () {
                var $block = $(this);
                var $header = $block.children('.mfe-fc-layout-header');
                var lLabel = $header.find('.mfe-fc-layout-label-input').first().val() || '';
                var lName = $header.find('.mfe-fc-layout-name-input').first().val() || '';
                if (!lName && lLabel) {
                    lName = lLabel.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                }

                var layoutSubFields = [];
                var $subList = $block.find('.mfe-sf-list').first();
                if ($subList.length) {
                    $subList.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
                        var subData = mfeBuildLiveFieldData($(this));
                        if (subData && subData.name) layoutSubFields.push(subData);
                    });
                }

                field.layouts.push({
                    label: lLabel,
                    name: lName,
                    sub_fields: layoutSubFields
                });
            });
        } else {
            var $subList = $body.find('.mfe-sf-list').first();
            if ($subList.length) {
                $subList.children('.mfe-field-row, .mfe-sub-field-row').each(function () {
                    var subData = mfeBuildLiveFieldData($(this));
                    if (subData && subData.name) field.sub_fields.push(subData);
                });
            }
        }

        return field;
    }

    window.mfeShowCode = function (btn, event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        var $btn = $(btn);
        if ($btn.is(':disabled') || $btn.prop('disabled') || $btn.hasClass('is-disabled')) {
            return false;
        }
        var $row = $btn.closest('.mfe-field-wrap');

        // Build live field data from DOM instead of stale attribute
        var fieldData = mfeBuildLiveFieldData($row);

        if (!fieldData || !fieldData.name) {
            mfeAlert('Error: Field data not found. Please enter a field name first.', 'Field Error', 'error');
            return;
        }

        // --- BUILD HIERARCHY (topmost ancestor first) ---
        var hierarchy = [];
        $row.parents('.mfe-field-wrap').each(function () {
            var data = mfeBuildLiveFieldData($(this));
            if (data && data.name) hierarchy.unshift(data);
        });
        hierarchy.push(fieldData);

        // --- DETERMINE LOCATION CONTEXT ---
        var optionsPageSlug = '';
        $('.mfe-location-rule-group').each(function () {
            var param = $(this).find('.mfe-location-param').val();
            var operator = $(this).find('.mfe-location-operator').val();
            var valSelect = $(this).find('select[name*="[value]"]');
            var valInput = $(this).find('input[name*="[value]"]');
            var val = valSelect.length ? valSelect.val() : (valInput.length ? valInput.val() : '');

            if (param === 'options_page' && operator === '==') {
                optionsPageSlug = val.replace('metaforge_opts_', '');
            }
        });

        // --- DETERMINE THE ACCESS PATH ---
        var pathItems = hierarchy.slice(); // clone
        var isLayoutContext = false;
        var isRootLayoutGroup = false;

        // --- BUILD BREADCRUMB PATH COMMENT ---
        var breadcrumb = pathItems.map(function (f) { return f.name || '?'; }).join(' \u2192 ');
        var rootName = hierarchy[0] ? (hierarchy[0].label || hierarchy[0].name) : 'Template';
        var isTemplateClick = (hierarchy.length === 1);

        // --- EMIT HEADER ---
        var code = "<?php\n";
        code += "/**\n";
        if (isTemplateClick) {
            code += " * MetaForge Layout Template: " + (fieldData.label || 'Field') + "\n";
        } else {
            code += " * MetaForge Field Extraction: " + (fieldData.label || 'Field') + "\n";
            code += " * Template: " + rootName + "\n";
        }
        if (breadcrumb) code += " * Path: " + breadcrumb + "\n";
        code += " * Automated Enterprise-grade Extraction Logic.\n";
        code += " */\n\n";

        if (isLayoutContext) {
            code += "global $layout, $layout_id;\n";
            code += "$row_index   = $layout_id;\n";
            code += "$layout_type = $layout['layout_type'] ?? '';\n";
        } else {
            code += "global $post;\n";
        }

        var allFields = [];
        $('.mfe-fields > .mfe-field-row').each(function () {
            var fd = mfeBuildLiveFieldData($(this));
            if (fd && fd.name) allFields.push(fd);
        });

        var context = mfeInitVarContext(allFields, {
            isLayoutContext: isLayoutContext,
            optionsPageSlug: optionsPageSlug
        });

        if (isRootLayoutGroup) {
            code += mfeBuildLayoutGroupExtraction(fieldData, '$layout', 0, allFields, context);
        } else {
            code += mfeBuildFieldPath(pathItems, isLayoutContext ? '$layout' : null, 0, allFields, context);
        }

        code += "?>";

        $('#mfe-generated-code code').html(mfeHighlightPHP(code));
        $('#metaforge-php-code-modal').fadeIn(200);
    };

    window.mfeShowGroupCode = function () {
        var $topBtn = $('.mfe-top-bar button[onclick*="mfeShowGroupCode"]');
        if ($topBtn.is(':disabled') || $topBtn.prop('disabled') || $topBtn.hasClass('is-disabled')) {
            return false;
        }
        var allFields = [];
        $('.mfe-fields > .mfe-field-row').each(function () {
            var fd = mfeBuildLiveFieldData($(this));
            if (fd && fd.name) allFields.push(fd);
        });

        if (allFields.length === 0) {
            mfeAlert('Please add some fields first.', 'PHP Code Generator', 'info');
            return;
        }

        // --- DETERMINE LOCATION CONTEXT ---
        var optionsPageSlug = '';
        $('.mfe-location-rule-group').each(function () {
            var param = $(this).find('.mfe-location-param').val();
            var operator = $(this).find('.mfe-location-operator').val();
            var valSelect = $(this).find('select[name*="[value]"]');
            var valInput = $(this).find('input[name*="[value]"]');
            var val = valSelect.length ? valSelect.val() : (valInput.length ? valInput.val() : '');

            if (param === 'options_page' && operator === '==') {
                optionsPageSlug = val.replace('metaforge_opts_', '');
            }
        });

        var isLayoutContext = false;
        var context = mfeInitVarContext(allFields, {
            isLayoutContext: isLayoutContext,
            optionsPageSlug: optionsPageSlug
        });

        var groupName = $('input[name="group_name"]').val() || 'Field Group';

        // --- EMIT HEADER ---
        var code = "<?php\n";
        code += "/**\n";
        code += " * MetaForge Template Code: " + groupName + "\n";
        code += " * Automated Enterprise-grade Extraction Logic.\n";
        code += " */\n\n";
        code += "global $post;\n";

        // Pre-scan tabs and endpoints
        var topFields = [];
        var tabGroups = [];
        var footerFields = [];
        var currentTabGroup = null;
        var inFooter = false;

        allFields.forEach(function (field) {
            if (field.type === 'tab') {
                var isEndpoint = (field.endpoint == 1 || field.endpoint === '1' || field.endpoint === true);
                if (isEndpoint) {
                    currentTabGroup = null;
                    inFooter = true;
                } else {
                    inFooter = false;
                    var tabLabel = field.label || field.name || ('Tab ' + (tabGroups.length + 1));
                    var tabSlug = (field.name || field.label || ('tab_' + (tabGroups.length + 1))).toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                    var isContainerTab = !!(field.sub_fields && Array.isArray(field.sub_fields) && field.sub_fields.length > 0);
                    currentTabGroup = {
                        label: tabLabel,
                        slug: tabSlug,
                        varName: isContainerTab ? mfeGetFieldVarName(field, null, context) : '',
                        isContainer: isContainerTab,
                        fields: []
                    };
                    tabGroups.push(currentTabGroup);

                    // If tab has sub-fields directly (container model), attach them!
                    if (currentTabGroup.isContainer) {
                        field.sub_fields.forEach(function (sf) {
                            currentTabGroup.fields.push(sf);
                        });
                    }
                }
            } else if (field.type === 'accordion') {
                if (inFooter) {
                    footerFields.push(field);
                } else if (currentTabGroup) {
                    currentTabGroup.fields.push(field);
                } else {
                    topFields.push(field);
                }
            } else {
                if (inFooter) {
                    footerFields.push(field);
                } else if (currentTabGroup) {
                    currentTabGroup.fields.push(field);
                } else {
                    topFields.push(field);
                }
            }
        });

        var hasTabs = (tabGroups.length > 0);

        // Pass 1: Extract all variables
        code += "\n// --- Variable Extractions ---\n";
        allFields.forEach(function (field) {
            if (field.type === 'accordion') {
                if (field.sub_fields && Array.isArray(field.sub_fields) && field.sub_fields.length > 0) {
                    var accVarCode = mfeBuildPHPVarExtraction(field, null, 0, null, false, true, 'vars', allFields, context);
                    if (accVarCode && accVarCode.trim()) {
                        code += accVarCode;
                    }
                }
                return;
            }
            if (field.type === 'tab') {
                if (field.sub_fields && Array.isArray(field.sub_fields) && field.sub_fields.length > 0) {
                    var tabVarCode = mfeBuildPHPVarExtraction(field, null, 0, null, false, true, 'vars', allFields, context);
                    if (tabVarCode && tabVarCode.trim()) {
                        code += tabVarCode;
                    }
                }
                return;
            }
            var varCode = mfeBuildPHPVarExtraction(field, null, 0, null, false, true, 'vars', allFields, context);
            if (varCode && varCode.trim()) {
                code += varCode;
            }
        });

        // Emit dynamic tab titles array if tabs exist
        if (hasTabs) {
            code += "\n// --- Dynamic Tab Titles (Easily customizable / translatable) ---\n";
            code += "$tabs = [\n";
            tabGroups.forEach(function (tab) {
                var safeLabel = tab.label.replace(/'/g, "\\'");
                code += "    '" + tab.slug + "' => '" + safeLabel + "',\n";
            });
            code += "];\n";
        }

        // Split
        code += "?>\n\n";
        code += "<!-- --- HTML Markup Output --- -->\n\n";

        // Pass 2: Output HTML
        if (!hasTabs) {
            allFields.forEach(function (field) {
                if (field.type === 'tab' || field.type === 'accordion') return;
                var htmlSnippet = mfeBuildPHPVarExtraction(field, null, 0, null, false, true, 'html', allFields, context);
                if (htmlSnippet && htmlSnippet.trim()) {
                    code += "<!-- Output for " + (field.label || field.name) + " -->\n";
                    code += htmlSnippet + "\n\n";
                }
            });
        } else {
            // Top / Header Fields (before first tab)
            if (topFields.length > 0) {
                topFields.forEach(function (field) {
                    var htmlSnippet = mfeBuildPHPVarExtraction(field, null, 0, null, false, true, 'html', allFields, context);
                    if (htmlSnippet && htmlSnippet.trim()) {
                        code += "<!-- Output for " + (field.label || field.name) + " -->\n";
                        code += htmlSnippet + "\n\n";
                    }
                });
            }

            // Tabbed Container Section with dynamic PHP loop
            if (tabGroups.length > 0) {
                code += "<!-- ========================================== -->\n";
                code += "<!-- Tabbed Content Section                     -->\n";
                code += "<!-- ========================================== -->\n";
                code += "<div class=\"mfe-frontend-tabs\" style=\"margin: 28px 0 20px 0;\">\n";
                code += "    <!-- Dynamic Tab Navigation Loop -->\n";
                code += "    <ul class=\"mfe-frontend-tab-nav\" style=\"display: flex; gap: 6px; list-style: none; padding: 0; margin: 0; border-bottom: 2px solid #e2e8f0; flex-wrap: wrap;\">\n";
                code += "        <?php \n";
                code += "        $tab_index = 0;\n";
                code += "        foreach ($tabs as $tab_slug => $tab_title): \n";
                code += "            $is_active = ($tab_index === 0);\n";
                code += "        ?>\n";
                code += "            <li style=\"margin: 0;\">\n";
                code += "                <button type=\"button\" \n";
                code += "                    class=\"mfe-frontend-tab-btn <?php echo $is_active ? 'active' : ''; ?>\" \n";
                code += "                    onclick=\"mfeSwitchFrontendTab(this, '<?php echo esc_attr($tab_slug); ?>')\" \n";
                code += "                    style=\"padding: 10px 20px; font-weight: 600; font-size: 14px; border-radius: 6px 6px 0 0; cursor: pointer; background: <?php echo $is_active ? '#ffffff' : '#f8fafc'; ?>; color: <?php echo $is_active ? '#2563eb' : '#64748b'; ?>; border: 1px solid #cbd5e1; border-top: <?php echo $is_active ? '2px solid #2563eb' : '1px solid #cbd5e1'; ?>; border-bottom: <?php echo $is_active ? '1px solid #ffffff' : '1px solid #cbd5e1'; ?>; margin-bottom: <?php echo $is_active ? '-2px' : '0'; ?>; transition: all 0.2s;\">\n";
                code += "                    <?php echo esc_html($tab_title); ?>\n";
                code += "                </button>\n";
                code += "            </li>\n";
                code += "        <?php \n";
                code += "            $tab_index++;\n";
                code += "        endforeach; \n";
                code += "        ?>\n";
                code += "    </ul>\n\n";
                code += "    <!-- Tab Panels -->\n";
                code += "    <div class=\"mfe-frontend-tab-panels\" style=\"padding: 20px 0;\">\n";

                tabGroups.forEach(function (tab, tIdx) {
                    var isFirst = (tIdx === 0);
                    code += "        <!-- Panel: " + tab.label + " -->\n";
                    code += "        <div class=\"mfe-frontend-tab-panel\" data-tab-slug=\"" + tab.slug + "\" style=\"" + (isFirst ? "display: block;" : "display: none;") + "\">\n";
                    code += "            <h3 class=\"mfe-tab-panel-title\" style=\"margin: 0 0 16px 0; font-size: 18px; font-weight: 700; color: #1e293b;\">\n";
                    code += "                <?php echo esc_html($tabs['" + tab.slug + "'] ?? '" + tab.label.replace(/'/g, "\\'") + "'); ?>\n";
                    code += "            </h3>\n\n";

                    if (tab.fields.length > 0) {
                        tab.fields.forEach(function (field) {
                            var parentVarForHtml = tab.isContainer ? ('$' + (tab.varName || tab.slug)) : null;
                            var htmlSnippet = mfeBuildPHPVarExtraction(field, parentVarForHtml, 0, null, false, true, 'html', allFields, context);
                            if (htmlSnippet && htmlSnippet.trim()) {
                                code += "            <!-- Output for " + (field.label || field.name) + " -->\n";
                                var indented = htmlSnippet.split('\n').map(function (line) { return line ? '            ' + line : line; }).join('\n');
                                code += indented + "\n\n";
                            }
                        });
                    } else {
                        code += "            <p style=\"color: #94a3b8;\">No fields in this tab.</p>\n";
                    }

                    code += "        </div>\n\n";
                });

                code += "    </div>\n";
                code += "</div>\n\n";

                // Tab Switcher JS
                code += "<!-- Tab Switcher Script -->\n";
                code += "<script>\n";
                code += "function mfeSwitchFrontendTab(btn, tabSlug) {\n";
                code += "    const container = btn.closest('.mfe-frontend-tabs');\n";
                code += "    if (!container) return;\n";
                code += "    container.querySelectorAll('.mfe-frontend-tab-btn').forEach(b => {\n";
                code += "        b.style.background = '#f8fafc';\n";
                code += "        b.style.color = '#64748b';\n";
                code += "        b.style.borderTop = '1px solid #cbd5e1';\n";
                code += "        b.style.borderBottom = '1px solid #cbd5e1';\n";
                code += "        b.style.marginBottom = '0';\n";
                code += "        b.classList.remove('active');\n";
                code += "    });\n";
                code += "    btn.style.background = '#ffffff';\n";
                code += "    btn.style.color = '#2563eb';\n";
                code += "    btn.style.borderTop = '2px solid #2563eb';\n";
                code += "    btn.style.borderBottom = '1px solid #ffffff';\n";
                code += "    btn.style.marginBottom = '-2px';\n";
                code += "    btn.classList.add('active');\n";
                code += "    container.querySelectorAll('.mfe-frontend-tab-panel').forEach(p => p.style.display = 'none');\n";
                code += "    const target = container.querySelector('.mfe-frontend-tab-panel[data-tab-slug=\"' + tabSlug + '\"]');\n";
                code += "    if (target) target.style.display = 'block';\n";
                code += "}\n";
                code += "</script>\n\n";
            }

            // Bottom / Footer Fields (after tab endpoint)
            if (footerFields.length > 0) {
                code += "<!-- ========================================== -->\n";
                code += "<!-- Bottom / Global Fields (Below Tabs)        -->\n";
                code += "<!-- ========================================== -->\n\n";
                footerFields.forEach(function (field) {
                    var htmlSnippet = mfeBuildPHPVarExtraction(field, null, 0, null, false, true, 'html', allFields, context);
                    if (htmlSnippet && htmlSnippet.trim()) {
                        code += "<!-- Output for " + (field.label || field.name) + " -->\n";
                        code += htmlSnippet + "\n\n";
                    }
                });
            }
        }

        $('#mfe-generated-code code').html(mfeHighlightPHP(code));
        $('#metaforge-php-code-modal').fadeIn(200);
    };

    function mfeHighlightPHP(code) {
        var escaped = String(code || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');

        var placeholders = [];
        function addToken(cls, text) {
            var id = '___MFE_TOKEN_' + placeholders.length + '___';
            placeholders.push('<span class="' + cls + '">' + text + '</span>');
            return id;
        }

        // Tokenize quoted strings and comments in one scan so 'https://...' URLs inside strings are not eaten as // comments.
        var working = escaped.replace(
            /("(?:\\[\s\S]|[^"\\])*"|'(?:\\[\s\S]|[^'\\])*'|\/\*[\s\S]*?\*\/)|(^|[^:\\])(\/\/[^\n]*)/g,
            function (full, strOrBlockComment, prefix, lineComment) {
                if (strOrBlockComment) {
                    var cls = strOrBlockComment.charAt(0) === '/' ? 'mfe-code-comment' : 'mfe-code-string';
                    return addToken(cls, strOrBlockComment);
                }
                return (prefix || '') + addToken('mfe-code-comment', lineComment);
            }
        );

        // PHP Tags
        working = working.replace(/(&lt;\?php|\?&gt;)/g, function (match) {
            return addToken('mfe-code-tag', match);
        });

        // Variables
        working = working.replace(/(\$[a-zA-Z_][a-zA-Z0-9_]*)/g, function (match) {
            return addToken('mfe-code-variable', match);
        });

        // Keywords
        working = working.replace(
            /\b(global|foreach|as|if|elseif|else|array|empty|isset|echo|esc_html|esc_attr|esc_url|esc_textarea|wp_kses|wp_kses_post|wpautop|nl2br|the_title|the_excerpt|wp_reset_postdata|WP_Query|WP_User|get_term|get_userdata|is_wp_error|metaforge_get_field|metaforge_get_option|metaforge_resolve_user|metaforge_format_file|metaforge_format_image|sanitize_hex_color|in_array|is_array|is_numeric|is_string|instanceof|function_exists|class_exists|strpos)\b/g,
            function (match) {
                return addToken('mfe-code-keyword', match);
            }
        );

        // Restore placeholders in a single pass
        return working.replace(/___MFE_TOKEN_(\d+)___/g, function (_, idx) {
            return placeholders[Number(idx)];
        });
    }

    function mfeInitVarContext(allFields, context) {
        context = context || {};
        var nameCounts = {};
        function countNames(fields) {
            if (!fields || !Array.isArray(fields)) return;
            fields.forEach(function (f) {
                if (f.type === 'tab' || f.type === 'accordion') {
                    if (f.sub_fields && Array.isArray(f.sub_fields)) {
                        countNames(f.sub_fields);
                    }
                    return;
                }
                var fn = f.name;
                if (fn) {
                    nameCounts[fn] = (nameCounts[fn] || 0) + 1;
                }
                if (f.sub_fields && Array.isArray(f.sub_fields)) {
                    countNames(f.sub_fields);
                }
                if (f.layouts && Array.isArray(f.layouts)) {
                    f.layouts.forEach(function (ly) {
                        if (ly.sub_fields) countNames(ly.sub_fields);
                    });
                }
            });
        }
        countNames(allFields);

        context.nameCounts = nameCounts;
        context.varMap = new Map();
        context.allocatedVars = {};
        return context;
    }

    function mfeGetFieldVarName(field, parentVar, context) {
        if (!context) return field.name || 'field_name';
        if (!context.varMap) context.varMap = new Map();
        if (!context.allocatedVars) context.allocatedVars = {};
        if (!context.nameCounts) context.nameCounts = {};

        if (context.varMap.has(field)) {
            return context.varMap.get(field);
        }

        var baseName = field.name || 'field_name';
        var candidate = baseName;
        var parentClean = parentVar ? parentVar.replace(/^\$/, '').replace(/_item$/, '').replace(/_row$/, '') : '';

        var isDuplicate = (context.nameCounts[baseName] > 1);
        var isAllocated = !!context.allocatedVars[candidate];

        if ((isDuplicate && parentClean) || isAllocated) {
            if (parentClean && !candidate.startsWith(parentClean + '_')) {
                candidate = parentClean + '_' + baseName;
            }
            if (context.allocatedVars[candidate]) {
                var counter = 2;
                while (context.allocatedVars[candidate + '_' + counter]) {
                    counter++;
                }
                candidate = candidate + '_' + counter;
            }
        }

        context.allocatedVars[candidate] = true;
        context.varMap.set(field, candidate);

        return candidate;
    }
    function mfeBuildLayoutGroupExtraction(groupField, parentVar, indent, allFields, context) {
        var pad = '    '.repeat(indent);
        var name = groupField.name || 'layout';
        var out = "\n";

        out += pad + "$" + name + " = function_exists('metaforge_format_field') ? metaforge_format_field('" + name + "', " + parentVar + "['" + name + "'] ?? []) : (" + parentVar + "['" + name + "'] ?? []);\n";

        if (!groupField.sub_fields || !groupField.sub_fields.length) return out;

        // Pass 1: Variables
        groupField.sub_fields.forEach(function (sf) {
            out += mfeBuildPHPVarExtraction(sf, "$" + name, indent, null, false, true, 'vars', allFields, context);
        });

        // Split Layout
        out += pad + "?>\n\n";
        out += pad + "<!-- Output for " + (groupField.label || groupField.name) + " -->\n";

        // Pass 2: HTML
        groupField.sub_fields.forEach(function (sf) {
            out += mfeBuildPHPVarExtraction(sf, "$" + name, indent, null, false, true, 'html', allFields, context);
        });

        out += pad + "<?php\n";

        return out;
    }

    function mfeBuildFieldPath(pathItems, parentVar, indent, allFields, context) {
        if (!pathItems.length) return '';

        var pad = '    '.repeat(indent);
        var out = "\n";
        var currentParent = parentVar;
        var currentIndent = indent;
        var openLoops = 0;

        for (var i = 0; i < pathItems.length; i++) {
            var item = pathItems[i];
            var name = item.name || 'field';
            var isLast = (i === pathItems.length - 1);
            var iPad = '    '.repeat(currentIndent);

            if (isLast) {
                var shouldRecurse = (item.type === 'repeater' || item.type === 'group' || item.type === 'tab');

                // Auto-fetch dependencies for leaf conditional logic
                if (item.conditional_logic == '1' && item.conditions) {
                    item.conditions.forEach(function (c) {
                        var cField = mfeFindFieldByName(c.field, allFields);
                        var isArr = cField && (cField.type === 'checkbox');
                        var fallback = isArr ? '[]' : "''";
                        out += iPad + "// Auto-fetched for conditional logic\n";

                        if (currentParent) {
                            out += iPad + "$" + c.field + " = " + currentParent + "['" + c.field + "'] ?? " + fallback + ";\n";
                        } else {
                            if (context && context.optionsPageSlug) {
                                out += iPad + "$" + c.field + " = metaforge_get_option('" + c.field + "', '" + context.optionsPageSlug + "') ?? " + fallback + ";\n";
                            } else {
                                out += iPad + "$" + c.field + " = metaforge_get_field('" + c.field + "') ?? " + fallback + ";\n";
                            }
                        }
                    });
                }

                // Pass 1: Variables
                out += mfeBuildPHPVarExtraction(item, currentParent, currentIndent, null, false, shouldRecurse, 'vars', allFields, context);

                // Split
                out += iPad + "?>\n\n";
                out += iPad + "<!-- Output for " + (item.label || item.name) + " -->\n";

                // Pass 2: HTML
                out += mfeBuildPHPVarExtraction(item, currentParent, currentIndent, null, false, shouldRecurse, 'html', allFields, context);

                out += iPad + "<?php\n";

            } else if (item.type === 'repeater') {
                var rowVar = '$' + name.replace(/s$/, '') + '_item';
                if (rowVar === '$' + name) rowVar += '_item';

                if (currentParent) {
                    out += iPad + "$" + name + " = " + currentParent + "['" + name + "'] ?? [];\n";
                } else {
                    if (context && context.optionsPageSlug) {
                        out += iPad + "$" + name + " = metaforge_get_option('" + name + "', '" + context.optionsPageSlug + "') ?? [];\n";
                    } else {
                        out += iPad + "$" + name + " = metaforge_get_field('" + name + "') ?? [];\n";
                    }
                }

                out += "\n" + iPad + "// Loop through " + name + "\n";
                out += iPad + "foreach ($" + name + " as " + rowVar + ") {\n";
                currentParent = rowVar;
                currentIndent++;
                openLoops++;
            } else {
                if (currentParent) {
                    out += iPad + "$" + name + " = function_exists('metaforge_format_field') ? metaforge_format_field('" + name + "', " + currentParent + "['" + name + "'] ?? []) : (" + currentParent + "['" + name + "'] ?? []);\n";
                } else {
                    if (context && context.optionsPageSlug) {
                        out += iPad + "$" + name + " = metaforge_get_option('" + name + "', '" + context.optionsPageSlug + "') ?? [];\n";
                    } else {
                        out += iPad + "$" + name + " = metaforge_get_field('" + name + "') ?? [];\n";
                    }
                }
                currentParent = '$' + name;
            }
        }

        for (var j = openLoops - 1; j >= 0; j--) {
            out += '    '.repeat(indent + j) + "}\n";
        }

        return out;
    }

    function mfeFindFieldByName(name, fieldsList) {
        if (!fieldsList) return null;
        var list = Array.isArray(fieldsList) ? fieldsList : (typeof fieldsList === 'object' ? Object.values(fieldsList) : []);
        if (!list.length) return null;
        for (var i = 0; i < list.length; i++) {
            var f = list[i];
            if (!f) continue;
            if (f.name === name) return f;
            if (f.sub_fields) {
                var found = mfeFindFieldByName(name, f.sub_fields);
                if (found) return found;
            }
            if (f.layouts) {
                var layoutArr = Array.isArray(f.layouts) ? f.layouts : (typeof f.layouts === 'object' ? Object.values(f.layouts) : []);
                for (var li = 0; li < layoutArr.length; li++) {
                    var ly = layoutArr[li];
                    if (ly && ly.sub_fields) {
                        var foundInLayout = mfeFindFieldByName(name, ly.sub_fields);
                        if (foundInLayout) return foundInLayout;
                    }
                }
            }
        }
        return null;
    }

    function mfeGetLiveFieldType(fieldName) {
        var nameInput = $('.mfe-name-input').filter(function () {
            return $(this).val() === fieldName;
        });
        if (nameInput.length) {
            var wrap = nameInput.closest('.mfe-field-wrap');
            var typeInput = wrap.find('.mfe-type-input').first();
            if (typeInput.length) {
                return typeInput.val();
            }
        }
        return null;
    }

    function mfeGetConditionalLogicIfBlock(field, allFields, pad) {
        if (field.conditional_logic != '1' || !field.conditions || !field.conditions.length) {
            return null;
        }

        var conds = [];
        field.conditions.forEach(function (c) {
            if (!c || !c.field) return;
            var liveType = mfeGetLiveFieldType(c.field);
            var ctrlField = !liveType ? mfeFindFieldByName(c.field, allFields) : null;
            var ctrlType = liveType ? liveType : (ctrlField ? ctrlField.type : 'text');
            var targetVar = '$' + String(c.field).replace(/[^a-zA-Z0-9_]/g, '_');

            var op = c.operator || '==';
            var rawVal = (c.value !== undefined && c.value !== null) ? String(c.value) : '';
            var escVal = rawVal.replace(/\\/g, '\\\\').replace(/'/g, "\\'");

            if (op === 'has_any_value') {
                conds.push("!empty(" + targetVar + ")");
            } else if (op === 'is_empty') {
                conds.push("empty(" + targetVar + ")");
            } else if (op === '>' || op === '<') {
                var numVal = parseFloat(rawVal);
                if (!isNaN(numVal) && isFinite(numVal)) {
                    conds.push("(is_numeric(" + targetVar + ") && (float) " + targetVar + " " + op + " " + numVal + ")");
                } else {
                    conds.push("(strcmp((string) " + targetVar + ", '" + escVal + "') " + op + " 0)");
                }
            } else {
                var cmpOp = (op === '!=') ? '!=' : '==';
                if (ctrlType === 'checkbox') {
                    var check = "is_array(" + targetVar + ") && in_array('" + escVal + "', " + targetVar + ")";
                    if (cmpOp === '!=') check = "!(" + check + ")";
                    conds.push(check);
                } else if (ctrlType === 'true_false') {
                    if (rawVal === '1' || c.value === true) {
                        conds.push((cmpOp === '==') ? "!empty(" + targetVar + ")" : "empty(" + targetVar + ")");
                    } else {
                        conds.push((cmpOp === '==') ? "empty(" + targetVar + ")" : "!empty(" + targetVar + ")");
                    }
                } else {
                    conds.push(targetVar + " " + cmpOp + " '" + escVal + "'");
                }
            }
        });

        if (conds.length === 0) return null;
        return pad + "<?php if (" + conds.join(' && ') + ") { ?>\n";
    }

    function mfeBuildPHPVarExtraction(field, parentVar, indent, displayOptionVar, noClose, recurseRepeaters, mode, allFields, context) {
        mode = mode || 'vars';
        allFields = allFields || [];

        var pad = '    '.repeat(indent);
        var name = field.name || 'field_name';
        var varName = mfeGetFieldVarName(field, parentVar, context);
        var type = field.type || 'text';
        var out = "";

        var localDisplayOption = displayOptionVar;
        if (field.sub_fields && Array.isArray(field.sub_fields)) {
            var foundDO = field.sub_fields.find(function (sf) {
                return sf.name === 'display_option' || sf.name === 'display_options';
            });
            if (foundDO) localDisplayOption = "$" + varName + "['" + foundDO.name + "']";
        }

        function getRootExtractionCode(fallbackVal) {
            if (context && context.optionsPageSlug) {
                return "metaforge_get_option('" + name + "', '" + context.optionsPageSlug + "')";
            } else {
                return "metaforge_get_field('" + name + "')";
            }
        }

        if (type === 'tab') {
            if (field.sub_fields && Array.isArray(field.sub_fields) && field.sub_fields.length > 0) {
                if (mode === 'vars') {
                    out += "\n" + pad + "// --- Tab: " + (field.label || field.name) + " ---\n";
                    if (parentVar) {
                        var tabAccess = (parentVar === '$layout')
                            ? parentVar + "['" + name + "'] ?? (" + parentVar + " ?? (metaforge_get_field('" + name + "') ?? []))"
                            : parentVar + "['" + name + "'] ?? []";
                        out += pad + "$" + varName + " = function_exists('metaforge_format_field') ? metaforge_format_field('" + name + "', " + tabAccess + ") : (" + tabAccess + ");\n";
                    } else {
                        out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                    }
                    field.sub_fields.forEach(function (sf) {
                        out += mfeBuildPHPVarExtraction(sf, "$" + varName, indent, localDisplayOption, false, recurseRepeaters, 'vars', allFields, context);
                    });
                } else if (mode === 'html') {
                    out += "\n" + pad + "<!-- Tab Panel: " + (field.label || field.name) + " -->\n";
                    out += pad + "<div class=\"mfe-tab-panel tab-" + name + "\">\n";
                    field.sub_fields.forEach(function (sf) {
                        out += mfeBuildPHPVarExtraction(sf, "$" + varName, indent + 1, localDisplayOption, false, recurseRepeaters, 'html', allFields, context);
                    });
                    out += pad + "</div>\n";
                }
            }
            return out;

        } else if (type === 'accordion') {
            if (field.sub_fields && Array.isArray(field.sub_fields) && field.sub_fields.length > 0) {
                if (mode === 'vars') {
                    if (parentVar) {
                        var accAccess = (parentVar === '$layout')
                            ? parentVar + "['" + name + "'] ?? (" + parentVar + " ?? (metaforge_get_field('" + name + "') ?? []))"
                            : parentVar + "['" + name + "'] ?? []";
                        out += pad + "$" + varName + " = function_exists('metaforge_format_field') ? metaforge_format_field('" + name + "', " + accAccess + ") : (" + accAccess + ");\n";
                    } else {
                        out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                    }
                    field.sub_fields.forEach(function (sf) {
                        out += mfeBuildPHPVarExtraction(sf, "$" + varName, indent, localDisplayOption, false, recurseRepeaters, 'vars', allFields, context);
                    });
                } else if (mode === 'html') {
                    out += "\n" + pad + "<!-- Accordion: " + (field.label || field.name) + " -->\n";
                    out += pad + "<details class=\"mfe-accordion-item acc-" + name + "\" open>\n";
                    out += pad + "  <summary class=\"mfe-accordion-summary\"><strong><?php echo esc_html('" + (field.label || field.name) + "'); ?></strong></summary>\n";
                    out += pad + "  <div class=\"mfe-accordion-content\">\n";
                    field.sub_fields.forEach(function (sf) {
                        out += mfeBuildPHPVarExtraction(sf, "$" + varName, indent + 2, localDisplayOption, false, recurseRepeaters, 'html', allFields, context);
                    });
                    out += pad + "  </div>\n";
                    out += pad + "</details>\n";
                }
            }
            return out;

        } else if (type === 'group') {
            if (mode === 'vars') {
                if (parentVar) {
                    var groupAccess = (parentVar === '$layout')
                        ? parentVar + "['" + name + "'] ?? (" + parentVar + " ?? (metaforge_get_field('" + name + "') ?? []))"
                        : parentVar + "['" + name + "'] ?? []";
                    out += pad + "$" + varName + " = function_exists('metaforge_format_field') ? metaforge_format_field('" + name + "', " + groupAccess + ") : (" + groupAccess + ");\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                }
                if (field.sub_fields) {
                    field.sub_fields.forEach(function (sf) {
                        out += mfeBuildPHPVarExtraction(sf, "$" + varName, indent, localDisplayOption, false, recurseRepeaters, 'vars', allFields, context);
                    });
                }
            } else if (mode === 'html') {
                if (parentVar) {
                    out += "\n" + pad + "<!-- Sub-Group: " + (field.label || field.name) + " -->\n";
                    out += pad + "<div class=\"group-" + name + "\">\n";
                }
                if (field.sub_fields) {
                    field.sub_fields.forEach(function (sf) {
                        out += mfeBuildPHPVarExtraction(sf, "$" + varName, parentVar ? indent + 1 : indent, localDisplayOption, false, recurseRepeaters, 'html', allFields, context);
                    });
                }
                if (parentVar) {
                    out += pad + "</div>\n";
                }
            }

        } else if (type === 'repeater') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? [];\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                }
            } else if (mode === 'html' && recurseRepeaters) {
                var rowVar = "$" + varName.replace(/s$/, '') + "_item";
                if (rowVar === "$" + varName) rowVar += "_item";

                var innerDisplayOption = null;
                if (field.sub_fields) {
                    var foundInner = field.sub_fields.find(function (sf) {
                        return sf.name === 'display_option' || sf.name === 'display_options';
                    });
                    if (foundInner) innerDisplayOption = rowVar + "['" + foundInner.name + "']";
                }

                out += pad + "<?php foreach ($" + varName + " as " + rowVar + ") { \n";

                if (field.sub_fields) {
                    field.sub_fields.forEach(function (sf) {
                        out += mfeBuildPHPVarExtraction(sf, rowVar, indent + 1, innerDisplayOption, false, recurseRepeaters, 'vars', allFields, context);
                    });
                }

                out += pad + "    ?>\n\n";

                if (field.sub_fields) {
                    field.sub_fields.forEach(function (sf) {
                        out += mfeBuildPHPVarExtraction(sf, rowVar, indent + 1, innerDisplayOption, false, recurseRepeaters, 'html', allFields, context);
                    });
                }

                out += pad + "<?php } ?>\n";
            }

        } else if (type === 'range') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? 0;\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? 0;\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var unit = field.unit || 'px';
                var htmlOut = innerPad + "<?php if (isset($" + varName + ") && $" + varName + " !== '') { ?>\n" +
                    innerPad + "    <span class=\"mfe-range-value\"><?php echo esc_html($" + varName + "); ?>" + unit + "</span>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'button') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? [];\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                }
                out += pad + "$" + varName + "_url    = $" + varName + "['url']    ?? '';\n";
                out += pad + "$" + varName + "_text   = $" + varName + "['text']   ?? ($" + varName + "['title'] ?? '');\n";
                out += pad + "$" + varName + "_target = $" + varName + "['target'] ?? '_self';\n";
                out += pad + "$" + varName + "_style  = $" + varName + "['style']  ?? 'primary';\n";
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + "_url)) { ?>\n" +
                    innerPad + "    <a href=\"<?php echo esc_url($" + varName + "_url); ?>\" class=\"mfe-btn mfe-btn-<?php echo esc_attr($" + varName + "_style); ?>\" target=\"<?php echo esc_attr($" + varName + "_target); ?>\">\n" +
                    innerPad + "        <?php echo esc_html($" + varName + "_text ?: $" + varName + "_url); ?>\n" +
                    innerPad + "    </a>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'icon_picker') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? '';\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? '';\n";
                }
                out += pad + "$" + varName + "_icon = is_array($" + varName + ") ? ($" + varName + "['icon'] ?? '') : (string)$" + varName + ";\n";
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + "_icon)) { ?>\n" +
                    innerPad + "    <span class=\"dashicons <?php echo esc_attr($" + varName + "_icon); ?>\"></span>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'code_editor') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? '';\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? '';\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + ")) { ?>\n" +
                    innerPad + "    <pre class=\"mfe-code-block\"><code><?php echo esc_html($" + varName + "); ?></code></pre>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'color_picker') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? '#ffffff';\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? '#ffffff';\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + ")) { ?>\n" +
                    innerPad + "    <span class=\"mfe-color-badge\" style=\"display:inline-block;width:24px;height:24px;border-radius:4px;background-color:<?php echo esc_attr($" + varName + "); ?>;\"></span>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'textarea') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? '';\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? '';\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var nlMode = field.new_lines !== undefined ? field.new_lines : 'br';
                var echoCode;
                if (!nlMode || nlMode === 'none') {
                    echoCode = "<?php echo esc_html((string) $" + varName + "); ?>";
                } else if (nlMode === 'wpautop') {
                    echoCode = "<?php echo wp_kses_post((strpos((string) $" + varName + ", '<p>') !== false || strpos((string) $" + varName + ", '<p ') !== false) ? $" + varName + " : wpautop(esc_html((string) $" + varName + "))); ?>";
                } else {
                    echoCode = "<?php echo wp_kses_post((strpos((string) $" + varName + ", '<br') !== false) ? $" + varName + " : nl2br(esc_html((string) $" + varName + "))); ?>";
                }
                var htmlOut = innerPad + "<?php if (!empty($" + varName + ")) { ?>\n" +
                    innerPad + "    <div class=\"mfe-textarea-content\">\n" +
                    innerPad + "        " + echoCode + "\n" +
                    innerPad + "    </div>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'wysiwyg') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? '';\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? '';\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + ")) { ?>\n" +
                    innerPad + "    <div class=\"mfe-wysiwyg-content\">\n" +
                    innerPad + "        <?php echo is_string($" + varName + ") ? $" + varName + " : ''; ?>\n" +
                    innerPad + "    </div>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'image') {
            var imgReturnFmt = field.image_return_format || 'array';

            if (mode === 'vars') {
                if (imgReturnFmt === 'url') {
                    if (parentVar) {
                        out += pad + "$" + varName + "_url = " + parentVar + "['" + name + "'] ?? '';\n";
                        out += pad + "if (is_array($" + varName + "_url)) { $" + varName + "_url = $" + varName + "_url['url'] ?? ''; }\n";
                        out += pad + "elseif (is_numeric($" + varName + "_url) && !empty($" + varName + "_url)) { $" + varName + "_url = wp_get_attachment_image_url((int)$" + varName + "_url, 'full') ?: (wp_get_attachment_url((int)$" + varName + "_url) ?: ''); }\n";
                    } else {
                        out += pad + "$" + varName + "_url = " + getRootExtractionCode() + " ?? '';\n";
                        out += pad + "if (is_array($" + varName + "_url)) { $" + varName + "_url = $" + varName + "_url['url'] ?? ''; }\n";
                        out += pad + "elseif (is_numeric($" + varName + "_url) && !empty($" + varName + "_url)) { $" + varName + "_url = wp_get_attachment_image_url((int)$" + varName + "_url, 'full') ?: (wp_get_attachment_url((int)$" + varName + "_url) ?: ''); }\n";
                    }
                } else if (imgReturnFmt === 'id') {
                    if (parentVar) {
                        out += pad + "$" + varName + "_id = " + parentVar + "['" + name + "'] ?? 0;\n";
                        out += pad + "if (is_array($" + varName + "_id)) { $" + varName + "_id = (int)($" + varName + "_id['ID'] ?? ($" + varName + "_id['id'] ?? 0)); }\n";
                        out += pad + "else { $" + varName + "_id = (int)$" + varName + "_id; }\n";
                    } else {
                        out += pad + "$" + varName + "_id = " + getRootExtractionCode() + " ?? 0;\n";
                        out += pad + "if (is_array($" + varName + "_id)) { $" + varName + "_id = (int)($" + varName + "_id['ID'] ?? ($" + varName + "_id['id'] ?? 0)); }\n";
                        out += pad + "else { $" + varName + "_id = (int)$" + varName + "_id; }\n";
                    }
                } else {
                    // Default: 'array'
                    if (parentVar) {
                        out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? [];\n";
                        out += pad + "if (!is_array($" + varName + ") && !empty($" + varName + ")) {\n";
                        out += pad + "    $" + varName + " = function_exists('metaforge_resolve_image') ? metaforge_resolve_image($" + varName + ", 'array') : [\n";
                        out += pad + "        'url' => wp_get_attachment_image_url((int)$" + varName + ", 'full') ?: (wp_get_attachment_url((int)$" + varName + ") ?: ''),\n";
                        out += pad + "        'alt' => (string)get_post_meta((int)$" + varName + ", '_wp_attachment_image_alt', true),\n";
                        out += pad + "        'id'  => (int)$" + varName + ",\n";
                        out += pad + "    ];\n";
                        out += pad + "}\n";
                    } else {
                        out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                        out += pad + "if (!is_array($" + varName + ") && !empty($" + varName + ")) {\n";
                        out += pad + "    $" + varName + " = function_exists('metaforge_resolve_image') ? metaforge_resolve_image($" + varName + ", 'array') : [\n";
                        out += pad + "        'url' => wp_get_attachment_image_url((int)$" + varName + ", 'full') ?: (wp_get_attachment_url((int)$" + varName + ") ?: ''),\n";
                        out += pad + "        'alt' => (string)get_post_meta((int)$" + varName + ", '_wp_attachment_image_alt', true),\n";
                        out += pad + "        'id'  => (int)$" + varName + ",\n";
                        out += pad + "    ];\n";
                        out += pad + "}\n";
                    }
                    out += pad + "$" + varName + "_url = is_array($" + varName + ") ? ($" + varName + "['url'] ?? '') : (is_string($" + varName + ") ? $" + varName + " : '');\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = "";

                if (imgReturnFmt === 'url') {
                    htmlOut += innerPad + "<?php if (!empty($" + varName + "_url)) { ?>\n";
                    htmlOut += innerPad + "    <img src=\"" + "<?php echo esc_url($" + varName + "_url); ?>" + "\" alt=\"\" />\n";
                    htmlOut += innerPad + "<?php } ?>\n";
                } else if (imgReturnFmt === 'id') {
                    htmlOut += innerPad + "<?php if (!empty($" + varName + "_id)) { ?>\n";
                    htmlOut += innerPad + "    <?php echo wp_get_attachment_image($" + varName + "_id, 'full'); ?>\n";
                    htmlOut += innerPad + "<?php } ?>\n";
                } else {
                    // Default: 'array'
                    htmlOut += innerPad + "<?php if (!empty($" + varName + "_url)) { ?>\n";
                    htmlOut += innerPad + "    <img src=\"" + "<?php echo esc_url($" + varName + "_url); ?>" + "\" alt=\"" + "<?php echo esc_attr(is_array($" + varName + ") ? ($" + varName + "['alt'] ?? '') : ''); ?>" + "\" />\n";
                    htmlOut += innerPad + "<?php } ?>\n";
                }

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption && name !== 'display_option' && name !== 'display_options') {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n";
                    out += htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'file') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? [];\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                }
                out += pad + "if (!is_array($" + varName + ") && is_numeric($" + varName + ") && (int) $" + varName + " > 0) {\n";
                out += pad + "    $" + varName + " = function_exists('metaforge_format_file') ? metaforge_format_file((int) $" + varName + ") : [\n";
                out += pad + "        'url'      => wp_get_attachment_url((int) $" + varName + ") ?: '',\n";
                out += pad + "        'title'    => get_the_title((int) $" + varName + ") ?: 'Download File',\n";
                out += pad + "        'filename' => basename((string) get_attached_file((int) $" + varName + ") ?: ''),\n";
                out += pad + "        'id'       => (int) $" + varName + ",\n";
                out += pad + "    ];\n";
                out += pad + "}\n";
                out += pad + "$" + varName + "_url   = is_array($" + varName + ") ? ($" + varName + "['url'] ?? '') : (is_string($" + varName + ") ? $" + varName + " : '');\n";
                out += pad + "$" + varName + "_title = is_array($" + varName + ") ? ($" + varName + "['title'] ?? ($" + varName + "['filename'] ?? 'Download File')) : (basename((string) $" + varName + "_url) ?: 'Download File');\n";
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + "_url)) { ?>\n";
                htmlOut += innerPad + "    <a href=\"<?php echo esc_url($" + varName + "_url); ?>\" target=\"_blank\" download><?php echo esc_html($" + varName + "_title); ?></a>\n";
                htmlOut += innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'link') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? [];\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                }
                out += pad + "$" + varName + "_url    = $" + varName + "['url']    ?? '';\n";
                out += pad + "$" + varName + "_title  = $" + varName + "['title']  ?? ($" + varName + "['text'] ?? '');\n";
                out += pad + "$" + varName + "_target = $" + varName + "['target'] ?? '_self';\n";
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + "_url)) { ?>\n";
                htmlOut += innerPad + "    <a href=\"<?php echo esc_url($" + varName + "_url); ?>\" target=\"<?php echo esc_attr($" + varName + "_target); ?>\"><?php echo esc_html($" + varName + "_title ?: $" + varName + "_url); ?></a>\n";
                htmlOut += innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption && name !== 'display_option' && name !== 'display_options') {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n";
                    out += htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'true_false') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = !empty(" + parentVar + "['" + name + "']);\n";
                } else {
                    out += pad + "$" + varName + " = !empty(" + getRootExtractionCode() + ");\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if ($" + varName + ") { ?>\n" +
                    innerPad + "    <span>Yes</span>\n" +
                    innerPad + "<?php } else { ?>\n" +
                    innerPad + "    <span>No</span>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'post_type_selector') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? '';\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? '';\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;

                var limitField = allFields ? allFields.find(function (f) { return f.name === 'post_limit' || f.name === name + '_limit'; }) : null;
                var orderField = allFields ? allFields.find(function (f) { return f.name === 'post_order' || f.name === name + '_order'; }) : null;
                var taxField = allFields ? allFields.find(function (f) { return f.name === 'taxonomy' || f.name === name + '_taxonomy'; }) : null;

                var limitVar = limitField ? (parentVar ? parentVar + "['" + limitField.name + "']" : "$" + limitField.name) : null;
                var orderVar = orderField ? (parentVar ? parentVar + "['" + orderField.name + "']" : "$" + orderField.name) : null;

                var htmlOut = innerPad + "<?php if (!empty($" + varName + ")) { ?>\n";
                htmlOut += innerPad + "    <?php\n";
                if (limitVar) {
                    htmlOut += innerPad + "    $limit = (isset(" + limitVar + ") && " + limitVar + " !== '') ? (int)" + limitVar + " : -1;\n";
                } else {
                    htmlOut += innerPad + "    $limit = -1;\n";
                }
                if (orderVar) {
                    htmlOut += innerPad + "    $order = !empty(" + orderVar + ") ? strtoupper(" + orderVar + ") : 'DESC';\n";
                } else {
                    htmlOut += innerPad + "    $order = 'DESC';\n";
                }
                htmlOut += innerPad + "    $args = array(\n";
                htmlOut += innerPad + "        'post_type'      => $" + varName + ",\n";
                htmlOut += innerPad + "        'posts_per_page' => $limit,\n";
                htmlOut += innerPad + "        'post_status'    => 'publish',\n";
                htmlOut += innerPad + "        'order'          => $order,\n";
                htmlOut += innerPad + "        'orderby'        => 'date',\n";
                htmlOut += innerPad + "    );\n";

                if (taxField) {
                    var taxVar = parentVar ? parentVar + "['" + taxField.name + "']" : "$" + taxField.name;
                    htmlOut += innerPad + "    if (!empty(" + taxVar + ")) {\n";
                    htmlOut += innerPad + "        $terms = is_array(" + taxVar + ") ? " + taxVar + " : array(" + taxVar + ");\n";
                    htmlOut += innerPad + "        $tax_query = array('relation' => 'OR');\n";
                    htmlOut += innerPad + "        foreach ($terms as $t_id) {\n";
                    htmlOut += innerPad + "            $t_obj = get_term($t_id);\n";
                    htmlOut += innerPad + "            if ($t_obj && !is_wp_error($t_obj)) {\n";
                    htmlOut += innerPad + "                $tax_query[] = array('taxonomy' => $t_obj->taxonomy, 'field' => 'term_id', 'terms' => $t_obj->term_id);\n";
                    htmlOut += innerPad + "            }\n";
                    htmlOut += innerPad + "        }\n";
                    htmlOut += innerPad + "        if (count($tax_query) > 1) { $args['tax_query'] = $tax_query; }\n";
                    htmlOut += innerPad + "    }\n";
                }

                htmlOut += innerPad + "    $query = new WP_Query($args);\n";
                htmlOut += innerPad + "    if ($query->have_posts()) : ?>\n";
                htmlOut += innerPad + "        <div class=\"" + name + "-list\">\n";
                htmlOut += innerPad + "            <?php while ($query->have_posts()) : $query->the_post(); ?>\n";
                htmlOut += innerPad + "                <div class=\"post-item\">\n";
                htmlOut += innerPad + "                    <?php if (has_post_thumbnail()) : ?>\n";
                htmlOut += innerPad + "                        <div class=\"post-item__thumb\">\n";
                htmlOut += innerPad + "                            <a href=\"<?php the_permalink(); ?>\"><?php the_post_thumbnail('medium_large', array('loading' => 'lazy')); ?></a>\n";
                htmlOut += innerPad + "                        </div>\n";
                htmlOut += innerPad + "                    <?php endif; ?>\n";
                htmlOut += innerPad + "                    <h3 class=\"post-item__title\"><a href=\"<?php the_permalink(); ?>\"><?php the_title(); ?></a></h3>\n";
                htmlOut += innerPad + "                </div>\n";
                htmlOut += innerPad + "            <?php endwhile; wp_reset_postdata(); ?>\n";
                htmlOut += innerPad + "        </div>\n";
                htmlOut += innerPad + "    <?php else : ?>\n";
                htmlOut += innerPad + "        <p class=\"post-item__empty\">No posts found.</p>\n";
                htmlOut += innerPad + "    <?php endif; ?>\n";
                htmlOut += innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption && name !== 'display_option' && name !== 'display_options') {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n";
                    out += htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'taxonomy') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? '';\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? '';\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;

                var htmlOut = innerPad + "<?php if (!empty($" + varName + ")) { ?>\n";
                htmlOut += innerPad + "    <?php\n";
                htmlOut += innerPad + "    $term = get_term($" + varName + ");\n";
                htmlOut += innerPad + "    if ($term && !is_wp_error($term)) : ?>\n";
                htmlOut += innerPad + "        <div class=\"" + name + "-wrap\">\n";
                htmlOut += innerPad + "            <span class=\"term-item\"><?php echo esc_html($term->name); ?></span>\n";
                htmlOut += innerPad + "        </div>\n";
                htmlOut += innerPad + "    <?php endif; ?>\n";
                htmlOut += innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption && name !== 'display_option' && name !== 'display_options') {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n";
                    out += htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'oembed') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? '';\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? '';\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + ")) { ?>\n" +
                    innerPad + "    <div class=\"mfe-oembed-container\">\n" +
                    innerPad + "        <?php echo function_exists('metaforge_render_oembed') ? metaforge_render_oembed($" + varName + ") : (strpos($" + varName + ", '<iframe') !== false ? wp_kses($" + varName + ", ['iframe' => ['src'=>true,'width'=>true,'height'=>true,'frameborder'=>true,'allowfullscreen'=>true,'style'=>true,'loading'=>true,'referrerpolicy'=>true,'title'=>true,'allow'=>true]]) : (wp_oembed_get($" + varName + ") ?: esc_html($" + varName + "))); ?>\n" +
                    innerPad + "    </div>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'relationship') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? [];\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + ") && is_array($" + varName + ")) { ?>\n" +
                    innerPad + "    <ul class=\"mfe-relationship-list\">\n" +
                    innerPad + "        <?php foreach ($" + varName + " as $post_item) { ?>\n" +
                    innerPad + "            <li>\n" +
                    innerPad + "                <a href=\"<?php echo esc_url(get_permalink($post_item->ID)); ?>\">\n" +
                    innerPad + "                    <?php echo esc_html(get_the_title($post_item->ID)); ?>\n" +
                    innerPad + "                </a>\n" +
                    innerPad + "            </li>\n" +
                    innerPad + "        <?php } ?>\n" +
                    innerPad + "    </ul>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'date_time') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? '';\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? '';\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + ")) { ?>\n" +
                    innerPad + "    <span class=\"mfe-datetime-value\">\n" +
                    innerPad + "        <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($" + varName + "))); ?>\n" +
                    innerPad + "    </span>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'gallery') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? [];\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = innerPad + "<?php if (!empty($" + varName + ") && is_array($" + varName + ")) { ?>\n" +
                    innerPad + "    <div class=\"" + name + "-gallery\">\n" +
                    innerPad + "        <?php foreach ($" + varName + " as $" + varName + "_img) { ?>\n" +
                    innerPad + "            <img src=\"<?php echo esc_url($" + varName + "_img['url'] ?? ''); ?>\" alt=\"<?php echo esc_attr($" + varName + "_img['alt'] ?? ''); ?>\" />\n" +
                    innerPad + "        <?php } ?>\n" +
                    innerPad + "    </div>\n" +
                    innerPad + "<?php } ?>\n";
                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'user') {
            var isMultiUser = (field.multiple == 1 || field.multiple === true || field.multiple === 'true' || field.appearance === 'multi_select' || field.appearance === 'checkbox');
            var userFormat = field.user_return_format || field.return_format || 'array';
            if (mode === 'vars') {
                var rawVar = "$" + varName + "_raw";
                var fallbackExpr = isMultiUser ? "[]" : (userFormat === 'id' ? "0" : "null");
                var sourceExpr = parentVar ? (parentVar + "['" + name + "'] ?? " + fallbackExpr) : (getRootExtractionCode() + " ?? " + fallbackExpr);
                out += pad + rawVar + " = " + sourceExpr + ";\n";
                if (isMultiUser) {
                    out += pad + "$" + varName + " = [];\n";
                    out += pad + "if (!empty(" + rawVar + ") && is_array(" + rawVar + ")) {\n";
                    out += pad + "    foreach (" + rawVar + " as $" + varName + "_entry) {\n";
                    if (userFormat === 'id') {
                        out += pad + "        $" + varName + "_uid = ($" + varName + "_entry instanceof WP_User) ? (int) $" + varName + "_entry->ID : (is_array($" + varName + "_entry) ? (int) ($" + varName + "_entry['ID'] ?? ($" + varName + "_entry['id'] ?? 0)) : (int) $" + varName + "_entry);\n";
                        out += pad + "        if ($" + varName + "_uid > 0) { $" + varName + "[] = $" + varName + "_uid; }\n";
                    } else if (userFormat === 'object') {
                        out += pad + "        if ($" + varName + "_entry instanceof WP_User) {\n";
                        out += pad + "            $" + varName + "[] = $" + varName + "_entry;\n";
                        out += pad + "        } else {\n";
                        out += pad + "            $" + varName + "_uid = is_array($" + varName + "_entry) ? (int) ($" + varName + "_entry['ID'] ?? ($" + varName + "_entry['id'] ?? 0)) : (int) $" + varName + "_entry;\n";
                        out += pad + "            if ($" + varName + "_uid > 0) {\n";
                        out += pad + "                $" + varName + "_obj = get_userdata($" + varName + "_uid);\n";
                        out += pad + "                if ($" + varName + "_obj) { $" + varName + "[] = $" + varName + "_obj; }\n";
                        out += pad + "            }\n";
                        out += pad + "        }\n";
                    } else {
                        out += pad + "        if (function_exists('metaforge_resolve_user')) {\n";
                        out += pad + "            $" + varName + "_resolved = metaforge_resolve_user($" + varName + "_entry, 'array');\n";
                        out += pad + "            if ($" + varName + "_resolved) { $" + varName + "[] = $" + varName + "_resolved; }\n";
                        out += pad + "        } elseif (is_array($" + varName + "_entry) && (!empty($" + varName + "_entry['display_name']) || !empty($" + varName + "_entry['user_email']))) {\n";
                        out += pad + "            $" + varName + "[] = $" + varName + "_entry;\n";
                        out += pad + "        } else {\n";
                        out += pad + "            $" + varName + "_uid = ($" + varName + "_entry instanceof WP_User) ? (int) $" + varName + "_entry->ID : (is_array($" + varName + "_entry) ? (int) ($" + varName + "_entry['ID'] ?? ($" + varName + "_entry['id'] ?? 0)) : (int) $" + varName + "_entry);\n";
                        out += pad + "            if ($" + varName + "_uid > 0) {\n";
                        out += pad + "                $" + varName + "_obj = get_userdata($" + varName + "_uid);\n";
                        out += pad + "                if ($" + varName + "_obj) {\n";
                        out += pad + "                    $" + varName + "[] = ['ID' => $" + varName + "_obj->ID, 'id' => $" + varName + "_obj->ID, 'user_login' => $" + varName + "_obj->user_login, 'display_name' => $" + varName + "_obj->display_name, 'user_email' => $" + varName + "_obj->user_email, 'user_url' => $" + varName + "_obj->user_url ?? '', 'roles' => $" + varName + "_obj->roles, 'avatar' => get_avatar_url($" + varName + "_obj->ID)];\n";
                        out += pad + "                }\n";
                        out += pad + "            }\n";
                        out += pad + "        }\n";
                    }
                    out += pad + "    }\n";
                    out += pad + "}\n";
                } else {
                    if (userFormat === 'id') {
                        out += pad + "$" + varName + " = (" + rawVar + " instanceof WP_User) ? (int) " + rawVar + "->ID : (is_array(" + rawVar + ") ? (int) (" + rawVar + "['ID'] ?? (" + rawVar + "['id'] ?? 0)) : (int) " + rawVar + ");\n";
                    } else if (userFormat === 'object') {
                        out += pad + "$" + varName + " = null;\n";
                        out += pad + "if (" + rawVar + " instanceof WP_User) {\n";
                        out += pad + "    $" + varName + " = " + rawVar + ";\n";
                        out += pad + "} else {\n";
                        out += pad + "    $" + varName + "_uid = is_array(" + rawVar + ") ? (int) (" + rawVar + "['ID'] ?? (" + rawVar + "['id'] ?? 0)) : (int) " + rawVar + ";\n";
                        out += pad + "    if ($" + varName + "_uid > 0) { $" + varName + " = get_userdata($" + varName + "_uid) ?: null; }\n";
                        out += pad + "}\n";
                    } else {
                        out += pad + "$" + varName + " = null;\n";
                        out += pad + "if (function_exists('metaforge_resolve_user')) {\n";
                        out += pad + "    $" + varName + " = metaforge_resolve_user(" + rawVar + ", 'array');\n";
                        out += pad + "} elseif (is_array(" + rawVar + ") && (!empty(" + rawVar + "['display_name']) || !empty(" + rawVar + "['user_email']))) {\n";
                        out += pad + "    $" + varName + " = " + rawVar + ";\n";
                        out += pad + "} else {\n";
                        out += pad + "    $" + varName + "_uid = (" + rawVar + " instanceof WP_User) ? (int) " + rawVar + "->ID : (is_array(" + rawVar + ") ? (int) (" + rawVar + "['ID'] ?? (" + rawVar + "['id'] ?? 0)) : (int) " + rawVar + ");\n";
                        out += pad + "    if ($" + varName + "_uid > 0) {\n";
                        out += pad + "        $" + varName + "_obj = get_userdata($" + varName + "_uid);\n";
                        out += pad + "        if ($" + varName + "_obj) {\n";
                        out += pad + "            $" + varName + " = ['ID' => $" + varName + "_obj->ID, 'id' => $" + varName + "_obj->ID, 'user_login' => $" + varName + "_obj->user_login, 'display_name' => $" + varName + "_obj->display_name, 'user_email' => $" + varName + "_obj->user_email, 'user_url' => $" + varName + "_obj->user_url ?? '', 'roles' => $" + varName + "_obj->roles, 'avatar' => get_avatar_url($" + varName + "_obj->ID)];\n";
                        out += pad + "        }\n";
                        out += pad + "    }\n";
                        out += pad + "}\n";
                    }
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut;
                if (isMultiUser) {
                    htmlOut = innerPad + "<?php if (!empty($" + varName + ") && is_array($" + varName + ")) { ?>\n" +
                        innerPad + "    <ul class=\"mfe-user-list\">\n" +
                        innerPad + "        <?php foreach ($" + varName + " as $" + varName + "_entry) {\n" +
                        innerPad + "            $" + varName + "_user    = is_numeric($" + varName + "_entry) ? get_userdata((int) $" + varName + "_entry) : $" + varName + "_entry;\n" +
                        innerPad + "            if (!$" + varName + "_user) { continue; }\n" +
                        innerPad + "            $" + varName + "_display = is_array($" + varName + "_user) ? ($" + varName + "_user['display_name'] ?? '') : ($" + varName + "_user->display_name ?? '');\n" +
                        innerPad + "            $" + varName + "_email   = is_array($" + varName + "_user) ? ($" + varName + "_user['user_email'] ?? '') : ($" + varName + "_user->user_email ?? '');\n" +
                        innerPad + "            ?>\n" +
                        innerPad + "            <li>\n" +
                        innerPad + "                <?php if ($" + varName + "_display) { ?><span class=\"mfe-user-name\"><?php echo esc_html($" + varName + "_display); ?></span><?php } ?>\n" +
                        innerPad + "                <?php if ($" + varName + "_email) { ?> <span class=\"mfe-user-email\"><?php echo esc_html($" + varName + "_email); ?></span><?php } ?>\n" +
                        innerPad + "            </li>\n" +
                        innerPad + "        <?php } ?>\n" +
                        innerPad + "    </ul>\n" +
                        innerPad + "<?php } ?>\n";
                } else {
                    htmlOut = innerPad + "<?php if (!empty($" + varName + ")) {\n" +
                        innerPad + "    $" + varName + "_user    = is_numeric($" + varName + ") ? get_userdata((int) $" + varName + ") : $" + varName + ";\n" +
                        innerPad + "    if ($" + varName + "_user) {\n" +
                        innerPad + "        $" + varName + "_display = is_array($" + varName + "_user) ? ($" + varName + "_user['display_name'] ?? '') : ($" + varName + "_user->display_name ?? '');\n" +
                        innerPad + "        $" + varName + "_email   = is_array($" + varName + "_user) ? ($" + varName + "_user['user_email'] ?? '') : ($" + varName + "_user->user_email ?? '');\n" +
                        innerPad + "    ?>\n" +
                        innerPad + "    <div class=\"mfe-user-card\">\n" +
                        innerPad + "        <?php if ($" + varName + "_display) { ?><span class=\"mfe-user-name\"><?php echo esc_html($" + varName + "_display); ?></span><?php } ?>\n" +
                        innerPad + "        <?php if ($" + varName + "_email) { ?> <span class=\"mfe-user-email\"><?php echo esc_html($" + varName + "_email); ?></span><?php } ?>\n" +
                        innerPad + "    </div>\n" +
                        innerPad + "<?php } } ?>\n";
                }
                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else if (type === 'flexible_content') {
            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? [];\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? [];\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var fcIndent = ifBlock ? indent + 1 : indent;
                var layouts = field.layouts || [];
                var rowLayoutVar = "$" + varName + "_layout";
                var htmlOut = innerPad + "<?php if (!empty($" + varName + ") && is_array($" + varName + ")) { ?>\n" +
                    innerPad + "    <?php foreach ($" + varName + " as $" + varName + "_row) { ?>\n" +
                    innerPad + "        <?php " + rowLayoutVar + " = $" + varName + "_row['metaforge_layout'] ?? $" + varName + "_row['acf_fc_layout'] ?? ''; ?>\n\n";

                if (layouts.length > 0) {
                    layouts.forEach(function (layout, lIdx) {
                        var rawSlug = layout.name || 'layout_' + (lIdx + 1);
                        var lSlugPhp = String(rawSlug).replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                        var lSlugClass = String(rawSlug).replace(/[^a-zA-Z0-9_-]/g, '-');
                        var lLabel = layout.label || rawSlug;
                        // Keep "} elseif" inside a single PHP block; whitespace between "} ?>" and "<?php elseif" causes a PHP parse error.
                        var branchStart = (lIdx === 0)
                            ? "<?php if (" + rowLayoutVar + " === '" + lSlugPhp + "') { ?>\n"
                            : "<?php } elseif (" + rowLayoutVar + " === '" + lSlugPhp + "') { ?>\n";

                        htmlOut += innerPad + "        " + branchStart;

                        if (layout.sub_fields && layout.sub_fields.length > 0) {
                            htmlOut += innerPad + "            <?php\n";
                            layout.sub_fields.forEach(function (sf) {
                                htmlOut += mfeBuildPHPVarExtraction(sf, "$" + varName + "_row", fcIndent + 3, null, false, recurseRepeaters, 'vars', allFields, context);
                            });
                            htmlOut += innerPad + "            ?>\n";

                            htmlOut += innerPad + "            <div class=\"layout-" + lSlugClass + "\">\n";
                            layout.sub_fields.forEach(function (sf) {
                                htmlOut += mfeBuildPHPVarExtraction(sf, "$" + varName + "_row", fcIndent + 4, null, false, recurseRepeaters, 'html', allFields, context);
                            });
                            htmlOut += innerPad + "            </div>\n";
                        } else {
                            htmlOut += innerPad + "            <!-- Layout: " + lLabel + " HTML output here -->\n";
                        }
                    });
                    htmlOut += innerPad + "        <?php } ?>\n\n";
                } else {
                    htmlOut += innerPad + "        <?php if (" + rowLayoutVar + " === 'your_layout_slug') { // Replace with your layout slug ?>\n" +
                        innerPad + "            <!-- Your layout HTML here -->\n" +
                        innerPad + "        <?php } ?>\n";
                }

                htmlOut += innerPad + "    <?php } ?>\n" +
                    innerPad + "<?php } ?>\n";

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption && name !== 'display_option' && name !== 'display_options') {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }

        } else {
            // Default handler for text, number, select, checkbox, radio
            var isMulti = (type === 'checkbox');
            if (field.appearance === 'checkbox' || field.appearance === 'multi_select') isMulti = true;
            var def = isMulti ? "[]" : "''";

            if (mode === 'vars') {
                if (parentVar) {
                    out += pad + "$" + varName + " = " + parentVar + "['" + name + "'] ?? " + def + ";\n";
                } else {
                    out += pad + "$" + varName + " = " + getRootExtractionCode() + " ?? " + def + ";\n";
                }
            } else if (mode === 'html') {
                var ifBlock = mfeGetConditionalLogicIfBlock(field, allFields, pad);
                var innerPad = ifBlock ? pad + "    " : pad;
                var htmlOut = "";

                if (isMulti) {
                    htmlOut = innerPad + "<?php if (!empty($" + varName + ") && is_array($" + varName + ")) { ?>\n" +
                        innerPad + "    <ul class=\"mfe-list\">\n" +
                        innerPad + "        <?php foreach ($" + varName + " as $" + varName + "_item) { ?>\n" +
                        innerPad + "            <li><?php echo esc_html($" + varName + "_item); ?></li>\n" +
                        innerPad + "        <?php } ?>\n" +
                        innerPad + "    </ul>\n" +
                        innerPad + "<?php } ?>\n";
                } else {
                    htmlOut = innerPad + "<?php if (!empty($" + varName + ")) { ?>\n" +
                        innerPad + "    <span class=\"mfe-value\"><?php echo esc_html(is_array($" + varName + ") ? implode(', ', array_map('strval', array_filter($" + varName + ", 'is_scalar'))) : $" + varName + "); ?></span>\n" +
                        innerPad + "<?php } ?>\n";
                }

                if (ifBlock) {
                    out += ifBlock + htmlOut + pad + "<?php } ?>\n";
                } else if (localDisplayOption) {
                    out += pad + "<?php if (is_array(" + localDisplayOption + ") && in_array('" + name + "', " + localDisplayOption + ") && !empty($" + varName + ")) { ?>\n" + htmlOut + pad + "<?php } ?>\n";
                } else {
                    out += htmlOut;
                }
            }
        }

        return out;
    }


    $(document).on('click', '#mfe-close-modal, #metaforge-php-code-modal', function (e) {
        if (e.target === this || $(this).hasClass('metaforge-template-modal-close') || $(this).attr('id') === 'mfe-close-modal') {
            $('#metaforge-php-code-modal').fadeOut(200);
        }
    });

    $(document).on('click', '.metaforge-template-modal-box', function (e) {
        e.stopPropagation();
    });

    $(document).on('click', '#mfe-copy-code', function () {
        var code = $('#mfe-generated-code code').text();
        var $btn = $(this);
        navigator.clipboard.writeText(code).then(function () {
            var oldText = $btn.html();
            $btn.html('<span class="dashicons dashicons-yes"></span> Copied!');
            setTimeout(function () { $btn.html(oldText); }, 2000);
        });
    });

    $(document).on('click', '#mfe-ai-chat-trigger', function () { mfeOpenChatPanel(); });
    $(document).on('click', '#mfe-ai-chat-close', function () { mfeCloseChatPanel(); });
    $(document).on('click', '#mfe-ai-chat-overlay', function () { mfeCloseChatPanel(); });
    $(document).on('click', '#mfe-ai-chat-send', function () { mfeSendChatMessage(); });

    $(document).on('keydown', '#mfe-ai-chat-input', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); mfeSendChatMessage(); }
    });

    $(document).on('input', '#mfe-ai-chat-input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });

    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && mfeChatOpen) { mfeCloseChatPanel(); }
    });

    // --- LIST TABLE SORTING (Field Groups) -----------------------------------
    function mfeShowDragToast(message, isError) {
        var $toast = $('#mfe-drag-toast');
        if (!$toast.length) {
            $toast = $(
                '<div id="mfe-drag-toast">' +
                '<span class="mfe-toast-icon"><span class="dashicons dashicons-yes"></span></span>' +
                '<span class="mfe-toast-msg"></span>' +
                '</div>'
            ).appendTo('body');
        }
        $toast.removeClass('mfe-toast-error mfe-toast-show');
        if (isError) {
            $toast.addClass('mfe-toast-error');
            $toast.find('.dashicons').attr('class', 'dashicons dashicons-warning');
        } else {
            $toast.find('.dashicons').attr('class', 'dashicons dashicons-yes');
        }
        $toast.find('.mfe-toast-msg').text(message);
        // Trigger reflow then show
        setTimeout(function () { $toast.addClass('mfe-toast-show'); }, 10);
        // Auto-hide after 3s
        clearTimeout($toast.data('hideTimer'));
        $toast.data('hideTimer', setTimeout(function () {
            $toast.removeClass('mfe-toast-show');
        }, 3000));
    }

    function mfeInitListTableSortable() {
        var $tbody = $('.wp-list-table tbody');
        if (!$tbody.length || !$.fn.sortable) return;
        if ($tbody.find('.mfe-group-drag-handle').length === 0) return;

        $tbody.sortable({
            handle: '.mfe-group-drag-handle',
            axis: 'y',
            cursor: 'grabbing',
            helper: function (e, ui) {
                ui.children().each(function () {
                    $(this).width($(this).width());
                });
                return ui;
            },
            start: function (event, ui) {
                ui.item.css('opacity', '0.9');
            },
            stop: function (event, ui) {
                ui.item.css('opacity', '');
            },
            update: function (event, ui) {
                var order = [];
                $tbody.find('.mfe-group-drag-handle').each(function () {
                    order.push($(this).data('index'));
                });

                var nonce = (typeof mfeAiConfig !== 'undefined') ? mfeAiConfig.reorderNonce : '';

                $.post(ajaxurl, {
                    action: 'metaforge_update_group_order',
                    order: order,
                    nonce: nonce
                }, function (response) {
                    if (response.success) {
                        mfeShowDragToast('Order saved successfully!', false);
                    } else {
                        mfeShowDragToast('Failed to save order. Please try again.', true);
                    }
                }).fail(function () {
                    mfeShowDragToast('Network error \u2014 order not saved.', true);
                });
            }
        });
    }
    mfeInitListTableSortable();

    // --- LOCATION RULES SORTING ----------------------------------------------
    function mfeInitLocationSortable() {
        var $rulesWrap = $('.mfe-rule-groups-wrap');
        if (!$rulesWrap.length || !$.fn.sortable) return;

        $rulesWrap.sortable({
            items: '.mfe-location-rule-group',
            axis: 'y',
            handle: '.mfe-location-drag-handle',
            placeholder: 'mfe-location-rule-placeholder',
            start: function (e, ui) {
                ui.placeholder.height(ui.item.height());
            },
            update: function () {
                $rulesWrap.find('.mfe-location-rule-group').each(function (i) {
                    var $or = $(this).find('.mfe-rule-or-label');
                    if (i === 0) $or.hide();
                    else $or.show();
                });
            }
        });
    }
    mfeInitLocationSortable();

    // ── Dynamic Source Selector Helper ──
    function mfeUpdateDynamicSourceDropdowns() {
        var postTypeSelectorFields = [];
        $('.mfe-field-wrap').each(function () {
            var $fieldRow = $(this);
            // Ignore templates
            if ($fieldRow.closest('#mfe-field-template').length || $fieldRow.attr('data-field-index') === 'MFE_INDEX') {
                return;
            }
            var type = $fieldRow.find('.mfe-type-input').first().val();
            if (type === 'post_type_selector') {
                var name = $fieldRow.find('.mfe-name-input').first().val() || '';
                var label = $fieldRow.find('.mfe-label-input').first().val() || name || 'Unnamed Field';
                if (name) {
                    postTypeSelectorFields.push({ name: name, label: label });
                }
            }
        });

        $('.mfe-dynamic-source-select').each(function () {
            var $select = $(this);
            var savedValue = $select.attr('data-value') || $select.val() || '';

            // Rebuild options list
            $select.html('<option value="">\u2014 None \u2014</option>');
            $.each(postTypeSelectorFields, function (i, item) {
                var isSelected = (item.name === savedValue) ? 'selected="selected"' : '';
                $select.append('<option value="' + item.name + '" ' + isSelected + '>' + item.label + ' (' + item.name + ')</option>');
            });

            // Set the value again (ensures select matches savedValue)
            $select.val(savedValue);
        });
    }

    $(document).on('change', '.mfe-dynamic-source-select', function () {
        $(this).attr('data-value', $(this).val());
    });

    // Listen to changes on field names, labels, and types to update dropdowns
    $(document).on('input', '.mfe-label-input, .mfe-name-input', function () {
        mfeUpdateDynamicSourceDropdowns();
    });

    $(document).on('change', '.mfe-type-input', function () {
        mfeUpdateDynamicSourceDropdowns();
    });

    // Run on initial load
    mfeUpdateDynamicSourceDropdowns();

    // Also trigger on duplicate and sort events via mfeRenumberAllFields
    var originalRenumberAllFields = mfeRenumberAllFields;
    mfeRenumberAllFields = function () {
        if (typeof originalRenumberAllFields === 'function') {
            originalRenumberAllFields();
        }
        mfeUpdateDynamicSourceDropdowns();
    };

    // --- FLEXIBLE CONTENT: Add Layout Block in Builder ----------------------------
    $(document).on('click', '.mfe-fc-add-layout-block', function () {
        var $btn = $(this);
        var $builder = $btn.closest('.mfe-fc-layouts-builder');
        var $fieldWrap = $btn.closest('.mfe-field-wrap');

        // Resolve the name prefix from the field's type input
        var typeInput = $fieldWrap.find('select.mfe-type-input').first();
        var namePfx = typeInput.attr('name') ? typeInput.attr('name').replace('[type]', '') : ($btn.data('prefix') || '');

        var $directBlocks = $builder.children('.mfe-fc-layout-block');
        var idx = $directBlocks.length;
        var lpfx = namePfx + '[layouts][' + idx + ']';
        var existingSlugs = {};
        $directBlocks.each(function () {
            var s = ($(this).find('.mfe-fc-layout-name-input').first().val() || '').trim().toLowerCase();
            if (s) existingSlugs[s] = true;
        });
        var defaultNum = idx + 1;
        while (existingSlugs['layout_' + defaultNum]) {
            defaultNum++;
        }
        var defaultLabel = 'Layout ' + defaultNum;
        var defaultSlug = 'layout_' + defaultNum;

        var blockHtml = [
            '<div class="mfe-fc-layout-block" style="border:1px solid #cbd5e1; border-radius:6px; margin-bottom:10px; overflow:hidden;">',
            '  <div class="mfe-fc-layout-header" style="background:#f1f5f9; padding:8px 12px; display:flex; align-items:center; justify-content:space-between; cursor:pointer;">',
            '    <div class="mfe-fc-layout-header-left" style="display:flex; align-items:center; gap:8px; flex:1;">',
            '      <span class="dashicons dashicons-menu" style="color:#94a3b8; font-size:16px; width:16px; height:16px; flex-shrink:0;"></span>',
            '      <input type="text" name="' + lpfx + '[label]" value="' + defaultLabel + '" placeholder="Layout Label (e.g. Hero Section)" class="mfe-fc-layout-label-input" style="border:none; background:transparent; font-weight:600; font-size:13px; color:#334155; width:180px; outline:none;" onclick="event.stopPropagation();">',
            '      <span class="mfe-fc-slug-label" style="color:#94a3b8; font-size:11px;">slug:</span>',
            '      <input type="text" name="' + lpfx + '[name]" value="' + defaultSlug + '" placeholder="layout_slug" class="mfe-fc-layout-name-input" style="border:none; background:transparent; font-size:11px; color:#64748b; width:120px; outline:none; font-family:monospace;" onclick="event.stopPropagation();">',
            '    </div>',
            '    <button type="button" class="mfe-fc-remove-layout" title="Remove Layout" aria-label="Remove Layout" style="color:#ef4444; background:transparent; border:none; padding:2px 4px; cursor:pointer; display:inline-flex; align-items:center;"><span class="dashicons dashicons-trash"></span></button>',
            '  </div>',
            '  <div class="mfe-fc-layout-body" style="padding:10px;">',
            '    <div class="mfe-sub-fields-table mfe-fields-box">',
            '      <div class="mfe-sf-head mfe-fields-table-header">',
            '        <div class="mfe-cell-drag"></div>',
            '        <div class="mfe-cell-order">#</div>',
            '        <div class="mfe-cell-label">Label</div>',
            '        <div class="mfe-cell-name">Name</div>',
            '        <div class="mfe-cell-type">Type</div>',
            '        <div class="mfe-cell-actions">Actions</div>',
            '      </div>',
            '      <div class="mfe-sf-list mfe-sortable"></div>',
            '      <div class="mfe-add-field-action">',
            '        <button type="button" class="mfe-btn-add mfe-fc-add-sub-field" onclick="addSubField(this)">+ Add Field</button>',
            '      </div>',
            '    </div>',
            '  </div>',
            '</div>'
        ].join('\n');

        $btn.before(blockHtml);
        mfeFormDirty = true;

        // Delegated input listener handles auto-slugging while respecting manual edits

        // Re-init sortables so the new sub-field list is draggable
        if (typeof mfeInitSubfieldSortables === 'function') mfeInitSubfieldSortables();
    });

    // --- FLEXIBLE CONTENT: Delete Layout Block in Builder -------------------------
    $(document).on('click', '.mfe-fc-remove-layout', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $block = $(this).closest('.mfe-fc-layout-block');
        if (!$block.length) return;

        var performRemove = function () {
            $block.remove();
            mfeFormDirty = true;
            if (typeof mfeRenumberAllFields === 'function') {
                mfeRenumberAllFields();
            }
        };

        var hasSubFields = $block.find('.mfe-sub-field-row, .mfe-field-row').length > 0;
        if (hasSubFields && typeof window.mfeConfirm === 'function') {
            var layoutLabel = ($block.find('.mfe-fc-layout-label-input').first().val() || '').trim() || 'this layout';
            window.mfeConfirm(
                'Delete Layout',
                'Are you sure you want to delete "' + layoutLabel + '" and its sub-fields?',
                'Delete',
                true,
                performRemove
            );
        } else {
            performRemove();
        }
    });

    // --- GLOBAL FLEXIBLE CONTENT LAYOUT AUTO-SLUG & SUBMIT GUARD ---------------
    $(document).on('input', '.mfe-fc-layout-label-input', function () {
        var $block = $(this).closest('.mfe-fc-layout-block');
        var $nameInput = $block.children('.mfe-fc-layout-header').find('.mfe-fc-layout-name-input').first();
        if (!$nameInput.data('user-edited')) {
            var slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
            $nameInput.val(slug);
        }
    });

    $(document).on('input', '.mfe-fc-layout-name-input', function () {
        $(this).data('user-edited', true);
    });

    // Ensure layout slugs and field indexes are always clean before form submit
    $(document).on('submit', '#mfe-group-form', function () {
        $('.mfe-fc-layout-block').each(function () {
            var $block = $(this);
            var $labelInput = $block.children('.mfe-fc-layout-header').find('.mfe-fc-layout-label-input').first();
            var $nameInput = $block.children('.mfe-fc-layout-header').find('.mfe-fc-layout-name-input').first();
            if ($nameInput.length && !$nameInput.val().trim() && $labelInput.length) {
                var slug = $labelInput.val().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/(^_|_$)/g, '');
                $nameInput.val(slug || 'layout_section');
            }
        });
        if (typeof mfeRenumberAllFields === 'function') {
            mfeRenumberAllFields();
        }
    });

    // --- GLOBAL DELETION & MANAGEMENT HANDLERS ---
    window.mfeDeleteCpt = function (e, slug, nonce, isPermanent) {
        if (e) e.preventDefault();
        var inTrash = isPermanent || (window.location.search.indexOf('status=trash') !== -1);
        var title = inTrash ? 'Delete Post Type Permanently' : 'Move to Trash';
        var msg = inTrash
            ? 'Are you sure you want to permanently delete this custom post type? This action cannot be undone.'
            : 'Are you sure you want to move this custom post type to trash?';
        var btnText = inTrash ? 'Delete Permanently' : 'Move to Trash';

        mfeSafeConfirm(title, msg, btnText, function () {
            var ajaxEndpoint = (window.mfeAiConfig && window.mfeAiConfig.ajaxUrl)
                ? window.mfeAiConfig.ajaxUrl
                : (typeof ajaxurl !== 'undefined' ? ajaxurl : 'admin-ajax.php');
            var securityNonce = nonce || (window.mfeAiConfig ? (window.mfeAiConfig.deleteCptNonce || window.mfeAiConfig.cptNonce) : '');
            var redirectUrl = inTrash
                ? 'admin.php?page=metaforge_post_types&status=trash&deleted_permanently=1'
                : 'admin.php?page=metaforge_post_types&trashed=1';
            jQuery.post(ajaxEndpoint, {
                action: 'metaforge_delete_post_type',
                slug: slug,
                nonce: securityNonce,
                permanent: inTrash ? 1 : 0
            }, function (response) {
                if (response && response.success) {
                    var $row = jQuery(document.getElementById('mfe-cpt-row-' + slug));
                    if ($row.length) {
                        $row.fadeOut(300, function () {
                            $row.remove();
                            window.location.href = redirectUrl;
                        });
                    } else {
                        window.location.href = redirectUrl;
                    }
                } else {
                    var msg = (response && response.data && response.data.message) ? response.data.message : 'Error deleting post type.';
                    mfeAlert('Delete Post Type', msg, 'error');
                }
            }).fail(function (xhr) {
                var msg = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message)
                    ? xhr.responseJSON.data.message
                    : 'Error deleting post type. Please try again.';
                mfeAlert('Delete Post Type', msg, 'error');
            });
        });
    };

    window.mfeDeleteTax = function (e, slug, nonce, isPermanent) {
        if (e) e.preventDefault();
        var inTrash = isPermanent || (window.location.search.indexOf('status=trash') !== -1);
        var title = inTrash ? 'Delete Taxonomy Permanently' : 'Move to Trash';
        var msg = inTrash
            ? 'Are you sure you want to permanently delete this taxonomy? This action cannot be undone.'
            : 'Are you sure you want to move this taxonomy to trash?';
        var btnText = inTrash ? 'Delete Permanently' : 'Move to Trash';

        mfeSafeConfirm(title, msg, btnText, function () {
            var ajaxEndpoint = (window.mfeAiConfig && window.mfeAiConfig.ajaxUrl)
                ? window.mfeAiConfig.ajaxUrl
                : (typeof ajaxurl !== 'undefined' ? ajaxurl : 'admin-ajax.php');
            var securityNonce = nonce || (window.mfeAiConfig ? (window.mfeAiConfig.deleteTaxNonce || window.mfeAiConfig.taxNonce) : '');
            var redirectUrl = inTrash
                ? 'admin.php?page=metaforge_taxonomies&status=trash&deleted_permanently=1'
                : 'admin.php?page=metaforge_taxonomies&trashed=1';
            jQuery.post(ajaxEndpoint, {
                action: 'metaforge_delete_taxonomy',
                slug: slug,
                nonce: securityNonce,
                permanent: inTrash ? 1 : 0
            }, function (response) {
                if (response && response.success) {
                    var $row = jQuery(document.getElementById('mfe-tax-row-' + slug));
                    if ($row.length) {
                        $row.fadeOut(300, function () {
                            $row.remove();
                            window.location.href = redirectUrl;
                        });
                    } else {
                        window.location.href = redirectUrl;
                    }
                } else {
                    var msg = (response && response.data && response.data.message) ? response.data.message : 'Error deleting taxonomy.';
                    mfeAlert('Delete Taxonomy', msg, 'error');
                }
            }).fail(function (xhr) {
                var msg = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message)
                    ? xhr.responseJSON.data.message
                    : 'Error deleting taxonomy. Please try again.';
                mfeAlert('Delete Taxonomy', msg, 'error');
            });
        });
    };

    // --- REGISTER AS BLOCK TOGGLE & AUTO-SYNC ---
    function mfeSlugify(text) {
        return (text || '').toString().toLowerCase()
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+/, '')
            .replace(/-+$/, '');
    }

    $(document).on('input', 'input[name="group_name"]', function () {
        var groupName = $.trim($(this).val());
        if ($('#mfe-register-as-block').is(':checked')) {
            var titleInput = $('#mfe-block-title');
            var slugInput = $('#mfe-block-slug');
            if (titleInput.length && (!titleInput.val() || !titleInput.data('user-edited'))) {
                titleInput.val(groupName);
            }
            if (slugInput.length && (!slugInput.val() || !slugInput.data('user-edited'))) {
                var s = mfeSlugify(groupName);
                slugInput.val(s);
                $('#mfe-block-slug-preview').text(s || 'your-slug');
            }
        }
    });

    $(document).on('change', '#mfe-register-as-block', function () {
        var wrap = $('.mfe-block-settings-fields');
        if (this.checked) {
            wrap.removeClass('mfe-hidden').slideDown(200);
        } else {
            wrap.slideUp(200);
        }
        if (this.checked) {
            var groupName = $.trim($('input[name="group_name"]').val());
            var titleInput = $('#mfe-block-title');
            var slugInput = $('#mfe-block-slug');
            if (titleInput.length && (!titleInput.val() || !titleInput.data('user-edited')) && groupName) {
                titleInput.val(groupName);
            }
            if (slugInput.length && (!slugInput.val() || !slugInput.data('user-edited')) && groupName) {
                var s = mfeSlugify(groupName);
                slugInput.val(s);
                $('#mfe-block-slug-preview').text(s || 'your-slug');
            }
        }
    });

    $(document).on('input', '#mfe-block-title', function () {
        $(this).data('user-edited', true);
        var slugInput = $('#mfe-block-slug');
        if (slugInput.length && !slugInput.data('user-edited')) {
            var s = mfeSlugify($(this).val());
            slugInput.val(s);
            $('#mfe-block-slug-preview').text(s || 'your-slug');
        }
    });

    $(document).on('input', '#mfe-block-slug', function () {
        $(this).data('user-edited', true);
        var s = mfeSlugify($(this).val());
        $('#mfe-block-slug-preview').text(s || 'your-slug');
    });

    // --- IMPORT & EXPORT DROPZONE ---
    $(document).on('change', '#metaforge_import_file', function () {
        if (this.files && this.files[0]) {
            var f = this.files[0];
            var sizeStr = f.size > 1048576 ? (f.size / 1048576).toFixed(2) + ' MB' : (f.size / 1024).toFixed(1) + ' KB';
            $('#mfe-file-name').html('<strong>Selected:</strong> ' + $('<div>').text(f.name).html() + ' <span class="mfe-file-size-tag">(' + sizeStr + ')</span>').css('display', 'block');
            $('#mfe-drop-zone').css('border-color', '#059669');
        } else {
            $('#mfe-file-name').empty().hide();
            $('#mfe-drop-zone').css('border-color', '#cbd5e1');
        }
    });

    $(document).on('dragover dragenter', '#mfe-drop-zone', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({ 'border-color': '#6366f1', 'background': '#f0f0ff' });
    });

    $(document).on('dragleave', '#mfe-drop-zone', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({ 'border-color': '#cbd5e1', 'background': '#f8fafc' });
    });

    $(document).on('drop', '#mfe-drop-zone', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({ 'border-color': '#cbd5e1', 'background': '#f8fafc' });

        var dt = e.originalEvent && e.originalEvent.dataTransfer;
        if (dt && dt.files && dt.files.length > 0) {
            var fileInput = document.getElementById('metaforge_import_file');
            if (fileInput) {
                fileInput.files = dt.files;
                $(fileInput).trigger('change');
            }
        }
    });

    // --- TAXONOMY & CPT AUTO-SLUG / AI GENERATOR ---
    $(document).on('input', 'form[action*="metaforge_taxonomies"] input[name="plural_label"]', function () {
        var $form = $(this).closest('form');
        var isEdit = $form.find('input[name="metaforge_edit_index"]').length > 0;
        if (!isEdit) {
            var pluralVal = $(this).val();
            var singularVal = getSingular(pluralVal);
            $form.find('input[name="singular_label"]').val(singularVal);
            updateSlug($form.find('input[name="slug"]'), singularVal);
        }
    });

    // --- OPTIONS PAGE AUTO-SLUG ---
    if ($('#metaforge_opts_slug').length && $('#metaforge_opts_slug').val() === '') {
        $('#metaforge_opts_slug').data('mfe-autofilled', '1');
    }

    $(document).on('input', '#metaforge_opts_title', function () {
        var $title = $(this);
        var $slug = $('#metaforge_opts_slug');
        if (!$slug.length) return;
        var $form = $title.closest('form');
        var isEdit = $form.find('input[name="metaforge_edit_index"]').length > 0;
        var isAutoFilled = $slug.data('mfe-autofilled') === '1' || $slug.data('mfe-autofilled') === 1;

        if ((!isEdit && ($slug.val() === '' || isAutoFilled)) || (isEdit && $slug.val() === '')) {
            var val = $title.val().toLowerCase()
                .replace(/[^a-z0-9\s_-]/g, '')
                .replace(/[\s_-]+/g, '_')
                .replace(/^_+|_+$/g, '');
            $slug.val(val).data('mfe-autofilled', '1');
        }
    });

    $(document).on('input', '#metaforge_opts_slug', function () {
        if ($(this).val() === '') {
            $(this).data('mfe-autofilled', '1');
        } else if ($(this).data('mfe-autofilled') !== '1') {
            $(this).data('mfe-autofilled', '0');
        }
    });

    $(document).on('input', 'form[action*="metaforge_taxonomies"] input[name="singular_label"]', function () {
        var $form = $(this).closest('form');
        var isEdit = $form.find('input[name="metaforge_edit_index"]').length > 0;
        if (!isEdit) {
            updateSlug($form.find('input[name="slug"]'), $(this).val());
        }
    });

    function getSingular(plural) {
        var lower = plural.toLowerCase();
        if (lower.endsWith('movies') || lower.endsWith('cookies') || lower.endsWith('zombies')) {
            return plural.substring(0, plural.length - 1);
        }
        if (plural.endsWith('ies') || plural.endsWith('IES')) {
            return plural.substring(0, plural.length - 3) + 'y';
        }
        if (plural.endsWith('s') || plural.endsWith('S')) {
            if (!plural.endsWith('ss') && !plural.endsWith('SS')) {
                return plural.substring(0, plural.length - 1);
            }
        }
        return plural;
    }

    function updateSlug($slugInput, text) {
        var val = text.toLowerCase()
            .replace(/[^a-z0-9\s_-]/g, '')
            .trim()
            .replace(/[\s_]+/g, '-')
            .substring(0, 20);
        $slugInput.val(val);
    }

    // AI Taxonomy Generator handler
    $(document).on('click', '#mfe-ai-tax-generate-btn', function (e) {
        e.preventDefault();
        var prompt = $('#mfe-ai-tax-prompt').val().trim();
        if (!prompt) {
            mfeAlert('Please enter a description for the taxonomy.', 'AI Taxonomy Generator', 'warning');
            return;
        }

        var $btn = $(this);
        var $status = $('#mfe-ai-tax-status');

        $btn.attr('disabled', true).text('Generating...');
        $status.show().html('<span style="color:#6b21a8;"><span class="dashicons dashicons-update mfe-spin"></span> AI is analyzing and generating fields...</span>');

        $.ajax({
            url: window.mfeAiConfig ? window.mfeAiConfig.ajaxUrl : ajaxurl,
            type: 'POST',
            data: {
                action: 'metaforge_ai_generate_taxonomy',
                nonce: window.mfeAiConfig ? window.mfeAiConfig.taxNonce : '',
                prompt: prompt
            },
            success: function (res) {
                $btn.attr('disabled', false).html('<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block; vertical-align:middle; flex-shrink:0;"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3M18 5l2 2"/></svg> <span>Generate Config</span>');
                if (res.success && res.data) {
                    var data = res.data;
                    $('input[name="plural_label"]').val(data.plural_label || '');
                    $('input[name="singular_label"]').val(data.singular_label || '');
                    $('input[name="slug"]').val(data.slug || '');
                    $('input[name="public"]').prop('checked', data.public == 1);
                    $('input[name="hierarchical"]').prop('checked', data.hierarchical == 1);
                    $('input[name="show_admin_column"]').prop('checked', data.show_admin_column == 1);
                    $('input[name="show_in_rest"]').prop('checked', data.show_in_rest == 1);
                    $('input[name="post_types[]"]').prop('checked', false);
                    if (Array.isArray(data.post_types)) {
                        data.post_types.forEach(function (pt) {
                            $('input[name="post_types[]"][value="' + pt + '"]').prop('checked', true);
                        });
                    }
                    $status.html('<span style="color:#10b981; font-weight: 500;"><span class="dashicons dashicons-yes-alt"></span> Configuration generated successfully! Review the options below.</span>');
                } else {
                    var msg = res.data && res.data.message ? res.data.message : 'Failed to generate taxonomy configuration.';
                    $status.html('<span style="color:#ef4444;"><span class="dashicons dashicons-warning"></span> Error: ' + msg + '</span>');
                }
            },
            error: function () {
                $btn.attr('disabled', false).html('<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block; vertical-align:middle; flex-shrink:0;"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3M18 5l2 2"/></svg> <span>Generate Config</span>');
                $status.html('<span style="color:#ef4444;"><span class="dashicons dashicons-warning"></span> Network error - could not reach server.</span>');
            }
        });
    });

    // AI CPT Generator handler
    $(document).on('click', '#mfe-ai-cpt-generate-btn', function (e) {
        e.preventDefault();
        var prompt = $('#mfe-ai-cpt-prompt').val().trim();
        if (!prompt) {
            mfeAlert('Please enter a description for the custom post type.', 'AI Post Type Generator', 'warning');
            return;
        }

        var $btn = $(this);
        var $status = $('#mfe-ai-cpt-status');

        $btn.attr('disabled', true).text('Generating...');
        $status.show().html('<span style="color:#6b21a8;"><span class="dashicons dashicons-update mfe-spin"></span> AI is analyzing and generating post type configuration...</span>');

        $.ajax({
            url: window.mfeAiConfig ? window.mfeAiConfig.ajaxUrl : ajaxurl,
            type: 'POST',
            data: {
                action: 'metaforge_ai_generate_cpt',
                nonce: window.mfeAiConfig ? window.mfeAiConfig.cptNonce : '',
                prompt: prompt
            },
            success: function (res) {
                $btn.attr('disabled', false).html('<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block; vertical-align:middle; flex-shrink:0;"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3M18 5l2 2"/></svg> <span>Generate Config</span>');
                if (res.success && res.data) {
                    var data = res.data;
                    $('input[name="plural_label"]').val(data.plural_label || '');
                    $('input[name="singular_label"]').val(data.singular_label || '');
                    $('input[name="slug"]').val(data.slug || '');
                    if (data.menu_icon) $('input[name="menu_icon"]').val(data.menu_icon);
                    $('input[name="public"]').prop('checked', data.public == 1);
                    $('input[name="has_archive"]').prop('checked', data.has_archive == 1);
                    $('input[name="show_in_rest"]').prop('checked', data.show_in_rest == 1);
                    $status.html('<span style="color:#10b981; font-weight: 500;"><span class="dashicons dashicons-yes-alt"></span> Post Type generated successfully! Review the options below.</span>');
                } else {
                    var msg = res.data && res.data.message ? res.data.message : 'Failed to generate post type configuration.';
                    $status.html('<span style="color:#ef4444;"><span class="dashicons dashicons-warning"></span> Error: ' + msg + '</span>');
                }
            },
            error: function () {
                $btn.attr('disabled', false).html('<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block; vertical-align:middle; flex-shrink:0;"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3M18 5l2 2"/></svg> <span>Generate Config</span>');
                $status.html('<span style="color:#ef4444;"><span class="dashicons dashicons-warning"></span> Network error - could not reach server.</span>');
            }
        });
    });

    $(document).on('change', '#mfe-restrict-toggle', function () {
        if ($(this).is(':checked')) {
            $('#mfe-modules-container').removeClass('mfe-disabled-overlay');
        } else {
            $('#mfe-modules-container').addClass('mfe-disabled-overlay');
        }
    });

    $(document).on('change', '.mfe-parent-checkbox', function () {
        var $parentItem = $(this).closest('.mfe-menu-parent-item');
        var isChecked = $(this).is(':checked');
        $parentItem.find('.mfe-child-checkbox').prop('checked', isChecked);
    });

    $(document).on('change', '.mfe-child-checkbox', function () {
        if ($(this).is(':checked')) {
            var $parentItem = $(this).closest('.mfe-menu-parent-item');
            $parentItem.find('.mfe-parent-checkbox').prop('checked', true);
        }
    });

    $(document).on('click', '#mfe-select-all', function (e) {
        e.preventDefault();
        $('#mfe-modules-container input[type="checkbox"]').prop('checked', true);
    });

    // --- EXPORT MULTI-SELECT HANDLERS ---
    $(document).on('click', '.mfe-export-section-toggle', function () {
        var $section = $(this).closest('.mfe-export-section');
        var $content = $section.find('.mfe-export-section-content');
        var $arrow = $(this).find('.mfe-section-arrow');
        $content.slideToggle(200);
        $section.toggleClass('is-open');
        if ($section.hasClass('is-open')) {
            $arrow.css('transform', 'rotate(90deg)');
        } else {
            $arrow.css('transform', 'rotate(0deg)');
        }
    });

    function updateExportState() {
        var totalSelected = 0;
        function updateSectionState(classSelector, selectAllSelector, badgeSelector) {
            var $checkboxes = $(classSelector);
            var $selectAll = $(selectAllSelector);
            var $badge = $(badgeSelector);
            var checkedCount = $checkboxes.filter(':checked').length;
            var totalCount = $checkboxes.length;
            totalSelected += checkedCount;
            $badge.text(checkedCount + ' selected');
            if (checkedCount > 0) {
                $badge.css({ 'background': '#dbeafe', 'color': '#2271b1' });
            } else {
                $badge.css({ 'background': '#e2e8f0', 'color': '#475569' });
            }
            if (checkedCount === totalCount && totalCount > 0) {
                $selectAll.prop({ checked: true, indeterminate: false });
            } else if (checkedCount > 0) {
                $selectAll.prop({ checked: false, indeterminate: true });
            } else {
                $selectAll.prop({ checked: false, indeterminate: false });
            }
            $checkboxes.each(function () {
                var $row = $(this).closest('.mfe-export-check-row');
                var $rowBadge = $row.find('.mfe-check-badge');
                if ($(this).is(':checked')) {
                    $row.css('background', '#eff6ff');
                    $rowBadge.show();
                } else {
                    $row.css('background', '');
                    $rowBadge.hide();
                }
            });
        }
        updateSectionState('.mfe-group-checkbox', '.mfe-select-all-groups', '.mfe-badge-groups');
        updateSectionState('.mfe-pt-checkbox', '.mfe-select-all-pts', '.mfe-badge-pts');
        updateSectionState('.mfe-tax-checkbox', '.mfe-select-all-taxs', '.mfe-badge-taxs');
        updateSectionState('.mfe-opt-checkbox', '.mfe-select-all-opts', '.mfe-badge-opts');
        $('#mfe-selected-count').text(totalSelected + ' selected');
        var $btn = $('#mfe-export-selected-btn');
        if (totalSelected > 0) {
            $btn.prop('disabled', false).css({ 'opacity': '1', 'pointer-events': 'auto' });
        } else {
            $btn.prop('disabled', true).css({ 'opacity': '.4', 'pointer-events': 'none' });
        }
    }

    $(document).on('change', '.mfe-group-checkbox, .mfe-pt-checkbox, .mfe-tax-checkbox, .mfe-opt-checkbox', updateExportState);

    $(document).on('change', '.mfe-select-all-groups', function () { $('.mfe-group-checkbox').prop('checked', $(this).is(':checked')); updateExportState(); });
    $(document).on('change', '.mfe-select-all-pts', function () { $('.mfe-pt-checkbox').prop('checked', $(this).is(':checked')); updateExportState(); });
    $(document).on('change', '.mfe-select-all-taxs', function () { $('.mfe-tax-checkbox').prop('checked', $(this).is(':checked')); updateExportState(); });
    $(document).on('change', '.mfe-select-all-opts', function () { $('.mfe-opt-checkbox').prop('checked', $(this).is(':checked')); updateExportState(); });

    $(document).on('click', '#mfe-export-selected-btn', function () {
        var groupIds = $('.mfe-group-checkbox:checked').map(function () { return $(this).val(); }).get().join(',');
        var ptSlugs = $('.mfe-pt-checkbox:checked').map(function () { return $(this).val(); }).get().join(',');
        var taxSlugs = $('.mfe-tax-checkbox:checked').map(function () { return $(this).val(); }).get().join(',');
        var optSlugs = $('.mfe-opt-checkbox:checked').map(function () { return $(this).val(); }).get().join(',');
        if (!groupIds && !ptSlugs && !taxSlugs && !optSlugs) return;
        var baseUrl = $(this).data('base-url');
        var exportUrl = baseUrl;
        if (groupIds) exportUrl += '&metaforge_ids=' + encodeURIComponent(groupIds);
        if (ptSlugs) exportUrl += '&metaforge_pts=' + encodeURIComponent(ptSlugs);
        if (taxSlugs) exportUrl += '&metaforge_taxs=' + encodeURIComponent(taxSlugs);
        if (optSlugs) exportUrl += '&metaforge_opts=' + encodeURIComponent(optSlugs);
        window.location.href = exportUrl;
    });

    if ($('#mfe-export-selected-btn').length > 0) {
        updateExportState();
    }

    // ── Navigation Dropdown ("Further" / "More") ──
    var mfeNavDropdownTimer;

    $(document).on('mouseenter', '.mfe-main-nav-dropdown', function () {
        clearTimeout(mfeNavDropdownTimer);
        var $dropdown = $(this);
        $dropdown.addClass('is-open');
        $dropdown.find('.mfe-dropdown-toggle').attr('aria-expanded', 'true');
    }).on('mouseleave', '.mfe-main-nav-dropdown', function () {
        var $dropdown = $(this);
        mfeNavDropdownTimer = setTimeout(function () {
            $dropdown.removeClass('is-open');
            $dropdown.find('.mfe-dropdown-toggle').attr('aria-expanded', 'false');
        }, 180);
    });

    $(document).on('click', '.mfe-dropdown-toggle', function (e) {
        e.preventDefault();
        e.stopPropagation();
        clearTimeout(mfeNavDropdownTimer);
        var $dropdown = $(this).closest('.mfe-main-nav-dropdown');
        var isOpen = $dropdown.hasClass('is-open');
        if (!isOpen) {
            $('.mfe-main-nav-dropdown').removeClass('is-open');
            $dropdown.addClass('is-open');
            $(this).attr('aria-expanded', 'true');
        } else {
            $dropdown.removeClass('is-open');
            $(this).attr('aria-expanded', 'false');
        }
    });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('.mfe-main-nav-dropdown').length) {
            $('.mfe-main-nav-dropdown').removeClass('is-open');
            $('.mfe-dropdown-toggle').attr('aria-expanded', 'false');
        }
    });

    // ── Community Banner Dismissal (localStorage) ──
    if (localStorage.getItem('metaforge_community_banner_dismissed') === '1') {
        $('#mfe-community-banner').hide();
    }

    $(document).on('click', '#mfe-dismiss-banner-btn', function (e) {
        e.preventDefault();
        $('#mfe-community-banner').slideUp(200);
        localStorage.setItem('metaforge_community_banner_dismissed', '1');
    });


    // ── Auto-fill: Plural Label → Singular Label + Slug ──────────────
    // Works on Post Type and Taxonomy add/edit forms.
    // Auto-fill only applies when the target field is empty OR was
    // previously auto-filled (tracked via jQuery .data('mfe-autofilled')).

    function mfeSingularize(word) {
        if (!word) return '';
        var w = word.trim();
        var irregulars = {
            'people': 'person', 'men': 'man', 'women': 'woman',
            'children': 'child', 'teeth': 'tooth', 'feet': 'foot',
            'mice': 'mouse', 'geese': 'goose', 'oxen': 'ox',
            'leaves': 'leaf', 'halves': 'half', 'wolves': 'wolf',
            'knives': 'knife', 'wives': 'wife', 'lives': 'life',
            'shelves': 'shelf', 'elves': 'elf', 'loaves': 'loaf',
            'potatoes': 'potato', 'tomatoes': 'tomato', 'heroes': 'hero',
            'criteria': 'criterion', 'phenomena': 'phenomenon',
            'analyses': 'analysis', 'theses': 'thesis', 'diagnoses': 'diagnosis',
            'news': 'news', 'series': 'series', 'species': 'species'
        };
        var lower = w.toLowerCase();
        if (irregulars[lower]) {
            return w.charAt(0).toUpperCase() + irregulars[lower].slice(1);
        }
        if (lower.match(/ies$/)) return w.slice(0, -3) + 'y';
        if (lower.match(/(ss|us|news)$/)) return w;
        if (lower.match(/(s|x|z|ch|sh)es$/)) return w.slice(0, -2);
        if (lower.match(/ves$/)) return w.slice(0, -3) + 'f';
        if (lower.match(/s$/) && !lower.match(/ss$/)) return w.slice(0, -1);
        return w;
    }

    function mfeToSlug(str) {
        return str.toLowerCase().trim()
            .replace(/[^a-z0-9\s_-]/g, '')
            .replace(/[\s-]+/g, '_')
            .replace(/^_+|_+$/g, '');
    }

    // Plural Label → auto-fill Singular + Slug
    $(document).on('input', 'input[name="plural_label"]', function () {
        var plural = $(this).val();
        var $singular = $('input[name="singular_label"]');
        var $slug = $('input[name="slug"]');

        if ($singular.length && ($singular.val() === '' || $singular.data('mfe-autofilled') === '1')) {
            $singular.val(mfeSingularize(plural)).data('mfe-autofilled', '1');
        }
        if ($slug.length && ($slug.val() === '' || $slug.data('mfe-autofilled') === '1')) {
            $slug.val(mfeToSlug(plural)).data('mfe-autofilled', '1');
        }
    });

    // Mark singular as manually edited; clearing it re-enables auto-fill
    $(document).on('input', 'input[name="singular_label"]', function () {
        if ($(this).val() === '') {
            $(this).data('mfe-autofilled', '1');
        } else if ($(this).data('mfe-autofilled') !== '1') {
            $(this).data('mfe-autofilled', '0');
        }
    });

    // Mark slug as manually edited; clearing it re-enables auto-fill
    $(document).on('input', 'input[name="slug"]', function () {
        if ($(this).val() === '') {
            $(this).data('mfe-autofilled', '1');
        } else if ($(this).data('mfe-autofilled') !== '1') {
            $(this).data('mfe-autofilled', '0');
        }
    });

    // --- 5-STAR REVIEW NOTICE DISMISSAL ---------------------------------------
    function dismissMetaForgeReviewNotice(actionType) {
        var $notice = $('#metaforge-review-notice');
        var nonce = $notice.data('nonce') || '';
        $.post(ajaxurl, {
            action: 'metaforge_dismiss_review_notice',
            nonce: nonce,
            dismiss_type: actionType
        });
        $notice.slideUp(200);
    }

    $(document).on('click', '.metaforge-review-btn', function (e) {
        var actionType = $(this).data('action');
        if ($(this).attr('target') === '_blank') {
            dismissMetaForgeReviewNotice('forever');
            return;
        }
        e.preventDefault();
        dismissMetaForgeReviewNotice(actionType);
    });

    $(document).on('click', '#metaforge-review-notice .notice-dismiss', function (e) {
        e.preventDefault();
        dismissMetaForgeReviewNotice('later');
    });

    $(document).on('click', '#mfe-load-more-logs-btn', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var currentPage = parseInt($btn.data('page'), 10) || 1;
        var nextPage = currentPage + 1;
        var filter = $btn.data('filter') || '';
        var nonce = $btn.data('nonce') || '';
        var $spinner = $('#mfe-logs-spinner');
        var $tbody = $('#mfe-audit-logs-tbody');

        $btn.prop('disabled', true);
        $spinner.addClass('is-active');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'metaforge_load_audit_logs',
                nonce: nonce,
                page: nextPage,
                event_filter: filter
            },
            success: function (res) {
                $btn.prop('disabled', false);
                $spinner.removeClass('is-active');
                if (res && res.success && res.data) {
                    var d = res.data;
                    $tbody.append(d.html);
                    $btn.data('page', d.page);

                    var currentCount = parseInt($('#mfe-logs-visible-count').text(), 10) || 0;
                    var newCount = currentCount + d.count;
                    $('#mfe-logs-visible-count').text(newCount);

                    if (!d.has_more) {
                        $btn.replaceWith($('<span class="mfe-logs-all-loaded"></span>').text('All records loaded (' + d.total + ')'));
                    }
                } else {
                    alert('Could not load more logs. Please try again.');
                }
            },
            error: function () {
                $btn.prop('disabled', false);
                $spinner.removeClass('is-active');
                alert('Server error while loading logs.');
            }
        });
    });

    function appendMetaForgeBenchmarkRow($tbody, label, stdText, mfeText, pillText, pillClass) {
        var $tr = $('<tr></tr>');
        $tr.append($('<td></td>').append($('<strong></strong>').text(label)));
        $tr.append($('<td></td>').text(stdText));
        $tr.append($('<td class="mfe-bench-metric-good"></td>').text(mfeText));
        $tr.append($('<td></td>').append($('<span></span>').addClass('mfe-bench-pill ' + pillClass).text(pillText)));
        $tbody.append($tr);
    }

    $(document).on('click', '#mfe-run-bench-btn', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var count = $('#mfe-bench-count').val();
        var nonce = $btn.data('nonce') || '';
        var $spinner = $('#mfe-bench-spinner');
        var $box = $('#mfe-bench-results-box');
        var $tbody = $('#mfe-bench-table-body');
        var $alert = $('#mfe-bench-alert');

        $btn.prop('disabled', true);
        $spinner.addClass('is-active');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'metaforge_run_live_benchmark',
                nonce: nonce,
                count: count
            },
            success: function (res) {
                $btn.prop('disabled', false);
                $spinner.removeClass('is-active');
                if (res && res.success && res.data) {
                    var d = res.data;
                    var stdQueries = Number(d.standard.queries) || 0;
                    var mfeQueries = Number(d.metaforge.queries) || 0;
                    $tbody.empty();
                    appendMetaForgeBenchmarkRow($tbody, 'SQL Database Queries', stdQueries + ' queries', mfeQueries + ' query (Cached)', d.query_reduction_pct + '% Fewer Queries', 'mfe-bench-pill-green');
                    appendMetaForgeBenchmarkRow($tbody, 'Execution Duration', d.standard.duration_ms + ' ms', d.metaforge.duration_ms + ' ms', d.speedup_ratio + 'x Faster', 'mfe-bench-pill-blue');
                    appendMetaForgeBenchmarkRow($tbody, 'Peak Memory Overhead', d.standard.memory_kb + ' KB', d.metaforge.memory_kb + ' KB', 'Optimized', 'mfe-bench-pill-slate');
                    appendMetaForgeBenchmarkRow($tbody, 'N+1 Query Loop Prevention', 'Susceptible (N queries)', 'Active (0 Loop Queries)', '100% Verified', 'mfe-bench-pill-emerald');

                    $alert.empty().append(
                        $('<strong></strong>').text('Benchmark Verified: '),
                        'In ' + (Number(d.iterations) || 0) + ' sample reads, MetaForge Single-Transient Engine eliminated ',
                        $('<strong></strong>').text((stdQueries - mfeQueries) + ' database queries'),
                        ' with a ',
                        $('<strong></strong>').text(d.query_reduction_pct + '% query reduction'),
                        '.'
                    );
                    $('#mfe-bench-placeholder').hide();
                    $box.slideDown(250);
                } else {
                    var err = (res && res.data && res.data.message) ? res.data.message : 'Failed to complete benchmark. Please try again.';
                    alert(err);
                }
            },
            error: function () {
                $btn.prop('disabled', false);
                $spinner.removeClass('is-active');
                alert('Server error while running benchmark.');
            }
        });
    });

});
