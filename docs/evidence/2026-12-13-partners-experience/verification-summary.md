# Partners experience verification summary

Date: 2026-12-13
Branch: `comemorative-events`
Starting SHA: `9206daa`

## Targeted and static checks

- `test-sponsor-archive-ordering.php`: 15 passed, 0 failed.
- `test-sponsor-archive-single-page.php`: 28 passed, 0 failed.
- `test-stage7-hero-sponsors.php`: 15 passed, 0 failed.
- `test-sponsor-directory-presentation.php`: 13 passed, 0 failed.
- `./scripts/run-tests.sh --scripts`: 22 suites passed, 0 failed.
- `./scripts/lint.sh`: PHP syntax clean; no new PHPCS violations; PHPStan clean.
- `./scripts/i18n-check.sh`: 3 passed, 0 failed; stale catalogues 0.
- `php scripts/generate-registry-docs.php --check`: registry OK; 11 plugins validated and 20 generated regions current.
- `git diff --check`: passed.

## Theme and aggregate suites

The theme-only run changed from 79 suites / 65 passed / 14 failed and 5,239
passed / 175 failed assertions before the change to 80 suites / 66 passed / 14
failed and 5,252 passed / 175 failed assertions after the change. The failing
theme suite list was identical before and after; the added presentation suite
passed.

The final aggregate run reported 171 in-process suites / 151 passed / 19
failed, 12,824 passed / 194 failed assertions, and 22/22 script suites passed.
Its HTTP acceptance stage was blocked before sending a request because the
running site's database did not match `CONEXAO_TEST_DB_NAME`.

## Browser checks

Read-only Playwright checks against the local running site reported:

- PT desktop: complete load, 1,440px viewport with no horizontal overflow, 4
  featured cards and 4 directory cards.
- PT mobile: complete load, 390px viewport with no horizontal overflow, 4
  featured cards and 4 directory cards.
- EN desktop: complete load, 1,440px viewport with no horizontal overflow, 4
  featured cards and 4 directory cards.
- PT dark mobile: actual theme-toggle interaction produced the dark theme with
  no horizontal overflow.

The local fixture has no partner artwork, so the screenshots prove layout and
responsive behaviour but not production artwork quality.

