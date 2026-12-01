<?php
/**
 * Three-state theme preference (system / light / dark) + footer relocation.
 *
 * The theme control has three states: "system" (the default — follow the
 * operating system), "light" and "dark". A manual choice always beats the OS
 * preference, persists in the existing `conexao-theme` localStorage key, and is
 * cleared by "Usar tema do sistema" so the page resumes following the OS. The
 * single `.theme-toggle` moved from the header to the footer.
 *
 * This suite pins the split so a future edit cannot:
 *
 *   1. leave a second `.theme-toggle` behind in the header (or anywhere else),
 *      or lose the moon/sun SVGs during the move;
 *   2. let the pre-paint snippet regress to two states, stop writing the
 *      preference attribute the footer indicator reads, or write a stored value
 *      straight into `data-theme` (which would match no CSS);
 *   3. drop the `matchMedia('(prefers-color-scheme: dark)')` OS listener, the
 *      allowlist that makes an invalid stored value fall back to "system", the
 *      system reset, or the legacy value compatibility;
 *   3b. persist "system" as a theme value, migrate a stored non-manual value by
 *      clearing unrelated storage, or let a repeated initialisation stack a
 *      second OS listener;
 *   4. lose the CSS half of the feature: `color-scheme`, the
 *      `@media (prefers-color-scheme: dark)` baseline, or the CSS-only
 *      indicator that keeps the state word right on the first painted frame;
 *   5. resurrect a header-scoped `.header-actions .theme-toggle` rule.
 *
 * Read-only: it reads theme source files and creates, updates and deletes
 * nothing.
 *
 * @package conexao-br-irlanda
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

/**
 * Read a theme source file once.
 *
 * @param string $relative_path Path relative to the theme root.
 * @return string File contents (empty when missing).
 */
function conexao_theme_preference_source( $relative_path ) {
	static $cache = array();
	if ( ! isset( $cache[ $relative_path ] ) ) {
		$file                    = dirname( __DIR__ ) . '/' . $relative_path;
		$cache[ $relative_path ] = file_exists( $file ) ? (string) file_get_contents( $file ) : '';
	}
	return $cache[ $relative_path ];
}

$header     = conexao_theme_preference_source( 'header.php' );
$footer     = conexao_theme_preference_source( 'footer.php' );
$main_js    = conexao_theme_preference_source( 'assets/js/main.js' );
$editorial  = conexao_theme_preference_source( 'assets/css/editorial.css' );
$header_nav = conexao_theme_preference_source( 'assets/css/header-nav.css' );

test_title( 'Three-state theme preference and footer theme control' );

// --- A. Exactly one toggle, in the footer --------------------------------
test_section( 'A. One toggle in the DOM, relocated to the footer' );

assert_equals(
	0,
	substr_count( $header, 'class="theme-toggle"' ),
	'header.php no longer renders a .theme-toggle button'
);

assert_equals(
	1,
	substr_count( $footer, 'class="theme-toggle"' ),
	'footer.php renders exactly one .theme-toggle button'
);

// The footer control must live inside the brand column, i.e. inside
// .footer-brand — not as a fifth grid child (which re-flowed the legal column).
$brand_open = strpos( $footer, 'class="footer-brand"' );
$brand_end  = strpos( $footer, '<!-- Explore -->' );
$theme_pos  = strpos( $footer, 'class="footer-theme"' );
assert_true(
	false !== $brand_open && false !== $brand_end && false !== $theme_pos
		&& $theme_pos > $brand_open && $theme_pos < $brand_end,
	'the footer theme control sits inside .footer-brand (not as an extra grid child)'
);

foreach ( array( 'theme-toggle-icon--moon', 'theme-toggle-icon--sun' ) as $icon ) {
	assert_true(
		1 === substr_count( $footer, $icon ),
		'the footer toggle keeps the ' . $icon . ' icon wrapper exactly once'
	);
}

