/**
 * Runtime test — the New Year homepage welcome dialog.
 *
 * Executed with `node --test` (see tests/scripts/verify-commemorative-runtime.py).
 * It loads the REAL `assets/js/presentations/new_year/new_year.js` and drives
 * `createWelcome()` with a fake DOM, a fake window and fake session storage, so
 * the behaviour is PROVEN BY RUNNING IT — not by searching its source text.
 *
 * Why this file exists: the New Year package shipped the whole welcome markup and
 * controller while its stylesheet had NO dialog rules at all, so the card opened at
 * the viewport origin, the fallback card stayed in the flow beside it and the close
 * control was never revealed. Nothing above the browser layer could see that. The
 * CSS half is asserted by `test-commemorative-packages.php`; the controller half
 * is asserted here.
 *
 * Covered:
 *   - it opens immediately on the first eligible view, reveals the close control,
 *     locks the background and focuses the close button;
 *   - the signed private preview auto-opens the SAME modal and its close NEVER
 *     writes the dismissal key, so a reload shows it again;
 *   - a public dismissal is capped to the tab session and leaves NOTHING inline
 *     (closed dialog, hidden close, state "dismissed");
 *   - the top obstruction (admin bar / sticky header / preview notice) is measured
 *     through the SHARED framework helper and cleared on close — this package never
 *     re-implements the measurement;
 *   - incomplete markup or a missing `showModal()` fails closed (state "fallback",
 *     close hidden, no dead control);
 *   - a storage that throws never breaks the page;
 *   - Escape (`cancel`) and a genuine backdrop click both close;
 *   - the fallback's preview trigger drives the same modal;
 *   - a repeated boot claims nothing twice.
 *
 * @package Conexao_BR_Irlanda
 */

'use strict';

const test = require('node:test');
const assert = require('node:assert');
const path = require('node:path');

const THEME = path.join(__dirname, '..', '..', 'wp-content', 'themes', 'conexao-br-irlanda', 'assets', 'js');

const newYear = require(path.join(THEME, 'presentations', 'new_year', 'new_year.js'));
const framework = require(path.join(THEME, 'commemorative.js'));

const KEY = 'ce_new_year_welcome_dismissed_v1';
const OBSTRUCTION = '--ce-new-year-welcome-obstruction-top';

/* ------------------------------------------------------------------------- */
/* Test doubles                                                              */
/* ------------------------------------------------------------------------- */

/**
 * A minimal element: attributes, classList, listeners, focus, dialog methods and a
 * CSSOM-compatible inline style.
 *
 * @param {Object} attributes Initial attributes.
 * @returns {Object} Fake element.
 */
function element(attributes) {
	const store = Object.assign({}, attributes || {});
	const listeners = {};
	const styleProps = {};

	const node = {
		attributes: store,
		focused: 0,
		showModalCount: 0,
		closeCount: 0,
		style: {
			setProperty(name, value) {
				styleProps[name] = String(value);
			},
			removeProperty(name) {
				delete styleProps[name];
			},
			getPropertyValue(name) {
				return Object.prototype.hasOwnProperty.call(styleProps, name) ? styleProps[name] : '';
			}
		},
		classList: {
			names: new Set(),
			add(name) {
				node.classList.names.add(name);
			},
			remove(name) {
				node.classList.names.delete(name);
			},
			contains(name) {
				return node.classList.names.has(name);
			}
		},
		getAttribute(name) {
			return Object.prototype.hasOwnProperty.call(store, name) ? store[name] : null;
		},
		setAttribute(name, value) {
			store[name] = String(value);
		},
		removeAttribute(name) {
			delete store[name];
		},
		hasAttribute(name) {
			return Object.prototype.hasOwnProperty.call(store, name);
		},
		addEventListener(type, handler) {
			listeners[type] = listeners[type] || [];
			listeners[type].push(handler);
		},
		dispatch(type, event) {
			const payload = Object.assign({ currentTarget: node, target: node }, event || {});

			payload.preventDefault = () => {
				payload.defaultPrevented = true;
			};

			(listeners[type] || []).forEach((handler) => handler(payload));

			return payload;
		},
		focus() {
			node.focused += 1;
		},
		showModal() {
			node.showModalCount += 1;
			node.setAttribute('open', '');
		},
		close() {
			node.closeCount += 1;
			node.removeAttribute('open');
		}
	};

	return node;
}

