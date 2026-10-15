/** WWB SEO Master page-list quick optimizer. */
(function () {
    'use strict';
    if (!window.wwbSeoQuickOptimizer) return;
    var config = window.wwbSeoQuickOptimizer;

    function escapeHtml(value) {
        var node = document.createElement('span');
        node.textContent = String(value || '');
        return node.innerHTML;
    }

    async function request(action, postId) {
        var body = new URLSearchParams({ action: action, nonce: config.nonce, post_id: postId });
        var response = await fetch(config.ajaxUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: body });
        var payload = await response.json();
        if (!response.ok || !payload.success) throw new Error(payload.data && payload.data.message ? payload.data.message : config.failed);
        return payload.data;
    }

    function setBusy(root, button, label) {
        root.classList.add('is-busy');
        button.disabled = true;
        button.textContent = label;
    }

    function clearBusy(root) {
        root.classList.remove('is-busy');
    }

    function updateVisibleScore(root, score) {
        var badge = root.querySelector('.wwb-seo-list-score');
        var value = badge ? badge.querySelector('strong') : null;
        score = Number(score);
        if (!badge || !value || !Number.isFinite(score)) return;
        value.textContent = score;
        badge.classList.remove('is-good', 'is-review', 'is-poor');
        badge.classList.add(score >= 80 ? 'is-good' : (score >= 50 ? 'is-review' : 'is-poor'));
        badge.setAttribute('aria-label', config.scoreLabel.replace('%d', score));
    }

	function reviewMarkup(data) {
		if (!Number(data.remaining)) return '<small class="wwb-seo-quick-complete">' + escapeHtml(config.allPassed) + '</small>';
		var reasons = Array.isArray(data.reasons) && data.reasons.length ? '<ul>' + data.reasons.map(function (reason) { return '<li>' + escapeHtml(reason) + '</li>'; }).join('') + '</ul>' : '';
		var link = data.editUrl ? '<a class="button-link" href="' + escapeHtml(data.editUrl) + '">' + escapeHtml(config.reviewContent) + '</a>' : '';
		return '<div class="wwb-seo-quick-review"><strong>' + escapeHtml(config.needsReview) + '</strong><span>' + escapeHtml(data.remainingSummary) + '</span>' + reasons + link + '</div>';
	}

    document.addEventListener('click', async function (event) {
        var button = event.target.closest('.wwb-seo-quick button');
        if (!button) return;
        event.preventDefault();
        var root = button.closest('.wwb-seo-quick');
        var output = root.querySelector('.wwb-seo-quick-result');
        var postId = root.dataset.postId;
        try {
            if (button.classList.contains('wwb-seo-quick-analyze')) {
                setBusy(root, button, config.analyzing);
                var analysis = await request('wwb_seo_quick_analyze', postId);
                updateVisibleScore(root, analysis.current);
                var action = analysis.canImprove ? '<button type="button" class="button button-primary button-small wwb-seo-quick-apply">' + escapeHtml(config.improve) + '</button>' : (Number(analysis.remaining) ? '<small>' + escapeHtml(config.noAutomatic) + '</small>' : '<small>' + escapeHtml(config.noChange) + '</small>');
                output.innerHTML = '<div class="wwb-seo-quick-scores"><span>' + escapeHtml(config.current) + ' <strong>' + Number(analysis.current) + '</strong></span><i aria-hidden="true">→</i><span>' + escapeHtml(config.estimated) + ' <strong>' + Number(analysis.potential) + '</strong></span></div>' + action + reviewMarkup(analysis);
                button.hidden = true;
            } else if (button.classList.contains('wwb-seo-quick-apply')) {
                setBusy(root, button, config.improving);
                var applied = await request('wwb_seo_quick_apply', postId);
                updateVisibleScore(root, applied.current);
                output.innerHTML = '<div class="wwb-seo-quick-success"><strong>✓ ' + escapeHtml(config.done) + '</strong><span>' + Number(applied.previous) + ' → ' + Number(applied.current) + '</span></div>' + (applied.canUndo ? '<button type="button" class="button-link wwb-seo-quick-undo">' + escapeHtml(config.undo) + '</button>' : '') + reviewMarkup(applied);
            } else if (button.classList.contains('wwb-seo-quick-undo')) {
                setBusy(root, button, config.undoing);
                var restored = await request('wwb_seo_quick_undo', postId);
                updateVisibleScore(root, restored.current);
                output.innerHTML = '<span class="wwb-seo-quick-restored">' + escapeHtml(config.current) + ' <strong>' + Number(restored.current) + '</strong></span> <button type="button" class="button button-small wwb-seo-quick-analyze">' + escapeHtml(config.analyze) + '</button>';
            }
        } catch (error) {
            output.innerHTML = '<span class="wwb-seo-quick-error">' + escapeHtml(error.message || config.failed) + '</span>';
            button.disabled = false;
            button.hidden = false;
            button.textContent = button.classList.contains('wwb-seo-quick-analyze') ? config.analyze : (button.classList.contains('wwb-seo-quick-undo') ? config.undo : config.improve);
        } finally {
            clearBusy(root);
        }
    });
}());
