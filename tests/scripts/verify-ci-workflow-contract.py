#!/usr/bin/env python3
"""Stage I script-contract gate: the CI plugin-activation contract.

`.github/workflows/ci.yml` has three load-bearing properties, and every one of
them has been violated at least once by a change that looked harmless:

  1. **The WP-CLI image is pinned by digest.** On 2026-12-01 23:06 UTC the
     floating `wordpress:cli` tag was rebuilt with WP-CLI 3.0.1 (from 2.12.0).
     With no repository change at all the `integration` job started failing:
     WP-CLI 3 executes `wp plugin …` inside a FAKED wp-admin request, Polylang's
     setup wizard then issued a redirect, and WP-CLI aborted the process —
     silently, exit 0 — so every activation became a no-op that still
     "succeeded" (runs 46925980798 and 46936383602).
  2. **Activation is verified inside a normal WordPress bootstrap.** The job must
     ask WordPress itself (`wp eval` plus `is_plugin_active()`, the loaded
     symbols and the registered stages) and must NOT use `wp plugin is-active` as
     the evidence: in run 46936383602 that command exited 0 for two plugins that
     were not in `active_plugins` at all.
  3. **The verification is blocking.** No `continue-on-error` inside the
     integration job: a red gate must fail the job.

This gate reads the workflow only to prove those three properties, and it proves
it can fail by re-running every assertion against deliberately damaged copies.
Gate thresholds, suite lists and job ordering are NOT its business.

Exit code: 0 when every check passes, 1 otherwise. Standard library only.
"""

from __future__ import annotations

import os
import re
import sys

REPO_ROOT = os.environ.get("CONEXAO_REPO_ROOT") or os.path.abspath(
    os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..")
)
WORKFLOW = os.path.join(REPO_ROOT, ".github", "workflows", "ci.yml")

IMAGE_ENV = "WP_CLI_IMAGE"
DIGEST_REF = re.compile(r"^[A-Za-z0-9][\w.:/-]*@sha256:[0-9a-f]{64}$")
ENTRYPOINT_WP = re.compile(r"--entrypoint\s+wp\s+(\S+)")
JOB_KEY = re.compile(r"^  [A-Za-z0-9_-]+:\s*$", re.M)
PIN_DEFINITION = re.compile(rf"^\s*{IMAGE_ENV}:\s*(\S+)\s*$", re.M)


def strip_comments(text: str) -> str:
    """Drop whole-line YAML comments.

    The workflow legitimately NAMES the misleading command when it explains why
    it is not used, so a raw text search would false-positive on the
    explanation while still missing a change in behaviour.
    """
    return "\n".join(
        line for line in text.splitlines() if not line.lstrip().startswith("#")
    )


def integration_job(text: str) -> str:
    """The `integration:` job block, up to the next job key."""
    start = re.search(r"^  integration:\s*$", text, re.M)
    if not start:
        return ""
    rest = text[start.end():]
    end = JOB_KEY.search(rest)
    return rest[: end.start()] if end else rest


def check(text: str) -> list[str]:
    """Return every contract violation found in `text`. Empty means pass."""
    problems: list[str] = []
    body = strip_comments(text)

    # ---- 1. one pinned WP-CLI image, used by every wp invocation ----------
    pins = PIN_DEFINITION.findall(body)
    if len(pins) != 1:
        problems.append(f"{IMAGE_ENV} must be defined exactly once, found {len(pins)}")
    elif not DIGEST_REF.match(pins[0]):
        problems.append(f"{IMAGE_ENV} must be pinned by digest, found `{pins[0]}`")

    images = ENTRYPOINT_WP.findall(body)
    if not images:
        problems.append("no `--entrypoint wp` invocation was found")
    for reference in images:
        if reference != f'"${IMAGE_ENV}"':
            problems.append(
                "a `wp` invocation uses `%s` instead of the pinned $%s"
                % (reference, IMAGE_ENV)
            )

    stray = [
        line.strip()
        for line in body.splitlines()
        if "wordpress:cli" in line and not line.strip().startswith(f"{IMAGE_ENV}:")
    ]
    if stray:
        problems.append(
            "a bare `wordpress:cli` reference remains: " + stray[0]
        )

    # ---- 2. verification in a normal WordPress bootstrap -----------------
    if "is_plugin_active(" not in body:
        problems.append(
            "activation is not verified with is_plugin_active() in a normal "
            "WordPress bootstrap"
        )
    if "plugin is-active" in body:
        problems.append(
            "`wp plugin is-active` is used as evidence; its exit status was "
            "observed 0 for plugins that were not active"
        )

    # ---- 3. blocking -----------------------------------------------------
    if "continue-on-error" in integration_job(body):
        problems.append("the integration job must not use continue-on-error")

    return problems



def negative_proofs(text: str) -> list[tuple[str, str]]:
    """(label, mutated workflow) pairs the gate MUST reject."""
    mutations: list[tuple[str, str]] = []

    pin = PIN_DEFINITION.search(strip_comments(text))
    if pin:
        mutations.append(
            ("floating WP-CLI image tag", text.replace(pin.group(1), "wordpress:cli", 1))
        )
    mutations.append(
        ("verification no longer asks WordPress",
         text.replace("is_plugin_active(", "is_plugin_active_removed(", 1))
    )
    mutations.append(
        ("`wp plugin is-active` used as evidence",
         text.replace(
             'wp plugin activate "${FIXTURE_PLUGINS[@]}"',
             'wp plugin activate "${FIXTURE_PLUGINS[@]}"\n'
             "          wp plugin is-active conexao-translation-rollout",
             1,
         ))
    )
    mutations.append(
        ("continue-on-error inside the integration job",
         text.replace("  integration:\n", "  integration:\n    continue-on-error: true\n", 1))
    )
    return mutations


def main() -> int:
    if not os.path.exists(WORKFLOW):
        print(f"FAIL: the CI workflow is missing at {WORKFLOW}", file=sys.stderr)
        return 1

    with open(WORKFLOW, encoding="utf-8") as handle:
        text = handle.read()

    passed = 0
    failed = 0

    problems = check(text)
    if problems:
        failed += 1
        for problem in problems:
            print(f"FAIL: {problem}")
    else:
        passed += 1
        print(
            "PASS: the WP-CLI image is pinned by digest, activation is verified in "
            "a normal WordPress bootstrap, and the integration job is blocking"
        )

    for label, mutated in negative_proofs(text):
        if mutated == text:
            failed += 1
            print(f"FAIL: negative proof `{label}` could not be applied — the workflow shape changed")
            continue
        if check(mutated):
            passed += 1
            print(f"PASS: negative proof `{label}` is rejected")
        else:
            failed += 1
            print(f"FAIL: negative proof `{label}` was NOT rejected by the gate")

    print(f"{passed} passed, {failed} failed")
    return 0 if failed == 0 else 1


if __name__ == "__main__":
    sys.exit(main())
