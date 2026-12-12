const pendingCacheButtons = new WeakSet();

function crpShowCacheNotice(message, type) {
    const wrapper = document.querySelector('.wrap');
    if (!wrapper) return;

    document.getElementById('crp-cache-notice')?.remove();

    const notice = document.createElement('div');
    notice.id = 'crp-cache-notice';
    notice.className = `notice notice-${type}`;

    const paragraph = document.createElement('p');
    paragraph.textContent = message;
    notice.appendChild(paragraph);

    const heading = wrapper.querySelector('h1');
    if (heading) {
        heading.insertAdjacentElement('afterend', notice);
    } else {
        wrapper.prepend(notice);
    }

    if (window.wp?.a11y?.speak) {
        window.wp.a11y.speak(message, 'error' === type ? 'assertive' : 'polite');
    }
}

function crpShowCacheResult(title, message, button) {
    const strings = window.crp_admin_data?.strings || {};
    if (!window.wzDialogV1?.message) {
        crpShowCacheNotice(strings.clear_cache_dialog_unavailable || 'The dialog could not be loaded. Refresh the page and try again.', 'error');
        return;
    }

    window.wzDialogV1.message({
        title,
        message,
        closeLabel: strings.close_label || 'Close',
        returnFocusTo: button,
    }).catch(() => {
        crpShowCacheNotice(strings.clear_cache_dialog_unavailable || 'The dialog could not be loaded. Refresh the page and try again.', 'error');
    });
}

function crpClearCache(button) {
    if (!(button instanceof Element) || pendingCacheButtons.has(button)) return;

    const strings = window.crp_admin_data?.strings || {};
    if (!window.wzDialogV1?.confirm || !window.wzDialogV1?.message) {
        crpShowCacheNotice(strings.clear_cache_dialog_unavailable || 'The confirmation dialog could not be loaded. Refresh the page and try again.', 'error');
        return;
    }

    pendingCacheButtons.add(button);

    window.wzDialogV1.confirm({
        title: strings.clear_cache_confirm_title || 'Clear the site-wide cache?',
        message: strings.clear_cache_confirm_message || 'This removes cached related-post results for the entire site and can take a while on large sites. Results will be rebuilt as posts are viewed.',
        confirmLabel: strings.clear_cache_confirm_label || 'Clear cache',
        cancelLabel: strings.cancel_label || 'Cancel',
        destructive: true,
        returnFocusTo: button,
    }).then((confirmed) => {
        if (!confirmed) {
            pendingCacheButtons.delete(button);
            return;
        }

        const originalLabel = button.textContent.trim();
        button.setAttribute('aria-disabled', 'true');
        button.setAttribute('aria-busy', 'true');
        button.textContent = strings.clearing_cache || 'Clearing cache';

        const spinner = document.createElement('span');
        spinner.className = 'spinner is-active';
        spinner.setAttribute('aria-hidden', 'true');
        button.append(' ', spinner);

        jQuery.post(ajaxurl, {
            action: 'crp_clear_cache',
            security: window.crp_admin_data?.security || '',
        }, null, 'json').done((response) => {
            button.textContent = originalLabel;
            button.removeAttribute('aria-disabled');
            button.removeAttribute('aria-busy');

            const succeeded = response && (1 === response.success || true === response.success || '1' === response.success);
            const message = response?.message || response?.data?.message || (succeeded ? strings.clear_cache || 'Cache cleared.' : strings.clear_cache_error || 'The cache could not be cleared. Please try again.');
            const title = succeeded ? strings.clear_cache_result_title || 'Cache clear complete' : strings.clear_cache_error_title || 'Could not clear the cache';
            crpShowCacheResult(title, message, button);
        }).fail((xhr) => {
            button.textContent = originalLabel;
            button.removeAttribute('aria-disabled');
            button.removeAttribute('aria-busy');

            const message = xhr.responseJSON?.message || xhr.responseJSON?.data?.message || strings.clear_cache_error || 'The cache could not be cleared. Please try again.';
            crpShowCacheResult(strings.clear_cache_error_title || 'Could not clear the cache', message, button);
        }).always(() => {
            pendingCacheButtons.delete(button);
        });
    }).catch(() => {
        pendingCacheButtons.delete(button);
        crpShowCacheNotice(strings.clear_cache_error || 'The cache could not be cleared. Please try again.', 'error');
    });
}

document.addEventListener('click', (event) => {
    const target = event.target;
    const button = target instanceof Element ? target.closest('[data-crp-clear-cache]') : null;
    if (!button) return;

    event.preventDefault();
    crpClearCache(button);
});

/**
 * Handle thumbnail style changes to disable/enable related settings.
 */
