/**
 * Valentine's Day experience package — package behaviour.
 *
 * One package, TWO occasions (14 February and 12 June), and this script is
 * deliberately occasion-blind: the same quiet heart floats on both, because the
 * difference between the occasions belongs to the copy, not to the decoration.
 *
 * The homepage presentation is the SHARED welcome dialog: `bootWelcome()` claims the
 * dialog the server renders (closed, with a compact no-JS fallback card) and the
 * controller in `assets/js/commemorative.js` owns the interaction, so this package
 * ships no modal of its own. The hero is server-rendered and complete without
 * JavaScript; the only thing script adds besides the dialog is the ambient
 * decoration, and even that is not this file's decision. `boot()` delegates the
 * ambient layer to the SHARED scheduler in `assets/js/commemorative.js`, which owns
 * the interval, the per-session cap, the visibility pause, the reduced-motion stop and
 * the cleanup — so a second ambient scheduler cannot exist.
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
		root.ConexaoValentinesDay = api;
		api.boot();
	}
})(typeof window !== 'undefined' ? window : null, function (win) {
	'use strict';

	var MARKER_SELECTOR = '.ce-heart-ambient-marker';
	var PACKAGE_SLUG = 'valentines_day';
	var WELCOME_SELECTOR = '.ce-welcome[data-ce-welcome]';

	// One drawn heart with a loose thread: outline only, so it reads as a sketch rather
	// than a candy heart, at 44 px on a phone.
	var DECORATION_SVG = '<svg viewBox="0 0 64 76" focusable="false" aria-hidden="true">'
		+ '<path d="M32 56C16 45 8 37 8 27c0-8 6-14 14-14 5 0 9 3 10 7 1-4 5-7 10-7 8 0 14 6 14 14 0 10-8 18-24 29Z" fill="none" stroke="#6b1f2e" stroke-width="2.6" stroke-linejoin="round"/>'
		+ '<path d="M32 56c4 5 9 5 11 9 2 4-2 7-6 5" fill="none" stroke="#b76b81" stroke-width="2.2" stroke-linecap="round"/>'
		+ '</svg>';

	/**
	 * The ambient decoration factory for the shared scheduler.
	 *
	 * Small, edge-pinned, confined to the middle band of the viewport: never over the
	 * header, a form, a call to action or the reading column.
	 *
	 * @returns {Element|null} The node to animate, or null when this page has no
	 *                         Valentine's Day / Dia dos Namorados ambient placement.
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
		node.style.top = (20 + Math.random() * 46).toFixed(2) + '%';
		node.style.width = (38 + Math.random() * 20).toFixed(0) + 'px';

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
