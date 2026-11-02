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

    var root = document.querySelector('.wwb-seo-v4-editor');
    if (!root || typeof wwbSeoLive === 'undefined') {
        return;
    }

    var weights = {
		'meta.title_length': 0,
        'meta.description': 15,
		'meta.description_length': 0,
        'content.single_h1': 15,
        'content.descriptive_h1': 10,
		'content.depth': 0,
        'images.alt': 10,
		'links.internal': 0,
		'focus.present': 0,
        'focus.in_title': 8,
        'focus.in_content': 7
    };
    var weakHeadings = [
        'home', 'welcome', 'welcome to', 'start', 'hello',
        'hjem', 'velkommen', 'forside', 'startside',
        'willkommen', 'accueil', 'bienvenue', 'inicio',
        'welkom', 'hem', 'välkommen', 'hjemmeside'
    ];
	var timer = null;
	var lastEditorFingerprint = '';
	var baselineFingerprint = null;
	var controlBaseline = new WeakMap();
	var currentSaveState = 'saved';
	var baselineTimer = null;
	var baselineCandidate = null;
	var baselineStableReads = 0;
	var baselineStartedAt = Date.now();
	var interactionStarted = false;
	var wasSaving = false;
	var saveState = root.querySelector('.wwb-save-state');
	var saveStateIcon = saveState ? saveState.querySelector('.wwb-save-state-icon') : null;
	var saveStateTitle = saveState ? saveState.querySelector('strong') : null;
	var saveStateDetail = saveState ? saveState.querySelector('small') : null;
	var saveStateAction = saveState ? saveState.querySelector('.wwb-save-state-action') : null;

	function updateStickyStack() {
		if (!saveState) return;
		root.style.setProperty('--wwb-save-state-stack-height', Math.ceil(saveState.getBoundingClientRect().height + 8) + 'px');
	}
	updateStickyStack();
	if (saveState && typeof window.ResizeObserver === 'function') {
		new window.ResizeObserver(updateStickyStack).observe(saveState);
	} else {
		window.addEventListener('resize', updateStickyStack);
	}

    function field(name) {
        return root.querySelector('[name="wwb_seo[' + name + ']"]');
    }

    function editorTitle() {
        try {
            if (window.wp && wp.data) {
                var editor = wp.data.select('core/editor');
                if (editor && editor.getEditedPostAttribute) {
                    return String(editor.getEditedPostAttribute('title') || '');
                }
            }
        } catch (error) {}
        var classic = document.querySelector('#title');
        return classic ? classic.value : '';
    }

	function editorContent() {
        try {
            if (window.wp && wp.data) {
                var editor = wp.data.select('core/editor');
                if (editor && editor.getEditedPostContent) {
                    return String(editor.getEditedPostContent() || '');
                }
            }
        } catch (error) {}
        if (window.tinymce && tinymce.get('content')) {
            return tinymce.get('content').getContent();
        }
        var classic = document.querySelector('#content');
		return classic ? classic.value : '';
	}

	function savableControls() {
		return Array.prototype.slice.call(root.querySelectorAll('[name^="wwb_seo["], [name^="wwb_schema["]'));
	}

	function controlValue(control) {
		if (control.type === 'checkbox' || control.type === 'radio') {
			return control.checked ? String(control.value || '1') : '';
		}
		return String(control.value || '');
	}

	function pageFingerprint() {
		var values = savableControls().map(function (control, index) {
			return index + ':' + control.name + ':' + controlValue(control);
		});
		values.push('post-title:' + editorTitle());
		values.push('post-content:' + editorContent());
		return values.join('\n');
	}

	function isDirty() {
		return baselineFingerprint !== null && pageFingerprint() !== baselineFingerprint;
	}

	function wordpressSaveButton() {
		var selectors = [
			'.editor-post-publish-button',
			'.editor-post-publish-button__button',
			'.editor-post-publish-panel__toggle',
			'#publish',
			'#save-post'
		];
		for (var index = 0; index < selectors.length; index++) {
			var button = document.querySelector(selectors[index]);
			if (button && !button.disabled) return button;
		}
		return null;
	}

	function updateSaveButtonHighlight(active) {
		document.querySelectorAll('.wwb-seo-update-needed').forEach(function (button) {
			button.classList.remove('wwb-seo-update-needed');
		});
		var button = active ? wordpressSaveButton() : null;
		if (button) button.classList.add('wwb-seo-update-needed');
	}

	function announceSaveState(state, justSaved) {
		if (!saveState || !saveStateTitle || !saveStateDetail) return;
		if (currentSaveState === state && !justSaved) return;
		currentSaveState = state;
		saveState.dataset.state = state;
		if (saveStateIcon) {
			saveStateIcon.classList.remove('dashicons-saved', 'dashicons-warning', 'dashicons-update', 'dashicons-dismiss');
			saveStateIcon.classList.add(state === 'saving' ? 'dashicons-update' : (state === 'unsaved' ? 'dashicons-warning' : (state === 'error' ? 'dashicons-dismiss' : 'dashicons-saved')));
		}
		root.classList.toggle('has-unsaved-changes', state === 'unsaved' || state === 'error');
		if (state === 'saving') {
			saveStateTitle.textContent = wwbSeoLive.labels.saving;
			saveStateDetail.textContent = wwbSeoLive.labels.savingDetail;
		} else if (state === 'unsaved') {
			saveStateTitle.textContent = wwbSeoLive.labels.unsaved;
			saveStateDetail.textContent = wwbSeoLive.labels.unsavedDetail;
		} else if (state === 'error') {
			saveStateTitle.textContent = wwbSeoLive.labels.saveFailed;
			saveStateDetail.textContent = wwbSeoLive.labels.saveFailedDetail;
		} else {
			saveStateTitle.textContent = justSaved ? wwbSeoLive.labels.justSaved : wwbSeoLive.labels.allSaved;
			saveStateDetail.textContent = wwbSeoLive.labels.savedDetail;
		}
		if (saveStateAction) {
			saveStateAction.hidden = state !== 'unsaved' && state !== 'error';
			saveStateAction.textContent = wwbSeoLive.labels.goToSave;
		}
		updateStickyStack();
		updateSaveButtonHighlight(state === 'unsaved' || state === 'error');
		window.dispatchEvent(new CustomEvent('wwb:seo-save-state', { detail: { state: state, confirmed: Boolean(justSaved) } }));
	}

	function markModifiedControl(control) {
		var wrapper = control.closest('.wwb-field, .wwb-schema-field');
		if (!wrapper || !controlBaseline.has(control)) return;
		wrapper.classList.toggle('is-modified', controlValue(control) !== controlBaseline.get(control));
	}

	function refreshSaveState() {
		if (!interactionStarted || baselineFingerprint === null || currentSaveState === 'saving') return;
		announceSaveState(isDirty() ? 'unsaved' : 'saved', false);
	}

	function queueSaveStateRefresh() {
		window.setTimeout(refreshSaveState, 0);
	}

	function confirmSaved() {
		baselineFingerprint = pageFingerprint();
		savableControls().forEach(function (control) {
			controlBaseline.set(control, controlValue(control));
		});
		root.querySelectorAll('.is-modified').forEach(function (wrapper) {
			wrapper.classList.remove('is-modified');
		});
		interactionStarted = false;
		announceSaveState('saved', true);
	}

	function initializeSaveState() {
		savableControls().forEach(function (control) {
			controlBaseline.set(control, controlValue(control));
		});
		baselineFingerprint = pageFingerprint();
		announceSaveState('saved', root.dataset.justSaved === '1');
	}

	function initializeSaveStateWhenReady() {
		var fingerprint = pageFingerprint();
		if (fingerprint === baselineCandidate) {
			baselineStableReads++;
		} else {
			baselineCandidate = fingerprint;
			baselineStableReads = 0;
		}
		if (Date.now() - baselineStartedAt >= 1500 && baselineStableReads >= 3) {
			window.clearInterval(baselineTimer);
			initializeSaveState();
		}
	}

	window.wwbSeoSaveState = {
		isDirty: isDirty,
		refresh: function () {
			interactionStarted = true;
			queueSaveStateRefresh();
		},
		confirmSaved: confirmSaved
	};

    function text(value) {
        return String(value || '').trim();
    }

    function analyze() {
        var seoTitle = text(field('title') && field('title').value);
        var title = seoTitle || text(editorTitle()) || wwbSeoLive.siteName;
        var description = text(field('description') && field('description').value);
        var focus = text(field('focus_keyword') && field('focus_keyword').value).toLocaleLowerCase();
        var content = editorContent();
        var documentNode = new DOMParser().parseFromString(content, 'text/html');
        var plain = text(documentNode.body.textContent).toLocaleLowerCase();
        var words = plain ? plain.split(/\s+/u).filter(Boolean).length : 0;
        var headings = Array.prototype.slice.call(documentNode.querySelectorAll('h1'));
        var firstHeading = headings.length ? text(headings[0].textContent).toLocaleLowerCase() : '';
        var images = Array.prototype.slice.call(documentNode.querySelectorAll('img'));
        var missingAlt = images.filter(function (image) {
            return !image.hasAttribute('alt') || !text(image.getAttribute('alt'));
        }).length;
        var internalLinks = Array.prototype.slice.call(documentNode.querySelectorAll('a[href]')).filter(function (link) {
            try {
                var target = new URL(link.getAttribute('href'), wwbSeoLive.homeUrl);
                return target.host === new URL(wwbSeoLive.homeUrl).host;
            } catch (error) {
                return false;
            }
        }).length;
        var checks = {
            'meta.title_length': [title.length >= 35 && title.length <= 60, title.length],
			'meta.description': [description.length > 0, description.length],
			'meta.description_length': [description.length === 0 || (description.length >= 120 && description.length <= 160), description.length],
            'content.single_h1': [headings.length === 1, headings.length],
            'content.descriptive_h1': [firstHeading !== '' && weakHeadings.indexOf(firstHeading) === -1, firstHeading],
            'content.depth': [words >= 250, words],
            'images.alt': [missingAlt === 0, missingAlt],
            'links.internal': [internalLinks > 0, internalLinks],
            'focus.present': [focus !== '', focus],
            'focus.in_title': [focus === '' || title.toLocaleLowerCase().indexOf(focus) !== -1, focus],
            'focus.in_content': [focus === '' || plain.indexOf(focus) !== -1, focus]
        };
        return { title: title, description: description, checks: checks };
    }

    function score(checks) {
        var earned = 0;
        var possible = 0;
        Object.keys(checks).forEach(function (id) {
            var weight = weights[id] || 1;
            possible += weight;
            if (checks[id][0]) {
                earned += weight;
            }
        });
        return possible ? Math.round((earned / possible) * 100) : 0;
    }

    function presentation(value) {
        if (value >= 80) {
            return [wwbSeoLive.labels.good, '#16833b'];
        }
        if (value >= 50) {
            return [wwbSeoLive.labels.improve, '#b26200'];
        }
        return [wwbSeoLive.labels.poor, '#c62828'];
    }

	function setAreaStatus(area, label, state) {
		var status = root.querySelector('[data-wwb-area-status="' + area + '"]');
		if (!status) return;
		status.textContent = label;
		var card = status.closest('.wwb-editor-status');
		if (card) card.dataset.state = state;
	}

	function setText(selector, value) {
		var element = root.querySelector(selector);
		if (element) element.textContent = value;
		return element;
	}

	function updateReadiness(result, value, style) {
		var readinessScore = root.querySelector('[data-wwb-readiness-score]');
		var readinessLabel = root.querySelector('[data-wwb-readiness-label]');
		var readinessCard = root.querySelector('.wwb-readiness-score');
		if (readinessScore) readinessScore.textContent = value;
		if (readinessLabel) readinessLabel.textContent = style[0];
		if (readinessCard) readinessCard.style.setProperty('--wwb-score-color', style[1]);

		var searchReady = result.title.length > 0 && result.description.length > 0;
		var socialReady = text(field('og_image') && field('og_image').value) !== '';
		var schemaType = field('schema_type');
		var schemaReady = Boolean(schemaType && schemaType.value && !root.querySelector('.wwb-schema-status.is-incomplete'));
		var linkCount = parseInt(text(root.querySelector('.wwb-link-count') && root.querySelector('.wwb-link-count').textContent), 10) || 0;
		setAreaStatus('search', searchReady ? wwbSeoLive.labels.ready : wwbSeoLive.labels.incomplete, searchReady ? 'ready' : 'attention');
		setAreaStatus('social', socialReady ? wwbSeoLive.labels.ready : wwbSeoLive.labels.optional, socialReady ? 'ready' : 'optional');
		setAreaStatus('schema', schemaReady ? wwbSeoLive.labels.ready : wwbSeoLive.labels.incomplete, schemaReady ? 'ready' : 'attention');
		setAreaStatus('links', linkCount > 0 ? linkCount + ' ' + wwbSeoLive.labels.suggestions : wwbSeoLive.labels.noSuggestions, linkCount > 0 ? 'opportunity' : 'ready');
	}

    function updateCounters() {
        root.querySelectorAll('.wwb-field').forEach(function (wrapper) {
            var control = wrapper.querySelector('input,textarea');
            var counter = wrapper.querySelector('.wwb-char-count');
            if (!control || !counter) {
                return;
            }
            var maximum = parseInt(control.getAttribute('maxlength') || '0', 10);
            if (!maximum && ['title', 'description'].indexOf(wrapper.dataset.field) === -1) {
                counter.textContent = '';
                return;
            }
            counter.textContent = control.value.length + (maximum ? ' / ' + maximum : '');
            counter.classList.toggle('is-over', Boolean(maximum && control.value.length > maximum));
        });
    }

    function safeImage(value) {
        try {
            var parsed = new URL(value);
            return ['http:', 'https:'].indexOf(parsed.protocol) !== -1 ? parsed.href : '';
        } catch (error) {
            return '';
        }
    }

    function render() {
        var result = analyze();
        var value = score(result.checks);
        var style = presentation(value);
		var ring = root.querySelector('.wwb-score-ring');
		setText('.wwb-score-value', value);
		setText('.wwb-score-label', style[0]);
		if (ring) ring.style.setProperty('--wwb-score-color', style[1]);
		updateReadiness(result, value, style);

        Object.keys(result.checks).forEach(function (id) {
            var row = root.querySelector('[data-check-id="' + id + '"]');
            if (!row) {
                return;
            }
            var passed = result.checks[id][0];
            row.classList.toggle('is-passed', passed);
            row.classList.toggle('is-failed', !passed);
			var symbol = row.querySelector('.wwb-check-symbol');
			var message = row.querySelector('.wwb-check-message');
			var observed = row.querySelector('.wwb-check-observed');
			if (symbol) symbol.textContent = passed ? '✓' : '•';
			if (message) message.textContent = passed ? wwbSeoLive.labels.passed : row.dataset.recommendation;
			if (observed) observed.textContent = String(result.checks[id][1]);
        });

		setText('.wwb-preview-title', result.title);
		var previewDescription = setText('.wwb-preview-description', result.description || wwbSeoLive.labels.descriptionPlaceholder);
		if (previewDescription) previewDescription.setAttribute('title', result.description || '');
		setText('.wwb-preview-url', root.dataset.postUrl || wwbSeoLive.postUrl);
        var socialTitle = text(field('og_title') && field('og_title').value) || result.title;
        var socialDescription = text(field('og_description') && field('og_description').value) || result.description;
		setText('.wwb-social-title', socialTitle);
		setText('.wwb-social-description', socialDescription);
        var image = root.querySelector('.wwb-social-image');
        var imageUrl = safeImage(text(field('og_image') && field('og_image').value));
		if (image) {
			image.hidden = imageUrl === '';
			if (imageUrl) image.src = imageUrl;
			else image.removeAttribute('src');
        }
        updateCounters();
    }

    function schedule() {
        window.clearTimeout(timer);
        timer = window.setTimeout(render, 180);
    }

	root.addEventListener('input', function (event) {
		schedule();
		if (event.target.matches('[name^="wwb_seo["], [name^="wwb_schema["]')) {
			markModifiedControl(event.target);
			if (event.isTrusted) {
				interactionStarted = true;
				queueSaveStateRefresh();
			}
		}
	});
	root.addEventListener('change', function (event) {
		schedule();
		if (event.target.matches('[name^="wwb_seo["], [name^="wwb_schema["]')) {
			markModifiedControl(event.target);
			if (event.isTrusted) {
				interactionStarted = true;
				queueSaveStateRefresh();
			}
		}
	});
    root.addEventListener('click', function (event) {
        var button = event.target.closest('[data-wwb-copy-url], [data-wwb-copy-text]');
        if (!button) return;
		var text = button.dataset.wwbCopyText || button.dataset.wwbCopyUrl;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                var original = button.textContent;
                button.textContent = wwbSeoLive.labels.copied;
                window.setTimeout(function () { button.textContent = original; }, 1400);
            });
        }
    });
	document.addEventListener('input', function (event) {
		if (event.isTrusted && event.target && ['title', 'content'].indexOf(event.target.id) !== -1) {
			interactionStarted = true;
			schedule();
			queueSaveStateRefresh();
		}
	});
	if (saveStateAction) {
		saveStateAction.addEventListener('click', function () {
			var button = wordpressSaveButton();
			if (!button) return;
			button.scrollIntoView({ behavior: 'smooth', block: 'center' });
			button.focus({ preventScroll: true });
		});
	}
	var postForm = document.querySelector('#post');
	if (postForm) {
		postForm.addEventListener('submit', function () {
			if (isDirty()) announceSaveState('saving', false);
		});
	}
    root.querySelectorAll('[data-wwb-device]').forEach(function (button) {
        button.addEventListener('click', function () {
            root.querySelectorAll('[data-wwb-device]').forEach(function (item) {
                item.classList.toggle('is-active', item === button);
            });
            root.querySelector('.wwb-serp-preview').dataset.device = button.dataset.wwbDevice;
        });
    });
	function activatePanel(panelName, moveFocus) {
		var requested = root.querySelector('[data-wwb-panel="' + panelName + '"]');
		if (!requested) return;
		root.querySelectorAll('[data-wwb-panel]').forEach(function (panel) {
			panel.hidden = panel !== requested;
		});
		root.querySelectorAll('[data-wwb-tab]').forEach(function (tab) {
			var active = tab.dataset.wwbTab === panelName;
			tab.setAttribute('aria-selected', active ? 'true' : 'false');
			tab.tabIndex = active ? 0 : -1;
			if (active && moveFocus) tab.focus();
		});
		try { window.sessionStorage.setItem('wwbSeoEditorPanel', panelName); } catch (error) {}
	}
	root.querySelectorAll('[data-wwb-tab]').forEach(function (tab, index, tabs) {
		tab.addEventListener('click', function () { activatePanel(tab.dataset.wwbTab, false); });
		tab.addEventListener('keydown', function (event) {
			if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight' && event.key !== 'Home' && event.key !== 'End') return;
			event.preventDefault();
			var next = event.key === 'Home' ? 0 : (event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length);
			activatePanel(tabs[next].dataset.wwbTab, true);
		});
	});
	root.querySelectorAll('[data-wwb-open-panel]').forEach(function (button) {
		button.addEventListener('click', function () {
			activatePanel(button.dataset.wwbOpenPanel, false);
			root.querySelector('.wwb-editor-tabs').scrollIntoView({ behavior: 'smooth', block: 'start' });
		});
	});
	try {
		var rememberedPanel = window.sessionStorage.getItem('wwbSeoEditorPanel');
		if (rememberedPanel) activatePanel(rememberedPanel, false);
	} catch (error) {}
	if (window.wp && wp.data && wp.data.subscribe) {
		wp.data.subscribe(function () {
			var fingerprint = editorTitle() + '\n' + editorContent();
			if (fingerprint !== lastEditorFingerprint) {
				lastEditorFingerprint = fingerprint;
				schedule();
			}
			try {
				var editor = wp.data.select('core/editor');
				var autosaving = Boolean(editor && editor.isAutosavingPost && editor.isAutosavingPost());
				var saving = Boolean(editor && editor.isSavingPost && editor.isSavingPost() && !autosaving);
				if (saving && isDirty()) {
					wasSaving = true;
					announceSaveState('saving', false);
				} else if (wasSaving && !saving) {
					wasSaving = false;
					var failed = Boolean(editor && editor.didPostSaveRequestFail && editor.didPostSaveRequestFail());
					if (failed) announceSaveState('error', false);
					else if (editor && editor.isEditedPostDirty && editor.isEditedPostDirty()) announceSaveState('unsaved', false);
					else confirmSaved();
				}
			} catch (error) {}
		});
	}
    if (window.tinymce) {
        document.addEventListener('tinymce-editor-init', function (event) {
			if (event.detail && event.detail.editor) {
				event.detail.editor.on('input change undo redo', function () {
					schedule();
					queueSaveStateRefresh();
				});
			}
		});
	}
	try {
		render();
	} catch (error) {
		// Preserve the server-rendered editor if another plugin replaces an
		// optional live-preview element.
		activatePanel('overview', false);
		root.classList.add('wwb-live-preview-degraded');
	}
	baselineTimer = window.setInterval(initializeSaveStateWhenReady, 250);
	initializeSaveStateWhenReady();
}());
