(function($) {
    'use strict';

    function extractKeywordFromHref(el, prefix) {
        var href = $(el).attr('href') || '';
        var idx  = href.indexOf(prefix);
        if (idx === -1) {
            return '';
        }
        return decodeURIComponent(href.slice(idx + prefix.length));
    }

    function syncMainTableButtons(pinnedKeywords) {
        var pinnedSet = {};
        for (var i = 0; i < pinnedKeywords.length; i++) {
            pinnedSet[pinnedKeywords[i]] = true;
        }

        $('#main_table td.actions a[id^="ypl-pin-button-"]').each(function() {
            var $btn = $(this);
            var kw   = extractKeywordFromHref(this, '#ypl-pin-');
            if (!kw) {
                return;
            }

            if (pinnedSet[kw]) {
                $btn.removeClass('button_ypl_pin').addClass('button_ypl_pin_active');
                $btn.attr('title', yplConfig.unpinTitle).text(yplConfig.unpinText);
            } else {
                $btn.removeClass('button_ypl_pin_active').addClass('button_ypl_pin');
                $btn.attr('title', yplConfig.pinTitle).text(yplConfig.pinText);
            }
        });
    }

    function replacePinnedContainer(html) {
        var $existing = $('#ypl_pinned_container');
        if ($existing.length) {
            $existing.replaceWith(html);
        } else if ($('#main_table').length) {
            $('#main_table').before(html);
        }
    }

    function sendAjax(op, keyword) {
        if (typeof ajaxurl === 'undefined' || typeof yplConfig === 'undefined') {
            return;
        }

        $.post(ajaxurl, {
            action: 'ypl_action',
            ypl_op: op,
            keyword: keyword || '',
            nonce: yplConfig.nonce
        }, function(resp) {
            if (!resp || !resp.ok) {
                return;
            }
            if (typeof resp.html === 'string') {
                replacePinnedContainer(resp.html);
            }
            if (Array.isArray(resp.keywords)) {
                syncMainTableButtons(resp.keywords);
            }
        }, 'json');
    }

    window.yplTogglePin = function(el) {
        var kw = extractKeywordFromHref(el, '#ypl-pin-');
        if (!kw) {
            return false;
        }
        sendAjax('toggle', kw);
        return false;
    };

    window.yplMovePin = function(el, direction) {
        var prefix = direction === 'move_up' ? '#ypl-up-' : '#ypl-down-';
        var kw     = extractKeywordFromHref(el, prefix);
        if (!kw) {
            return false;
        }
        sendAjax(direction, kw);
        return false;
    };

    $(document).ajaxSuccess(function(event, xhr, settings) {
        if (!settings || typeof settings.data !== 'string') {
            return;
        }

        var isEdit   = settings.data.indexOf('action=edit_save') !== -1;
        var isDelete = settings.data.indexOf('action=delete') !== -1;

        if (!isEdit && !isDelete) {
            return;
        }

        if (isDelete) {
            var match = settings.data.match(/(?:^|&)id=ypl_([^&]+)/);
            if (match && match[1]) {
                var mainRowId = decodeURIComponent(match[1]);
                $('#main_table #id-' + mainRowId).fadeOut(200, function() {
                    $(this).remove();
                });
            }
        }

        sendAjax('refresh', '');
    });
})(jQuery);
