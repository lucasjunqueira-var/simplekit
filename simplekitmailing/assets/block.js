/**
 * Simple Kit Mailing - Gutenberg editor scripts.
 *
 * Metadata (title, description, attributes, supports, assets) comes from the
 * three block.json files and is localized by PHP.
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
    var TextControl       = wp.components.TextControl;
    var TextareaControl   = wp.components.TextareaControl;
    var SelectControl     = wp.components.SelectControl;

    var data         = window.simplekitmailing_block_data || {};
    var metadata     = data.metadata || {};
    var lists        = data.lists || [];
    var canCustomCss = !!data.canCustomCss;
    var legacyCss    = data.legacyCss || {};

    function normalizeCss(css) {
        return String(css || '').replace(/\s+/g, '');
    }

    function isLegacyDefault(css, type) {
        return !!legacyCss[type] && normalizeCss(css) === normalizeCss(legacyCss[type]);
    }

    function listOptions() {
        var options = [{ label: __('-- Select list --', 'simplekitmailing'), value: '0' }];
        for (var i = 0; i < lists.length; i++) {
            options.push({ label: lists[i].label, value: String(lists[i].value) });
        }
        return options;
    }

    function customCssPanel(props, type) {
        if (!canCustomCss) {
            return null;
        }

        return el(PanelBody, { title: __('Custom CSS', 'simplekitmailing'), initialOpen: false },
            el('p', { style: { color: '#646970', fontSize: '12px', fontStyle: 'italic', marginTop: 0 } },
                __('Scoped to this block. The default styles are always loaded; use these rules to override them.', 'simplekitmailing')
            ),
            el(TextareaControl, {
                label: __('CSS code', 'simplekitmailing'),
                help: __('Enter CSS rules without <style> tags. @import and remote url() rules are removed.', 'simplekitmailing'),
                value: props.attributes.custom_css || '',
                onChange: function (value) {
                    props.setAttributes({ custom_css: value });
                },
                rows: 20
            })
        );
    }

    function registerBlock(name, settings) {
        var meta = metadata[name] || {};
        register(name, Object.assign({}, meta, settings));
    }

    // -----------------------------------------------------------------------
    // Block: Simple Kit Mailing Collect
    // -----------------------------------------------------------------------
    registerBlock('simplekitmailing/collect', {
        edit: function (props) {
            var blockProps = useBlockProps({ className: 'simplekitmailing-collect-block' });
            var title      = props.attributes.title || __('Receive our news', 'simplekitmailing');
            var listId     = String(props.attributes.list_id || 0);
            var selected   = __('None', 'simplekitmailing');

            for (var i = 0; i < lists.length; i++) {
                if (String(lists[i].value) === listId) {
                    selected = lists[i].label;
                }
            }

            useEffect(function () {
                if (props.attributes.custom_css && isLegacyDefault(props.attributes.custom_css, 'collect')) {
                    props.setAttributes({ custom_css: '' });
                }
            }, [props.attributes.custom_css]);

            return el('div', blockProps,
                el('div', { style: { padding: '20px', border: '1px dashed #ccc', textAlign: 'center' } },
                    el('h3', {}, title),
                    el('p', { style: { color: '#888' } }, __('[Email signup form]', 'simplekitmailing')),
                    el('p', { style: { color: '#888', fontSize: '12px' } }, __('Checkbox: I agree with the terms', 'simplekitmailing')),
                    el('p', { style: { color: '#888', fontSize: '12px' } }, __('Button: Subscribe', 'simplekitmailing')),
                    el('p', { style: { color: '#666', fontSize: '11px', marginTop: '10px' } },
                        __('Target list:', 'simplekitmailing') + ' ' + selected
                    )
                ),
                el(InspectorControls, null,
                    el(PanelBody, { title: __('Settings', 'simplekitmailing'), initialOpen: true },
                        el(TextControl, {
                            label: __('Block title', 'simplekitmailing'),
                            help: __('Leave empty to use the text configured for the list.', 'simplekitmailing'),
                            value: props.attributes.title || '',
                            onChange: function (value) {
                                props.setAttributes({ title: value });
                            }
                        }),
                        el(SelectControl, {
                            label: __('Target list', 'simplekitmailing'),
                            value: listId,
                            options: listOptions(),
                            onChange: function (value) {
                                props.setAttributes({ list_id: parseInt(value, 10) || 0 });
                            }
                        })
                    ),
                    customCssPanel(props, 'collect')
                )
            );
        },

        save: function () {
            return null;
        }
    });

    // -----------------------------------------------------------------------
    // Block: Simple Kit Mailing Unsubscribe
    // -----------------------------------------------------------------------
    registerBlock('simplekitmailing/unsubscribe', {
        edit: function (props) {
            var blockProps = useBlockProps({ className: 'simplekitmailing-unsubscribe-block' });
            var title      = props.attributes.title || __('Unsubscribe email', 'simplekitmailing');

            useEffect(function () {
                if (props.attributes.custom_css && isLegacyDefault(props.attributes.custom_css, 'unsubscribe')) {
                    props.setAttributes({ custom_css: '' });
                }
            }, [props.attributes.custom_css]);

            return el('div', blockProps,
                el('div', { style: { padding: '20px', border: '1px dashed #ccc', textAlign: 'center' } },
                    el('h3', {}, title),
                    el('p', { style: { color: '#888' } },
                        __('[Unsubscribe block - processes the signed link from the email]', 'simplekitmailing')
                    )
                ),
                el(InspectorControls, null,
                    el(PanelBody, { title: __('Settings', 'simplekitmailing'), initialOpen: true },
                        el(TextControl, {
                            label: __('Block title', 'simplekitmailing'),
                            value: props.attributes.title || '',
                            onChange: function (value) {
                                props.setAttributes({ title: value });
                            }
                        }),
                        el(TextareaControl, {
                            label: __('Confirmation message', 'simplekitmailing'),
                            value: props.attributes.message || '',
                            onChange: function (value) {
                                props.setAttributes({ message: value });
                            }
                        }),
                        el(TextareaControl, {
                            label: __('Error message', 'simplekitmailing'),
                            help: __('Shown when the email address is not found in the mailing list.', 'simplekitmailing'),
                            value: props.attributes.error_message || '',
                            onChange: function (value) {
                                props.setAttributes({ error_message: value });
                            }
                        })
                    ),
                    customCssPanel(props, 'unsubscribe')
                )
            );
        },

        save: function () {
            return null;
        }
    });

    // -----------------------------------------------------------------------
    // Block: Simple Kit Mailing Confirm (double opt-in)
    // -----------------------------------------------------------------------
    registerBlock('simplekitmailing/confirm', {
        edit: function (props) {
            var blockProps = useBlockProps({ className: 'simplekitmailing-confirm-block' });
            var title      = props.attributes.title || __('Confirm your subscription', 'simplekitmailing');

            useEffect(function () {
                if (props.attributes.custom_css && isLegacyDefault(props.attributes.custom_css, 'confirm')) {
                    props.setAttributes({ custom_css: '' });
                }
            }, [props.attributes.custom_css]);

            return el('div', blockProps,
                el('div', { style: { padding: '20px', border: '1px dashed #ccc', textAlign: 'center' } },
                    el('h3', {}, title),
                    el('p', { style: { color: '#888' } },
                        __('[Confirmation block - shows a confirmation button for the signed link from the email]', 'simplekitmailing')
                    )
                ),
                el(InspectorControls, null,
                    el(PanelBody, { title: __('Settings', 'simplekitmailing'), initialOpen: true },
                        el(TextControl, {
                            label: __('Block title', 'simplekitmailing'),
                            value: props.attributes.title || '',
                            onChange: function (value) {
                                props.setAttributes({ title: value });
                            }
                        }),
                        el(TextareaControl, {
                            label: __('Success message', 'simplekitmailing'),
                            value: props.attributes.success_message || '',
                            onChange: function (value) {
                                props.setAttributes({ success_message: value });
                            }
                        }),
                        el(TextareaControl, {
                            label: __('Error message', 'simplekitmailing'),
                            value: props.attributes.error_message || '',
                            onChange: function (value) {
                                props.setAttributes({ error_message: value });
                            }
                        }),
                        el(TextareaControl, {
                            label: __('Removed message', 'simplekitmailing'),
                            value: props.attributes.removed_message || '',
                            onChange: function (value) {
                                props.setAttributes({ removed_message: value });
                            }
                        })
                    ),
                    customCssPanel(props, 'confirm')
                )
            );
        },

        save: function () {
            return null;
        }
    });
}(window.wp));
