(function () {
	'use strict';
	document.querySelectorAll('.wwb-autopilot-review').forEach(function (form) {
		var all = form.querySelector('[data-wwb-select-all]');
		var count = form.querySelector('[data-wwb-selected]');
		var fields = Array.prototype.slice.call(form.querySelectorAll('input[name="fields[]"]'));
		function render() {
			var selected = fields.filter(function (field) { return field.checked; }).length;
			count.textContent = selected + ' / ' + fields.length;
			all.checked = selected === fields.length;
			all.indeterminate = selected > 0 && selected < fields.length;
			var submit = form.querySelector('.button-primary');
			if (submit) submit.disabled = selected === 0;
		}
		all.addEventListener('change', function () { fields.forEach(function (field) { field.checked = all.checked; }); render(); });
		fields.forEach(function (field) { field.addEventListener('change', render); });
		form.addEventListener('submit', function (event) {
			if (!window.confirm(wwbSeoAutopilot.confirmApply)) event.preventDefault();
		});
		render();
	});
	var workspace = document.querySelector('.wwb-autopilot');
	var progress = document.querySelector('[data-wwb-progress]');
	if (!workspace || !progress || workspace.dataset.scanStatus !== 'running') return;
	var completed = false;
	var failures = 0;
	function poll() {
		var body = new URLSearchParams({ action: 'wwb_seo_autopilot_status', nonce: wwbSeoAutopilot.statusNonce });
		fetch(wwbSeoAutopilot.ajaxUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }, body: body.toString() })
			.then(function (response) { return response.json(); })
			.then(function (response) {
				if (!response.success) throw new Error('status');
				failures = 0;
				var state = response.data;
				var percent = Math.max(0, Math.min(100, parseInt(state.percent || 0, 10)));
				progress.querySelector('[data-wwb-progress-percent]').textContent = percent + '%';
				progress.querySelector('[data-wwb-progress-count]').textContent = state.processed + ' ' + wwbSeoAutopilot.of + ' ' + state.total + ' ' + wwbSeoAutopilot.pagesAnalyzed;
				var activity = progress.querySelector('[data-wwb-progress-activity]');
				if (activity) activity.textContent = wwbSeoAutopilot.lastActivity + ' ' + state.updated + ' UTC';
				var connection = progress.querySelector('[data-wwb-progress-connection]');
				if (connection) { connection.hidden = true; connection.textContent = ''; }
				var track = progress.querySelector('.track');
				track.setAttribute('aria-valuenow', percent);
				track.querySelector('i').style.width = percent + '%';
				if (state.status === 'complete' && !completed) {
					completed = true;
					progress.querySelector('[data-wwb-progress-label]').textContent = wwbSeoAutopilot.complete;
					window.setTimeout(function () { window.location.reload(); }, 900);
					return;
				}
				if (state.status === 'running') window.setTimeout(poll, 1800);
			})
			.catch(function () {
				failures += 1;
				var connection = progress.querySelector('[data-wwb-progress-connection]');
				if (connection && failures >= 2) { connection.textContent = wwbSeoAutopilot.connectionIssue; connection.hidden = false; }
				window.setTimeout(poll, 5000);
			});
	}
	window.setTimeout(poll, 500);
}());
