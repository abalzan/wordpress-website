# Partner showcase placement evidence

Date: 2026-12-14
Branch: `comemorative-events`
Starting/final repository SHA: `4b995a5` (working tree changes are uncommitted)

## Browser evidence

- [Cursos PT desktop](cursos-pt-desktop.png): compact partner cards appear
  immediately below the page header and above the course filters.
- [Blog EN mobile dark theme](blog-en-mobile-dark.png): compact horizontal
  partner strip appears below the header, with dark theme and mobile behavior
  intact.

## Local HTTP structural check

Read-only requests to the running local site returned HTTP 200 for all 12 target
routes. Each target had exactly one `sponsor-featured-directory` section and its
position was after the `page-header`. The PT and EN `/apoiadores/` routes also
returned HTTP 200 and had zero showcase sections.

Target pairs checked: `/guias/`, `/eventos/`, `/cursos/`, `/lazer/`,
`/empregos/`, and `/blog/`.

## Content-scope check

The focused presentation contract passed 16/16 assertions, including a
published fixture without `_sponsor_featured`, one rendered card per directory
result, and absence of carousel markup. The local `/cursos/` response contained
4 showcase cards and the published REST scope also contained 4 partners in both
PT and EN.

## Verification limitations

- The repository HTTP acceptance runner was blocked before sending requests
  because its isolated test database does not match the database used by the
  running local site. The read-only HTTP checks above were run directly against
  the local site instead.
- The full repository contract recorded pre-existing unrelated failures; the
  changed showcase suite passed in that run. See the completion report for the
  complete failure list and comparison.
