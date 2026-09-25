(function () {
	'use strict';
	function resolve(template, sample, fallback) {
		if (!template.trim()) return fallback;
		return template.replace(/%%(title|sitename|excerpt|date|modified|author|separator)%%/g, function (match, key) {
			return sample[key] || '';
		}).replace(/\s+/g, ' ').trim();
	}
	document.querySelectorAll('.wwb-template-card').forEach(function (card) {
		var sample = {};
		try { sample = JSON.parse(card.dataset.sample || '{}'); } catch (error) { sample = {}; }
		var title = card.querySelector('[data-template-field="title"]');
		var description = card.querySelector('[data-template-field="description"]');
		function render() {
			card.querySelector('[data-preview-title]').textContent = resolve(title.value, sample, sample.title || '');
			card.querySelector('[data-preview-description]').textContent = resolve(description.value, sample, sample.excerpt || '');
		}
		title.addEventListener('input', render);
		description.addEventListener('input', render);
		render();
	});
}());
