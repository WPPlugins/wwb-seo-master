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

    var panel = document.querySelector('.wwb-finisher');
    if (!panel) return;
	var data = window.wwbSeoFinisherData || {};
	if (!data.packages) return;
	var apply = panel.querySelector('.wwb-finisher-apply');
	var restore = panel.querySelector('.wwb-finisher-restore');
	var notice = panel.querySelector('.wwb-finisher-notice');
	var noticeText = notice ? notice.querySelector('p') : null;
	var selectedCount = panel.querySelector('.wwb-finisher-selected-count');
	var originalApplyLabel = apply ? apply.textContent : '';
	var pendingSave = false;

    function mode() {
        var selected = panel.querySelector('[name="wwb_finisher_mode"]:checked');
        return selected ? selected.value : 'recommended';
    }

    function valueFor(field) {
        var values = data.packages && data.packages[mode()];
        return values && Object.prototype.hasOwnProperty.call(values, field) ? String(values[field] || '') : '';
    }

    function renderRecommendations() {
        panel.querySelectorAll('[data-finisher-field]').forEach(function (row) {
            var field = row.getAttribute('data-finisher-field');
            var value = valueFor(field);
            row.querySelector('.wwb-finisher-recommended').textContent = value || 'Not set';
			var input = target(field);
			var checkbox = row.querySelector('.wwb-finisher-select');
			var unchanged = !input || String(input.value || '') === value;
			row.classList.toggle('is-unchanged', unchanged);
			if (checkbox) {
				checkbox.disabled = unchanged;
				checkbox.checked = !unchanged;
			}
        });
		updateSelection();
    }

    function target(field) {
        return document.querySelector('[name="wwb_seo[' + field + ']"]');
    }

	function showPending(message) {
		pendingSave = true;
		if (notice) {
			notice.classList.remove('notice-success', 'notice-info');
			notice.classList.add('notice-warning');
			notice.hidden = false;
		}
		if (noticeText) noticeText.textContent = message;
		if (apply) apply.textContent = wwbSeoLive.labels.appliedPending;
	}

	function fill(values, selectedOnly, message) {
		var changed = 0;
		panel.querySelectorAll('[data-finisher-field]').forEach(function (row) {
			var checkbox = row.querySelector('.wwb-finisher-select');
			if (selectedOnly && (!checkbox || !checkbox.checked)) return;
            var field = row.getAttribute('data-finisher-field');
            if (!Object.prototype.hasOwnProperty.call(values, field)) return;
			var input = target(field);
			if (!input) return;
			var nextValue = String(values[field] || '');
			if (String(input.value || '') === nextValue) return;
			input.value = nextValue;
			input.dispatchEvent(new Event('input', { bubbles: true }));
			input.dispatchEvent(new Event('change', { bubbles: true }));
			row.classList.add('is-applied');
			changed++;
		});
		if (changed > 0) {
			var applied = panel.querySelector('[name="wwb_finisher_applied"]');
			if (applied) applied.value = '1';
			var source = document.querySelector('[name="wwb_seo_change_source"]');
			if (source) source.value = 'smart_finisher';
			showPending(message);
			if (window.wwbSeoSaveState) window.wwbSeoSaveState.refresh();
		}
		return changed;
	}

	function updateSelection() {
		var boxes = Array.prototype.slice.call(panel.querySelectorAll('.wwb-finisher-select:not(:disabled)'));
		var checked = boxes.filter(function (checkbox) { return checkbox.checked; }).length;
		if (selectedCount) selectedCount.textContent = checked + ' of ' + boxes.length + ' selected';
		if (apply) apply.disabled = checked === 0;
		var selectAll = panel.querySelector('.wwb-finisher-select-all');
		if (selectAll) {
			selectAll.checked = boxes.length > 0 && checked === boxes.length;
			selectAll.indeterminate = checked > 0 && checked < boxes.length;
		}
	}

    panel.querySelectorAll('[name="wwb_finisher_mode"]').forEach(function (input) {
        input.addEventListener('change', renderRecommendations);
    });
	var selectAll = panel.querySelector('.wwb-finisher-select-all');
	if (selectAll) {
		selectAll.addEventListener('change', function () {
			panel.querySelectorAll('.wwb-finisher-select:not(:disabled)').forEach(function (checkbox) {
				checkbox.checked = selectAll.checked;
			});
			updateSelection();
		});
	}
	panel.querySelectorAll('.wwb-finisher-select').forEach(function (checkbox) {
		checkbox.addEventListener('change', updateSelection);
	});
	if (apply) {
		apply.addEventListener('click', function () {
			fill(data.packages && data.packages[mode()] ? data.packages[mode()] : {}, true, wwbSeoLive.labels.finisherPending);
		});
	}
	if (restore) {
		restore.addEventListener('click', function () {
			fill(data.snapshot || {}, false, wwbSeoLive.labels.finisherRestored);
			var source = document.querySelector('[name="wwb_seo_change_source"]');
			if (source) source.value = 'restore';
		});
	}
	window.addEventListener('wwb:seo-save-state', function (event) {
		if (!pendingSave || !event.detail || event.detail.state !== 'saved') return;
		if (!event.detail.confirmed) {
			pendingSave = false;
			panel.querySelectorAll('.is-applied').forEach(function (row) { row.classList.remove('is-applied'); });
			if (notice) notice.hidden = true;
			if (apply) apply.textContent = originalApplyLabel;
			return;
		}
		pendingSave = false;
		panel.querySelectorAll('.is-applied').forEach(function (row) { row.classList.remove('is-applied'); });
		if (notice) {
			notice.classList.remove('notice-warning', 'notice-info');
			notice.classList.add('notice-success');
			notice.hidden = false;
		}
		if (noticeText) noticeText.textContent = wwbSeoLive.labels.finisherSaved;
		if (apply) apply.textContent = originalApplyLabel;
	});
	renderRecommendations();
	updateSelection();
}());
