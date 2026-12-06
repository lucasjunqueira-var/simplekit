/**
 * Simple Kit Forms - shared frontend runtime.
 *
 * Loaded once per page (block viewScript and shortcode). Every form container
 * is initialized independently, so the same form can be placed several times.
 */
(function (window, document) {
    'use strict';

    var strings = window.simplekitforms_frontend || {};
    var recaptchaLoader = null;

    function loadRecaptcha(key) {
        if (!key || window.grecaptcha) {
            return Promise.resolve();
        }
        if (recaptchaLoader) {
            return recaptchaLoader;
        }

        recaptchaLoader = new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(key);
            script.async = true;
            script.defer = true;
            script.onload = resolve;
            script.onerror = function () {
                recaptchaLoader = null;
                reject(new Error('reCAPTCHA failed to load.'));
            };
            document.head.appendChild(script);
        });

        return recaptchaLoader;
    }

    function setMessage(element, text, type) {
        element.className = 'sf-message ' + type;
        element.textContent = text;
    }

    function initForm(container) {
        var form = container.querySelector('.simplekitforms-form');
        if (!form) {
            return;
        }

        var button = form.querySelector('.sf-submit');
        var message = form.querySelector('.sf-message');
        var tokenInput = form.querySelector('.sf-recaptcha-token');
        if (!button || !message) {
            return;
        }

        var restUrl = container.getAttribute('data-rest-url');
        var nonceUrl = container.getAttribute('data-nonce-url') || '';
        var submitNonce = container.getAttribute('data-submit-nonce') || '';
        var formId = container.getAttribute('data-form-id');
        var siteKey = container.getAttribute('data-site-key');
        var buttonLabel = button.textContent;
        var nonceRefreshed = false;

        /**
         * Detect a nonce failure so a fresh nonce can be requested and the
         * submission retried once (expired page, cached page, other session).
         */
        function isNonceError(payload) {
            if (!payload || !payload.code) {
                return false;
            }
            if (payload.code === 'simplekitforms_invalid_nonce') {
                return true;
            }
            if (payload.code !== 'rest_invalid_param' && payload.code !== 'rest_missing_callback_param') {
                return false;
            }

            var params = payload.data && payload.data.params ? payload.data.params : null;
            if (!params) {
                return false;
            }

            return Array.isArray(params)
                ? params.indexOf('nonce') !== -1
                : Object.prototype.hasOwnProperty.call(params, 'nonce');
        }

        function refreshNonce() {
            if (!nonceUrl) {
                return Promise.resolve(false);
            }

            return fetch(nonceUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (payload) {
                    if (payload && payload.nonce) {
                        submitNonce = payload.nonce;
                        container.setAttribute('data-submit-nonce', submitNonce);
                        return true;
                    }
                    return false;
                })
                .catch(function () {
                    return false;
                });
        }

        function send() {
            var data = new FormData(form);

            data.append('form_id', formId);
            data.append('nonce', submitNonce);

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = strings.sending || 'Sending...';
            form.setAttribute('aria-busy', 'true');
            message.className = 'sf-message';
            message.textContent = '';

            return fetch(restUrl, { method: 'POST', body: data })
                .then(function (response) {
                    return response.json().then(function (payload) {
                        return { status: response.status, data: payload };
                    });
                })
                .then(function (result) {
                    if (result.status >= 200 && result.status < 300 && result.data && result.data.success) {
                        var wrapper = container.querySelector('.sf-form-wrapper');
                        if (wrapper) {
                            wrapper.innerHTML = '<div class="sf-thank-you" role="status" tabindex="-1">' + (result.data.message || '') + '</div>';
                            var thanks = wrapper.querySelector('.sf-thank-you');
                            if (thanks) {
                                thanks.focus();
                            }
                        }
                        return;
                    }

                    if (!nonceRefreshed && isNonceError(result.data)) {
                        nonceRefreshed = true;
                        return refreshNonce().then(function (refreshed) {
                            if (refreshed) {
                                return send();
                            }
                            setMessage(
                                message,
                                strings.expired || 'Your session expired. Please reload the page and try again.',
                                'error'
                            );
                        });
                    }

                    var messages = [];
                    if (result.data) {
                        if (result.data.data && result.data.data.messages) {
                            messages = Array.isArray(result.data.data.messages)
                                ? result.data.data.messages
                                : [String(result.data.data.messages)];
                        } else if (result.data.message) {
                            messages = [String(result.data.message)];
                        }
                    }
                    if (!messages.length) {
                        messages = [strings.error || 'Error submitting. Please try again.'];
                    }

                    setMessage(message, messages.join('\n'), 'error');
                })
                .catch(function () {
                    setMessage(message, strings.connection || 'Connection error. Please try again.', 'error');
                })
                .finally(function () {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                    button.textContent = buttonLabel;
                    form.removeAttribute('aria-busy');
                });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            if (button.disabled) {
                return;
            }

            if (siteKey && tokenInput) {
                loadRecaptcha(siteKey)
                    .then(function () {
                        return new Promise(function (resolve, reject) {
                            window.grecaptcha.ready(function () {
                                window.grecaptcha.execute(siteKey, { action: 'submit' })
                                    .then(function (token) {
                                        tokenInput.value = token;
                                        resolve();
                                    })
                                    .catch(reject);
                            });
                        });
                    })
                    .then(send)
                    .catch(function () {
                        setMessage(message, strings.connection || 'Connection error. Please try again.', 'error');
                    });
                return;
            }

            send();
        });
    }

    function initAll() {
        document.querySelectorAll('.simplekitforms-form-block').forEach(initForm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})(window, document);
