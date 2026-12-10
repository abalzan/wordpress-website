/**
 * Easter experience package — package behaviour.
 *
 * The homepage presentation is the SHARED welcome dialog: `bootWelcome()` claims the
 * dialog the server renders (closed, with a compact no-JS fallback card) and the
 * controller in `assets/js/commemorative.js` owns the interaction, so this package
 * ships no modal of its own. The hero is server-rendered and complete without
 * JavaScript; the only thing script adds besides the dialog is the ambient
 * decoration, and even that is not this file's decision.
 *
 * `createAmbientDecoration()` is the whole surface: it returns ONE small painted egg
 * for the SHARED scheduler in `assets/js/commemorative.js`, which owns the interval,
 * the per-session cap, the visibility pause, the reduced-motion stop and the node
 * cleanup. `boot()` hands the factory to that scheduler and nothing else. A second
 * ambient scheduler is therefore impossible by construction, not by convention.
 *
 * The SVG is a static string constant: no user input, no server data, no `eval`, no
 * network request. The scheduler additionally marks the node `aria-hidden`,
 * `tabindex="-1"` and `pointer-events: none` before it enters the document.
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
		root.ConexaoEaster = api;
		api.boot();
	}
})(typeof window !== 'undefined' ? window : null, function (win) {
	'use strict';

	var MARKER_SELECTOR = '.ce-easter-ambient-marker';
	var PACKAGE_SLUG = 'easter';
	var WELCOME_SELECTOR = '.ce-welcome[data-ce-welcome]';

	// A painted egg with three pastel dots and a single green shoot. Flat fills only,
	// so it costs nothing to paint and cannot force a filter on a low-end phone.
	var DECORATION_SVG = '<svg viewBox="0 0 64 80" focusable="false" aria-hidden="true">'
		+ '<path d="M32 8c12 0 20 16 20 29 0 12-9 20-20 20s-20-8-20-20C12 24 20 8 32 8Z" fill="#f5e7c2" stroke="#3f5a3f" stroke-width="2.2" stroke-linejoin="round"/>'
		+ '<circle cx="24" cy="40" r="3.2" fill="#f0d3da"/>'
		+ '<circle cx="32" cy="47" r="3.2" fill="#cfe3d4"/>'
		+ '<circle cx="40" cy="40" r="3.2" fill="#f0d3da"/>'
		+ '<path d="M32 9V2" stroke="#6f8f63" stroke-width="2.4" stroke-linecap="round"/>'
		+ '<path d="M32 6c-4-1-7-4-8-8 4 0 7 3 8 6Z" fill="#5c7f5e"/>'
		+ '</svg>';

	/**
	 * The ambient decoration factory for the shared scheduler.
	 *
	 * Bounded and non-obstructive by construction: the decoration is small, it is
	 * pinned to a horizontal edge, and its vertical position stays in the middle
	 * band of the viewport — never over the header, never over a fixed control and
	 * never centred on the reading column.
	 *
	 * @returns {Element|null} The node to animate, or null when this page has no
	 *                         Easter ambient placement.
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
		node.style.top = (18 + Math.random() * 50).toFixed(2) + '%';
		node.style.width = (42 + Math.random() * 24).toFixed(0) + 'px';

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
	 *                        framework is unavailable (no script error either way).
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
