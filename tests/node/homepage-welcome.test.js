/**
 * Runtime test — the SHARED homepage welcome dialog.
 *
 * Executed with `node --test` (see tests/scripts/verify-commemorative-runtime.py).
 * It loads the REAL `assets/js/commemorative.js` and drives
 * `createWelcomeDialog()` with a fake DOM, a fake window and fake session storage,
 * so the behaviour is PROVEN BY RUNNING IT — not by searching its source text.
 *
 * Why this file exists: `valentines_day`, `st_patricks_day`, `easter` and
 * `mothers_day` used to render their homepage hero as an inline band, so the signed
 * administrator preview showed a card under the hero instead of a popup. They now
 * opt into this one controller through `options.welcome` in the package registry, so
 * the interaction is shared rather than re-implemented per package. This suite pins
 * the contract those four packages inherit.
 *
 * Covered:
 *   - it opens immediately on the first eligible view, reveals the close control,
 *     locks the background and focuses the close button;
 *   - the dismissal key comes from the SERVER (`data-ce-welcome-key`), so the two
 *     occasions that share one visual identity keep separate sessions;
 *   - the signed private preview auto-opens the SAME modal and its close NEVER writes
 *     the dismissal key, so a reload shows the popup again;
 *   - a public dismissal is capped to the tab session and leaves NOTHING inline;
 *   - the top obstruction (admin bar / sticky header / preview notice) is measured
 *     through the shared helper and cleared on close;
 *   - incomplete markup or a missing `showModal()` fails closed;
 *   - a storage that throws never breaks the page;
 *   - Escape (`cancel`) and a genuine backdrop click both close;
 *   - the fallback's preview trigger drives the same modal;
 *   - a repeated boot claims nothing twice;
 *   - `bootWelcomeDialogs()` is silent when the page has no welcome root.
 *
 * @package Conexao_BR_Irlanda
 */

'use strict';

const test = require('node:test');
const assert = require('node:assert');
const path = require('node:path');

const THEME = path.join(__dirname, '..', '..', 'wp-content', 'themes', 'conexao-br-irlanda', 'assets', 'js');
const framework = require(path.join(THEME, 'commemorative.js'));

const KEY = 'ce_welcome_dismissed_valentines_day';
const OBSTRUCTION = '--ce-welcome-obstruction-top';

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
			return Object.prototype.hasOwnProperty.call(node.attributes, name) ? node.attributes[name] : null;
		},
		setAttribute(name, value) {
			node.attributes[name] = String(value);
		},
		removeAttribute(name) {
			delete node.attributes[name];
		},
		hasAttribute(name) {
			return Object.prototype.hasOwnProperty.call(node.attributes, name);
		},
		addEventListener(type, handler) {
			listeners[type] = listeners[type] || [];
			listeners[type].push(handler);
		},
		removeEventListener(type, handler) {
			listeners[type] = (listeners[type] || []).filter((item) => item !== handler);
		},
		dispatch(type, event) {
			(listeners[type] || []).forEach((handler) => handler(event || {}));
		},
		focus() {
			node.focused += 1;
		},
		showModal() {
			node.showModalCount += 1;
		},
		close() {
			node.closeCount += 1;
		}
	};

	return node;
}

/**
 * A tab-scoped storage double, optionally throwing on every access.
 *
 * @param {boolean} throws Whether every access throws.
 * @returns {Object} Storage double.
 */
function storage(throws) {
	const map = new Map();

	return {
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
 * Build one complete welcome, exactly as the shared shell renders it: a CLOSED
 * dialog, the compact fallback card and the hidden-until-wired preview trigger.
 *
 * @param {Object} options `{preview, dialog, close, showModal, obstructions, store, key}`.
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
	const rootAttributes = {
		'data-ce-welcome': '',
		'data-ce-welcome-key': Object.prototype.hasOwnProperty.call(opts, 'key') ? opts.key : KEY
	};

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
		/*
		 * Only the obstruction selectors answer, and only when asked for: the value is
		 * the bottom edge of that top-of-viewport element.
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
		sessionStorage: Object.prototype.hasOwnProperty.call(opts, 'store') ? opts.store : storage(false)
	};

	return { root, dialog, closeButton, previewTrigger, fallback, doc, view, html, body };
}

/**
 * Build the controller for one scene.
 *
 * @param {Object} parts Scene parts.
 * @param {Object} opts  `{store, key}`.
 * @returns {Object|null} Controller.
 */
function controller(parts, opts) {
	const options = opts || {};
	const deps = { document: parts.doc, window: parts.view };

	if (Object.prototype.hasOwnProperty.call(options, 'store')) {
		deps.storage = options.store;
	}

	if (Object.prototype.hasOwnProperty.call(options, 'key')) {
		deps.key = options.key;
	}

	return framework.createWelcomeDialog(parts.root, deps);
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

test('the dismissal key comes from the server, so each occasion keeps its own session', () => {
	const store = storage(false);
	const parts = scene({ store: store, key: 'ce_welcome_dismissed_dia_dos_namorados' });
	const welcome = controller(parts, { store: store });

	assert.ok(welcome, 'the controller exists');

	parts.closeButton.dispatch('click');

	assert.strictEqual(
		store.getItem('ce_welcome_dismissed_dia_dos_namorados'),
		'1',
		'the key rendered by the shell is the key that is written'
	);
	assert.strictEqual(store.getItem(KEY), null, 'the package-default key is not written instead');
});

test('the signed preview auto-opens the same modal and never writes the dismissal key', () => {
	const store = storage(false);
	const parts = scene({ preview: true, store: store });
	const welcome = controller(parts, { store: store });

	assert.ok(welcome, 'the controller exists');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'the preview opens the popup without a click');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'preview', 'the page state is "preview"');

	parts.closeButton.dispatch('click');

	assert.strictEqual(parts.dialog.closeCount, 1, 'the preview closes');
	assert.strictEqual(store.getItem(KEY), null, 'closing a preview writes NO dismissal key');
	assert.strictEqual(
		parts.html.getAttribute('data-ce-welcome-state'),
		'preview',
		'the closed preview leaves state "preview" (nothing inline)'
	);

	const again = scene({ preview: true, store: store });
	const secondWelcome = controller(again, { store: store });

	assert.ok(secondWelcome, 'a controller exists on reload');
	assert.strictEqual(again.dialog.showModalCount, 1, 'a reload of the preview opens the popup again');
});

test('the signed preview opens even when the tab already dismissed the public popup', () => {
	const store = storage(false);

	store.setItem(KEY, '1');

	const parts = scene({ preview: true, store: store });
	const welcome = controller(parts, { store: store });

	assert.ok(welcome, 'the controller exists');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'the administrator still inspects the popup');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'preview', 'the state is the signed preview');
});

