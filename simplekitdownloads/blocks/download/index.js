/**
 * Simple Kit Downloads - Gutenberg block editor script.
 *
 * Metadata (title, description, attributes, supports, assets) comes from
 * block.json and is localized by PHP.
 */
(function (wp) {
    'use strict';

    var el                = wp.element.createElement;
    var useEffect         = wp.element.useEffect;
    var __                = wp.i18n.__;
    var register          = wp.blocks.registerBlockType;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var useBlockProps     = wp.blockEditor.useBlockProps;
    var PanelBody         = wp.components.PanelBody;
    var SelectControl     = wp.components.SelectControl;
    var TextControl       = wp.components.TextControl;
    var TextareaControl   = wp.components.TextareaControl;
    var Placeholder       = wp.components.Placeholder;

    var data              = window.simplekitdownloads_block_data || {};
    var metadata          = data.metadata || {};
    var downloads         = data.downloads || [];
    var defaultText       = data.default_text || __('Download', 'simplekitdownloads');
    var defaultTextPeriod = data.default_text_version || __('Download v%version%', 'simplekitdownloads');
    var canCustomCss      = !!data.canCustomCss;

    var attributes = metadata.attributes || {
        download_id: { type: 'number', default: 0 },
        version: { type: 'string', default: 'current' },
        text: { type: 'string', default: '' },
        custom_css: { type: 'string', default: '' }
    };
    var supports = metadata.supports || { html: false, anchor: true, className: true };

    function findDownload(id) {
        for (var i = 0; i < downloads.length; i++) {
            if (String(downloads[i].id) === String(id)) {
                return downloads[i];
            }
        }
        return null;
    }

    var downloadOptions = [{ label: __('-- Select download --', 'simplekitdownloads'), value: '0' }];
    for (var i = 0; i < downloads.length; i++) {
        downloadOptions.push({
            label: downloads[i].name,
            value: String(downloads[i].id)
        });
    }

    function latestVersionLabel(selected) {
        if (!selected || !selected.versions) {
            return '';
        }

        // versions[0] is "current", versions[1] is the latest actual version.
        for (var i = 0; i < selected.versions.length; i++) {
            if (selected.versions[i].value !== 'current') {
                return selected.versions[i].value;
            }
        }

        return '';
    }

    function buildLabel(blockAttributes, selected) {
        var text = (blockAttributes.text || '').trim();
        var isCurrent = !blockAttributes.version || blockAttributes.version === 'current';
        var versionLabel = isCurrent ? latestVersionLabel(selected) : blockAttributes.version;

        if (text !== '') {
            return text.replace('%version%', versionLabel);
        }

        if (isCurrent) {
            return defaultText;
        }

        return defaultTextPeriod.replace('%version%', blockAttributes.version);
    }

    register(metadata.name || 'simplekitdownloads/download', {
        apiVersion: metadata.apiVersion || 3,
        title: metadata.title || __('Simple Kit Download', 'simplekitdownloads'),
        description: metadata.description || __('Displays a download button and records download statistics.', 'simplekitdownloads'),
        category: metadata.category || 'widgets',
        icon: metadata.icon || 'download',
        keywords: metadata.keywords || ['download', 'file', 'button'],
        attributes: attributes,
        supports: supports,

        edit: function (props) {
            var blockProps    = useBlockProps({ className: 'simplekitdownloads-editor' });
            var blockAttrs    = props.attributes;
            var downloadId    = parseInt(blockAttrs.download_id, 10) || 0;
            var selected      = findDownload(downloadId);
            var versionOptions = selected
                ? selected.versions
                : [{ label: __('Current (latest)', 'simplekitdownloads'), value: 'current' }];
            var label         = buildLabel(blockAttrs, selected);

            // A version removed after the block was published must not leave the
            // editor pointing at a select option that no longer exists.
            useEffect(function () {
                if (!selected || !blockAttrs.version || blockAttrs.version === 'current') {
                    return;
                }

                var exists = false;
                for (var v = 0; v < versionOptions.length; v++) {
                    if (versionOptions[v].value === blockAttrs.version) {
                        exists = true;
                        break;
                    }
                }

                if (!exists) {
                    props.setAttributes({ version: 'current' });
                }
            }, [downloadId, blockAttrs.version]);

            function onChangeDownload(value) {
                props.setAttributes({
                    download_id: Number(value) || 0,
                    version: 'current'
                });
            }

            function onChangeVersion(value) {
                props.setAttributes({ version: value });
            }

            function onChangeText(value) {
                props.setAttributes({ text: value });
            }

            function onChangeCss(value) {
                props.setAttributes({ custom_css: value });
            }

            var preview;
            if (!selected) {
                preview = el(Placeholder, {
                    icon: 'download',
                    label: __('Simple Kit Download', 'simplekitdownloads'),
                    instructions: downloads.length
                        ? __('Select a download in the block settings.', 'simplekitdownloads')
                        : __('Create a download in Simple Kit Downloads first.', 'simplekitdownloads')
                });
            } else {
                preview = el('div', {
                    style: {
                        padding: '16px',
                        border: '1px dashed #72aee6',
                        borderRadius: '4px',
                        background: '#f0f6fc'
                    }
                },
                    el('div', {
                        style: { marginBottom: '8px', fontSize: '12px', color: '#0073aa' }
                    }, __('Simple Kit Download', 'simplekitdownloads')),
                    el('span', {
                        className: 'simplekitdownloads-button',
                        style: {
                            display: 'inline-block',
                            padding: '10px 20px',
                            background: '#0073aa',
                            color: '#fff',
                            borderRadius: '4px'
                        }
                    }, label),
                    el('div', {
                        style: { marginTop: '8px', fontSize: '12px', color: '#646970' }
                    },
                        __('Download:', 'simplekitdownloads') + ' ' + selected.name +
                        ' | ' + __('Version:', 'simplekitdownloads') + ' ' + (blockAttrs.version || 'current')
                    )
                );
            }

            return el('div', blockProps,
                preview,
                el(InspectorControls, null,
                    el(PanelBody, { title: __('Download settings', 'simplekitdownloads'), initialOpen: true },
                        el(SelectControl, {
                            label: __('Download', 'simplekitdownloads'),
                            value: String(downloadId),
                            options: downloadOptions,
                            onChange: onChangeDownload
                        }),
                        el(SelectControl, {
                            label: __('Version', 'simplekitdownloads'),
                            help: __('Current always points to the latest version when the button is clicked.', 'simplekitdownloads'),
                            value: blockAttrs.version || 'current',
                            options: versionOptions,
                            onChange: onChangeVersion
                        }),
                        el(TextControl, {
                            label: __('Button text', 'simplekitdownloads'),
                            help: __('Leave empty to use the default text from Setup. Use %version% to insert the version.', 'simplekitdownloads'),
                            value: blockAttrs.text || '',
                            onChange: onChangeText
                        })
                    ),
                    canCustomCss ? el(PanelBody, { title: __('Custom CSS', 'simplekitdownloads'), initialOpen: false },
                        el('p', {
                            style: {
                                color: '#646970',
                                fontSize: '12px',
                                fontStyle: 'italic',
                                marginTop: 0
                            }
                        }, __('Scoped to this block. The default styles are always loaded; use these rules to override them.', 'simplekitdownloads')),
                        el(TextareaControl, {
                            label: __('Custom CSS', 'simplekitdownloads'),
                            help: __('Enter CSS rules without <style> tags. @import and remote url() rules are removed.', 'simplekitdownloads'),
                            value: blockAttrs.custom_css || '',
                            onChange: onChangeCss,
                            rows: 10
                        })
                    ) : null
                )
            );
        },

        save: function () {
            return null;
        }
    });

})(window.wp);
