/**
 * Simple Kit Registration - Admin JavaScript
 * Form builder with drag-and-drop field management.
 */
(function($) {
    'use strict';

    var fieldIndex = 0;
    var strings = window.simplekitregistration_admin ? window.simplekitregistration_admin.strings : {};

    function t(key, fallback) {
        return strings[key] || fallback;
    }

    function initFieldIndices() {
        $('#sf-fields-container .sf-field-row').each(function() {
            var idx = $(this).data('index');
            if (idx >= fieldIndex) {
                fieldIndex = idx + 1;
            }
        });
    }

    function generateFieldName(label) {
        var name = String(label)
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_|_$/g, '')
            .substring(0, 50);
        if (!name) {
            name = 'field_' + fieldIndex;
        }
        return name;
    }

    function getFieldTypeLabel(type, subtype) {
        if (type === 'text' && subtype && subtype !== 'text') {
            var subtypeLabels = {
                'email':    t('email', 'E-mail'),
                'password': t('password', 'Password'),
                'url':      t('url', 'URL'),
                'number':   t('number', 'Number'),
                'tel':      t('tel', 'Phone')
            };
            return subtypeLabels[subtype] || t('text', 'Text');
        }
        var labels = {
            'text':       t('text', 'Text'),
            'textarea':   t('textarea', 'Textarea'),
            'checkboxes': t('checkboxes', 'Checkboxes'),
            'radio':      t('radio', 'Radio buttons'),
            'select':     t('select', 'Dropdown'),
            'file':       t('file', 'File')
        };
        return labels[type] || t('text', 'Text');
    }

    function addField(type, subtype) {
        var idx = fieldIndex++;
        var typeLabel = getFieldTypeLabel(type, subtype);
        var name = 'field_' + idx;

        var html = '<div class="sf-field-row" data-index="' + idx + '">';
        html += '<div class="sf-field-header">';
        html += '<span class="sf-drag-handle dashicons dashicons-menu"></span>';
        html += '<strong class="sf-field-type-label">' + typeLabel + '</strong>';
        html += '<span class="sf-field-label-preview">(' + t('noLabel', '(no label)') + ')</span>';
        html += '<button type="button" class="button button-small sf-toggle-config">' + t('configure', 'Configure') + '</button>';
        html += '<button type="button" class="button button-small sf-remove-field button-link-delete">' + t('remove', 'Remove') + '</button>';
        html += '</div>';

        html += '<div class="sf-field-config" style="display:none;">';
        html += '<input type="hidden" name="skr_fields[' + idx + '][type]" value="' + type + '">';
        html += '<input type="hidden" name="skr_fields[' + idx + '][subtype]" value="' + subtype + '">';
        html += '<input type="hidden" name="skr_fields[' + idx + '][name]" value="' + name + '" class="sf-field-name">';

        html += '<label>' + t('fieldLabel', 'Label') + ': ';
        html += '<input type="text" name="skr_fields[' + idx + '][label]" value="" class="sf-field-label regular-text">';
        html += '</label>';

        if (type === 'text' || type === 'textarea') {
            html += '<label>' + t('fieldPlaceholder', 'Placeholder') + ': ';
            html += '<input type="text" name="skr_fields[' + idx + '][placeholder]" value="" class="regular-text">';
            html += '</label>';
        }

        if (type === 'file') {
            html += '<label style="display:block;margin-top:8px;">' + t('fileDescription', 'Description / instructions') + ': ';
            html += '<textarea name="skr_fields[' + idx + '][description]" rows="2" class="large-text"></textarea>';
            html += '</label>';
            html += '<label>' + t('fileMaxSize', 'Maximum size (MB)') + ': ';
            html += '<input type="number" min="0" step="0.1" name="skr_fields[' + idx + '][max_size_mb]" value="" class="small-text">';
            html += '</label>';
            html += '<label style="display:block;margin-top:4px;">' + t('fileAllowedExt', 'Allowed extensions') + ': ';
            html += '<input type="text" name="skr_fields[' + idx + '][allowed_ext]" value="" class="regular-text" placeholder="pdf, jpg, png">';
            html += '<br><span class="description">' + t('fileAllowedHint', 'Comma separated list. Leave empty to accept any file type.') + '</span>';
            html += '</label>';
        }

        html += '<label>';
        html += '<input type="checkbox" name="skr_fields[' + idx + '][required]" value="1">';
        html += ' ' + t('fieldRequired', 'Required');
        html += '</label>';

        if (type === 'checkboxes' || type === 'radio' || type === 'select') {
            html += '<div class="sf-options-group">';
            html += '<p><strong>' + t('fieldOptions', 'Options') + ':</strong></p>';
            html += '<div class="sf-options-list"></div>';
            html += '<button type="button" class="button sf-add-option">+ ' + t('addOption', 'Add option') + '</button>';
            html += '</div>';
        }

        html += '</div>';
        html += '</div>';

        var $row = $(html);
        $('#sf-fields-container').append($row);
        $('#sf-no-fields').hide();
        $row.find('.sf-field-config').show();

        initOptionsSortable();
    }

    function updateLabelPreview($row) {
        var label = $row.find('.sf-field-label').val() || '(' + t('noLabel', '(no label)') + ')';
        $row.find('.sf-field-label-preview').text(label);
        $row.find('.sf-field-name').val(generateFieldName(label));
    }

    $(document).on('click', '.sf-add-field', function() {
        addField($(this).data('type'), $(this).data('subtype') || '');
    });

    $(document).on('click', '.sf-toggle-config', function() {
        $(this).closest('.sf-field-row').find('.sf-field-config').slideToggle();
    });

    $(document).on('click', '.sf-remove-field', function() {
        var $row = $(this).closest('.sf-field-row');
        if (confirm(t('confirmDelete', 'Remove this field?'))) {
            $row.remove();
            if ($('#sf-fields-container .sf-field-row').length === 0) {
                $('#sf-no-fields').show();
            }
        }
    });

    $(document).on('input', '.sf-field-label', function() {
        updateLabelPreview($(this).closest('.sf-field-row'));
    });

    function initOptionsSortable() {
        $('.sf-options-list').not('.ui-sortable').sortable({
            handle: '.sf-option-drag-handle',
            placeholder: 'sf-option-placeholder',
            tolerance: 'pointer',
            axis: 'y',
            items: '.sf-option-row'
        });
    }

    $(document).on('click', '.sf-add-option', function() {
        var $list = $(this).closest('.sf-options-group').find('.sf-options-list');
        var idx = $(this).closest('.sf-field-row').data('index');
        $list.append(
            '<div class="sf-option-row">' +
            '<span class="sf-option-drag-handle dashicons dashicons-menu"></span>' +
            '<input type="text" name="skr_fields[' + idx + '][options][]" value="" class="regular-text">' +
            '<button type="button" class="button button-small sf-remove-option">' + t('removeOption', 'Remove') + '</button>' +
            '</div>'
        );
    });

    $(document).on('click', '.sf-remove-option', function() {
        $(this).closest('.sf-option-row').remove();
    });

    $('#sf-fields-container').sortable({
        handle: '.sf-drag-handle',
        placeholder: 'sf-field-row ui-sortable-placeholder',
        tolerance: 'pointer',
        axis: 'y'
    });

    initFieldIndices();
    initOptionsSortable();

    // -----------------------------------------------------------------------
    // Responses page
    // -----------------------------------------------------------------------
    var entries = window.simplekitregistration_entries || {};

    function entriesString(key, fallback) {
        return (entries.strings && entries.strings[key]) || fallback;
    }

    function entriesConfig() {
        return {
            ajaxUrl: entries.ajaxUrl || window.ajaxurl,
            nonce: entries.nonce || '',
            formId: parseInt(entries.formId, 10) || 0
        };
    }

    function loadEntry(entryId, showModal, note) {
        var config = entriesConfig();
        var $detail = $('#simplekitregistration-entry-detail');

        $detail.html('<p style="text-align:center;padding:40px;">' + entriesString('loading', 'Loading...') + '</p>');

        $.post(config.ajaxUrl, { action: 'simplekitregistration_get_entry', entry_id: entryId, nonce: config.nonce }, function (response) {
            if (!response || !response.success) {
                window.alert(response && response.data && response.data.message ? response.data.message : entriesString('errorLoading', 'Error loading details.'));
                return;
            }

            var html = response.data.html;
            if (note) {
                html = '<div class="notice notice-success inline" style="margin:0 0 10px;"><p>' + note + '</p></div>' + html;
            }

            $detail.html(html);

            if (showModal) {
                tb_show(entriesString('responseDetails', 'Response details'), '#TB_inline?width=640&height=620&inlineId=simplekitregistration-entry-detail');
            } else if ($('#TB_ajaxContent').length) {
                $('#TB_ajaxContent').html(html);
                $('#TB_ajaxContent').scrollTop(0);
            }
        });
    }

    $(document).on('click', '.simplekitregistration-view-entry', function () {
        loadEntry($(this).data('entry-id'), true);
    });

    $(document).on('click', '.simplekitregistration-add-message', function () {
        var $btn = $(this);
        var entryId = $btn.data('entry-id');
        var $input = $('#skr-message-form-' + entryId).find('.simplekitregistration-message-input');
        var text = $input.val();
        var config = entriesConfig();

        if (!text || !$.trim(text)) {
            window.alert(entriesString('messageEmpty', 'Please write a message before sending.'));
            return;
        }

        $btn.prop('disabled', true);

        $.post(config.ajaxUrl, {
            action: 'simplekitregistration_add_message',
            entry_id: entryId,
            message: text,
            nonce: config.nonce
        }, function (response) {
            if (response && response.success) {
                loadEntry(entryId, false, entriesString('messageSent', 'Message sent.'));
            } else {
                window.alert(response && response.data && response.data.message ? response.data.message : entriesString('messageError', 'The message could not be saved.'));
                $btn.prop('disabled', false);
            }
        });
    });

    $(document).on('click', '.simplekitregistration-delete-entry', function () {
        var entryId = $(this).data('entry-id');
        var config = entriesConfig();

        if (!window.confirm(entriesString('confirmDeleteEntry', 'Are you sure you want to delete this response? Uploaded files will also be removed.'))) {
            return;
        }

        $.post(config.ajaxUrl, { action: 'simplekitregistration_delete_entry', entry_id: entryId, nonce: config.nonce }, function (response) {
            if (response && response.success) {
                window.location.reload();
            } else {
                window.alert(response && response.data && response.data.message ? response.data.message : entriesString('errorDelete', 'Error deleting response.'));
            }
        });
    });

    $(document).on('click', '.simplekitregistration-bulk-delete-all', function () {
        var config = entriesConfig();

        if (!window.confirm(entriesString('confirmDeleteAll', 'Are you sure you want to delete ALL responses for this form? Uploaded files will also be removed.'))) {
            return;
        }

        $.post(config.ajaxUrl, { action: 'simplekitregistration_delete_all_entries', form_id: config.formId, nonce: config.nonce }, function (response) {
            if (response && response.success) {
                window.alert(response.data.message);
                window.location.reload();
            } else {
                window.alert(response && response.data && response.data.message ? response.data.message : entriesString('error', 'Error.'));
            }
        });
    });

    $(document).on('click', '.simplekitregistration-bulk-keep-recent', function () {
        var config = entriesConfig();
        var keep = parseInt($('.simplekitregistration-keep-count').val(), 10);

        if (!window.confirm(entriesString('confirmKeepRecent', 'This will delete all responses except the most recent ones. Are you sure?'))) {
            return;
        }

        $.post(config.ajaxUrl, { action: 'simplekitregistration_keep_recent_entries', form_id: config.formId, keep: keep, nonce: config.nonce }, function (response) {
            if (response && response.success) {
                window.alert(response.data.message);
                window.location.reload();
            } else {
                window.alert(response && response.data && response.data.message ? response.data.message : entriesString('error', 'Error.'));
            }
        });
    });

    $(document).on('click', '.simplekitregistration-bulk-delete-before-date', function () {
        var config = entriesConfig();
        var date = $('.simplekitregistration-before-date').val();

        if (!date) {
            window.alert(entriesString('selectDate', 'Please select a date.'));
            return;
        }

        if (!window.confirm(entriesString('confirmDeleteBefore', 'This will delete all responses before the selected date. Are you sure?'))) {
            return;
        }

        $.post(config.ajaxUrl, { action: 'simplekitregistration_delete_entries_before_date', form_id: config.formId, date: date, nonce: config.nonce }, function (response) {
            if (response && response.success) {
                window.alert(response.data.message);
                window.location.reload();
            } else {
                window.alert(response && response.data && response.data.message ? response.data.message : entriesString('error', 'Error.'));
            }
        });
    });

    // -----------------------------------------------------------------------
    // Backup page and donation notice
    // -----------------------------------------------------------------------
    $(function () {
        var $autoDownload = $('[data-skr-auto-download]').first();
        if ($autoDownload.length && $autoDownload.attr('href')) {
            window.location.href = $autoDownload.attr('href');
        }
    });

    $(document).on('submit', 'form[data-skr-confirm]', function () {
        return window.confirm($(this).data('skr-confirm'));
    });

    $(document).on('click', '#simplekitregistration-donation-notice .notice-dismiss', function () {
        var config = window.simplekitregistration_admin || {};
        var $notice = $('#simplekitregistration-donation-notice');

        if (!config.ajax_url) {
            return;
        }

        $.post(config.ajax_url, {
            action: 'simplekitregistration_dismiss_donation',
            _ajax_nonce: $notice.data('nonce') || ''
        });
    });
})(jQuery);