function crpHandleThumbnailStyleChange() {
    const styleSelect = document.querySelector('select[name="crp_settings[crp_styles]"]');
    if (!styleSelect) return;

    // Configuration for disabling fields based on style
    const disableConfig = {
        'rounded_thumbs': {
            targets: ['show_excerpt', 'show_author', 'show_date', 'post_thumb_op'],
            messageKey: 'rounded_style_message'
        },
        'thumbs_grid': {
            targets: ['show_excerpt', 'show_author', 'show_date', 'post_thumb_op'],
            messageKey: 'rounded_style_message'
        },
        'text_only': {
            targets: ['post_thumb_op'],
            messageKey: 'text_only_message'
        }
    };

    function updateFields() {
        const selectedStyle = styleSelect.value;
        const config = disableConfig[selectedStyle];

        const allTargets = ['show_excerpt', 'show_author', 'show_date', 'post_thumb_op'];

        allTargets.forEach(target => {
            const isDisabled = config && config.targets.includes(target);
            const fieldType = target === 'post_thumb_op' ? 'radio' : 'checkbox';
            const selector = fieldType === 'radio' ? `input[name="crp_settings[${target}]"]` : `input[type="checkbox"][name="crp_settings[${target}]"]`;
            const elements = document.querySelectorAll(selector);

            if (elements.length > 0) {
                const container = elements[0].closest('td');
                if (!container) {
                    return;
                }
                const existingMessage = container.querySelector('.crp-js-message');

                if (isDisabled) {
                    elements.forEach(el => {
                        el.disabled = true;
                        if (fieldType === 'checkbox') {
                            el.checked = false;
                        }
                    });
                    if (!existingMessage) {
                        const message = document.createElement('p');
                        message.className = 'description crp-js-message';
                        message.style.color = '#9B0800';
                        message.textContent = crp_admin_data.strings[config.messageKey];
                        container.appendChild(message);
                    } else if (existingMessage.textContent !== crp_admin_data.strings[config.messageKey]) {
                        existingMessage.textContent = crp_admin_data.strings[config.messageKey];
                    }
                } else {
                    elements.forEach(el => {
                        el.disabled = false;
                    });
                    if (existingMessage) {
                        existingMessage.remove();
                    }
                }
            }
        });

        // Special handling for rounded styles: set post_thumb_op to 'inline' if not already 'inline' or 'thumbs_only'
        if (['rounded_thumbs', 'thumbs_grid'].includes(selectedStyle)) {
            const inlineRadio = document.querySelector('input[name="crp_settings[post_thumb_op]"][value="inline"]');
            const thumbsOnlyRadio = document.querySelector('input[name="crp_settings[post_thumb_op]"][value="thumbs_only"]');
            const currentChecked = document.querySelector('input[name="crp_settings[post_thumb_op]"]:checked');
            if (currentChecked && ![inlineRadio, thumbsOnlyRadio].includes(currentChecked)) {
                if (inlineRadio) {
                    inlineRadio.checked = true;
                }
            }
        }

        // Special handling for text_only style: set post_thumb_op to 'text_only'
        if (selectedStyle === 'text_only') {
            const textOnlyRadio = document.querySelector('input[name="crp_settings[post_thumb_op]"][value="text_only"]');
            if (textOnlyRadio) {
                textOnlyRadio.checked = true;
            }
        }
    }

    // Initial check
    updateFields();

    // Listen for changes
    styleSelect.addEventListener('change', updateFields);
}

/**
 * Copy text to clipboard
 * 
 * @param {string} elementId - ID of the element containing text to copy
 * @returns {void}
 */
function crpCopyToClipboard(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const button = element.parentElement.querySelector('.crp-copy-button');
    if (!button) return;

    navigator.clipboard.writeText(element.textContent).then(() => {
        const icon = button.querySelector('.dashicons');
        icon.classList.remove('dashicons-clipboard');
        icon.classList.add('dashicons-yes');
        button.classList.add('copied');
        button.title = crpAdmin.copied;

        setTimeout(() => {
            icon.classList.remove('dashicons-yes');
            icon.classList.add('dashicons-clipboard');
            button.classList.remove('copied');
            button.title = crpAdmin.copyToClipboard;
        }, 2000);
    }).catch(() => {
        const icon = button.querySelector('.dashicons');
        icon.classList.remove('dashicons-clipboard');
        icon.classList.add('dashicons-warning');
        button.classList.add('error');
        button.title = crpAdmin.copyError;

        setTimeout(() => {
            icon.classList.remove('dashicons-warning');
            icon.classList.add('dashicons-clipboard');
            button.classList.remove('error');
            button.title = crpAdmin.copyToClipboard;
        }, 2000);
    });
}

/**
 * Add copy button to code blocks
 * 
 * @param {string} elementId - ID of the element to add copy button to
 * @returns {void}
 */
function crpAddCopyButton(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'crp-copy-button';
    button.setAttribute('aria-label', crpAdmin.copyToClipboard);
    button.title = crpAdmin.copyToClipboard;
    button.onclick = () => crpCopyToClipboard(elementId);

    const screenReaderText = document.createElement('span');
    screenReaderText.className = 'screen-reader-text';
    screenReaderText.textContent = crpAdmin.copyToClipboard;

    const icon = document.createElement('span');
    icon.className = 'dashicons dashicons-clipboard';
    icon.setAttribute('aria-hidden', 'true');

    button.appendChild(screenReaderText);
    button.appendChild(icon);

    const wrapper = element.parentElement;
    if (wrapper && wrapper.classList.contains('crp-code-wrapper')) {
        wrapper.appendChild(button);
    }
}

// Initialize on document ready
jQuery(document).ready(function ($) {
    crpHandleThumbnailStyleChange();

    const fallback = document.getElementById('crp_settings-blank_output-fallback');
    const fields = document.querySelectorAll('[id^="crp_settings-fallback_"]');
    if (fallback && fields.length) {
        const updateFallback = () => {
            fields.forEach((field) => {
                const row = field.closest('tr');
                if (row) row.hidden = !fallback.checked;
            });
        };
        document.getElementsByName(fallback.name).forEach((radio) => {
            radio.addEventListener('change', updateFallback);
        });
        updateFallback();
    }

    // Auto-initialize copy buttons for all code blocks.
    document.querySelectorAll('.crp-code-wrapper pre[id]').forEach(function (pre) {
        crpAddCopyButton(pre.id);
    });
});
