/**
 * St Patrick's Day experience package — package behaviour.
 *
 * The homepage presentation is the SHARED welcome dialog: `bootWelcome()` claims the
 * dialog the server renders (closed, with a compact no-JS fallback card) and the
 * controller in `assets/js/commemorative.js` owns the interaction, so this package
 * ships no modal of its own. The hero is server-rendered and complete without
 * JavaScript; the only thing script adds besides the dialog is the ambient
 * decoration, and even that is not this file's decision.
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
	var WELCOME_SELECTOR = '.ce-welcome[data-ce-welcome]';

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
	 * Claim the SHARED homepage welcome dialog for this package.
	 *
	 * The server renders the celebration ONCE inside a CLOSED `<dialog>` (the shared
	 * shell `homepage-hero.php`, opted in through `options.welcome` in the package
	 * registry). This package contributes no modal of its own: the controller that
	 * promotes it lives in `assets/js/commemorative.js` and owns the tab-session
	 * dismissal, the scroll lock, the focus handling, the top obstruction and the
	 * preview auto-open. Fails closed when the shared framework did not load.
	 *
	 * @returns {Object|null} The controller, or null when there is nothing to claim.
	 */
	function bootWelcome() {
		var shared = win && win.ConexaoCommemorative;

		if (!shared || typeof shared.bootWelcomeDialogs !== 'function') {
			return null;
		}

		return shared.bootWelcomeDialogs({ selector: WELCOME_SELECTOR });
	}

	/**
	 * Boot the package: delegate the ambient layer to the shared framework.
	 *
	 * @returns {Object|null} The running scheduler, or null when the shared
	 *                        framework is unavailable.
	 */
	function boot() {
		bootWelcome();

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
		WELCOME_SELECTOR: WELCOME_SELECTOR,
		bootWelcome: bootWelcome,
		createAmbientDecoration: createAmbientDecoration,
		boot: boot
	};
});
