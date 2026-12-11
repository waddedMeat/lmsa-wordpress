/**
 * Brings the home page's events and results up to date on saved copies of the page.
 *
 * Reads the small file WordPress refreshes every hour (see inc/live.php) and redraws the
 * "Next up" strip, the event cards and the results list when they changed. Events that are over
 * are hidden straight away, even if the file can't be read.
 */
(function () {
	'use strict';

	var cfg = window.lmsaLive;
	if (!cfg || !window.fetch || !document.querySelector || !Array.isArray) {
		return;
	}
	var grid = document.querySelector('[data-lmsa-live="events"]');
	var next = document.querySelector('[data-lmsa-live="next"]');
	var results = document.querySelector('[data-lmsa-live="results"]');
	if (!grid && !next && !results) {
		return;
	}

	var now = Date.now() / 1000;
	var limit = (grid && parseInt(grid.getAttribute('data-limit'), 10)) || 4;
	var toArray = function (list) { return Array.prototype.slice.call(list); };
	var safeUrl = function (url) { return typeof url === 'string' && /^(https?:)?\//i.test(url) ? url : ''; };
	var isText = function (value) { return typeof value === 'string'; };
	var idsOf = function (nodes) { return nodes.map(function (n) { return n.getAttribute('data-live-id'); }).join(','); };
	var cards = function () { return grid ? toArray(grid.querySelectorAll('.event-card')) : []; };

	var make = function (tag, className, text) {
		var node = document.createElement(tag);
		if (className) { node.className = className; }
		if (text) { node.textContent = text; }
		return node;
	};

	// Same markup as lmsa_event_card() in inc/template-tags.php.
	var card = function (e) {
		var article = make('article', 'event-card' + (e.regatta ? ' is-regatta' : ''));
		article.setAttribute('data-live-id', e.id);
		article.setAttribute('data-live-ends', String(e.ends));
		var top = make('div', 'event-top');
		var date = make('time', 'date-box');
		date.setAttribute('datetime', isText(e.start) ? e.start : '');
		date.appendChild(make('span', 'date-box-month', e.month));
		date.appendChild(make('span', 'date-box-day', e.day));
		var meta = make('div', 'event-meta');
		if (e.tag) { meta.appendChild(make('span', 'tag' + (e.regatta ? ' tag--hot' : ''), e.tag)); }
		meta.appendChild(make('span', 'small', e.weekday));
		if (e.time) { meta.appendChild(make('span', 'small event-time', e.time)); }
		top.appendChild(date);
		top.appendChild(meta);
		article.appendChild(top);
		var title = make('h3', 'event-title');
		var url = safeUrl(e.url);
		if (url) {
			var link = make('a', 'stretched-link', e.title);
			link.href = url;
			title.appendChild(link);
		} else {
			title.textContent = e.title;
		}
		article.appendChild(title);
		if (e.text) { article.appendChild(make('p', 'small', e.text)); }
		return article;
	};

	var showEvents = function (list) {
		if (!grid || idsOf(cards()) === list.map(function (e) { return e.id; }).join(',')) {
			return;
		}
		var empty = grid.querySelector('.empty-state');
		cards().forEach(function (c) { c.parentNode.removeChild(c); });
		list.forEach(function (e) { grid.insertBefore(card(e), empty); });
		if (empty) { empty.hidden = list.length > 0; }
	};

	var showNext = function (e) {
		if (!next) { return; }
		if (!e) {
			next.hidden = true;
			return;
		}
		if (!next.hidden && next.getAttribute('data-live-id') === e.id) {
			return;
		}
		var title = next.querySelector('.next-strip-title');
		var range = next.querySelector('.next-strip-range');
		if (title) { title.textContent = e.title; }
		if (range) { range.textContent = isText(e.range) ? e.range : ''; }
		next.setAttribute('data-live-id', e.id);
		next.setAttribute('data-live-ends', String(e.ends));
		next.hidden = false;
	};

	// Same markup as lmsa_results_list() in inc/template-tags.php.
	var showResults = function (list) {
		if (!results || idsOf(toArray(results.querySelectorAll('li[data-live-id]'))) === list.map(function (r) { return r.id; }).join(',')) {
			return;
		}
		while (results.firstChild) { results.removeChild(results.firstChild); }
		if (!list.length) {
			results.appendChild(make('p', 'small', cfg.noResult));
			return;
		}
		var ul = make('ul', 'result-list');
		list.forEach(function (r) {
			var li = make('li');
			li.setAttribute('data-live-id', r.id);
			var a = make('a');
			a.href = safeUrl(r.url) || '#';
			a.appendChild(make('span', '', r.title));
			if (r.pdf) { a.appendChild(make('span', 'result-type', cfg.pdf)); }
			// The icons are the theme's own SVG markup, from the page's settings.
			a.insertAdjacentHTML('beforeend', r.pdf ? cfg.icons.download : cfg.icons.arrow);
			li.appendChild(a);
			ul.appendChild(li);
		});
		results.appendChild(ul);
	};

	// Straight away, whatever the file says: hide events that are over.
	var over = function (node) {
		var ends = parseInt(node.getAttribute('data-live-ends'), 10);
		return ends > 0 && ends <= now;
	};
	if (grid) {
		var left = cards().filter(function (c) { return !over(c); });
		if (left.length !== cards().length) {
			cards().filter(over).forEach(function (c) { c.parentNode.removeChild(c); });
			var empty = grid.querySelector('.empty-state');
			if (empty) { empty.hidden = left.length > 0; }
		}
	}
	if (next && !next.hidden && over(next)) {
		next.hidden = true;
	}

	// When the file is missing or old, ask WordPress to run its scheduled jobs (it only runs jobs
	// that are due). At most once every three hours per browser.
	var nudge = function () {
		try {
			var last = parseInt(window.localStorage.getItem('lmsaLiveNudge'), 10) || 0;
			if (Date.now() - last < 3 * 3600 * 1000) { return; }
			window.localStorage.setItem('lmsaLiveNudge', String(Date.now()));
		} catch (err) {
			return; // No storage, so no way to keep this rare: skip it.
		}
		fetch(cfg.cron + '?lmsa_live=' + Date.now(), { cache: 'no-store', credentials: 'omit', keepalive: true })
			.catch(function () { /* Nothing to do. */ });
	};

	// A new address every minute, so no cache can serve a copy older than that.
	fetch(cfg.url + '?m=' + Math.floor(Date.now() / 60000), { cache: 'no-store', credentials: 'same-origin' })
		.then(function (r) {
			if (!r.ok) {
				if (404 === r.status) { nudge(); }
				throw new Error(r.status);
			}
			return r.json();
		})
		.then(function (data) {
			if (!data || typeof data !== 'object') { return; }
			if (typeof data.generated !== 'number' || now - data.generated > cfg.stale) {
				nudge();
			}
			if (Array.isArray(data.events)) {
				var list = data.events.filter(function (e) {
					return e && isText(e.id) && isText(e.title) && typeof e.ends === 'number' && e.ends > now;
				});
				showEvents(list.slice(0, limit));
				showNext(list[0]);
			}
			if (Array.isArray(data.results)) {
				showResults(data.results.filter(function (r) { return r && isText(r.id) && isText(r.title); }));
			}
		})
		.catch(function () { /* Keep the page as delivered (past events already hidden). */ });
})();
