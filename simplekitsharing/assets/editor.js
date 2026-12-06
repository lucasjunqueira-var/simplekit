/**
 * Simple Kit Sharing - document settings panel for the block editor.
 *
 * The four share fields are post meta registered with show_in_rest, so the
 * panel reads and writes them through the core/editor entity store.
 */
(function (wp) {
    'use strict';

    var el          = wp.element.createElement;
    var __          = wp.i18n.__;
    var register    = wp.plugins.registerPlugin;
    var useSelect   = wp.data.useSelect;
    var useDispatch = wp.data.useDispatch;

    // WordPress 6.6 moved the panel to wp.editor and keeps wp.editPost as an
    // alias; prefer the current location.
    var PluginDocumentSettingPanel = (wp.editor && wp.editor.PluginDocumentSettingPanel)
        ? wp.editor.PluginDocumentSettingPanel
        : wp.editPost.PluginDocumentSettingPanel;
    var TextControl                = wp.components.TextControl;
    var TextareaControl            = wp.components.TextareaControl;
    var Button                     = wp.components.Button;
    var MediaUpload                = wp.blockEditor.MediaUpload;
    var MediaUploadCheck           = wp.blockEditor.MediaUploadCheck;

    var config = window.simplekitsharing_editor || {};
    var postTypes = config.post_types || ['post', 'page'];

    var META = {
        icon: '_simplekitsharing_icon',
        iconId: '_simplekitsharing_icon_id',
        shareText: '_simplekitsharing_share_text',
        shareImage: '_simplekitsharing_share_image',
        shareImageId: '_simplekitsharing_share_image_id',
        tags: '_simplekitsharing_tags'
    };

    function metaValue(meta, key) {
        if (!meta || typeof meta[key] === 'undefined' || meta[key] === null) {
            return '';
        }
        return meta[key];
    }

    function ImageField(props) {
        var meta = props.meta;
        var setMeta = props.setMeta;
        var url = metaValue(meta, props.urlKey);
        var id = parseInt(metaValue(meta, props.idKey), 10) || 0;

        return el('div', { className: 'simplekitsharing-media-field' },
            el(MediaUploadCheck, null,
                el(MediaUpload, {
                    allowedTypes: ['image'],
                    value: id,
                    onSelect: function (media) {
                        var update = {};
                        update[props.urlKey] = media && media.url ? media.url : '';
                        update[props.idKey] = media && media.id ? parseInt(media.id, 10) : 0;
                        setMeta(update);
                    },
                    render: function (mediaProps) {
                        return el('div', { className: 'simplekitsharing-media-actions' },
                            el(Button, {
                                variant: 'secondary',
                                onClick: mediaProps.open
                            }, url ? __('Replace image', 'simplekitsharing') : __('Select image', 'simplekitsharing')),
                            url ? el(Button, {
                                variant: 'link',
                                isDestructive: true,
                                onClick: function () {
                                    var update = {};
                                    update[props.urlKey] = '';
                                    update[props.idKey] = 0;
                                    setMeta(update);
                                }
                            }, __('Remove', 'simplekitsharing')) : null
                        );
                    }
                })
            ),
            url ? el('img', {
                src: url,
                alt: '',
                className: 'simplekitsharing-media-preview',
                style: { maxWidth: props.previewWidth || '100%', height: 'auto', marginTop: '8px', borderRadius: '4px' }
            }) : null
        );
    }

    function SharingPanel() {
        var postType = useSelect(function (select) {
            return select('core/editor').getCurrentPostType();
        }, []);

        var meta = useSelect(function (select) {
            return select('core/editor').getEditedPostAttribute('meta');
        }, []);

        var editPost = useDispatch('core/editor').editPost;

        if (postTypes.indexOf(postType) === -1) {
            return null;
        }

        function setMeta(update) {
            editPost({ meta: Object.assign({}, meta || {}, update) });
        }

        return el(PluginDocumentSettingPanel, {
            name: 'simplekitsharing',
            title: __('Sharing', 'simplekitsharing'),
            className: 'simplekitsharing-panel'
        },
            el(ImageField, {
                meta: meta,
                setMeta: setMeta,
                urlKey: META.icon,
                idKey: META.iconId,
                previewWidth: '48px'
            }),
            el('p', { className: 'components-base-control__help' }, __('Icon (favicon) used on the browser tab.', 'simplekitsharing')),

            el(TextareaControl, {
                label: __('Share text', 'simplekitsharing'),
                help: __('Description used in Open Graph and Twitter Card tags.', 'simplekitsharing'),
                value: metaValue(meta, META.shareText),
                onChange: function (value) {
                    var update = {};
                    update[META.shareText] = value;
                    setMeta(update);
                }
            }),

            el(ImageField, {
                meta: meta,
                setMeta: setMeta,
                urlKey: META.shareImage,
                idKey: META.shareImageId,
                previewWidth: '240px'
            }),
            el('p', { className: 'components-base-control__help' }, __('Image used in social previews (og:image).', 'simplekitsharing')),

            el(TextControl, {
                label: __('Tags (for articles)', 'simplekitsharing'),
                help: __('Comma-separated list written as article:tag.', 'simplekitsharing'),
                value: metaValue(meta, META.tags),
                onChange: function (value) {
                    var update = {};
                    update[META.tags] = value;
                    setMeta(update);
                }
            }),

            el('p', { className: 'components-base-control__help' },
                __('Leave fields empty to use the global sharing settings.', 'simplekitsharing')
            )
        );
    }

    register('simplekitsharing-panel', {
        render: SharingPanel
    });
}(window.wp));