/**
 * A fake sessionStorage.
 *
 * @param {boolean} throws Make every access throw, like a denied private mode.
 * @returns {Object} Storage.
 */
function storage(throws) {
	const map = new Map();

	return {
		map: map,
		getItem(key) {
			if (throws) {
				throw new Error('SecurityError');
			}
			return map.has(key) ? map.get(key) : null;
		},
		setItem(key, value) {
			if (throws) {
				throw new Error('SecurityError');
			}
			map.set(key, String(value));
		}
	};
}

/**
 * Build one complete welcome, exactly as the server renders it: a CLOSED dialog,
 * the compact fallback card and the hidden-until-wired preview trigger.
 *
 * @param {Object} options `{preview, dialog, close, showModal, obstructions, store}`.
 * @returns {Object} The parts plus a document/window pair.
 */
function scene(options) {
	const opts = Object.assign({ preview: false, dialog: true, close: true, showModal: true }, options || {});
	const html = element({});
	const body = element({});

	body.style = { position: '', top: '', left: '', right: '', width: '', overflow: '' };

	const dialog = element({ 'data-ce-welcome-dialog': '' });

	if (!opts.showModal) {
		delete dialog.showModal;
	}

	const closeButton = element({ 'data-ce-welcome-close': '', hidden: 'hidden' });
	const previewTrigger = element({ 'data-ce-welcome-preview-open': '', hidden: 'hidden' });
	const fallback = element({ 'data-ce-welcome-fallback': '' });
	const rootAttributes = { 'data-ce-welcome': '' };

	if (opts.preview) {
		rootAttributes['data-ce-welcome-preview'] = '1';
		dialog.setAttribute('data-ce-welcome-preview', '1');
	}

	const root = element(rootAttributes);

	root.querySelector = (selector) => {
		if ('[data-ce-welcome-dialog]' === selector) {
			return opts.dialog ? dialog : null;
		}

		if ('[data-ce-welcome-close]' === selector) {
			return opts.close ? closeButton : null;
		}

		if ('[data-ce-welcome-preview-open]' === selector) {
			return previewTrigger;
		}

		return null;
	};

	const doc = {
		documentElement: html,
		body: body,
		activeElement: null,
		readyState: 'interactive',
		/**
		 * Only the obstruction selectors answer, and only when asked for: the value
		 * is the bottom edge of that top-of-viewport element. This is the surface the
		 * SHARED framework helper reads, so the package never re-implements it.
		 */
		querySelector: (selector) => {
			if (opts.obstructions && Object.prototype.hasOwnProperty.call(opts.obstructions, selector)) {
				const bottom = opts.obstructions[selector];
				const obstruction = element({});

				obstruction.getBoundingClientRect = () => ({
					top: 0,
					bottom: bottom,
					left: 0,
					right: 0,
					width: 0,
					height: bottom
				});

				return obstruction;
			}

			return null;
		},
		addEventListener() {},
		removeEventListener() {}
	};

	const view = {
		document: doc,
		innerHeight: 800,
		pageYOffset: 0,
		scrollTo() {},
		addEventListener() {},
		removeEventListener() {},
		sessionStorage: opts.store || storage(false),
		// The shared framework, exactly as the page loads it (`commemorative.js`
		// is a dependency of this package's script).
		ConexaoCommemorative: framework
	};

	if (opts.noFramework) {
		view.ConexaoCommemorative = undefined;
	}

	return { root, dialog, closeButton, previewTrigger, fallback, doc, view, html, body };
}

/**
 * Build the controller for one scene.
 *
 * @param {Object} parts Scene parts.
 * @param {Object} opts  `{store}`.
 * @returns {Object|null} Controller.
 */
function controller(parts, opts) {
	const options = opts || {};

	return newYear.createWelcome(parts.root, {
		document: parts.doc,
		window: parts.view,
		storage: Object.prototype.hasOwnProperty.call(options, 'store') ? options.store : storage(false)
	});
}


/* ------------------------------------------------------------------------- */
/* Cases                                                                     */
/* ------------------------------------------------------------------------- */

