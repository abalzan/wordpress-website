/**
 * New Year experience package — package behaviour.
 *
 * Three responsibilities, all small and all local to this package:
 *
 *   1. `createWelcome()` — the homepage welcome dialog. The server renders the
 *      whole hero ONCE inside a CLOSED `<dialog>` plus a compact fallback card;
 *      this controller calls `showModal()` on the first eligible homepage view of
 *      a tab session, locks the background scroll, restores focus on close and
 *      records the TAB-SESSION dismissal (never from a signed preview). The
 *      dismissed state leaves the entire welcome promotion hidden; the same
 *      session key keeps it hidden on later homepage visits in this tab. It
 *      creates no timer, no interval, no `requestAnimationFrame` loop and no
 *      network request, reads no clock and never decides whether the event is
 *      active (the server does that). The card opens at the TOP of the screen,
 *      pinned below whatever occupies the top of the viewport (WordPress admin
 *      bar, signed-preview notice, sticky header), and the signed private preview
 *      auto-opens the SAME modal — an editor sees the exact visitor experience,
 *      while the preview close never writes the dismissal key, so a reload shows
 *      the popup again. Nothing is ever rendered inline: no band, no reserved
 *      hero height.
 *   2. `createSharedLight()` — the landing page's signature interaction. The
 *      server renders the spark, the invitation and the message complete
 *      without JavaScript (the button ships `hidden`); this controller reveals
 *      the button and, on activation, lights the spark once — a bounded glow
 *      expansion and a few restrained sparkles — reveals the message and
 *      disables the button. No autoplay, no countdown, no audio, no loop, no
 *      clock, no storage, no network. Reduced motion removes the travel and
 *      the sparkles; the message still appears.
 *   3. `createAmbientDecoration()` — the ambient decoration factory. The timing,
 *      the per-session cap, the visibility pause and the node cleanup all belong
 *      to the shared framework (`assets/js/commemorative.js`); this file only
 *      supplies the artwork, so a second ambient scheduler can never appear.
 *   4. `boot()` — wires all three, in the browser only, welcome first.
 *
 * The controllers take their scope element (and, for the tests, their document,
 * window and storage) as arguments.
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
		root.ConexaoNewYear = api;
		api.boot();
	}
})(typeof window !== 'undefined' ? window : null, function (win) {
	'use strict';

	var WELCOME_SELECTOR = '.ce-new-year-welcome[data-ce-welcome]';
	var WELCOME_DIALOG_SELECTOR = '[data-ce-welcome-dialog]';
	var WELCOME_CLOSE_SELECTOR = '[data-ce-welcome-close]';
	var WELCOME_PREVIEW_OPEN_SELECTOR = '[data-ce-welcome-preview-open]';
	var WELCOME_STATE = 'data-ce-welcome-state';
	var WELCOME_PREVIEW = 'data-ce-welcome-preview';
	var WELCOME_CLAIMED = 'data-ce-welcome-claimed';
	var WELCOME_OPEN_CLASS = 'is-welcome-open';
	var WELCOME_LOCK_CLASS = 'ce-new-year-welcome-locked';
	var WELCOME_STORAGE_KEY = 'ce_new_year_welcome_dismissed_v1';
	var WELCOME_OBSTRUCTION_PROPERTY = '--ce-new-year-welcome-obstruction-top';

	var AMBIENT_MARKER_SELECTOR = '.ce-new-year-ambient-marker';

	var SHARED_LIGHT_SELECTOR = '[data-ce-shared-light]';
	var SHARED_LIGHT_BUTTON_SELECTOR = '[data-ce-shared-light-button]';
	var SHARED_LIGHT_MESSAGE_SELECTOR = '[data-ce-shared-light-message]';
	var SHARED_LIGHT_PARTICLES_SELECTOR = '[data-ce-shared-light-particles]';
	var SHARED_LIGHT_CLAIMED = 'data-ce-shared-light-claimed';
	var SHARED_LIGHT_LIT_CLASS = 'is-lit';
	var SHARED_LIGHT_PARTICLE_COUNT = 8;
	var SHARED_LIGHT_PARTICLE_MS = 900;

	// A tiny golden spark with a soft halo — the package's ambient motif. Flat
	// fills only, so it costs nothing to paint and cannot force a filter on a
	// low-end phone. The geometry mirrors `spark.php` (four long points, four
	// short diagonals) so the ambient layer and the landing page share one motif.
	var AMBIENT_SPARK_SVG = '<svg viewBox="0 0 120 120" focusable="false" aria-hidden="true">'
		+ '<circle cx="60" cy="60" r="58" fill="#f5c451" opacity="0.22"/>'
		+ '<path d="M60 4 L66 44 L104 24 L76 52 L116 60 L76 68 L104 96 L66 76 L60 116 L54 76 L16 96 L44 68 L4 60 L44 52 L16 24 L54 44 Z" fill="#e8a81c"/>'
		+ '<circle cx="60" cy="60" r="5" fill="#fffdf4"/>'
		+ '</svg>';

	/**
	 * The tab-scoped store, or null when the browser denies it.
	 *
	 * Merely reading `window.sessionStorage` throws in some private modes, so even
	 * the property access is guarded.
	 *
	 * @param {Object} view The window-like object.
	 * @returns {Object|null} A Storage, or null.
	 */
	function welcomeStorage(view) {
		if (!view) {
			return null;
		}

		try {
			return view.sessionStorage || null;
		} catch (error) {
			return null;
		}
	}

	/**
	 * A per-tab-session flag with an in-memory fallback.
	 *
	 * The welcome is shown once per BROWSER TAB SESSION. `sessionStorage` is
	 * cleared when the session ends, so a genuinely new session is eligible again
	 * — this is the deliberate compromise between "see it immediately" and "never
	 * be nagged". Nothing leaves the tab: no cookie, no `localStorage`, no server
	 * round trip.
	 *
	 * @param {Object|null} storage A Storage, or null.
	 * @param {string}      key     The namespaced key.
	 * @returns {Object} `{key, read, write}`.
	 */
	function createSessionFlag(storage, key) {
		var memory = false;

		function read() {
			if (!storage) {
				return memory;
			}

			try {
				return '1' === storage.getItem(key);
			} catch (error) {
				return memory;
			}
		}

		function write() {
			memory = true;

			if (!storage) {
				return;
			}

			try {
				storage.setItem(key, '1');
			} catch (error) {
				// Storage denied or full: the in-memory flag still caps this document.
			}
		}

		return { key: key, read: read, write: write };
	}

	function attr(element, name) {
		return element && typeof element.getAttribute === 'function' ? element.getAttribute(name) : null;
	}

	/**
	 * The shared framework, when it is on the page.
	 *
	 * The New Year package never re-implements a shared capability: the ambient
	 * scheduler and the top-obstruction measurement both live in
	 * `assets/js/commemorative.js`, which is a dependency of this file.
	 *
	 * @param {Object|null} view The window-like object to read from.
	 * @returns {Object|null} The framework API, or null.
	 */
	function frameworkFor(view) {
		return view && view.ConexaoCommemorative ? view.ConexaoCommemorative : null;
	}

	/**
	 * Build the homepage welcome controller for one `[data-ce-welcome]` root.
	 *
	 * The server renders the WHOLE hero once inside a CLOSED `<dialog>`, plus a
	 * compact fallback card. This controller owns every page state:
	 *
	 *   - `open()` → `showModal()`: the browser's own top layer makes the page
	 *     behind inert and keeps sequential focus inside the dialog, so there is
	 *     no hand-written focus trap to get wrong;
	 *   - the background scroll position is captured and restored exactly (iOS
	 *     included, via `position: fixed` + a negative `top`);
	 *   - `close()` records the TAB-SESSION dismissal (never in a signed preview)
	 *     and leaves the dialog closed; package-scoped CSS keeps the entire
	 *     welcome promotion hidden in the dismissed state;
	 *   - everything fails closed: no dialog, no close control or no
	 *     `showModal()` keeps the dialog closed, hides the close button and
	 *     leaves the compact fallback card as the usable state;
	 *   - the signed preview auto-opens exactly like the public view — same
	 *     modal, same top layer — but closing it NEVER touches the visitor
	 *     dismissal key, so reloading the preview shows the popup again;
	 *   - claiming is idempotent: a root claimed once yields no second
	 *     controller, no second set of listeners and never a second
	 *     `showModal()`.
	 *
	 * It is NOT a scheduler: no timer, no interval, no `requestAnimationFrame`,
	 * no network, no analytics. Eligibility is decided by the server (the
	 * placement is only rendered when the dispatcher selects the package) —
	 * never by a date computation in here.
	 *
	 * @param {Element} root The `[data-ce-welcome]` element.
	 * @param {Object}  deps {document, window, storage, key} — injected for the runtime tests.
	 * @returns {Object|null} The controller, or null when it must not exist.
	 */
	function createWelcome(root, deps) {
		var options = deps || {};
		var doc = options.document || (win && win.document) || null;
		var view = options.window || win || null;

		if (!root || typeof root.querySelector !== 'function') {
			return null;
		}

		// Idempotence: a repeated boot on an already-claimed root adds nothing.
		if (typeof root.getAttribute === 'function' && '1' === root.getAttribute(WELCOME_CLAIMED)) {
			return null;
		}

		var dialog = root.querySelector(WELCOME_DIALOG_SELECTOR);
		var closeButton = root.querySelector(WELCOME_CLOSE_SELECTOR);

		function setState(state) {
			if (doc && doc.documentElement && typeof doc.documentElement.setAttribute === 'function') {
				doc.documentElement.setAttribute(WELCOME_STATE, state);
			}
		}

		function hideClose() {
			if (closeButton && typeof closeButton.setAttribute === 'function') {
				closeButton.setAttribute('hidden', 'hidden');
			}
		}

		// The close control ships `hidden` and is revealed ONLY while the modal is
		// open, so a page that never opened it never shows a dead button.
		function revealClose() {
			if (closeButton && typeof closeButton.removeAttribute === 'function') {
				closeButton.removeAttribute('hidden');
			}
		}

		/**
		 * Write the measured top obstruction onto the dialog.
		 *
		 * The card lives in the browser's top layer, which paints ABOVE the
		 * WordPress admin bar, the sticky header and the signed-preview notice. The
		 * stylesheet pins the card below
		 * `max(16px, safe-area, var(--ce-new-year-welcome-obstruction-top))`, so this
		 * one value keeps every one of them visible above the card. The measurement
		 * itself belongs to the shared framework — this package never re-implements it.
		 */
		function measureObstruction() {
			var api = frameworkFor(view);

			if (!modal || !api || typeof api.measureTopObstruction !== 'function') {
				return;
			}

			if (!dialog || !dialog.style || typeof dialog.style.setProperty !== 'function') {
				return;
			}

			var top = 0;

			try {
				top = api.measureTopObstruction(doc);
			} catch (error) {
				top = 0;
			}

			dialog.style.setProperty(WELCOME_OBSTRUCTION_PROPERTY, top + 'px');
		}

		function clearObstruction() {
			if (!dialog || !dialog.style || typeof dialog.style.removeProperty !== 'function') {
				return;
			}

			dialog.style.removeProperty(WELCOME_OBSTRUCTION_PROPERTY);
		}

		// Layout can still settle AFTER the first measurement (late images, web
		// fonts, a header that reflows, a resize or an orientation change), so the
		// obstruction is re-measured while — and only while — the card is open.
		var obstructionBound = false;

		function bindObstructionListeners() {
			if (obstructionBound) {
				return;
			}

			obstructionBound = true;

			if (view && typeof view.addEventListener === 'function') {
				view.addEventListener('resize', measureObstruction);
				view.addEventListener('orientationchange', measureObstruction);
				view.addEventListener('load', measureObstruction);
			}

			if (doc && doc.fonts && doc.fonts.ready && typeof doc.fonts.ready.then === 'function') {
				doc.fonts.ready.then(measureObstruction).catch(function () {
					// A font set that never resolves only costs the offset.
				});
			}
		}

		function unbindObstructionListeners() {
			if (!obstructionBound) {
				return;
			}

			obstructionBound = false;

			if (view && typeof view.removeEventListener === 'function') {
				view.removeEventListener('resize', measureObstruction);
				view.removeEventListener('orientationchange', measureObstruction);
				view.removeEventListener('load', measureObstruction);
			}
		}

		function isPreview() {
			return '1' === attr(root, WELCOME_PREVIEW);
		}

		function onPreviewTriggerClick(event) {
			if (event && typeof event.preventDefault === 'function') {
				event.preventDefault();
			}

			open();
		}

		// Fail closed: incomplete markup, or an engine without a modal dialog,
		// keeps the dialog CLOSED (never an inline card) and leaves the compact
		// fallback card as the usable state — with no control that cannot work.
		if (
			!dialog ||
			!closeButton ||
			typeof dialog.showModal !== 'function' ||
			typeof dialog.close !== 'function'
		) {
			hideClose();
			setState('fallback');
			return null;
		}

		var flag = createSessionFlag(
			Object.prototype.hasOwnProperty.call(options, 'storage') ? options.storage : welcomeStorage(view),
			options.key || WELCOME_STORAGE_KEY
		);
		var modal = false;
		var previousFocus = null;
		var scroll = null;

		function focusQuietly(target) {
			if (!target || typeof target.focus !== 'function') {
				return false;
			}

			try {
				target.focus({ preventScroll: true });
				return true;
			} catch (error) {
				try {
					target.focus();
					return true;
				} catch (nested) {
					return false;
				}
			}
		}

		function lockScroll() {
			if (!doc || !doc.body) {
				return;
			}

			var style = doc.body.style || {};
			var offset = view && typeof view.pageYOffset === 'number'
				? view.pageYOffset
				: (doc.documentElement && doc.documentElement.scrollTop) || 0;

			scroll = {
				offset: offset,
				position: style.position,
				top: style.top,
				left: style.left,
				right: style.right,
				width: style.width,
				overflow: style.overflow
			};

			style.position = 'fixed';
			style.top = '-' + offset + 'px';
			style.left = '0';
			style.right = '0';
			style.width = '100%';
			style.overflow = 'hidden';

			if (doc.documentElement && doc.documentElement.classList && doc.documentElement.classList.add) {
				doc.documentElement.classList.add(WELCOME_LOCK_CLASS);
			}
		}

		function unlockScroll() {
			if (!scroll) {
				return;
			}

			var style = doc && doc.body ? doc.body.style || {} : {};
			var offset = scroll.offset;

			style.position = scroll.position || '';
			style.top = scroll.top || '';
			style.left = scroll.left || '';
			style.right = scroll.right || '';
			style.width = scroll.width || '';
			style.overflow = scroll.overflow || '';

			if (doc && doc.documentElement && doc.documentElement.classList && doc.documentElement.classList.remove) {
				doc.documentElement.classList.remove(WELCOME_LOCK_CLASS);
			}

			scroll = null;

			if (view && typeof view.scrollTo === 'function') {
				view.scrollTo(0, offset);
			}
		}

		function restoreFocus() {
			var target = previousFocus;

			previousFocus = null;

			if (
				target &&
				target !== (doc && doc.body) &&
				target !== (doc && doc.documentElement) &&
				target.isConnected !== false &&
				focusQuietly(target)
			) {
				return;
			}

			if (!doc || typeof doc.querySelector !== 'function') {
				return;
			}

			var landmark = doc.querySelector('main, [role="main"], #primary');

			if (landmark) {
				focusQuietly(landmark);
			}
		}

		function settle() {
			if (dialog.classList && typeof dialog.classList.remove === 'function') {
				dialog.classList.remove(WELCOME_OPEN_CLASS);
			}

			hideClose();

			if (typeof dialog.removeAttribute === 'function') {
				dialog.removeAttribute('open');
			}

			setState(isPreview() ? 'preview' : 'dismissed');
			clearObstruction();
			unbindObstructionListeners();
			unlockScroll();
			restoreFocus();
		}

		function open() {
			if (modal) {
				return;
			}

			if (flag && flag.read()) {
				setState('dismissed');
				return;
			}

			previousFocus = doc && typeof doc.activeElement !== 'undefined' ? doc.activeElement : null;

			lockScroll();

			if (typeof dialog.showModal === 'function') {
				dialog.showModal();
			}

			if (dialog.classList && typeof dialog.classList.add === 'function') {
				dialog.classList.add(WELCOME_OPEN_CLASS);
			}

			if (typeof dialog.setAttribute === 'function') {
				dialog.setAttribute('open', 'open');
			}

			modal = true;

			setState(isPreview() ? 'preview' : 'open');

			// The control ships hidden; it becomes real only now.
			revealClose();

			// Pin the card below the admin bar, the sticky header and the
			// signed-preview notice (the top layer would otherwise cover them).
			measureObstruction();
			bindObstructionListeners();

			if (closeButton && typeof closeButton.focus === 'function') {
				closeButton.focus({ preventScroll: true });
			}
		}

		function close() {
			if (!modal) {
				return;
			}

			if (!isPreview() && flag && typeof flag.write === 'function') {
				flag.write();
			}

			if (typeof dialog.close === 'function') {
				dialog.close();
			}

			settle();
			modal = false;
		}

		if (closeButton && typeof closeButton.addEventListener === 'function') {
			closeButton.addEventListener('click', function (event) {
				if (event && typeof event.preventDefault === 'function') {
					event.preventDefault();
				}

				close();
			});
		}

		if (typeof dialog.addEventListener === 'function') {
			dialog.addEventListener('click', function (event) {
				if (event && event.target === dialog) {
					close();
				}
			});

			dialog.addEventListener('cancel', function (event) {
				if (event && typeof event.preventDefault === 'function') {
					event.preventDefault();
				}

				close();
			});
		}

		// The fallback card's own trigger. It ships `hidden` and is never revealed
		// automatically (the signed preview auto-opens the modal), but it stays
		// wired so a maintainer who reveals it by hand drives the SAME modal — and
		// so no dead control can ever exist in the fallback.
		var previewTrigger = root.querySelector(WELCOME_PREVIEW_OPEN_SELECTOR);

		if (previewTrigger && typeof previewTrigger.addEventListener === 'function') {
			previewTrigger.addEventListener('click', onPreviewTriggerClick);
		}

		// Auto-open on the first eligible homepage view of a tab session.
		if (!isPreview() && !flag.read()) {
			if (doc && doc.readyState === 'loading') {
				doc.addEventListener('DOMContentLoaded', function () {
					open();
				});
			} else {
				open();
			}
		}

		// A dismissal in THIS tab session suppresses the public welcome and keeps
		// the entire promotion hidden. Without this state the parse-time guard
		// would reveal the fallback card again on every page view in the same tab.
		if (!isPreview() && flag.read()) {
			setState('dismissed');
		}

		if (isPreview()) {
			open();
		}

		if (typeof root.setAttribute === 'function') {
			root.setAttribute(WELCOME_CLAIMED, '1');
		}

		return {
			open: open,
			close: close,
			isOpen: function () {
				return modal;
			}
		};
	}

	/**
	 * The shared reduced-motion query for this package.
	 *
	 * Delegates to the shared framework when it is on the page (the single
	 * query the framework owns); falls back to a guarded `matchMedia` read so
	 * the Shared Light still honours the preference on a page where the
	 * framework script failed to load.
	 *
	 * @param {Object} [view] The window-like object (defaults to the package window).
	 * @returns {boolean} True when the visitor prefers reduced motion.
	 */
	function prefersReducedMotion(view) {
		var target = view || win;
		var shared = frameworkFor(target);

		if (shared && typeof shared.prefersReducedMotion === 'function') {
			try {
				return !!shared.prefersReducedMotion();
			} catch (error) {
				return false;
			}
		}

		return !!(target && typeof target.matchMedia === 'function' && target.matchMedia('(prefers-reduced-motion: reduce)').matches);
	}

	/**
	 * Build the Shared Light controller for one `[data-ce-shared-light]` scene.
	 *
	 * The server renders the spark, the invitation and the message complete
	 * without JavaScript: the message ships visible (the static fallback) and
	 * the button ships `hidden`. This controller reveals the button and, on
	 * activation, lights the spark ONCE — the scene gains `is-lit`, the state
	 * attribute flips to `lit`, the message is revealed and the button is
	 * disabled — and, unless the visitor prefers reduced motion, a few
	 * restrained sparkles burst from the spark and are removed after one
	 * bounded cycle.
	 *
	 * It is NOT a scheduler and NOT a game: no autoplay, no countdown, no
	 * audio, no perpetual loop, no clock, no storage, no network, no
	 * analytics. Repeated activation is a no-op. Everything fails closed:
	 * incomplete markup keeps the plain server-rendered section, where the
	 * message is already visible and no dead control is offered.
	 *
	 * @param {Element} scope The `[data-ce-shared-light]` element.
	 * @param {Object}  [deps] {window, document} — injected for the runtime tests.
	 * @returns {Object|null} `{light, isLit}` or null when the markup is incomplete.
	 */
	function createSharedLight(scope, deps) {
		var options = deps || {};
		var view = options.window || win || null;
		var doc = options.document || (view && view.document) || (win && win.document) || null;

		if (!scope || typeof scope.querySelector !== 'function') {
			return null;
		}

		if (typeof scope.getAttribute === 'function' && '1' === scope.getAttribute(SHARED_LIGHT_CLAIMED)) {
			return null;
		}

		var button = scope.querySelector(SHARED_LIGHT_BUTTON_SELECTOR);
		var message = scope.querySelector(SHARED_LIGHT_MESSAGE_SELECTOR);
		var particles = scope.querySelector(SHARED_LIGHT_PARTICLES_SELECTOR);

		if (!button || !message) {
			return null;
		}

		var lit = false;
		var particleTimer = null;

		function clearParticles() {
			if (particleTimer && view && typeof view.clearTimeout === 'function') {
				view.clearTimeout(particleTimer);
			}

			particleTimer = null;

			if (particles && typeof particles.replaceChildren === 'function') {
				particles.replaceChildren();
			} else if (particles) {
				while (particles.firstChild) {
					particles.removeChild(particles.firstChild);
				}
			}
		}

		function burst() {
			if (!particles || !doc || typeof doc.createElement !== 'function') {
				return;
			}

			if (prefersReducedMotion(view)) {
				return;
			}

			clearParticles();

			for (var index = 0; index < SHARED_LIGHT_PARTICLE_COUNT; index++) {
				var particle = doc.createElement('span');

				particle.className = 'ce-new-year-shared-light__particle';
				particle.setAttribute('aria-hidden', 'true');

				var angle = (index / SHARED_LIGHT_PARTICLE_COUNT) * Math.PI * 2;
				var distance = 34 + Math.random() * 30;

				particle.style.setProperty('--ce-ny-particle-x', Math.round(Math.cos(angle) * distance) + 'px');
				particle.style.setProperty('--ce-ny-particle-y', Math.round(Math.sin(angle) * distance) + 'px');
				particle.style.setProperty('--ce-ny-particle-delay', (index * 35) + 'ms');

				particles.appendChild(particle);
			}

			if (view && typeof view.setTimeout === 'function') {
				particleTimer = view.setTimeout(clearParticles, SHARED_LIGHT_PARTICLE_MS + SHARED_LIGHT_PARTICLE_COUNT * 35);
			}
		}

		function light() {
			if (lit) {
				return true;
			}

			lit = true;

			if (scope.classList && typeof scope.classList.add === 'function') {
				scope.classList.add(SHARED_LIGHT_LIT_CLASS);
			}

			if (typeof scope.setAttribute === 'function') {
				scope.setAttribute('data-ce-shared-light-state', 'lit');
			}

			message.removeAttribute('hidden');

			if (typeof button.setAttribute === 'function') {
				button.setAttribute('disabled', 'disabled');
			}

			button.setAttribute('aria-disabled', 'true');

			burst();

			return true;
		}

		if (typeof button.addEventListener === 'function') {
			button.addEventListener('click', function (event) {
				if (event && typeof event.preventDefault === 'function') {
					event.preventDefault();
				}

				light();
			});
		}

		if (typeof scope.setAttribute === 'function') {
			scope.setAttribute(SHARED_LIGHT_CLAIMED, '1');
		}

		button.removeAttribute('hidden');
		message.setAttribute('hidden', 'hidden');

		return {
			light: light,
			isLit: function () {
				return lit;
			}
		};
	}

	/** Upgrade every Shared Light scene on the page. */
	function bootSharedLights() {
		if (!win || !win.document || typeof win.document.querySelectorAll !== 'function') {
			return [];
		}

		var scopes = win.document.querySelectorAll(SHARED_LIGHT_SELECTOR);
		var lights = [];

		for (var index = 0; index < scopes.length; index++) {
			var light = createSharedLight(scopes[index]);

			if (light) {
				lights.push(light);
			}
		}

		return lights;
	}

	/**
	 * The ambient decoration: one tiny golden spark for the shared scheduler.
	 *
	 * The node carries the spark artwork inline (the same geometry as
	 * `spark.php`), so the decoration is visible the moment the scheduler
	 * appends it — before this change the factory returned an empty span with
	 * no artwork and no CSS, so the ambient layer never appeared at all. The
	 * timing, the per-session cap, the visibility pause and the node cleanup
	 * all belong to the shared framework; this factory only supplies the art.
	 *
	 * @returns {Element|null} A node for the shared scheduler, or null without a marker.
	 */
	function createAmbientDecoration() {
		if (!win || !win.document) {
			return null;
		}

		var marker = win.document.querySelector(AMBIENT_MARKER_SELECTOR);

		if (!marker) {
			return null;
		}

		var node = win.document.createElement('span');

		node.className = 'ce-ambient-decoration';
		node.setAttribute('aria-hidden', 'true');
		node.innerHTML = AMBIENT_SPARK_SVG;

		// Bounded, non-obstructive placement: near an edge, never centred, never
		// over the header or a fixed control (r10 §7.7).
		var edge = Math.random() < 0.5 ? 'left' : 'right';
		var top = 14 + Math.random() * 56;

		node.style[edge] = (2 + Math.random() * 6).toFixed(2) + '%';
		node.style.top = top.toFixed(2) + '%';
		node.style.width = (30 + Math.random() * 18).toFixed(0) + 'px';

		return node;
	}

	/**
	 * Boot the ambient placement through the SHARED framework.
	 *
	 * This was the missing link: `createAmbientDecoration()` has existed since the
	 * package shipped, but nothing ever handed it to the shared scheduler, so the New
	 * Year ambient layer never appeared on any page. The framework owns the interval,
	 * the per-session cap, the visibility pause, the reduced-motion stop and the node
	 * cleanup; this package only supplies the artwork.
	 *
	 * @returns {Object|null} The running scheduler, or null when the shared framework
	 *                        is unavailable.
	 */
	function bootAmbient() {
		var shared = frameworkFor(win);

		if (!shared || typeof shared.bootAmbientPlacement !== 'function') {
			return null;
		}

		return shared.bootAmbientPlacement({
			packageSlug: 'new_year',
			decorate: createAmbientDecoration
		});
	}

	/**
	 * Boot the package: welcome first, then the Shared Light, then the ambient layer.
	 *
	 * @returns {void}
	 */
	function boot() {
		if (!win || !win.document) {
			return;
		}

		var root = win.document.querySelector(WELCOME_SELECTOR);

		if (root) {
			createWelcome(root);
		}

		bootSharedLights();
		bootAmbient();
	}

	return {
		createWelcome: createWelcome,
		createSharedLight: createSharedLight,
		bootSharedLights: bootSharedLights,
		prefersReducedMotion: prefersReducedMotion,
		createAmbientDecoration: createAmbientDecoration,
		bootAmbient: bootAmbient,
		boot: boot
	};
});
