(function () {
	'use strict';

	function updateCounter(input) {
		var id = input.getAttribute('id');
		if (!id) {
			return;
		}
		var badge = document.querySelector('.wpfh-seo-counter[data-for="' + id + '"]');
		if (!badge) {
			return;
		}
		var max = parseInt(badge.getAttribute('data-max'), 10) || 60;
		var len = input.value.length;
		badge.textContent = len + ' / ' + max;
		badge.classList.remove('is-good', 'is-over');
		if (len > max) {
			badge.classList.add('is-over');
		} else if (len >= Math.floor(max * 0.5)) {
			badge.classList.add('is-good');
		}
	}

	function updateSerpPreview() {
		var titleInput = document.getElementById('wpfh_seo_title');
		var descInput = document.getElementById('wpfh_seo_description');
		var canonInput = document.getElementById('wpfh_seo_canonical');

		var titleOut = document.getElementById('wpfh-seo-preview-title');
		var descOut = document.getElementById('wpfh-seo-preview-desc');
		var urlOut = document.getElementById('wpfh-seo-preview-url');

		if (titleInput && titleOut) {
			titleOut.textContent = titleInput.value.trim() || titleInput.getAttribute('placeholder') || '';
		}
		if (descInput && descOut) {
			descOut.textContent = descInput.value.trim() || descInput.getAttribute('placeholder') || '';
		}
		if (canonInput && urlOut) {
			urlOut.textContent = canonInput.value.trim() || canonInput.getAttribute('placeholder') || '';
		}
	}

	function initMetabox() {
		var liveInputs = document.querySelectorAll('.wpfh-seo-live-input');
		liveInputs.forEach(function (input) {
			updateCounter(input);
			input.addEventListener('input', function () {
				updateCounter(input);
				updateSerpPreview();
			});
		});
	}

	function initMediaPickers() {
		document.addEventListener('click', function (e) {
			var btn = e.target.closest('.wpfh-seo-media-btn');
			if (!btn || !window.wp || !window.wp.media) {
				return;
			}
			e.preventDefault();
			var targetId = btn.getAttribute('data-target');
			var targetInput = document.getElementById(targetId);
			if (!targetInput) {
				return;
			}

			var frame = window.wp.media({
				title: (window.wpfhSeoAdmin && window.wpfhSeoAdmin.i18n.selectImage) || 'Select Image',
				button: {
					text: (window.wpfhSeoAdmin && window.wpfhSeoAdmin.i18n.useImage) || 'Use Image'
				},
				multiple: false
			});

			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				if (attachment && attachment.url) {
					targetInput.value = attachment.url;
				}
			});

			frame.open();
		});
	}

	function initBulkAndAi() {
		document.addEventListener('click', function (e) {
			var saveBtn = e.target.closest('.wpfh-seo-bulk-save-btn');
			if (saveBtn && window.wpfhSeoAdmin) {
				e.preventDefault();
				var row = saveBtn.closest('tr');
				var postId = row.getAttribute('data-post-id');
				var title = row.querySelector('.wpfh-seo-bulk-title').value;
				var desc = row.querySelector('.wpfh-seo-bulk-desc').value;
				var status = row.querySelector('.wpfh-seo-bulk-status');

				status.textContent = window.wpfhSeoAdmin.i18n.saving || 'Saving...';

				var fd = new FormData();
				fd.append('action', 'wpfh_seo_bulk_save');
				fd.append('nonce', window.wpfhSeoAdmin.nonce);
				fd.append('post_id', postId);
				fd.append('title', title);
				fd.append('description', desc);

				fetch(window.wpfhSeoAdmin.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: fd
				})
					.then(function (r) { return r.json(); })
					.then(function (res) {
						status.textContent = res.success ? (res.data.message || 'Saved') : (res.data && res.data.message ? res.data.message : 'Error');
					})
					.catch(function () {
						status.textContent = 'Request failed';
					});
				return;
			}

			var aiBtn = e.target.closest('.wpfh-seo-ai-btn');
			if (aiBtn && window.wpfhSeoAdmin) {
				e.preventDefault();
				var pid = aiBtn.getAttribute('data-post-id');
				var ctx = aiBtn.getAttribute('data-context');
				var statusEl = ctx === 'bulk'
					? aiBtn.closest('tr').querySelector('.wpfh-seo-bulk-status')
					: document.getElementById('wpfh-seo-ai-status');

				if (statusEl) {
					statusEl.textContent = window.wpfhSeoAdmin.i18n.generating || 'Generating...';
				}
				aiBtn.disabled = true;

				var aiFd = new FormData();
				aiFd.append('action', 'wpfh_seo_ai_suggest');
				aiFd.append('nonce', window.wpfhSeoAdmin.nonce);
				aiFd.append('post_id', pid);

				fetch(window.wpfhSeoAdmin.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: aiFd
				})
					.then(function (r) { return r.json(); })
					.then(function (res) {
						aiBtn.disabled = false;
						if (!res.success) {
							if (statusEl) {
								statusEl.textContent = (res.data && res.data.message) ? res.data.message : 'AI request failed';
							}
							return;
						}
						if (ctx === 'bulk') {
							var tr = aiBtn.closest('tr');
							if (res.data.title) {
								tr.querySelector('.wpfh-seo-bulk-title').value = res.data.title;
							}
							if (res.data.description) {
								tr.querySelector('.wpfh-seo-bulk-desc').value = res.data.description;
							}
						} else {
							var tEl = document.getElementById('wpfh_seo_title');
							var dEl = document.getElementById('wpfh_seo_description');
							if (tEl && res.data.title) {
								tEl.value = res.data.title;
								updateCounter(tEl);
							}
							if (dEl && res.data.description) {
								dEl.value = res.data.description;
								updateCounter(dEl);
							}
							updateSerpPreview();
						}
						if (statusEl) {
							statusEl.textContent = 'AI suggestion applied.';
						}
					})
					.catch(function () {
						aiBtn.disabled = false;
						if (statusEl) {
							statusEl.textContent = 'AI request failed.';
						}
					});
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initMetabox();
		initMediaPickers();
		initBulkAndAi();
	});
})();
