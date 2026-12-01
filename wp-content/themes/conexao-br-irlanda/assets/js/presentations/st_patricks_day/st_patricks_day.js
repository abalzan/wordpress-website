/**
 * St Patrick's Day experience package — package behaviour.
 *
 * No modal, no welcome dialog, no timer of its own. The homepage band is
 * server-rendered and complete without JavaScript; the only thing script adds is the
 * ambient decoration, and the SHARED scheduler in `assets/js/commemorative.js` owns
 * that timing, the per-session cap, the visibility pause, the reduced-motion stop and
 * the cleanup.
 *
 * `boot()` therefore delegates rather than schedules: a second ambient scheduler is
 * impossible by construction, not by convention.
 *
 * The SVG is a static string constant — no user input, no server data, no `eval`, no
 * network request. The scheduler marks the node `aria-hidden`, `tabindex="-1"` and
 * `pointer-events: none` before it enters the document.
 *
 * @package Conexao_BR_Irlanda
 */

(function (root, factory) {
	'use strict';

	var api = factory(root);

	if (typeof module === 'object' && module.exports) {
		module.exports = api;
	}

	if (root && typeof root === 'object') {
		root.ConexaoStPatricksDay = api;
		api.boot();
	}
})(typeof window !== 'undefined' ? window : null, function (win) {
	'use strict';

	var MARKER_SELECTOR = '.ce-shamrock-ambient-marker';
	var PACKAGE_SLUG = 'st_patricks_day';

	// One small clover: three rounded lobes and a gold crown knot. Deliberately the
	// whole plant and nothing else — no gold coins, no hat, no rainbow.
	var DECORATION_SVG = '<svg viewBox="0 0 72 84" focusable="false" aria-hidden="true">'
		+ '<path d="M36 42v34" stroke="#14563a" stroke-width="4" stroke-linecap="round"/>'
		+ '<circle cx="36" cy="28" r="15" fill="#1f7a4d"/>'
		+ '<circle cx="23" cy="45" r="15" fill="#17613d"/>'
		+ '<circle cx="49" cy="45" r="15" fill="#17613d"/>'
		+ '<path d="M36 40V22" stroke="#c8a24a" stroke-width="1.8" stroke-linecap="round"/>'
		+ '<circle cx="36" cy="40" r="4" fill="#c8a24a"/>'
		+ '</svg>';

	/**
	 * The ambient decoration factory for the shared scheduler.
	 *
	 * Small, edge-pinned and confined to the middle band of the viewport: never over
	 * the header, a form, a call to action or the reading column.
	 *
	 * @returns {Element|null} The node to animate, or null when this page has no
	 *                         St Patrick's Day ambient placement.
	 */
	function createAmbientDecoration() {
		if (!win || !win.document) {
			return null;
		}

		if (!win.document.querySelector(MARKER_SELECTOR)) {
			return null;
		}

		var node = win.document.createElement('span');
		var edge = Math.random() < 0.5 ? 'left' : 'right';

		node.innerHTML = DECORATION_SVG;
		node.style[edge] = (2 + Math.random() * 6).toFixed(2) + '%';
		node.style.top = (20 + Math.random() * 48).toFixed(2) + '%';
		node.style.width = (40 + Math.random() * 22).toFixed(0) + 'px';

		return node;
	}

	/**
	 * Boot the package: delegate the ambient layer to the shared framework.
	 *
	 * @returns {Object|null} The running scheduler, or null when the shared
	 *                        framework is unavailable.
	 */
	function boot() {
		var shared = win && win.ConexaoCommemorative;

		if (!shared || typeof shared.bootAmbientPlacement !== 'function') {
			return null;
		}

		return shared.bootAmbientPlacement({
			packageSlug: PACKAGE_SLUG,
			decorate: createAmbientDecoration
		});
	}

	return {
		MARKER_SELECTOR: MARKER_SELECTOR,
		PACKAGE_SLUG: PACKAGE_SLUG,
		createAmbientDecoration: createAmbientDecoration,
		boot: boot
	};
});
