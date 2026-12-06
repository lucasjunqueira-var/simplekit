/**
 * Simple Kit Redirect - block editor document sidebar.
 *
 * Registered as an editor plugin (not a block): the redirect is document meta,
 * so it belongs in the document settings panel.
 */
(function (wp) {
    'use strict';

    if (!wp || !wp.plugins || !wp.editor || !wp.coreData || !wp.components || !wp.data || !wp.element) {
        return;
    }

    var el            = wp.element.createElement;
    var useState      = wp.element.useState;
    var useEffect     = wp.element.useEffect;
    var __            = wp.i18n.__;
    var registerPlugin = wp.plugins.registerPlugin;
    var Panel          = wp.editor.PluginDocumentSettingPanel;
    var useEntityProp  = wp.coreData.useEntityProp;
    var useSelect      = wp.data.useSelect;
    var TextControl    = wp.components.TextControl;
    var SelectControl  = wp.components.SelectControl;
    var Notice         = wp.components.Notice;

    function validateUrl(value) {
        if (!value) {
            return '';
        }

        var parsed;
        try {
            parsed = new URL(value, window.location.origin);
        } catch (error) {
            return __('Enter a valid URL.', 'simplekitredirect');
        }

        if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
            return __('Only http and https URLs are allowed.', 'simplekitredirect');
        }

        if (parsed.username || parsed.password) {
            return __('Addresses with a username or password are not allowed.', 'simplekitredirect');
        }

        if (/[\u0000-\u001F\u007F]/.test(value)) {
            return __('The redirect target contains invalid characters.', 'simplekitredirect');
        }

        return '';
    }

    function RedirectPanel() {
        var postType = useSelect(function (select) {
            var type = select('core/editor').getCurrentPostType();
            return type || 'post';
        }, []);

        var metaState = useEntityProp('postType', postType, 'meta');
        var meta      = metaState[0] || {};
        var setMeta   = metaState[1];

        var metaUrl = meta._simplekitredirect_url || '';
        var status  = meta._simplekitredirect_status === '301' ? '301' : '302';

        var urlState = useState(metaUrl);
        var url      = urlState[0];
        var setUrl   = urlState[1];

        // Keep the field in sync when the meta loads or changes elsewhere.
        useEffect(function () {
            setUrl(metaUrl);
        }, [metaUrl]);

        function commit(next) {
            var merged = Object.assign({}, meta, next);
            setMeta(merged);
        }

        function onChangeUrl(value) {
            setUrl(value);

            // Only persist a valid value; the previous one is kept otherwise.
            if (validateUrl(value) === '') {
                commit({ _simplekitredirect_url: value });
            }
        }

        function onChangeStatus(value) {
            commit({ _simplekitredirect_status: value === '301' ? '301' : '302' });
        }

        var error = validateUrl(url);

        return el(Panel, {
            title: __('Simple Kit Redirect', 'simplekitredirect'),
            initialOpen: true
        },
            el(TextControl, {
                label: __('Redirect to', 'simplekitredirect'),
                value: url,
                placeholder: 'https://example.com/new-page',
                help: __('Leave empty to display this content normally. Accepted formats: http(s) addresses or a path starting with "/".', 'simplekitredirect'),
                onChange: onChangeUrl
            }),
            error ? el(Notice, { status: 'warning', isDismissible: false }, error) : null,
            el(SelectControl, {
                label: __('Redirect type', 'simplekitredirect'),
                value: status,
                options: [
                    { label: __('302 - Temporary (recommended)', 'simplekitredirect'), value: '302' },
                    { label: __('301 - Permanent', 'simplekitredirect'), value: '301' }
                ],
                help: __('Permanent redirects are cached by browsers. Use 301 only when the new address will not change.', 'simplekitredirect'),
                onChange: onChangeStatus
            }),
            el('p', { className: 'description' },
                __('Editors can open this content by adding ?simplekitredirect=0 to the address.', 'simplekitredirect'))
        );
    }

    registerPlugin('simplekitredirect-editor', {
        render: RedirectPanel
    });
}(window.wp));
