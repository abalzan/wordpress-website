/**
 * Commemorative presentation framework — shared JavaScript.
 *
 * Loaded ONLY when at least one commemorative placement renders (r10 §7.9).
 * It provides the reusable capabilities every package needs, and no artwork:
 *
 *   1. `prefersReducedMotion()` — the single reduced-motion query.
 *   2. `sessionCounter()` — a namespaced, tab-scoped counter used for the
 *      per-package session cap. `sessionStorage` survives internal navigation and
 *      reloads in the SAME tab and is cleared when the tab (the session) ends, so
 *      a genuinely new session starts the count again. Nothing is written to
 *      `localStorage`, cookies or the server: no persistent tracking.
 *   3. `createAmbientScheduler()` — ONE timer for the whole placement (never one
 *      per decoration), randomised intervals inside the configured bounds, at
 *      most one decoration at a time, node removal after each occurrence, a
 *      visibility pause with a fresh interval plus a cooldown, and a hard stop
 *      under reduced motion.
 *   4. `createWelcomeDialog()` — the homepage welcome dialog used by every package
 *      that presents its hero as a welcome (`options.welcome` in the package
 *      registry): a real `showModal()` modal with tab-session dismissal, scroll
 *      lock/restore, focus restore, the measured top obstruction, preview auto-open
 *      and a no-modal fallback. ONE implementation, so no package ships a second.
 *   5. `measureTopObstruction()` — the shared top-of-viewport measurement used by
 *      any card that must stay below the admin bar, the sticky header and the
 *      signed-preview notice.
 *
 * The module is dependency-injected (document, timers, clock, storage, media
 * query) so the same code is executed by the Node runtime test in
 * `tests/node/commemorative-ambient.test.js` — the behaviour is proven by
 * running it, not by grepping its source.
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
		root.ConexaoCommemorative = api;
	}
})(typeof window !== 'undefined' ? window : null, function (win) {
	'use strict';

	var STORAGE_PREFIX = 'conexao-ce-ambient:';
	var RESUME_COOLDOWN_MS = 3000;

	/**
	 * What may occupy the top of the viewport on a real page.
	 *
	 * The WordPress admin bar (only for a logged-in editor), the theme's sticky
	 * header and the non-dismissible signed-preview notice. A top-layer `<dialog>`
	 * paints ABOVE all of them, so a package that pins a card to the top of the
	 * screen must offset it by their combined height — otherwise the preview notice
	 * and the admin bar disappear behind the card they are supposed to explain.
	 */
	var TOP_OBSTRUCTION_SELECTORS = ['#wpadminbar', '.site-header', '.conexao-preview-banner'];

	/**
	 * The height of whatever occupies the top of the viewport, in CSS pixels.
	 *
	 * Read-only: `getBoundingClientRect()` on at most three elements, no
	 * mutation, no observer, no timer. Each candidate must be intersecting the
	 * TOP HALF of the viewport — an element scrolled out of view, or one that
	 * starts halfway down the page, is not an obstruction. Returns `0` when
	 * nothing obstructs (the caller's `max()` then falls back to the safe area).
	 *
	 * @param {Document} [doc]       Document to measure (defaults to the page).
	 * @param {string[]} [selectors] Selectors to measure (defaults to the list above).
	 * @returns {number} Rounded obstruction height in pixels, never negative.
	 */
	function measureTopObstruction(doc, selectors) {
		var source = doc || (win && win.document) || null;

		if (!source || typeof source.querySelector !== 'function') {
			return 0;
		}

		var list = selectors && selectors.length ? selectors : TOP_OBSTRUCTION_SELECTORS;
		var viewport = win && typeof win.innerHeight === 'number' ? win.innerHeight : 0;
		var bottom = 0;

		for (var index = 0; index < list.length; index++) {
			var element = null;

			try {
				element = source.querySelector(list[index]);
			} catch (error) {
				element = null;
			}

			if (!element || typeof element.getBoundingClientRect !== 'function') {
				continue;
			}

			var rect = element.getBoundingClientRect();

			if (!rect || rect.height <= 0 || rect.bottom <= 0) {
				continue;
			}

			if (viewport > 0 && rect.top >= viewport / 2) {
				continue;
			}

			if (rect.bottom > bottom) {
				bottom = rect.bottom;
			}
		}

		return bottom > 0 ? Math.round(bottom) : 0;
	}

	function prefersReducedMotion() {
		if (!win || typeof win.matchMedia !== 'function') {
			return false;
		}
		return !!win.matchMedia('(prefers-reduced-motion: reduce)').matches;
	}

	/**
	 * A tab-scoped counter for one package occurrence.
	 *
	 * @param {Object} options {package, year, storage}
	 * @returns {Object} {key, read, increment, reset}
	 */
	function sessionCounter(options) {
		var opts = options || {};
		var packageSlug = String(opts.package || 'package');
		var year = String(opts.year || 'current');
		var storage = opts.storage || null;
		var key = STORAGE_PREFIX + packageSlug + ':' + year;
		var memory = 0;

		function read() {
			if (!storage) {
				return memory;
			}
			try {
				var raw = storage.getItem(key);
				var parsed = raw ? parseInt(raw, 10) : 0;
				return isFinite(parsed) && parsed > 0 ? parsed : 0;
			} catch (error) {
				return memory;
			}
		}

		function increment() {
			var next = read() + 1;
			memory = next;
			if (storage) {
				try {
					storage.setItem(key, String(next));
				} catch (error) {
					// Storage unavailable: the in-memory count still bounds this page.
				}
			}
			return next;
		}

		function reset() {
			memory = 0;
			if (!storage) {
				return;
			}
			try {
				storage.removeItem(key);
			} catch (error) {
				// Nothing to do: the key simply stays.
			}
		}

		return { key: key, read: read, increment: increment, reset: reset };
	}

	function normaliseConfig(config) {
		var source = config && typeof config === 'object' ? config : {};
		var min = Math.max(1000, parseInt(source.intervalMinMs, 10) || 60000);
		var max = Math.max(min, parseInt(source.intervalMaxMs, 10) || min);
		var subsequentMin = Math.max(1000, parseInt(source.subsequentIntervalMinMs, 10) || min);
		var subsequentMax = Math.max(subsequentMin, parseInt(source.subsequentIntervalMaxMs, 10) || subsequentMin);
		var durationMin = Math.max(200, parseInt(source.durationMinMs, 10) || 2000);
		var durationMax = Math.max(durationMin, parseInt(source.durationMaxMs, 10) || durationMin);

		return {
			energy: source.energy || 'calm',
			intervalMinMs: min,
			intervalMaxMs: max,
			subsequentIntervalMinMs: subsequentMin,
			subsequentIntervalMaxMs: subsequentMax,
			durationMinMs: durationMin,
			durationMaxMs: durationMax,
			maxSimultaneous: 1,
			sessionCap: Math.max(1, parseInt(source.sessionCap, 10) || 1)
		};
	}

	function randomBetween(min, max, random) {
		var r = typeof random === 'function' ? random() : Math.random();
		return min + Math.floor(r * (max - min + 1));
	}

	/**
	 * Create the single ambient scheduler for one placement.
	 *
	 * @param {Object} options Injected collaborators.
	 * @returns {Object} {start, stop, schedule, show, stats}
	 */
	function createAmbientScheduler(options) {
		var opts = options || {};
		var doc = opts.document || (win && win.document) || null;
		var container = opts.container || null;
		var config = normaliseConfig(opts.config);
		var createDecoration = opts.createDecoration;
		var timer = typeof opts.setTimeout === 'function' ? opts.setTimeout : (win && win.setTimeout);
		var untimer = typeof opts.clearTimeout === 'function' ? opts.clearTimeout : (win && win.clearTimeout);
		var random = typeof opts.random === 'function' ? opts.random : Math.random;
		var visibility = typeof opts.visibility === 'function' ? opts.visibility : function () {
			return doc ? doc.visibilityState : 'visible';
		};
		var reduced = typeof opts.reducedMotion === 'function' ? opts.reducedMotion : prefersReducedMotion;
		var counter = opts.counter || sessionCounter({
			package: opts.packageSlug,
			year: opts.occurrenceYear,
			storage: opts.storage
		});

		var handle = null;
		var activeNode = null;
		var removeTimer = null;
		var appeared = false;
		var stopped = false;

		function isEligible() {
			if (stopped || !container) {
				return false;
			}
			if (reduced()) {
				return false;
			}
			if ('visible' !== visibility()) {
				return false;
			}
			return counter.read() < config.sessionCap;
		}

		function nextDelay() {
			return appeared
				? randomBetween(config.subsequentIntervalMinMs, config.subsequentIntervalMaxMs, random)
				: randomBetween(config.intervalMinMs, config.intervalMaxMs, random);
		}

		function clearPending() {
			if (null !== handle && untimer) {
				untimer(handle);
			}
			handle = null;
		}

		function removeActive() {
			if (null !== removeTimer && untimer) {
				untimer(removeTimer);
				removeTimer = null;
			}
			if (activeNode && activeNode.parentNode) {
				activeNode.parentNode.removeChild(activeNode);
			}
			activeNode = null;
		}

		function schedule(extraDelay) {
			clearPending();

			if (!isEligible() || null !== activeNode) {
				return;
			}

			var delay = nextDelay() + (typeof extraDelay === 'number' ? extraDelay : 0);

			handle = timer(function () {
				handle = null;
				show();
			}, delay);
		}

		function show() {
			if (!isEligible() || null !== activeNode) {
				return;
			}

			var node = createDecoration ? createDecoration() : null;

			if (!node) {
				schedule();
				return;
			}

			node.className = (node.className ? node.className + ' ' : '') + 'ce-ambient-decoration';
			node.setAttribute('aria-hidden', 'true');
			node.setAttribute('tabindex', '-1');
			node.style.pointerEvents = 'none';

			container.appendChild(node);
			activeNode = node;
			appeared = true;
			counter.increment();

			var duration = randomBetween(config.durationMinMs, config.durationMaxMs, random);

			removeTimer = timer(function () {
				removeTimer = null;
				removeActive();
				schedule();
			}, duration);
		}

		function onVisibilityChange() {
			if ('visible' === visibility()) {
				schedule(RESUME_COOLDOWN_MS);
			} else {
				clearPending();
				if (activeNode) {
					removeActive();
				}
			}
		}

		function start() {
			stopped = false;
			schedule();
		}

		function stop() {
			stopped = true;
			clearPending();
			removeActive();
		}

		return {
			start: start,
			stop: stop,
			schedule: schedule,
			show: show,
			onVisibilityChange: onVisibilityChange,
			isEligible: isEligible,
			isRunning: function () {
				return !stopped;
			},
			stats: function () {
				return {
					count: counter.read(),
					cap: config.sessionCap,
					appeared: appeared,
					active: null !== activeNode
				};
			}
		};
	}


	/* ===== 4. The homepage welcome dialog (shared) ===== */

	/*
	 * ONE controller for every package that presents its homepage hero as a welcome.
	 *
	 * The server (`template-parts/commemorative/homepage-hero.php`, when the placement
	 * declares `options.welcome`) renders the celebration ONCE inside a native <dialog>
	 * that ships CLOSED, plus a compact fallback card; this controller calls
	 * `showModal()` on the first eligible homepage view of a TAB SESSION, locks the
	 * background scroll, restores focus on close and records the tab-session dismissal
	 * (never from a signed preview). It creates no timer, no interval, no
	 * `requestAnimationFrame` loop and no network request, reads no clock, and never
	 * decides whether an event is active — the server does that.
	 *
	 * This lives in the SHARED framework because the contract is identical for every
	 * package: the package supplies only a selector and its own stylesheet. A package
	 * script that shipped its own copy would be a second implementation of the same
	 * interaction, which the commemorative rules forbid.
	 */
	var WELCOME_SELECTOR = '[data-ce-welcome]';
	var WELCOME_DIALOG_SELECTOR = '[data-ce-welcome-dialog]';
	var WELCOME_CLOSE_SELECTOR = '[data-ce-welcome-close]';
	var WELCOME_PREVIEW_OPEN_SELECTOR = '[data-ce-welcome-preview-open]';
	var WELCOME_STATE = 'data-ce-welcome-state';
	var WELCOME_PREVIEW = 'data-ce-welcome-preview';
	var WELCOME_CLAIMED = 'data-ce-welcome-claimed';
	var WELCOME_KEY_ATTRIBUTE = 'data-ce-welcome-key';
	var WELCOME_OPEN_CLASS = 'is-welcome-open';
	var WELCOME_LOCK_CLASS = 'ce-welcome-locked';
	var WELCOME_DEFAULT_KEY = 'ce_welcome_dismissed';
	var WELCOME_OBSTRUCTION_PROPERTY = '--ce-welcome-obstruction-top';

	/**
	 * The tab-scoped store, or null when the browser denies it.
	 *
	 * Merely reading `window.sessionStorage` throws in some private modes, so even the
	 * property access is guarded.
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
	 * `sessionStorage` is cleared when the session ends, so a genuinely new session is
	 * eligible again. Nothing leaves the tab: no cookie, no `localStorage`, no server.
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

	/**
	 * Read one attribute without assuming the element came from a real DOM.
	 *
	 * @param {Element} element Element.
	 * @param {string}  name    Attribute name.
	 * @returns {string|null} The value, or null.
	 */
	function welcomeAttribute(element, name) {
		return element && typeof element.getAttribute === 'function' ? element.getAttribute(name) : null;
	}

	/**
	 * Build the welcome controller for one `[data-ce-welcome]` root.
	 *
	 * Page states (`data-ce-welcome-state` on <html>): `pending` (parse-time guard) →
	 * `open` / `dismissed` / `fallback` / `preview`. Every state the controller owns
	 * hides the fallback card, so the card never sits in the hero flow beside the modal.
	 * Fails closed: no dialog, no close control or no `showModal()` keeps the dialog
	 * closed and leaves the compact fallback card as the usable state.
	 *
	 * @param {Element} root    The `[data-ce-welcome]` element.
	 * @param {Object}  options {document, window, storage, key, lockClass, obstructionProperty}.
	 * @returns {Object|null} `{open, close, isOpen}`, or null when it must not exist.
	 */
	function createWelcomeDialog(root, options) {
		var opts = options || {};
		var doc = opts.document || (win && win.document) || null;
		var view = opts.window || win || null;

		if (!root || typeof root.querySelector !== 'function') {
			return null;
		}

		// Idempotence: a repeated boot on an already-claimed root adds nothing.
		if ('1' === welcomeAttribute(root, WELCOME_CLAIMED)) {
			return null;
		}

		var dialog = root.querySelector(WELCOME_DIALOG_SELECTOR);
		var closeButton = root.querySelector(WELCOME_CLOSE_SELECTOR);
		var lockClass = opts.lockClass || WELCOME_LOCK_CLASS;
		var obstructionProperty = opts.obstructionProperty || WELCOME_OBSTRUCTION_PROPERTY;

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

		// The close control ships `hidden` and is revealed ONLY while the modal is open,
		// so a page that never opened it never shows a dead button.
		function revealClose() {
			if (closeButton && typeof closeButton.removeAttribute === 'function') {
				closeButton.removeAttribute('hidden');
			}
		}

		// Fail closed: incomplete markup, or an engine without a modal dialog, keeps the
		// dialog CLOSED (never an inline card) and leaves the compact fallback card as the
		// usable state — with no control that cannot work.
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

		var keyName = opts.key || welcomeAttribute(root, WELCOME_KEY_ATTRIBUTE) || WELCOME_DEFAULT_KEY;
		// An explicit `storage` (including `null`, which the tests use to force the
		// in-memory fallback) wins; otherwise the browser's tab store is read guarded.
		var flag = createSessionFlag(
			Object.prototype.hasOwnProperty.call(opts, 'storage') ? opts.storage : welcomeStorage(view),
			keyName
		);
		var modal = false;
		var previousFocus = null;
		var scroll = null;

		function isPreview() {
			return '1' === welcomeAttribute(root, WELCOME_PREVIEW);
		}

		/**
		 * Write the measured top obstruction onto the dialog.
		 *
		 * The card lives in the browser's top layer, which paints ABOVE the WordPress
		 * admin bar, the sticky header and the signed-preview notice, so the stylesheet
		 * pins it below `max(16px, safe-area, var(--ce-welcome-obstruction-top))`. The
		 * measurement belongs to this shared framework — never to a package.
		 */
		function measureObstruction() {
			if (!modal || !dialog.style || typeof dialog.style.setProperty !== 'function') {
				return;
			}

			var top = 0;

			try {
				top = measureTopObstruction(doc);
			} catch (error) {
				top = 0;
			}

			dialog.style.setProperty(obstructionProperty, top + 'px');
		}

		function clearObstruction() {
			if (!dialog.style || typeof dialog.style.removeProperty !== 'function') {
				return;
			}

			dialog.style.removeProperty(obstructionProperty);
		}

		// Layout can still settle AFTER the first measurement (late images, web fonts, a
		// header that reflows, a resize or an orientation change), so the obstruction is
		// re-measured while — and only while — the card is open.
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
				doc.documentElement.classList.add(lockClass);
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
				doc.documentElement.classList.remove(lockClass);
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

			// A visitor's tab-session dismissal suppresses the PUBLIC welcome only. The
			// signed private preview is an administrator inspecting the experience, so it
			// always opens — including after a public dismissal in the same tab (the
			// documented preview contract: "a reload shows the popup again").
			if (!isPreview() && flag && flag.read()) {
				setState('dismissed');
				return;
			}

			previousFocus = doc && typeof doc.activeElement !== 'undefined' ? doc.activeElement : null;

			lockScroll();

			dialog.showModal();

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

			// Pin the card below the admin bar, the sticky header and the signed-preview
			// notice (the top layer would otherwise cover them).
			measureObstruction();
			bindObstructionListeners();

			focusQuietly(closeButton);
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
		// automatically (the signed preview auto-opens the modal), but it stays wired so a
		// maintainer who reveals it by hand drives the SAME modal — and so no dead control
		// can ever exist in the fallback.
		var previewTrigger = root.querySelector(WELCOME_PREVIEW_OPEN_SELECTOR);

		if (previewTrigger && typeof previewTrigger.addEventListener === 'function') {
			previewTrigger.addEventListener('click', function (event) {
				if (event && typeof event.preventDefault === 'function') {
					event.preventDefault();
				}

				open();
			});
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

		// A dismissal in THIS tab session suppresses the public welcome and leaves
		// nothing inline: no band, no card, no reserved height.
		if (!isPreview() && flag.read()) {
			setState('dismissed');
		}

		// The signed private preview auto-opens the SAME modal and never touches the
		// visitor dismissal key, so a reload shows the popup again.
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
	 * Boot the welcome dialog rendered on this page -- at most one, because the
	 * dispatcher renders one package per request.
	 *
	 * @param {Object} options {document, window, storage, root, selector}.
	 * @returns {Object|null} The controller, or null.
	 */
	function bootWelcomeDialogs(options) {
		var opts = options || {};
		var doc = opts.document || (win && win.document) || null;

		if (!doc || typeof doc.querySelector !== 'function') {
			return null;
		}

		var root = opts.root || doc.querySelector(opts.selector || WELCOME_SELECTOR);

		if (!root) {
			return null;
		}

		return createWelcomeDialog(root, opts);
	}

	/**
	 * Boot every ambient placement rendered on the page.
	 *
	 * Each package supplies its own decoration factory; the timer, the cap, the
	 * visibility handling and the cleanup stay here, so no package may ship a
	 * second AMBIENT scheduler. The one approved exception is the Halloween
	 * mobile navigation surprise in
	 * `presentations/halloween/halloween.js`, whose own scheduler drives that
	 * package's navigation effect (never the ambient layer).
	 *
	 * @param {Object} options {packageSlug, decorate}
	 * @returns {Object|null} The running scheduler, or null.
	 */
	function bootAmbientPlacement(options) {
		var opts = options || {};

		if (!win || !win.document) {
			return null;
		}

		var container = win.document.querySelector('[data-ce-placement="site_wide_ambient"][data-ce-package="' + opts.packageSlug + '"]');

		if (!container || typeof opts.decorate !== 'function') {
			return null;
		}

		var config = {};

		try {
			config = JSON.parse(container.getAttribute('data-ce-ambient-config') || '{}');
		} catch (error) {
			config = {};
		}

		var scheduler = createAmbientScheduler({
			container: container,
			config: config,
			packageSlug: opts.packageSlug,
			occurrenceYear: config.occurrenceYear,
			storage: (function () {
				try {
					return win.sessionStorage;
				} catch (error) {
					return null;
				}
			}()),
			createDecoration: opts.decorate
		});

		win.document.addEventListener('visibilitychange', scheduler.onVisibilityChange);
		win.addEventListener('pagehide', scheduler.stop);
		win.addEventListener('pageshow', function (event) {
			if (event.persisted) {
				scheduler.start();
			}
		});

		if (win.matchMedia) {
			var query = win.matchMedia('(prefers-reduced-motion: reduce)');
			var onChange = function () {
				if (query.matches) {
					scheduler.stop();
				} else {
					scheduler.start();
				}
			};

			if (typeof query.addEventListener === 'function') {
				query.addEventListener('change', onChange);
			} else if (typeof query.addListener === 'function') {
				query.addListener(onChange);
			}
		}

		scheduler.start();

		return scheduler;
	}

	return {
		STORAGE_PREFIX: STORAGE_PREFIX,
		WELCOME_SELECTOR: WELCOME_SELECTOR,
		WELCOME_STATE: WELCOME_STATE,
		WELCOME_OPEN_CLASS: WELCOME_OPEN_CLASS,
		WELCOME_OBSTRUCTION_PROPERTY: WELCOME_OBSTRUCTION_PROPERTY,
		createSessionFlag: createSessionFlag,
		welcomeStorage: welcomeStorage,
		createWelcomeDialog: createWelcomeDialog,
		bootWelcomeDialogs: bootWelcomeDialogs,
		RESUME_COOLDOWN_MS: RESUME_COOLDOWN_MS,
		TOP_OBSTRUCTION_SELECTORS: TOP_OBSTRUCTION_SELECTORS,
		prefersReducedMotion: prefersReducedMotion,
		measureTopObstruction: measureTopObstruction,
		sessionCounter: sessionCounter,
		normaliseConfig: normaliseConfig,
		randomBetween: randomBetween,
		createAmbientScheduler: createAmbientScheduler,
		bootAmbientPlacement: bootAmbientPlacement
	};
});

