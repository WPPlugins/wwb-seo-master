(function () {
	'use strict';
	var form = document.querySelector('.wwb-bulk-form');
	if (!form) return;
	var all = form.querySelector('.wwb-select-all');
	var rows = Array.prototype.slice.call(form.querySelectorAll('input[name="post_ids[]"]'));
	var count = form.querySelector('.wwb-selected-count');
	function update() {
		var selected = rows.filter(function (box) { return box.checked; }).length;
		count.textContent = selected === 1 ? wwbSeoPortfolio.selectedOne : (selected > 1 ? wwbSeoPortfolio.selectedMany.replace('%d', selected) : '');
		all.checked = selected > 0 && selected === rows.length;
		all.indeterminate = selected > 0 && selected < rows.length;
	}
	all.addEventListener('change', function () { rows.forEach(function (box) { box.checked = all.checked; }); update(); });
	rows.forEach(function (box) { box.addEventListener('change', update); });
})();
