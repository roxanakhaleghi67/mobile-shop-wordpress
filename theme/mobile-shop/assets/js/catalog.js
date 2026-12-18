/**
 * Mobile Shop — نسخهٔ ۲: جست‌وجوی زنده و کنترل‌های کاتالوگ.
 * وانیلا، بدون وابستگی، با پشتیبانی کامل کیبورد.
 */
(function () {
	'use strict';

	var cfg = window.MS_SEARCH || {};

	/* ------------------------- جست‌وجوی لحظه‌ای ------------------------- */
	function initLiveSearch() {
		var input = document.querySelector('[data-ms-search-input]');
		if (!input || !cfg.url) {
			return;
		}
		var form = input.closest('form');
		var box = document.getElementById('ms-suggest');
		var clear = document.querySelector('[data-ms-search-clear]');
		if (!box) {
			return;
		}

		var timer = null;
		var controller = null;
		var items = [];
		var active = -1;
		var cache = {};

		function setExpanded(state) {
			input.setAttribute('aria-expanded', state ? 'true' : 'false');
		}

		function close() {
			box.hidden = true;
			box.innerHTML = '';
			items = [];
			active = -1;
			setExpanded(false);
		}

		function escapeHtml(str) {
			var d = document.createElement('div');
			d.textContent = str == null ? '' : String(str);
			return d.innerHTML;
		}

		function highlight(next) {
			var nodes = box.querySelectorAll('.ms-suggest__item');
			if (!nodes.length) {
				return;
			}
			active = (next + nodes.length) % nodes.length;
			for (var i = 0; i < nodes.length; i++) {
				nodes[i].classList.toggle('is-active', i === active);
			}
			if (nodes[active]) {
				nodes[active].scrollIntoView({ block: 'nearest' });
			}
		}

		function render(data, term) {
			items = data.items || [];
			box.innerHTML = '';

			if (!items.length) {
				box.innerHTML = '<div class="ms-suggest__state">' + escapeHtml(cfg.empty || '') + '</div>';
			} else {
				items.forEach(function (item, index) {
					var a = document.createElement('a');
					a.className = 'ms-suggest__item';
					a.href = item.url;
					a.setAttribute('role', 'option');
					a.dataset.index = index;
					a.innerHTML =
						'<img class="ms-suggest__thumb" src="' + escapeHtml(item.thumb) + '" alt="" width="46" height="46" loading="lazy">' +
						'<span class="ms-suggest__body">' +
							'<span class="ms-suggest__title">' + escapeHtml(item.title) + '</span>' +
							'<span class="ms-suggest__meta">' +
								'<span class="ms-suggest__price">' + escapeHtml(item.price) + '</span>' +
								(item.category ? '<span>· ' + escapeHtml(item.category) + '</span>' : '') +
								'<span>' + escapeHtml(item.in_stock ? (cfg.in_stock || '') : (cfg.no_stock || '')) + '</span>' +
							'</span>' +
						'</span>';
					box.appendChild(a);
				});
			}

			var searchUrl = (form ? form.getAttribute('action') : window.location.pathname) +
				'?s=' + encodeURIComponent(term) + '&post_type=product';
			var all = document.createElement('a');
			all.className = 'ms-suggest__all';
			all.href = searchUrl;
			all.textContent = (data.more_label || cfg.all || '') + (data.total ? ' (' + data.total + ')' : '');
			box.appendChild(all);

			box.hidden = false;
			setExpanded(true);
		}

		function search(term) {
			if (cache[term]) {
				render(cache[term], term);
				return;
			}
			if (controller) {
				controller.abort();
			}
			controller = new AbortController();
			box.innerHTML = '<div class="ms-suggest__state">' + escapeHtml(cfg.loading || '') + '</div>';
			box.hidden = false;
			setExpanded(true);

			var url = cfg.url + '?action=' + encodeURIComponent(cfg.action || 'ms_live_search') +
				'&q=' + encodeURIComponent(term);

			fetch(url, { credentials: 'same-origin', signal: controller.signal })
				.then(function (r) { return r.json(); })
				.then(function (json) {
					if (!json || !json.success) {
						close();
						return;
					}
					cache[term] = json.data;
					render(json.data, term);
				})
				.catch(function () { /* لغو درخواست یا قطع شبکه: بی‌صدا رد می‌شویم */ });
		}

		input.addEventListener('input', function () {
			var term = input.value.trim();
			if (clear) {
				clear.hidden = !term;
			}
			clearTimeout(timer);
			if (term.length < 2) {
				close();
				return;
			}
			timer = setTimeout(function () { search(term); }, 220);
		});

		input.addEventListener('keydown', function (e) {
			if (box.hidden) {
				return;
			}
			if (e.key === 'ArrowDown') {
				e.preventDefault();
				highlight(active + 1);
			} else if (e.key === 'ArrowUp') {
				e.preventDefault();
				highlight(active - 1);
			} else if (e.key === 'Escape') {
				close();
			} else if (e.key === 'Enter' && active >= 0) {
				var node = box.querySelectorAll('.ms-suggest__item')[active];
				if (node) {
					e.preventDefault();
					window.location.href = node.href;
				}
			}
		});

		document.addEventListener('click', function (e) {
			if (!box.contains(e.target) && e.target !== input) {
				close();
			}
		});

		document.addEventListener('focusin', function (e) {
			if (form && !form.contains(e.target) && !box.contains(e.target)) {
				close();
			}
		});

		if (clear) {
			clear.addEventListener('click', function () {
				input.value = '';
				clear.hidden = true;
				close();
				input.focus();
			});
		}

		// دکمهٔ «/» برای رسیدن سریع به جست‌وجو.
		document.addEventListener('keydown', function (e) {
			if (e.key === '/' && document.activeElement !== input && !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) {
				e.preventDefault();
				input.focus();
			}
		});
	}

	/* ------------------------ کنترل‌های کاتالوگ ------------------------ */
	function initCatalogControls() {
		var toggle = document.querySelector('[data-ms-filters]');
		var panel = document.getElementById('ms-filters');
		if (toggle && panel) {
			toggle.addEventListener('click', function () {
				var open = panel.hasAttribute('hidden');
				if (open) {
					panel.removeAttribute('hidden');
				} else {
					panel.setAttribute('hidden', '');
				}
				toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		}

		document.querySelectorAll('.ms-bottomnav__link--search').forEach(function (link) {
			link.addEventListener('click', function (e) {
				var input = document.getElementById('ms-search-input');
				if (input) {
					e.preventDefault();
					input.scrollIntoView({ behavior: 'smooth', block: 'center' });
					input.focus();
				}
			});
		});

		document.querySelectorAll('[data-ms-autosubmit]').forEach(function (el) {
			el.addEventListener('change', function () {
				var form = el.closest('form');
				if (form) {
					form.submit();
				}
			});
		});
	}

	/* ----------------------------- ظاهر شدن نرم ----------------------------- */
	function initReveal() {
		if (!('IntersectionObserver' in window)) {
			return;
		}
		if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			return;
		}
		var targets = document.querySelectorAll('.ms-section, .ms-cats__item, .ms-cat-card, .ms-hero__content');
		if (!targets.length) {
			return;
		}
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					entry.target.classList.add('is-in');
					io.unobserve(entry.target);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

		targets.forEach(function (el) {
			el.classList.add('ms-reveal');
			io.observe(el);
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initLiveSearch();
		initCatalogControls();
		initReveal();
	});
})();