test('a public dismissal is capped to the tab session and leaves nothing inline', () => {
	const store = storage(false);
	const parts = scene({ store: store });
	const welcome = controller(parts, { store: store });

	assert.ok(welcome, 'the controller exists');

	parts.closeButton.dispatch('click');

	assert.strictEqual(store.getItem(KEY), '1', 'the dismissal is recorded for the tab session');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'dismissed', 'the state is "dismissed"');
	assert.ok(!parts.dialog.classList.contains('is-welcome-open'), 'the open class is removed');
	assert.strictEqual(parts.dialog.hasAttribute('open'), false, 'the dialog is not left open as an inline card');
	assert.strictEqual(parts.closeButton.hasAttribute('hidden'), true, 'no dead close control is left behind');

	const again = scene({ store: store });
	const secondWelcome = controller(again, { store: store });

	assert.ok(secondWelcome, 'a controller still exists');
	assert.strictEqual(again.dialog.showModalCount, 0, 'a dismissed session does not reopen the popup');
	assert.strictEqual(again.html.getAttribute('data-ce-welcome-state'), 'dismissed', 'the state is "dismissed" on reload');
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
	const parts = scene({ showModal: false, dialog: true });
	const welcome = framework.createWelcomeDialog(parts.root, {
		document: parts.doc,
		window: parts.view,
		storage: storage(false)
	});

	assert.strictEqual(welcome, null, 'no controller is built');
	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'fallback', 'the page state is "fallback"');
	assert.strictEqual(parts.dialog.hasAttribute('open'), false, 'the dialog is never left open as an inline card');
});

test('a storage that throws never breaks the page', () => {
	const parts = scene();
	const welcome = controller(parts, { store: storage(true) });

	assert.ok(welcome, 'the controller still exists');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'the popup still opens');

	parts.closeButton.dispatch('click');

	assert.strictEqual(parts.html.getAttribute('data-ce-welcome-state'), 'dismissed', 'the in-memory flag still caps this document');
});

test('Escape (cancel) and a backdrop click both close the modal', () => {
	const escapeParts = scene();
	const escapeWelcome = controller(escapeParts);
	let prevented = false;

	assert.ok(escapeWelcome, 'the controller exists');

	escapeParts.dialog.dispatch('cancel', {
		preventDefault() {
			prevented = true;
		}
	});

	assert.strictEqual(prevented, true, 'the default cancel is prevented so the page state machine owns the close');
	assert.strictEqual(escapeParts.html.getAttribute('data-ce-welcome-state'), 'dismissed', 'Escape closes and marks the session');

	const backdropParts = scene();
	const backdropWelcome = controller(backdropParts);

	assert.ok(backdropWelcome, 'the second controller exists');

	backdropParts.dialog.dispatch('click', { target: backdropParts.dialog });

	assert.strictEqual(backdropParts.dialog.closeCount, 1, 'a genuine backdrop click closes the dialog');

	const innerParts = scene();

	controller(innerParts);
	innerParts.dialog.dispatch('click', { target: element({}) });

	assert.strictEqual(innerParts.dialog.closeCount, 0, 'a click INSIDE the card never closes it');
});

test('the fallback preview trigger drives the same modal', () => {
	// A preview never writes the dismissal flag, so the card can be closed and reopened
	// in the same session — which is exactly what a maintainer needs from the trigger.
	const parts = scene({ preview: true });
	const welcome = controller(parts);

	assert.ok(welcome, 'the controller exists');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'the preview already opened the popup');

	welcome.close();

	parts.previewTrigger.dispatch('click');

	assert.strictEqual(parts.dialog.showModalCount, 2, 'the trigger opens the same dialog again');
	assert.ok(parts.dialog.classList.contains('is-welcome-open'), 'the trigger produces a real modal');
});

test('a repeated boot claims nothing twice', () => {
	const parts = scene();
	const first = controller(parts);
	const second = controller(parts);

	assert.ok(first, 'the first controller exists');
	assert.strictEqual(second, null, 'the second boot claims nothing');
	assert.strictEqual(parts.dialog.showModalCount, 1, 'showModal() is never called twice');
});

test('bootWelcomeDialogs() is silent when the page has no welcome root', () => {
	const parts = scene();
	const empty = {
		querySelector: () => null
	};

	assert.strictEqual(
		framework.bootWelcomeDialogs({ document: empty, window: parts.view }),
		null,
		'no root means no controller (and no error)'
	);
});
