/**
 * Simple Kit Forms - Gutenberg block editor script.
 *
 * Metadata (title, description, attributes, supports, assets) comes from
 * block.json. This file only implements edit() and save().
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
    var TextareaControl   = wp.components.TextareaControl;
    var Placeholder       = wp.components.Placeholder;

    var data            = window.simplekitforms_block_data || {};
    var metadata        = data.metadata || {};
    var forms           = data.forms || [];
    var canCustomCss    = !!data.canCustomCss;
    var legacyDefaultCss = data.legacyDefaultCss || '';

    var attributes = metadata.attributes || {
        form_id: { type: 'number', default: 0 },
        custom_css: { type: 'string', default: '' }
    };
    var supports = metadata.supports || { html: false, anchor: true, className: true };

    var formOptions = [{ label: __('-- Select form --', 'simplekitforms'), value: '0' }];
    for (var i = 0; i < forms.length; i++) {
        formOptions.push({
            label: forms[i].title,
            value: String(forms[i].id)
        });
    }

    register(metadata.name || 'simplekitforms/form', {
        apiVersion: metadata.apiVersion || 3,
        title: metadata.title || __('Simple Kit Form', 'simplekitforms'),
        description: metadata.description || __('Displays a form created in Simple Kit Forms.', 'simplekitforms'),
        category: metadata.category || 'widgets',
        icon: metadata.icon || 'feedback',
        keywords: metadata.keywords || ['form', 'forms', 'contact'],
        attributes: attributes,
        supports: supports,
        edit: function (props) {
            var blockProps    = useBlockProps({ className: 'simplekitforms-form-editor' });
            var formId        = props.attributes.form_id || 0;
            var customCss     = props.attributes.custom_css || '';
            var selectedForm  = null;

            for (var j = 0; j < forms.length; j++) {
                if (String(forms[j].id) === String(formId)) {
                    selectedForm = forms[j];
                    break;
                }
            }

            // Migrate blocks that stored the old default stylesheet in the
            // custom_css attribute.
            useEffect(function () {
                if (legacyDefaultCss && customCss === legacyDefaultCss) {
                    props.setAttributes({ custom_css: '' });
                }
            }, [customCss, legacyDefaultCss]);

            var previewContent;
            if (formId && selectedForm) {
                previewContent = el('div', {
                    style: {
                        padding: '20px',
                        border: '1px dashed #72aee6',
                        borderRadius: '4px',
                        background: '#f0f6fc'
                    }
                },
                    el('div', { style: { display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '10px' } },
                        el('span', { className: 'dashicons dashicons-feedback', style: { color: '#0073aa' } }),
                        el('strong', {}, __('Simple Kit Form', 'simplekitforms'))
                    ),
                    el('p', { style: { margin: '0 0 5px 0', fontSize: '14px' } },
                        __('Form:', 'simplekitforms') + ' ' + selectedForm.title
                    ),
                    el('p', { style: { margin: 0, color: '#666', fontSize: '12px' } },
                        __('ID:', 'simplekitforms') + ' ' + selectedForm.id
                    )
                );
            } else {
                previewContent = el(Placeholder, {
                    icon: 'feedback',
                    label: __('Simple Kit Form', 'simplekitforms'),
                    instructions: __('Select a form to display.', 'simplekitforms')
                });
            }

            return el('div', blockProps,
                previewContent,
                el(InspectorControls, null,
                    el(PanelBody, { title: __('Form settings', 'simplekitforms'), initialOpen: true },
                        el(SelectControl, {
                            label: __('Select form', 'simplekitforms'),
                            value: String(formId),
                            options: formOptions,
                            onChange: function (newId) {
                                props.setAttributes({ form_id: Number(newId) || 0 });
                            }
                        })
                    ),
                    canCustomCss ? el(PanelBody, { title: __('Custom CSS', 'simplekitforms'), initialOpen: false },
                        el('p', { style: { color: '#666', fontSize: '12px', fontStyle: 'italic', marginTop: 0 } },
                            __('Scoped to this block. The default styles are always loaded; use these rules to override them.', 'simplekitforms')
                        ),
                        el(TextareaControl, {
                            label: __('Custom CSS', 'simplekitforms'),
                            help: __('Enter CSS rules without <style> tags. @import and remote url() rules are removed.', 'simplekitforms'),
                            value: customCss,
                            onChange: function (value) {
                                props.setAttributes({ custom_css: value });
                            },
                            rows: 12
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