assert_true(
	false !== strpos( $footer, 'M21 12.79A9 9 0 1 1 11.21 3' ),
	'the moon path is preserved verbatim in the footer control'
);
assert_true(
	false !== strpos( $footer, '<circle cx="12" cy="12" r="5">' ),
	'the sun glyph is preserved verbatim in the footer control'
);

// --- B. Pre-paint resolution before any stylesheet ------------------------
test_section( 'B. Pre-paint resolution (no flash of the wrong theme)' );

$script_open = strpos( $header, '<script>' );
$wp_head     = strpos( $header, '<?php wp_head(); ?>' );
$script_end  = false !== $script_open ? strpos( $header, '</script>', $script_open ) : false;

assert_true(
	false !== $script_open && false !== $script_end && false !== $wp_head && $script_end < $wp_head,
	'the inline theme snippet is emitted before wp_head() (therefore before any stylesheet)'
);

$snippet = ( false !== $script_open && false !== $script_end )
	? substr( $header, $script_open, $script_end - $script_open )
	: '';

assert_true(
	false !== strpos( $snippet, "matchMedia('(prefers-color-scheme: dark)')" ),
	'the snippet resolves the OS preference with matchMedia(prefers-color-scheme: dark)'
);
assert_true(
	false !== strpos( $snippet, "root.setAttribute('data-theme', theme)" )
		&& false !== strpos( $snippet, "root.setAttribute('data-theme-preference', preference)" ),
	'the snippet writes BOTH the resolved theme and the preference attribute'
);
assert_true(
	false !== strpos( $snippet, "var preference = 'system'" )
		&& false !== strpos( $snippet, "preference === 'system'" ),
	'system is the default state and the source of the resolved theme'
);
assert_true(
	false !== strpos( $snippet, "if (stored === 'light' || stored === 'dark')" ),
	'a stored value is allowlisted before use (an invalid value falls back to system)'
);
assert_true(
	false !== strpos( $snippet, 'root.style.colorScheme = theme' ),
	'the snippet sets color-scheme so the browser paints its own UI in the resolved theme'
);
assert_true(
	false === strpos( $snippet, "setAttribute('data-theme', 'light')" ),
	'the old two-state catch-all fallback ("always light") is gone'
);

$footer     = conexao_theme_preference_source( 'footer.php' );
$main_js    = conexao_theme_preference_source( 'assets/js/main.js' );
$editorial  = conexao_theme_preference_source( 'assets/css/editorial.css' );
$header_nav = conexao_theme_preference_source( 'assets/css/header-nav.css' );

// --- C. Interaction: manual override, persistence, OS listener ------------
test_section( 'C. main.js keeps one engine, three states and the OS listener' );

assert_true(
	false !== strpos( $main_js, "var THEME_KEY = 'conexao-theme'" ),
	'the existing conexao-theme storage key is reused (no second storage mechanism)'
);
assert_true(
	false !== strpos( $main_js, 'localStorage.setItem(THEME_KEY, next)' ),
	'a manual toggle writes the manual value'
);
assert_true(
	false !== strpos( $main_js, 'localStorage.removeItem(THEME_KEY)' ),
	'"Usar tema do sistema" clears the manual override'
);
assert_true(
	false !== strpos( $main_js, "matchMedia('(prefers-color-scheme: dark)')" )
		&& false !== strpos( $main_js, "query.addEventListener('change', onSystemChange)" ),
	'the page subscribes to OS theme changes'
);
assert_true(
	(bool) preg_match( "/if \\(readThemePreference\\(\\) === 'system'\\)/", $main_js ),
	'the OS listener only re-applies the theme while no manual preference exists'
);
assert_true(
	0 === preg_match( "/localStorage\\.setItem\\(\\s*THEME_KEY\\s*,\\s*'system'/", $main_js ),
	'system mode never persists "system" as a theme value (it removes the key instead)'
);
assert_true(
	false !== strpos( $main_js, "toggle.setAttribute('aria-pressed'" )
		&& false !== strpos( $main_js, "reset.setAttribute('aria-pressed'" ),
	'both controls publish their state through aria-pressed'
);
assert_true(
	false !== strpos( $main_js, "if (stored === 'light' || stored === 'dark')" ),
	'legacy stored values ("light"/"dark") written by the previous version stay valid'
);

