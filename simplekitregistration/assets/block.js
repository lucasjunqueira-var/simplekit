/**
 * Simple Kit Registration - Gutenberg blocks
 *  - simplekitregistration/form   : public form
 *  - simplekitregistration/access : restricted area for evaluators
 *
 * The block metadata (title, description, attributes, supports, assets and
 * render file) is declared in blocks/<name>/block.json. This file only
 * provides the editor UI.
 */
(function (wp) {
    'use strict';

    var el                = wp.element.createElement;
    var register          = wp.blocks.registerBlockType;
    var __                = wp.i18n.__;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var useBlockProps     = wp.blockEditor.useBlockProps;
    var PanelBody         = wp.components.PanelBody;
    var SelectControl     = wp.components.SelectControl;
    var TextControl       = wp.components.TextControl;
    var Placeholder       = wp.components.Placeholder;
    var Notice            = wp.components.Notice;

    var data  = window.simplekitregistration_block_data || {};
    var forms = data.forms || [];

    function formOptions() {
        var options = [{ label: __('-- Select form --', 'simplekitregistration'), value: '0' }];
        for (var i = 0; i < forms.length; i++) {
            options.push({
                label: forms[i].title + ' (' + forms[i].code + ')',
                value: String(forms[i].id)
            });
        }
        return options;
    }

    function findForm(id) {
        for (var i = 0; i < forms.length; i++) {
            if (parseInt(forms[i].id, 10) === id) {
                return forms[i];
            }
        }
        return null;
    }

    function card(title, rows, hint) {
        var children = [el('p', { key: 'title' }, el('strong', {}, title))];

        rows.forEach(function (row, index) {
            children.push(el('p', { key: 'row-' + index, className: row.meta ? 'skr-editor-meta' : null }, row.text));
        });

        children.push(el('p', { key: 'hint', className: 'skr-editor-hint' }, hint));

        return el('div', { className: 'skr-editor-card' }, children);
    }

    // -----------------------------------------------------------------------
    // Public form block
    // -----------------------------------------------------------------------
    register('simplekitregistration/form', {
        edit: function (props) {
            var attributes = props.attributes;
            var formId     = parseInt(attributes.form_id, 10) || 0;
            var code       = attributes.code || '';
            var selected   = findForm(formId);
            var blockProps = useBlockProps({ className: 'skr-editor-preview' });
            var preview;

            if (selected) {
                preview = card(
                    __('Simple Kit Registration Form', 'simplekitregistration'),
                    [
                        { text: __('Form:', 'simplekitregistration') + ' ' + selected.title },
                        { text: __('Code:', 'simplekitregistration') + ' ' + selected.code, meta: true }
                    ],
                    __('The form is rendered on the front end.', 'simplekitregistration')
                );
            } else if (formId > 0) {
                preview = el('div', {},
                    el(Notice, { status: 'warning', isDismissible: false },
                        __('The selected form no longer exists. Choose another form, or use the form code below.', 'simplekitregistration')
                    ),
                    el(Placeholder, {
                        icon: 'feedback',
                        label: __('Simple Kit Registration Form', 'simplekitregistration'),
                        instructions: __('Select a form to display.', 'simplekitregistration')
                    })
                );
            } else if (code !== '') {
                preview = card(
                    __('Simple Kit Registration Form', 'simplekitregistration'),
                    [
                        { text: __('Form code:', 'simplekitregistration') + ' ' + code, meta: true }
                    ],
                    __('The form is rendered on the front end.', 'simplekitregistration')
                );
            } else {
                preview = el(Placeholder, {
                    icon: 'feedback',
                    label: __('Simple Kit Registration Form', 'simplekitregistration'),
                    instructions: __('Select a form to display.', 'simplekitregistration')
                });
            }

            return el('div', blockProps,
                preview,
                el(InspectorControls, null,
                    el(PanelBody, { title: __('Form settings', 'simplekitregistration'), initialOpen: true },
                        el(SelectControl, {
                            label: __('Select form', 'simplekitregistration'),
                            value: String(formId),
                            options: formOptions(),
                            onChange: function (newId) {
                                props.setAttributes({ form_id: parseInt(newId, 10) || 0 });
                            }
                        })
                    ),
                    el(PanelBody, { title: __('Fallback', 'simplekitregistration'), initialOpen: false },
                        el(TextControl, {
                            label: __('Form code', 'simplekitregistration'),
                            help: __('Used only when no form is selected above. It is the same code accepted by the shortcode.', 'simplekitregistration'),
                            value: code,
                            onChange: function (value) {
                                props.setAttributes({ code: value });
                            }
                        })
                    )
                )
            );
        },

        save: function () { return null; }
    });

    // -----------------------------------------------------------------------
    // Restricted access block
    // -----------------------------------------------------------------------
    register('simplekitregistration/access', {
        edit: function (props) {
            var heading    = props.attributes.heading || '';
            var blockProps = useBlockProps({ className: 'skr-editor-preview' });

            var rows = [
                { text: __('On the front end this block shows a login form.', 'simplekitregistration'), meta: true }
            ];

            if (heading !== '') {
                rows.push({ text: __('Heading:', 'simplekitregistration') + ' ' + heading, meta: true });
            }

            return el('div', blockProps,
                card(
                    __('Simple Kit Registration Access', 'simplekitregistration'),
                    rows,
                    __('After the evaluator logs in, it lists the forms they can access and their responses.', 'simplekitregistration')
                ),
                el(InspectorControls, null,
                    el(PanelBody, { title: __('Settings', 'simplekitregistration'), initialOpen: true },
                        el(TextControl, {
                            label: __('Optional heading', 'simplekitregistration'),
                            help: __('Displayed above the login form and the response list. Leave empty to hide it.', 'simplekitregistration'),
                            value: heading,
                            onChange: function (value) {
                                props.setAttributes({ heading: value });
                            }
                        })
                    )
                )
            );
        },

        save: function () { return null; }
    });

}(window.wp));
