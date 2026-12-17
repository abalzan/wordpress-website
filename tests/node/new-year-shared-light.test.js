/**
 * Runtime tests for the New Year Shared Light enhancement.
 *
 * The server-rendered message is the no-JavaScript fallback; this suite drives
 * the real package controller and proves that enhancement remains user-led,
 * one-shot, and respectful of reduced motion.
 */
'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const path = require('node:path');

const newYear = require(path.join(
	__dirname,
	'..',
	'..',
	'wp-content',
	'themes',
	'conexao-br-irlanda',
	'assets',
	'js',
	'presentations',
	'new_year',
	'new_year.js'
));

function element(attributes) {
	const attrs = Object.assign({}, attributes || {});
	const listeners = {};
	const children = [];
	const classes = new Set();
	const node = {
		children,
		classList: {
			add: (name) => classes.add(name),
			contains: (name) => classes.has(name)
		},
		style: { setProperty() {} },
		getAttribute: (name) => Object.prototype.hasOwnProperty.call(attrs, name) ? attrs[name] : null,
		setAttribute: (name, value) => { attrs[name] = String(value); },
		removeAttribute: (name) => { delete attrs[name]; },
		hasAttribute: (name) => Object.prototype.hasOwnProperty.call(attrs, name),
		addEventListener(type, handler) {
			listeners[type] = listeners[type] || [];
			listeners[type].push(handler);
		},
		dispatch(type) {
			(listeners[type] || []).forEach((handler) => handler({
				preventDefault() {}
			}));
		},
		appendChild(child) {
			children.push(child);
		},
		replaceChildren() {
			children.length = 0;
		},
		removeChild(child) {
			const index = children.indexOf(child);
			if (index !== -1) children.splice(index, 1);
		}
	};
	return node;
}

function scene(options) {
	const opts = Object.assign({ reducedMotion: false, particles: true }, options || {});
	const button = element({ hidden: 'hidden' });
	const message = element({});
	const particles = opts.particles ? element({}) : null;
	const nodes = {
		'[data-ce-shared-light-button]': button,
		'[data-ce-shared-light-message]': message,
		'[data-ce-shared-light-particles]': particles
	};
	const scope = element({});
	scope.querySelector = (selector) => Object.prototype.hasOwnProperty.call(nodes, selector) ? nodes[selector] : null;
	const doc = {
		createElement: () => element({})
	};
	const view = {
		document: doc,
		matchMedia: () => ({ matches: opts.reducedMotion }),
		setTimeout(callback) {
			view.timeoutCallback = callback;
			return 1;
		},
		clearTimeout() {
			view.timeoutCallback = null;
		},
		ConexaoCommemorative: {
			prefersReducedMotion: () => opts.reducedMotion
		}
	};
	return { scope, button, message, particles, doc, window: view };
}

test('enhancement reveals the button and activation lights once', () => {
	const parts = scene();
	const light = newYear.createSharedLight(parts.scope, parts);

	assert.ok(light);
	assert.strictEqual(parts.button.hasAttribute('hidden'), false);
	assert.strictEqual(parts.message.hasAttribute('hidden'), true);

	parts.button.dispatch('click');
	parts.button.dispatch('click');

	assert.strictEqual(light.isLit(), true);
	assert.strictEqual(parts.scope.getAttribute('data-ce-shared-light-state'), 'lit');
	assert.strictEqual(parts.scope.classList.contains('is-lit'), true);
	assert.strictEqual(parts.message.hasAttribute('hidden'), false);
	assert.strictEqual(parts.button.getAttribute('disabled'), 'disabled');
	assert.strictEqual(parts.particles.children.length, 8);
});

test('reduced motion still reveals the message without creating particles', () => {
	const parts = scene({ reducedMotion: true });
	newYear.createSharedLight(parts.scope, parts);
	parts.button.dispatch('click');

	assert.strictEqual(parts.message.hasAttribute('hidden'), false);
	assert.strictEqual(parts.particles.children.length, 0);
});

test('incomplete markup fails closed without claiming the scene', () => {
	const scope = element({});
	scope.querySelector = () => null;

	assert.strictEqual(newYear.createSharedLight(scope, {}), null);
	assert.strictEqual(scope.hasAttribute('data-ce-shared-light-claimed'), false);
});

test('a scene is upgraded only once', () => {
	const parts = scene();
	const first = newYear.createSharedLight(parts.scope, parts);

	assert.ok(first);
	assert.strictEqual(newYear.createSharedLight(parts.scope, parts), null);
});

test('the ambient factory and welcome controller remain exported', () => {
	assert.strictEqual(typeof newYear.createAmbientDecoration, 'function');
	assert.strictEqual(typeof newYear.createWelcome, 'function');
});