test('it opens immediately on the first eligible view', () => {
	const parts = scene();
	const welcome = controller(parts);

	assert.ok(welcome, 'the controller exists');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'showModal() was called exactly once');
	assert.ok(parts.dialog.classList.contains('is-welcome-open'), 'the open class is applied');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'open', 'the page state is "open"');
	assert.strictEqual(parts.closeButton.hasAttribute('hidden'), false, 'the close control is revealed');
	assert.strictEqual(parts.body.style.position, 'fixed', 'the background scroll is locked');
	assert.ok(parts.closeButton.focused >= 1, 'focus moved to the close control');
});

test('the signed preview auto-opens the same modal and never writes the dismissal key', () => {
	const store = storage(false);
	const parts = scene({ preview: true, store: store });
	const welcome = controller(parts, { store: store });

	assert.ok(welcome, 'the controller exists in preview');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'the preview opens the modal without a click');
	assert.strictEqual(parts.dialog.getAttribute('data-ce-welcome-preview'), '1', 'the dialog is marked as a preview');
	assert.strictEqual(store.getItem(KEY), null, 'opening a preview writes nothing');

	parts.closeButton.dispatch('click');

	assert.strictEqual(parts.dialog.closeCount, 1, 'the preview closes');
	assert.strictEqual(store.getItem(KEY), null, 'closing a preview NEVER writes the visitor dismissal key');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'preview', 'the state stays "preview"');

	// A reload in the same session (the same storage) shows the popup again.
	const again = scene({ preview: true, store: store });
	const secondWelcome = controller(again, { store: store });

	assert.ok(secondWelcome, 'the reload builds a controller again');
	assert.strictEqual(again.dialog.showModalCount, 1, 'the preview reopens after a reload');
});

test('a public dismissal persists for the tab session and leaves no welcome promotion', () => {
	const store = storage(false);
	const parts = scene({ store: store });
	const welcome = controller(parts, { store: store });

	parts.closeButton.dispatch('click');

	assert.strictEqual(store.getItem(KEY), '1', 'the dismissal is recorded for the tab session');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'dismissed', 'the state is "dismissed"');
	assert.strictEqual(parts.dialog.hasAttribute('open'), false, 'the dialog is closed');
	assert.strictEqual(parts.dialog.classList.contains('is-welcome-open'), false, 'the card is no longer open');
	assert.strictEqual(parts.closeButton.hasAttribute('hidden'), true, 'the close control hides again');
	assert.strictEqual(parts.body.style.position, '', 'the background scroll is restored');

	// Same session: a second page view does NOT reopen and keeps the promotion hidden.
	const again = scene({ store: store });
	const secondWelcome = controller(again, { store: store });

	assert.ok(secondWelcome, 'a controller still exists');
	assert.strictEqual(again.dialog.showModalCount, 0, 'a dismissed session does not reopen the popup');
	assert.strictEqual(again.html.getAttribute('data-ce-welcome-state'), 'dismissed', 'the state is "dismissed" on reload');
});


test('the real browser sessionStorage is used when no storage is injected', () => {
	const store = storage(false);
	const parts = scene({ store: store });
	const welcome = newYear.createWelcome(parts.root, {
		document: parts.doc,
		window: parts.view
	});

	assert.ok(welcome, 'the controller exists without an injected storage object');
	parts.closeButton.dispatch('click');

	assert.strictEqual(store.getItem(KEY), '1', 'the real sessionStorage receives the dismissal key');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'dismissed', 'the state is dismissed');

	const again = scene({ store: store });
	const secondWelcome = newYear.createWelcome(again.root, {
		document: again.doc,
		window: again.view
	});

	assert.ok(secondWelcome, 'a reload builds a controller again');
	assert.strictEqual(again.dialog.showModalCount, 0, 'the real sessionStorage prevents reopening on reload');
	assert.strictEqual(again.html.getAttribute('data-ce-welcome-state'), 'dismissed', 'the reloaded page stays dismissed');
});

