/**
 * Mother's Day experience package — package behaviour.
 *
 * One package, TWO Sundays (Mothering Sunday in Ireland, Dia das Mães in Brazil), and
 * this script is deliberately occasion-blind: the same small sprig appears on both,
 * because the difference between the dates belongs to the copy.
 *
 * The homepage presentation is the SHARED welcome dialog: `bootWelcome()` claims the
 * dialog the server renders (closed, with a compact no-JS fallback card) and the
 * controller in `assets/js/commemorative.js` owns the interaction, so this package
 * ships no modal of its own. The hero is server-rendered and complete without
 * JavaScript; the only thing script adds besides the dialog is the ambient
 * decoration, and even that is not this file's decision. `boot()` delegates the
 * ambient layer to the SHARED scheduler in `assets/js/commemorative.js`, which owns
 * the interval, the per-session cap, the visibility pause, the reduced-motion stop and the
 * cleanup — so a second ambient scheduler cannot exist.
 *
 * The restraint in the numbers below is a requirement, not a preference: this
 * occasion can land on someone who is grieving, so the decoration is the smallest in
 * the whole set and sits furthest from the reading column.
 *
 * The SVG is a static string constant: no user input, no server data, no `eval`, no
 * network request.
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
		root.ConexaoMothersDay = api;
		api.boot();
	}
})(typeof window !== 'undefined' ? window : null, function (win) {
	'use strict';

	var MARKER_SELECTOR = '.ce-cradle-ambient-marker';
	var PACKAGE_SLUG = 'mothers_day';
	var WELCOME_SELECTOR = '.ce-welcome[data-ce-welcome]';

	// A shallow cradle with a two-leaf sprig. No heart, no ribbon, no silhouette.
	var DECORATION_SVG = '<svg viewBox="0 0 76 76" focusable="false" aria-hidden="true">'
		+ '<path d="M10 42c0 15 44 15 44 0" fill="none" stroke="#9c6a4e" stroke-width="3" stroke-linecap="round"/>'
		+ '<path d="M32 42V18" stroke="#2f5a56" stroke-width="3" stroke-linecap="round"/>'
		+ '<path d="M32 32c-5-1-9-5-10-10 5 0 9 4 10 8Z" fill="#2f5a56"/>'
		+ '<path d="M32 25c5-1 9-5 10-10-5 0-9 4-10 8Z" fill="#4b7d74"/>'
		+ '<circle cx="22" cy="46" r="2.6" fill="#c98b3f"/>'
		+ '<circle cx="42" cy="46" r="2.6" fill="#c98b3f"/>'
		+ '</svg>';

	/**
	 * The ambient decoration factory for the shared scheduler.
	 *
	 * The most discreet decoration in the set: smaller than every other package's, and
	 * pinned to the outer edges of the viewport.
	 *
	 * @returns {Element|null} The node to animate, or null when this page has no
	 *                         Mother's Day ambient placement.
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
		node.style[edge] = (1 + Math.random() * 4).toFixed(2) + '%';
		node.style.top = (26 + Math.random() * 40).toFixed(2) + '%';
		node.style.width = (32 + Math.random() * 16).toFixed(0) + 'px';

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
