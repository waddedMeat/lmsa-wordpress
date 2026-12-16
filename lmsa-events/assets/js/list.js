/**
 * Keeps the plugin's event and result lists current on saved copies of pages.
 *
 * Reads the small file WordPress refreshes every hour (see inc/live.php) and redraws the lists
 * when they changed. Events that are over are hidden straight away, even if the file can't be read.
 */
(function () {
	'use strict';

	var cfg = window.lmsaEventsList;
	var lists = document.querySelectorAll ? Array.prototype.slice.call(document.querySelectorAll('[data-lmsa-events-list]')) : [];
	if (!lists.length) {
		return;
	}
	var now = Date.now() / 1000;
	var isText = function (value) { return typeof value === 'string'; };
	var safeUrl = function (url) { return isText(url) && /^(https?:)?\//i.test(url) ? url : ''; };
	var ofKind = function (kind) { return lists.filter(function (l) { return l.getAttribute('data-lmsa-events-list') === kind; }); };
	var limitOf = function (list) { return parseInt(list.getAttribute('data-limit'), 10) || 5; };
	var emptyNote = function (list) {
		var next = list.nextElementSibling;
		return next && next.classList.contains('lmsa-events-empty') ? next : null;
	};
	var setEmpty = function (list) {
		var note = emptyNote(list);
		if (note) { note.hidden = list.children.length > 0; }
	};

	var make = function (tag, className, text) {
		var node = document.createElement(tag);
		if (className) { node.className = className; }
		if (text) { node.textContent = text; }
		return node;
	};
	var linked = function (title, url) {
		var span = make('span', 'lmsa-events-title');
		if (safeUrl(url)) {
			var a = make('a', '', title);
			a.href = safeUrl(url);
			span.appendChild(a);
		} else {
			span.textContent = title;
		}
		return span;
	};

	// Same markup as lmsa_events_item_html() in inc/display.php.
	var eventItem = function (e) {
		var li = make('li');
		li.setAttribute('data-live-id', e.id);
		li.setAttribute('data-live-ends', String(e.ends));
		li.appendChild(make('span', 'lmsa-events-when', isText(e.range) ? e.range : ''));
		li.appendChild(linked(e.title, e.url));
		if (isText(e.tag) && e.tag) { li.appendChild(make('span', 'lmsa-events-tag' + (e.regatta ? ' is-highlighted' : ''), e.tag)); }
		return li;
	};
	var resultItem = function (r) {
		var li = make('li');
		li.setAttribute('data-live-id', r.id);
		li.appendChild(linked(r.title, r.url));
		if (r.pdf) { li.appendChild(make('span', 'lmsa-events-tag', cfg.pdf || 'PDF')); }
		return li;
	};

	var redraw = function (list, items, build) {
		var ids = items.map(function (i) { return i.id; }).join(',');
		var shown = Array.prototype.map.call(list.children, function (li) { return li.getAttribute('data-live-id'); }).join(',');
		if (ids !== shown) {
			while (list.firstChild) { list.removeChild(list.firstChild); }
			items.forEach(function (i) { list.appendChild(build(i)); });
		}
		setEmpty(list);
	};

	// Hide events that are over, whatever happens next.
	ofKind('events').forEach(function (list) {
		Array.prototype.slice.call(list.children).forEach(function (li) {
			var ends = parseInt(li.getAttribute('data-live-ends'), 10);
			if (ends && ends <= now) { list.removeChild(li); }
		});
		setEmpty(list);
	});

	if (!cfg || !window.fetch) {
		return;
	}

	// The file is old: ask WordPress to run its scheduled jobs (the page itself may be a saved copy,
	// so WordPress may not have run for a while). At most once every three hours per browser.
	var nudge = function () {
		try {
			var last = parseInt(window.localStorage.getItem('lmsaLiveNudge'), 10) || 0;
			if (Date.now() - last < 3 * 3600 * 1000) { return; }
			window.localStorage.setItem('lmsaLiveNudge', String(Date.now()));
		} catch (err) {
			return;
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
				var events = data.events.filter(function (e) {
					return e && isText(e.id) && isText(e.title) && typeof e.ends === 'number' && e.ends > now;
				});
				ofKind('events').forEach(function (list) { redraw(list, events.slice(0, limitOf(list)), eventItem); });
			}
			if (Array.isArray(data.results)) {
				var results = data.results.filter(function (r) { return r && isText(r.id) && isText(r.title); });
				ofKind('results').forEach(function (list) { redraw(list, results.slice(0, limitOf(list)), resultItem); });
			}
		})
		.catch(function () { /* Keep the lists as delivered (past events already hidden). */ });
})();