// --- D. The footer control exposes all three states -----------------------
test_section( 'D. Footer indicator exposes Sistema / Claro / Escuro' );

foreach ( array( 'system' => 'Sistema', 'light' => 'Claro', 'dark' => 'Escuro' ) as $state => $label ) {
	assert_true(
		(bool) preg_match(
			'/data-theme-state="' . preg_quote( $state, '/' ) . '"><\?php esc_html_e\( \'' . preg_quote( $label, '/' ) . '\'/',
			$footer
		),
		'the footer renders the "' . $label . '" state value for data-theme-state="' . $state . '"'
	);
}

assert_true(
	false !== strpos( $footer, "esc_html_e( 'Usar tema do sistema'" ),
	'the footer offers the "Usar tema do sistema" reset as a real button'
);
assert_true(
	(bool) preg_match( '/class="footer-theme-reset"[^>]*data-theme-reset/', $footer ),
	'the reset button is identified by data-theme-reset (the selector main.js binds to)'
);
assert_true(
	false !== strpos( $footer, 'role="group"' ) && false !== strpos( $footer, "esc_attr_e( 'Tema do site'" ),
	'the footer control is one labelled group for assistive technology'
);

// --- E. The CSS half: color-scheme, media query, CSS-only indicator --------
test_section( 'E. CSS: OS media query baseline, color-scheme, indicator' );

assert_true(
	(bool) preg_match( '/@media \(prefers-color-scheme: dark\)/', $editorial ),
	'editorial.css contains the @media (prefers-color-scheme: dark) baseline'
);
assert_true(
	(bool) preg_match( '/@media \(prefers-color-scheme: dark\)\s*\{\s*:root:not\(\[data-theme\]\)/', $editorial ),
	'the media-query baseline is scoped to :root:not([data-theme]) so it can never fight the resolved theme'
);
assert_true(
	(bool) preg_match( '/:root\[data-theme="dark"\]\s*\{[^}]*color-scheme:\s*dark;/s', $editorial )
		&& (bool) preg_match( '/:root\s*\{[^}]*color-scheme:\s*light;/s', $editorial ),
	'color-scheme follows the resolved theme (light default, dark override)'
);
assert_true(
	(bool) preg_match(
		'/\[data-theme-preference="light"\]\s+\.footer-theme-state-value\[data-theme-state="light"\]/',
		$editorial
	),
	'the state word is switched by CSS from data-theme-preference (correct on the first frame)'
);
assert_true(
	(bool) preg_match( '/\.footer-theme \.theme-toggle\s*\{[^}]*width:\s*40px;[^}]*height:\s*40px;/s', $editorial ),
	'the footer toggle keeps a 40x40 target of its own (>=40px, WCAG 2.5.8)'
);
assert_true(
	(bool) preg_match( '/\.footer-theme-reset\s*\{[^}]*min-height:\s*44px;/s', $editorial ),
	'the reset button keeps a 44px minimum touch target'
);
assert_true(
	(bool) preg_match( '/\.footer-theme \.theme-toggle:focus-visible,[\s\S]{0,80}\.footer-theme-reset:focus-visible\s*\{[^}]*outline:/s', $editorial ),
	'both footer controls keep a visible focus ring'
);

// --- F. No header-scoped toggle styling survives --------------------------
test_section( 'F. No header theme-toggle rules survive the move' );

assert_true(
	false === strpos( $header_nav, '.theme-toggle' ),
	'header-nav.css no longer carries .theme-toggle order/size rules'
);
assert_true(
	false === strpos( $editorial, '.header-actions .theme-toggle' ),
	'editorial.css no longer carries .header-actions .theme-toggle rules'
);

