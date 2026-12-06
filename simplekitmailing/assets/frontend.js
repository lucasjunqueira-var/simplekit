/**
 * Simple Kit Mailing - shared frontend runtime for the Collect block.
 *
 * Every form carries its own data attributes, so several blocks can live on the
 * same page. The generic strings, AJAX URL and nonce are localized by PHP.
 */
(function () {
    'use strict';

    var config = window.simplekitmailingForms || {};
    var messages = config.messages || {};

    function setMessage(form, text, type) {
        var message = form.querySelector('.sm-message');
        if (!message) {
            return;
        }
        message.className = 'sm-message' + (type ? ' ' + type : '');
        message.textContent = text || '';
    }

    function formValue(form, selector) {
        var field = form.querySelector(selector);
        return field ? field.value.trim() : '';
    }

    function setFormBusy(form, busy, submitText, sendingText) {
        var button = form.querySelector('.sm-submit');
        if (!button) {
            return;
        }
        button.disabled = !!busy;
        button.textContent = busy ? sendingText : submitText;
    }

    function submitForm(form, token) {
        var listId = form.getAttribute('data-list-id') || '0';
        var requiredName = form.getAttribute('data-required-name') === '1';
        var requiredPhone = form.getAttribute('data-required-phone') === '1';
        var submitText = form.getAttribute('data-submit-text') || '';
        var sendingText = form.getAttribute('data-sending-text') || submitText;
        var successMessage = form.getAttribute('data-success-message') || '';
        var email = formValue(form, 'input[name="sm_email"]');
        var agree = form.querySelector('input[name="sm_agree"]');

        if (!agree || !agree.checked) {
            setMessage(form, messages.agree || '', 'error');
            setFormBusy(form, false, submitText, sendingText);
            return;
        }

        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            setMessage(form, messages.email || '', 'error');
            setFormBusy(form, false, submitText, sendingText);
            return;
        }

        if (requiredName && !formValue(form, 'input[name="sm_name"]')) {
            setMessage(form, messages.name || '', 'error');
            setFormBusy(form, false, submitText, sendingText);
            return;
        }

        if (requiredPhone && !formValue(form, 'input[name="sm_phone"]')) {
            setMessage(form, messages.phone || '', 'error');
            setFormBusy(form, false, submitText, sendingText);
            return;
        }

        setFormBusy(form, true, submitText, sendingText);
        setMessage(form, '', '');

        var data = new FormData();
        data.append('action', 'simplekitmailing_collect');
        data.append('nonce', config.nonce || '');
        data.append('list_id', listId);
        data.append('email', email);
        data.append('agree', '1');

        if (requiredName) {
            data.append('name', formValue(form, 'input[name="sm_name"]'));
        }
        if (requiredPhone) {
            data.append('phone', formValue(form, 'input[name="sm_phone"]'));
        }
        if (token) {
            data.append('recaptcha_token', token);
        }

        fetch(config.ajaxUrl || '', {
            method: 'POST',
            credentials: 'same-origin',
            body: data
        })
            .then(function (response) {
                return response.json().catch(function () {
                    return { success: false, data: { message: messages.generic || '' } };
                });
            })
            .then(function (response) {
                if (response && response.success) {
                    if (response.data && response.data.redirect) {
                        window.location.href = response.data.redirect;
                        return;
                    }

                    setMessage(form, successMessage, 'success');
                    form.reset();
                    return;
                }

                var payload = (response && response.data) || {};
                if (payload.code === 'simplekitmailing_nonce') {
                    setMessage(form, messages.expired || messages.generic || '', 'error');
                    return;
                }

                setMessage(form, payload.message || messages.generic || '', 'error');
            })
            .catch(function () {
                setMessage(form, messages.connection || '', 'error');
            })
            .finally(function () {
                var tokenField = form.querySelector('input[name="sm_recaptcha_token"]');
                if (tokenField) {
                    tokenField.value = '';
                }
                setFormBusy(form, false, submitText, sendingText);
            });
    }

    function executeRecaptcha(form) {
        var key = form.getAttribute('data-recaptcha-key') || '';
        var tokenField = form.querySelector('input[name="sm_recaptcha_token"]');
        var submitText = form.getAttribute('data-submit-text') || '';
        var sendingText = form.getAttribute('data-sending-text') || submitText;

        if (!key) {
            submitForm(form, '');
            return;
        }

        if (!window.grecaptcha || !window.grecaptcha.execute) {
            setMessage(form, messages.recaptcha || '', 'error');
            setFormBusy(form, false, submitText, sendingText);
            return;
        }

        setFormBusy(form, true, submitText, sendingText);

        window.grecaptcha.ready(function () {
            window.grecaptcha.execute(key, { action: 'submit' })
                .then(function (token) {
                    if (tokenField) {
                        tokenField.value = token;
                    }
                    submitForm(form, token);
                })
                .catch(function () {
                    setMessage(form, messages.recaptcha || '', 'error');
                    setFormBusy(form, false, submitText, sendingText);
                });
        });
    }

    function initForm(form) {
        if (form.getAttribute('data-skm-ready') === '1') {
            return;
        }
        form.setAttribute('data-skm-ready', '1');

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            executeRecaptcha(form);
        });
    }

    function init() {
        var forms = document.querySelectorAll('.simplekitmailing-form[data-skm-collect="1"]');
        Array.prototype.forEach.call(forms, initForm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
