/**
 * Small progressive-enhancement helpers for WWB SEO administration pages.
 *
 * @package WWBSEOMA
 */

(function () {
	'use strict';

	var continuation = document.querySelector('#wwb-seo-scan-continue[data-auto-continue="1"]');
	if (!continuation) {
		return;
	}

	window.setTimeout(function () {
		continuation.submit();
	}, 700);
}());
