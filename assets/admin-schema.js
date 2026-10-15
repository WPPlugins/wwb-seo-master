/**
 * WWB SEO Master
 *
 * Copyright (c) 2026 Wild Web Builder
 * https://wildwebbuilder.com
 *
 * Licensed under the GNU General Public License v2.0 or later.
 * You may redistribute and modify this software under the GPL.
 *
 * @package WWB_SEO_Master
 * @copyright 2026 Wild Web Builder
 * @license GPL-2.0-or-later
 */

(function () {
    'use strict';

    var root = document.querySelector('.wwb-schema-builder');
    if (!root) {
        return;
    }
    var selector = root.querySelector('.wwb-schema-type');
    var status = root.querySelector('.wwb-schema-status');

    function value(panel, key) {
        var control = panel.querySelector('[name="wwb_schema[' + key + ']"]');
        if (!control) return '';
        var direct = String(control.value || '').trim();
        if (direct) return direct;
        var field = control.closest('.wwb-schema-field');
        return field ? String(field.dataset.defaultValue || '').trim() : '';
    }

    function showError(field, message) {
        field.classList.toggle('has-error', message !== '');
        var output = field.querySelector('.wwb-schema-error');
        if (output) output.textContent = message;
    }

    function validate() {
        var panel = root.querySelector('[data-schema-panel="' + selector.value + '"]');
        if (!panel) return;
        var errors = 0;
        panel.querySelectorAll('.wwb-schema-field').forEach(function (field) {
            var control = field.querySelector('input,textarea,select');
            var effectiveValue = control ? String(control.value || '').trim() : '';
            if (!effectiveValue) effectiveValue = String(field.dataset.defaultValue || '').trim();
            var missing = field.dataset.required === '1' && !effectiveValue;
            showError(field, missing ? 'Complete this required field before publishing schema.' : '');
            if (missing) errors++;
            var counter = field.querySelector('.wwb-schema-counter');
            var maximum = control ? parseInt(control.getAttribute('maxlength') || '0', 10) : 0;
            if (counter) {
                counter.textContent = maximum ? String(control.value.length) + ' / ' + maximum + ' characters' : '';
                counter.classList.toggle('is-over', Boolean(maximum && control.value.length > maximum));
            }
        });
        if (selector.value === 'Event') {
            var mode = value(panel, 'attendance_mode');
            if (['OnlineEventAttendanceMode', 'MixedEventAttendanceMode'].indexOf(mode) !== -1 && !value(panel, 'location_url')) {
                showError(panel.querySelector('[data-schema-field="location_url"]'), 'Add the online event URL for an online or mixed event.');
                errors++;
            }
            if (['OfflineEventAttendanceMode', 'MixedEventAttendanceMode'].indexOf(mode) !== -1 && (!value(panel, 'street_address') || !value(panel, 'locality'))) {
                showError(panel.querySelector('[data-schema-field="street_address"]'), 'Add a street address and city for an in-person or mixed event.');
                errors++;
            }
        }
        if (selector.value === 'Recipe' && value(panel, 'calories') && !value(panel, 'recipe_yield')) {
            showError(panel.querySelector('[data-schema-field="recipe_yield"]'), 'Add the yield or servings when calories are provided.');
            errors++;
        }
        if (selector.value === 'VideoObject' && !value(panel, 'content_url') && !value(panel, 'embed_url')) {
            showError(panel.querySelector('[data-schema-field="content_url"]'), 'Add a video file URL or an embed player URL.');
            errors++;
        }
        status.classList.toggle('is-complete', errors === 0);
        status.classList.toggle('is-incomplete', errors !== 0);
        status.querySelector('strong').textContent = errors === 0 ? 'Schema is complete' : errors + ' required field(s) need attention';
    }

    function switchPanel() {
        root.querySelectorAll('[data-schema-panel]').forEach(function (panel) {
            var active = panel.dataset.schemaPanel === selector.value;
            panel.hidden = !active;
            panel.querySelectorAll('input,textarea,select,button').forEach(function (control) {
                control.disabled = !active;
            });
        });
        validate();
    }

    selector.addEventListener('change', switchPanel);
    root.addEventListener('input', validate);
    root.addEventListener('change', validate);
    root.addEventListener('click', function (event) {
        var button = event.target.closest('.wwb-schema-media');
        if (!button || !window.wp || !wp.media) return;
        event.preventDefault();
        var input = button.closest('.wwb-schema-field').querySelector('input[type="url"]');
        var frame = wp.media({ title: 'Choose schema image', button: { text: 'Use this image' }, multiple: false });
        frame.on('select', function () {
            var attachment = frame.state().get('selection').first().toJSON();
            input.value = attachment.url || '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
			if (window.wwbSeoSaveState) window.wwbSeoSaveState.refresh();
        });
        frame.open();
    });
    switchPanel();
}());
