/**
 * WWB SEO Master
 *
 * @package WWB_SEO_Master
 */
(function () {
	'use strict';
	var panel = document.querySelector('.wwb-seo-revisions');
	if (!panel || !window.wwbSeoRevisions) return;
	panel.addEventListener('click', async function (event) {
		var button = event.target.closest('.wwb-seo-revision-restore');
		if (!button) return;
		if (!window.confirm(wwbSeoRevisions.confirmRestore)) return;
		button.disabled = true;
		var status = panel.querySelector('.wwb-seo-revision-status');
		if (status) status.textContent = wwbSeoRevisions.restoring;
		try {
			var body = new URLSearchParams({
				action: 'wwb_seo_restore_revision',
				nonce: wwbSeoRevisions.nonce,
				post_id: wwbSeoRevisions.postId,
				revision_id: button.dataset.revisionId
			});
			var response = await fetch(wwbSeoRevisions.ajaxUrl, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'}, body: body});
			var json = await response.json();
			if (!response.ok || !json.success) throw new Error(json && json.data && json.data.message ? json.data.message : wwbSeoRevisions.failed);
			window.location.reload();
		} catch (error) {
			button.disabled = false;
			if (status) status.textContent = error.message || wwbSeoRevisions.failed;
		}
	});
}());