test('the card is pinned below the measured top obstruction, and cleared on close', () => {
	const parts = scene({ obstructions: { '#wpadminbar': 32, '.conexao-preview-banner': 58, '.site-header': 123 } });
	const welcome = controller(parts);

	assert.ok(welcome, 'the controller exists');
	assert.strictEqual(
		parts.dialog.style.getPropertyValue(OBSTRUCTION),
		'123px',
		'the deepest top obstruction wins (admin bar + notice + sticky header)'
	);

	parts.closeButton.dispatch('click');

	assert.strictEqual(parts.dialog.style.getPropertyValue(OBSTRUCTION), '', 'the offset is cleared on settle');
});

test('without the shared framework the card still opens, it just loses the offset', () => {
	const parts = scene({ noFramework: true, obstructions: { '#wpadminbar': 32 } });
	const welcome = controller(parts);

	assert.ok(welcome, 'the controller exists');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'the modal still opens');
	assert.strictEqual(
		parts.dialog.style.getPropertyValue(OBSTRUCTION),
		'',
		'no offset is invented without the shared measurement helper'
	);
});

test('incomplete markup fails closed: the dialog stays closed and the fallback carries the page', () => {
	const parts = scene({ close: false });
	const welcome = controller(parts);

	assert.strictEqual(welcome, null, 'no controller is built');
	assert.strictEqual(parts.dialog.showModalCount, 0, 'showModal() is never called');
	assert.strictEqual(parts.dialog.hasAttribute('open'), false, 'the dialog keeps its server-rendered CLOSED state');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'fallback', 'the page state is "fallback"');
	assert.strictEqual(parts.closeButton.hasAttribute('hidden'), true, 'no dead close control is offered');
});

test('a missing showModal() fails closed on the same path', () => {
	const parts = scene({ showModal: false });
	const welcome = controller(parts);

	assert.strictEqual(welcome, null, 'no controller is built');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'fallback', 'the page state is "fallback"');
	assert.strictEqual(parts.dialog.hasAttribute('open'), false, 'the dialog is never left open as an inline card');
});

test('a storage that throws never breaks the page', () => {
	const parts = scene();
	const welcome = controller(parts, { store: storage(true) });

	assert.ok(welcome, 'the controller still exists');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'the modal opens');

	parts.closeButton.dispatch('click');

	assert.strictEqual(parts.dialog.closeCount, 1, 'it still closes');
	assert.strictEqual(
		parts.html.getAttribute('data-ce-welcome-state'),
		'dismissed',
		'the in-memory flag still caps this document'
	);
});

test('Escape (cancel) and a backdrop click both close the modal', () => {
	const parts = scene();
	controller(parts);

	parts.dialog.dispatch('cancel');
	assert.strictEqual(parts.dialog.closeCount, 1, 'cancel closes the dialog');

	const second = scene();
	controller(second);

	second.dialog.dispatch('click', { target: second.dialog });
	assert.strictEqual(second.dialog.closeCount, 1, 'a genuine backdrop click closes the dialog');

	const third = scene();
	controller(third);

	third.dialog.dispatch('click', { target: element({}) });
	assert.strictEqual(third.dialog.closeCount, 0, 'a click on the card contents never closes it');
});

test('the fallback preview trigger drives the same modal', () => {
	const parts = scene({ preview: true });
	const welcome = controller(parts);

	assert.ok(welcome, 'the controller exists');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'the preview already opened the card');

	parts.closeButton.dispatch('click');
	assert.strictEqual(parts.dialog.closeCount, 1, 'it closed');

	// The trigger ships hidden; revealing it by hand must reach the SAME dialog.
	parts.previewTrigger.dispatch('click');

	assert.strictEqual(parts.dialog.showModalCount, 2, 'the wired trigger reopens the same dialog');
});

test('a repeated boot claims nothing twice', () => {
	const parts = scene();
	controller(parts);

	assert.strictEqual(parts.root.getAttribute('data-ce-welcome-claimed'), '1', 'the root is claimed');

	const second = controller(parts);

	assert.strictEqual(second, null, 'a second controller is never built');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'showModal() was still called only once');
});

test('the ambient factory fails closed without a window', () => {
	assert.strictEqual(
		newYear.createAmbientDecoration(),
		null,
		'no window means no decoration, and never a throw'
	);
	assert.strictEqual(typeof framework.measureTopObstruction, 'function', 'the shared measurement helper is exported');
	assert.strictEqual(framework.measureTopObstruction(null), 0, 'it answers 0 without a document instead of throwing');
});