// --- G. Design system untouched ------------------------------------------
test_section( 'G. The existing design system is preserved' );

$dark_mode = conexao_theme_preference_source( 'assets/css/dark-mode.css' );
assert_true(
	false !== strpos( $dark_mode, '.theme-toggle {' )
		&& false !== strpos( $dark_mode, '[data-theme="dark"] .theme-toggle .theme-toggle-icon--moon' ),
	'dark-mode.css remains the owner of the location-independent toggle geometry and icon swap'
);
assert_true(
	0 === preg_match( '/\.footer-theme[^{]*\{[^}]*!important/s', $editorial ),
	'the footer control introduces no !important'
);
assert_true(
	false !== strpos( $editorial, '--ed-radius-pill' ) && false !== strpos( $editorial, 'rgba(255, 255, 255, 0.06)' ),
	'the footer control reuses the editorial tokens (pill radius) and footer-local colours'
);

// --- H. System-first storage: absence is the only representation ----------
test_section( 'H. "System" is the absence of the key; legacy values migrate safely' );

// The pre-paint snippet must migrate a stored non-manual value (an older
// explicit 'system', or garbage) by deleting THAT ONE KEY. It must never write
// a preference during initialisation and never touch unrelated storage.
assert_true(
	false !== strpos( $snippet, '} else if (stored !== null)' ),
	'the pre-paint snippet migrates a stored non-manual value instead of ignoring it'
);
assert_true(
	false !== strpos( $snippet, "localStorage.removeItem('conexao-theme')" ),
	'the snippet removes the legacy key so "system" becomes an absent preference'
);
assert_true(
	false === strpos( $snippet, 'setItem' ),
	'the snippet never writes a preference during initialisation'
);
assert_true(
	false === strpos( $snippet, 'localStorage.clear' ),
	'the snippet never clears unrelated localStorage data'
);

// The runtime controller applies the same rule on every read: a manual choice is
// returned untouched, and only then is a non-manual value migrated away.
$manual_return = strpos( $main_js, 'return stored;' );
$migration     = strpos( $main_js, 'if (stored !== null)' );
assert_true(
	false !== $manual_return && false !== $migration && $manual_return < $migration,
	'main.js returns a manual choice untouched and only then migrates a non-manual value'
);
assert_true(
	false === strpos( $main_js, 'localStorage.clear' ),
	'main.js never clears unrelated localStorage data'
);

// Listeners are created once: a cached MediaQueryList, kept references and a
// re-entry guard, so navigation or a repeated initialisation cannot stack them.
assert_true(
	false !== strpos( $main_js, 'if (!themeRuntime.query && window.matchMedia)' ),
	'the theme media query is cached (one MediaQueryList per page, not one per call)'
);
assert_true(
	false !== strpos( $main_js, 'if (themeRuntime.initialised) return;' ),
	'a re-entry guard stops initThemeToggle() from binding the listeners twice'
);
assert_true(
	false !== strpos( $main_js, 'themeRuntime.onSystemChange = onSystemChange' )
		&& false !== strpos( $main_js, 'themeRuntime.onStorage = onStorage' )
		&& false !== strpos( $main_js, 'window.addEventListener(\'storage\', onStorage)' ),
	'both document-level listeners are kept by reference (a named, single pair)'
);
assert_true(
	1 === substr_count( $main_js, 'query.addEventListener(\'change\', onSystemChange)' ),
	'exactly one OS change listener registration exists in the controller'
);

// Explicit manual choices are never converted to system during initialisation,
// and nothing outside the theme key is ever removed.
$theme_removals = substr_count( $main_js, 'localStorage.removeItem(THEME_KEY)' );
$all_removals   = (int) preg_match_all( '/localStorage\.removeItem\(/', $main_js );
assert_true(
	$theme_removals >= 2 && $theme_removals === $all_removals,
	'every localStorage removal in the controller targets the theme key only (reset + legacy migration)'
);

test_finish( 'theme-preference' );

