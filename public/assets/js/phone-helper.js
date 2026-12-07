(function (window, document) {
    'use strict';

    var copyTimers = new WeakMap();
    var lastAnnouncement = '';

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalizeForWa(raw) {
        if (raw === null || raw === undefined) {
            return '';
        }
        var digits = String(raw).replace(/\D+/g, '');
        if (digits.length < 6) {
            return '';
        }
        if (digits.indexOf('620') === 0) {
            digits = '62' + digits.slice(3);
        } else if (digits.charAt(0) === '0') {
            digits = '62' + digits.slice(1);
        } else if (digits.charAt(0) === '8' && digits.length >= 8) {
            digits = '62' + digits;
        }
        return digits.length >= 6 ? digits : '';
    }

    function normalizeDisplay(raw) {
        if (raw === null || raw === undefined) {
            return '';
        }
        var trimmed = String(raw).trim();
        if (!trimmed) {
            return '';
        }
        var digits = trimmed.replace(/\D+/g, '');
        if (digits.length < 6) {
            return trimmed.replace(/\s+/g, ' ');
        }
        if (digits.indexOf('620') === 0) {
            return '0' + digits.slice(3);
        }
        if (digits.indexOf('62') === 0 && digits.length >= 8) {
            return '0' + digits.slice(2);
        }
        if (digits.charAt(0) === '8' && digits.length >= 8) {
            return '0' + digits;
        }
        return digits;
    }

    function parsePhones(raw) {
        if (raw === null || raw === undefined) {
            return [];
        }
        var str = String(raw).trim();
        if (!str) {
            return [];
        }
        var parts = str.split('/');
        var phones = [];
        for (var i = 0; i < parts.length; i++) {
            var segment = parts[i].trim();
            if (!segment) {
                continue;
            }
            var wa = normalizeForWa(segment);
            if (!wa) {
                continue;
            }
            var display = normalizeDisplay(segment);
            phones.push({
                raw: segment,
                display: display,
                copyText: display,
                wa: wa,
                waUrl: 'https://wa.me/' + wa
            });
        }
        return phones;
    }

    function renderContactActions(raw, opts) {
        opts = opts || {};
        var emptyText = typeof opts.emptyText === 'string' ? opts.emptyText : '-';
        var str = raw === null || raw === undefined ? '' : String(raw).trim();
        if (!str || str === '-') {
            return '<span class="sigapp-phone-empty">' + escapeHtml(emptyText) + '</span>';
        }

        var phones = parsePhones(str);
        if (!phones.length) {
            return '<span class="sigapp-phone-text">' + escapeHtml(str) + '</span>';
        }

        var extraClass = opts.className ? ' ' + escapeHtml(String(opts.className).trim()) : '';
        var html = '<div class="sigapp-phone-list' + extraClass + '">';
        for (var i = 0; i < phones.length; i++) {
            var phone = phones[i];
            var safeDisplay = escapeHtml(phone.display);
            var safeCopy = escapeHtml(phone.copyText);
            var safeWaUrl = escapeHtml(phone.waUrl);

            html +=
                '<div class="sigapp-phone-item">' +
                    '<span class="sigapp-phone-number">' + safeDisplay + '</span>' +
                    '<span class="sigapp-phone-actions">' +
                        '<span class="sigapp-phone-copy-wrap">' +
                            '<button type="button" class="sigapp-phone-btn sigapp-phone-copy" data-copy-text="' + safeCopy + '" aria-label="Salin nomor ' + safeDisplay + '" title="Salin nomor">' +
                                '<i class="far fa-copy sigapp-phone-icon-copy" aria-hidden="true"></i>' +
                                '<i class="fas fa-check sigapp-phone-icon-ok" aria-hidden="true"></i>' +
                            '</button>' +
                            '<span class="sigapp-phone-tip" role="status"></span>' +
                        '</span>' +
                        '<a href="' + safeWaUrl + '" target="_blank" rel="noopener noreferrer" class="sigapp-phone-btn sigapp-phone-wa" aria-label="Chat WhatsApp ' + safeDisplay + '" title="Chat WhatsApp">' +
                            '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.82 14.01c-.25.7-1.43 1.34-1.97 1.42-.52.08-1.18.11-1.91-.12-.44-.14-1.01-.33-1.74-.64-3.06-1.32-5.06-4.42-5.21-4.63-.15-.21-1.24-1.65-1.24-3.15s.79-2.24 1.07-2.54c.28-.3.61-.38.81-.38.2 0 .41.01.59.01.19 0 .44-.07.69.53.25.6.86 2.1.94 2.25.08.15.13.33.03.54-.1.21-.15.33-.3.51-.15.18-.32.4-.46.54-.15.15-.31.31-.13.62.18.3.79 1.31 1.7 2.12 1.17 1.04 2.15 1.37 2.46 1.52.3.15.48.13.66-.08.18-.21.76-.89.96-1.19.2-.3.41-.25.69-.15.28.1 1.78.84 2.08.99.31.15.51.23.59.35.08.13.08.73-.17 1.43z"/></svg>' +
                        '</a>' +
                    '</span>' +
                '</div>';
        }
        html += '</div>';
        return html;
    }

    function legacyCopy(text) {
        var previousFocus = document.activeElement;
        var field = document.createElement('textarea');
        field.value = text;
        field.setAttribute('readonly', '');
        field.style.cssText = 'position:fixed;inset-block-start:0;inset-inline-start:0;opacity:0;pointer-events:none;';
        document.body.appendChild(field);
        field.select();
        field.setSelectionRange(0, field.value.length);
        try {
            return document.execCommand('copy');
        } catch (err) {
            return false;
        } finally {
            if (field.parentNode) {
                field.parentNode.removeChild(field);
            }
            if (previousFocus && typeof previousFocus.focus === 'function') {
                try {
                    previousFocus.focus({ preventScroll: true });
                } catch (focusErr) {
                    previousFocus.focus();
                }
            }
        }
    }

    function reportCopyFeedback(button, ok) {
        if (!button) {
            return;
        }
        var tip = button.nextElementSibling;
        if (!tip || !tip.classList || !tip.classList.contains('sigapp-phone-tip')) {
            tip = null;
        }

        var existingTimer = copyTimers.get(button);
        if (existingTimer) {
            clearTimeout(existingTimer);
        }

        button.removeAttribute('data-copied');
        button.removeAttribute('data-failed');

        var message = ok ? 'Tersalin' : 'Gagal';
        if (message === lastAnnouncement) {
            message += '\u00A0';
        }
        lastAnnouncement = message;

        if (tip) {
            tip.textContent = '';
        }

        void button.offsetWidth;
        button.setAttribute(ok ? 'data-copied' : 'data-failed', '');

        if (tip) {
            window.requestAnimationFrame(function () {
                tip.textContent = message;
            });
        }

        copyTimers.set(button, window.setTimeout(function () {
            button.removeAttribute('data-copied');
            button.removeAttribute('data-failed');
            if (tip) {
                tip.textContent = '';
            }
        }, 1800));
    }

    function copyTextToClipboard(text, button) {
        if (!text) {
            return;
        }
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(text).then(function () {
                reportCopyFeedback(button, true);
            }).catch(function () {
                reportCopyFeedback(button, legacyCopy(text));
            });
            return;
        }
        reportCopyFeedback(button, legacyCopy(text));
    }

    if (!window.__SIGAPP_PHONE_BOUND__) {
        window.__SIGAPP_PHONE_BOUND__ = true;
        document.addEventListener('click', function (event) {
            if (event.defaultPrevented) {
                return;
            }
            var target = event.target;
            if (!target || typeof target.closest !== 'function') {
                return;
            }
            var button = target.closest('.sigapp-phone-copy');
            if (!button) {
                return;
            }
            var text = button.getAttribute('data-copy-text') || '';
            copyTextToClipboard(text, button);
        });
    }

    window.SIGAPP_PHONE = {
        normalizeForWa: normalizeForWa,
        normalizeDisplay: normalizeDisplay,
        parsePhones: parsePhones,
        renderContactActions: renderContactActions
    };
})(window, document);
