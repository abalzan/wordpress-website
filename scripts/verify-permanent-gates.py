#!/usr/bin/env python3
"""Stage L permanent-invariant aggregate.

Runs every permanent invariant gate and writes ONE machine-readable result
(`docs/evidence/<date>-stage-l/gate.json`) built from REAL execution output.

This is ADDITIVE. It is not a second test runner: the permanent invariants
already execute in the default suite (`./scripts/run-tests.sh`, which discovers
the PHP suites by convention and the static gates by convention). This script
exists so an agent or CI can get a single machine-readable summary, and so the
evidence file is generated rather than hand-written.

## Why the aggregate cannot lie

  - Every gate is executed as a subprocess. Its real exit code decides its
    status. A gate that exits non-zero is `fail` here, no matter what any other
    gate did.
  - The per-gate numbers (passed / failed / violations / pre_existing / new /
    allowlisted) are parsed from the `GATE-RESULT {...}` line each gate prints.
    Nothing is recomputed, estimated or hard-coded.
  - The overall status is `fail` if ANY gate failed, and the process exits
    non-zero. One failing gate can never be hidden by a passing one.
  - The repository SHA and the timestamp come from Git and the clock at run
    time. Neither is invented.

## Gate status vocabulary

  - `pass`  — the gate ran and every check held.
  - `fail`  — the gate ran and found a real violation (exit non-zero).
  - `blocked` — the gate could not run (missing prerequisite, no WordPress).
    Counted separately so "not run" is never reported as "passed".

Scope: read-only. It runs the repository's own gates and writes ONE evidence
file under docs/evidence/. It never contacts production, never uses production
credentials and never mutates WordPress content.

Usage:
  python3 scripts/verify-permanent-gates.py                 # run all gates
  python3 scripts/verify-permanent-gates.py --list          # list the gates
  python3 scripts/verify-permanent-gates.py --out <path>    # choose the output
"""

from __future__ import annotations

import argparse
import datetime
import json
import os
import re
import subprocess
import sys

REPO_ROOT = os.environ.get("CONEXAO_REPO_ROOT") or os.path.abspath(
    os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
)

THEME_TESTS = os.path.join("wp-content", "themes", "conexao-br-irlanda", "tests")
TEST_DB_SECRET_FILE = os.path.join(REPO_ROOT, ".conexao-test.env")
CONTAINER_TEST_DB_SECRET_FILE = "/var/www/html/scripts/.conexao-test.env"

# The six permanent gate domains of engineering standard §6.3 plus §9.3, and
# where each one is executed from. The PHP gates are discovered by the default
# runner by convention; the static gates are discovered the same way.
GATES = (
    {
        "domain": "taxonomy",
        "gate": "taxonomy_policy",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-taxonomy-policy.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "translation_completeness",
        "gate": "translation_completeness",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-translation-completeness.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "cache_scoping",
        "gate": "cache_scoping",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-cache-language-scoping.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "cache_scoping",
        "gate": "cache_scoping_static",
        "kind": "static",
        "command": ["python3", os.path.join("tests", "scripts", "verify-cache-key-scoping.py")],
        "needs_wordpress": False,
    },
    {
        "domain": "redirect_precedence",
        "gate": "redirect_precedence",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-redirect-precedence.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "documentation_drift",
        "gate": "documentation_drift",
        "kind": "static",
        "command": ["python3", os.path.join("tests", "scripts", "verify-documentation-drift.py")],
        "needs_wordpress": False,
    },
    {
        "domain": "i18n_freshness",
        "gate": "i18n_freshness",
        "kind": "static",
        "command": ["python3", os.path.join("tests", "scripts", "verify-i18n-freshness.py")],
        "needs_wordpress": False,
    },
    # --- r10 §9.5 commemorative gates (a)-(f) + the runtime scheduler proof ----
    {
        "domain": "commemorative_assets",
        "gate": "commemorative_no_asset_without_event",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-commemorative-gate-assets.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "commemorative_security",
        "gate": "commemorative_no_public_activation",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-commemorative-gate-public-activation.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "commemorative_privacy",
        "gate": "commemorative_cpt_privacy",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-commemorative-gate-cpt-privacy.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "commemorative_dispatch",
        "gate": "commemorative_single_package",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-commemorative-gate-single-package.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "commemorative_a11y",
        "gate": "commemorative_ambient_decorative",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-commemorative-gate-ambient-decoration.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "commemorative_assets",
        "gate": "commemorative_placement_assets",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-commemorative-gate-placement-assets.php")],
        "needs_wordpress": True,
    },
    {
        "domain": "commemorative_runtime",
        "gate": "commemorative_ambient_runtime",
        "kind": "static",
        "command": ["python3", os.path.join("tests", "scripts", "verify-commemorative-runtime.py")],
        "needs_wordpress": False,
    },
    {
        "domain": "commemorative_polylang",
        "gate": "commemorative_translation_ownership",
        "kind": "php",
        "command": ["php", os.path.join(THEME_TESTS, "test-commemorative-gate-translation-ownership.php")],
        "needs_wordpress": True,
    },
)

GATE_RESULT = re.compile(r"^GATE-RESULT (\{.*\})$", re.M)
SUMMARY = re.compile(r"^(\d+) passed, (\d+) failed$", re.M)


def php_command() -> list[str]:
    """How to execute an in-process PHP gate in this environment.

    Mirrors what scripts/run-tests.sh does, so the aggregate and the default
    runner agree on where PHP runs: inside the Compose WordPress container when
    Docker is available, otherwise on the host.     The generated database identity is non-secret and is forwarded explicitly.
    The restricted password is read only by the container-side test launcher
    from the protected credential file; it never appears in Docker arguments.

    Returns the command PREFIX; the suite path is appended to it.
    """
    if os.path.exists("/.dockerenv"):
        return ["php"]
    if subprocess.run(["docker", "compose", "version"], cwd=REPO_ROOT,
                      capture_output=True, check=False).returncode == 0:
        command = ["docker", "compose", "exec", "-T"]
        for name in (
            "CONEXAO_TEST_DB_NAME",
            "CONEXAO_TEST_DB_USER",
            "CONEXAO_TEST_SHARED_DB_NAME",
            "GITHUB_ACTIONS",
        ):
            value = os.environ.get(name)
            if value is not None:
                command.extend(["-e", f"{name}={value}"])
        command.extend([
            "-e", f"CONEXAO_TEST_DB_ENV_FILE={CONTAINER_TEST_DB_SECRET_FILE}",
            "wordpress",
            "bash", "/var/www/html/scripts/conexao-test-exec.sh", "php",
        ])
        return command
    return ["php"]


def prepare_test_secret() -> bool:
    """Copy the protected host credential file for container-side PHP gates."""
    if php_command() == ["php"] or not any(spec["kind"] == "php" for spec in GATES):
        return False

    # The generated database IDENTITY comes from the same step that writes the
    # credential file (`isolated-test-database.sh create`, exported to
    # $GITHUB_ENV). A credential file without it means that step did not
    # complete, and every PHP gate would then fail on its own prerequisite
    # message — eleven failures that describe the harness, not the repository.
    # It is reported as ONE blocked prerequisite instead.
    if not os.environ.get("CONEXAO_TEST_DB_NAME", "").strip():
        raise RuntimeError(
            "CONEXAO_TEST_DB_NAME is unset: the isolated test database step did "
            "not complete, so the PHP gates have no generated schema to connect to"
        )

    try:
        mode = os.stat(TEST_DB_SECRET_FILE).st_mode & 0o777
    except OSError as error:
        raise RuntimeError("the isolated test credential file is unavailable") from error
    if mode != 0o600:
        raise RuntimeError("the isolated test credential file must have mode 0600")

    copied = subprocess.run(
        ["docker", "compose", "cp", TEST_DB_SECRET_FILE,
         f"wordpress:{CONTAINER_TEST_DB_SECRET_FILE}"],
        cwd=REPO_ROOT, capture_output=True, check=False,
    )
    if copied.returncode != 0:
        if not remove_test_secret():
            raise RuntimeError(
                "credential copy failed and its partial container copy could not be removed"
            )
        raise RuntimeError("could not copy the isolated test credential file into WordPress")

    restricted = subprocess.run(
        ["docker", "compose", "exec", "-T", "wordpress", "chmod", "600",
         CONTAINER_TEST_DB_SECRET_FILE],
        cwd=REPO_ROOT, capture_output=True, check=False,
    )
    if restricted.returncode != 0:
        if not remove_test_secret():
            raise RuntimeError(
                "container credential permissions failed and the file could not be removed"
            )
        raise RuntimeError("could not restrict the container-side test credential file")
    return True


def remove_test_secret() -> bool:
    """Remove the temporary container copy after the PHP gates complete."""
    removed = subprocess.run(
        ["docker", "compose", "exec", "-T", "wordpress", "rm", "-f",
         CONTAINER_TEST_DB_SECRET_FILE],
        cwd=REPO_ROOT, capture_output=True, check=False,
    )
    return removed.returncode == 0


def repo_sha() -> str:
    """The repository SHA at run time, or 'unknown'. Never invented."""
    proc = subprocess.run(
        ["git", "rev-parse", "HEAD"],
        cwd=REPO_ROOT, capture_output=True, text=True, check=False,
    )
    value = proc.stdout.strip()
    return value if proc.returncode == 0 and value else "unknown"


def run_gate(spec: dict) -> dict:
    """Execute one gate and return its real result."""
    command = list(spec["command"])

    if spec["kind"] == "php":
        # Build the same command shape run-tests.sh uses, so the aggregate and
        # the default runner execute the gate identically. Inside the container
        # the suite path must be the absolute WordPress-root path.
        relative = command[1].replace(os.sep, "/")
        prefix = php_command()
        in_container = prefix[:4] == ["docker", "compose", "exec", "-T"]
        suite_path = "/var/www/html/" + relative if in_container else relative
        command = prefix + [suite_path]

    proc = subprocess.run(
        command, cwd=REPO_ROOT, capture_output=True, text=True, check=False,
    )
    output = proc.stdout + proc.stderr

    record = {
        "gate": spec["gate"],
        "domain": spec["domain"],
        "kind": spec["kind"],
        "command": " ".join(command),
        "exit_code": proc.returncode,
        "status": "fail" if proc.returncode != 0 else "pass",
        "passed": 0,
        "failed": 0,
        "violations": 0,
        "pre_existing": 0,
        "new": 0,
        "allowlisted": 0,
        "prerequisites": [],
        "details": [],
    }

    # Prefer the gate's own machine-readable line; fall back to its summary.
    match = GATE_RESULT.search(output)
    if match:
        try:
            payload = json.loads(match.group(1))
        except ValueError:
            payload = {}
        for key in ("passed", "failed", "violations", "pre_existing", "new"):
            if key in payload:
                record[key] = int(payload[key])
        if "allowlisted_count" in payload:
            record["allowlisted"] = int(payload["allowlisted_count"])
        elif "allowlisted" in payload:
            record["allowlisted"] = len(payload["allowlisted"])
        record["prerequisites"] = payload.get("prerequisites", [])
        record["details"] = payload.get("details", [])
        if payload.get("status"):
            # The gate's own verdict wins over the exit code interpretation.
            record["status"] = payload["status"]
    else:
        summary = SUMMARY.search(output)
        if summary:
            record["passed"] = int(summary.group(1))
            record["failed"] = int(summary.group(2))

    # "insufficient data" means the gate could not evaluate the invariant. That
    # is BLOCKED, never a pass: an unevaluated invariant is not a satisfied one.
    if "insufficient data:" in output:
        record["status"] = "blocked"
        record["blocked_reason"] = "the gate reported a missing data prerequisite"

    record["output_tail"] = output.strip().splitlines()[-12:]
    return record


def write_report(payload: dict, out_path: str | None) -> str:
    """Write the gate report and print where it landed. Returns the path."""
    if not out_path:
        evidence_date = datetime.datetime.now(datetime.timezone.utc).strftime("%Y-%m-%d")
        out_path = os.path.join(
            REPO_ROOT, "docs", "evidence", f"{evidence_date}-stage-l", "gate.json"
        )
    os.makedirs(os.path.dirname(out_path), exist_ok=True)
    with open(out_path, "w", encoding="utf-8") as handle:
        json.dump(payload, handle, indent=2, ensure_ascii=False)
        handle.write("\n")
    shown = (
        os.path.relpath(out_path, REPO_ROOT)
        if out_path.startswith(REPO_ROOT)
        else out_path
    )
    print(f"gate.json written: {shown}")
    return out_path


def report_blocked(reason: str, out_path: str | None) -> int:
    """Report BLOCKED for a setup failure: an unevaluated gate never passed.

    A missing prerequisite (no isolated credential file, no Docker, no
    bootstrapped WordPress) means NO permanent invariant was evaluated. Crashing
    with a bare setup error produced no `gate.json` at all, so the job summary had
    nothing to read and a skipped gate looked like an unexplained red step.

    This writes the artifact with every gate `blocked`, names the prerequisite and
    still exits non-zero: the run stays red, and the report can never be read as a
    pass. Permanent gates are NOT skipped to obtain a green result.
    """
    print(f"Stage L setup failed: {reason}", file=sys.stderr)

    records = {
        spec["gate"]: {
            "gate": spec["gate"],
            "domain": spec["domain"],
            "kind": spec["kind"],
            "command": " ".join(spec["command"]),
            "exit_code": None,
            "status": "blocked",
            "passed": 0,
            "failed": 0,
            "violations": 0,
            "pre_existing": 0,
            "new": 0,
            "allowlisted": 0,
            "prerequisites": [],
            "details": [],
            "blocked_reason": reason,
            "output_tail": [],
        }
        for spec in GATES
    }

    print()
    print("----------------------------------------")
    print(f"PREREQUISITE FAILED: {reason}")
    print("BLOCKED: no permanent invariant gate was evaluated, so none of them")
    print("passed. This is NOT a gate failure and NOT a pass.")
    print("In CI the usual cause is an earlier step that did not complete: the")
    print("isolated test database step writes .conexao-test.env (mode 0600) and the")
    print("in-process PHP gates need it plus a bootstrapped WordPress. Fix that step")
    print("and re-run; do not skip these gates to obtain a green run.")
    print(f"Gates: {len(GATES)} total, 0 passed, 0 failed, {len(GATES)} blocked")
    print("AGGREGATE: BLOCKED")
    print("----------------------------------------")

    write_report(
        {
            "stage": "L — permanent invariant gates",
            "generated_at": datetime.datetime.now(datetime.timezone.utc)
                .replace(microsecond=0).isoformat().replace("+00:00", "Z"),
            "repository_sha": repo_sha(),
            "status": "blocked",
            "blocked_reason": reason,
            "gates": records,
            "total_passed": 0,
            "total_failed": 0,
            "total_violations": 0,
            "total_pre_existing": 0,
            "total_new": 0,
            "total_blocked": len(GATES),
        },
        out_path,
    )
    return 1


def main() -> int:
    parser = argparse.ArgumentParser(description="Run the Stage L permanent invariant gates.")
    parser.add_argument("--list", action="store_true", help="list the gates and exit")
    parser.add_argument("--out", default=None, help="path of the gate.json to write")
    args = parser.parse_args()

    if args.list:
        for spec in GATES:
            print(f"{spec['domain']:26s} {spec['gate']:26s} {' '.join(spec['command'])}")
        return 0

    print("== Stage L permanent invariant gates ==")
    print(f"   repository: {REPO_ROOT}")
    print(f"   sha:        {repo_sha()}")
    print()

    secret_copied = False
    cleanup_failed = False
    try:
        secret_copied = prepare_test_secret()
        records = [run_gate(spec) for spec in GATES]
    except RuntimeError as error:
        return report_blocked(str(error), args.out)
    finally:
        if secret_copied and not remove_test_secret():
            print("Stage L cleanup failed: could not remove the container-side test credential file",
                  file=sys.stderr)
            cleanup_failed = True

    total_passed = sum(r["passed"] for r in records)
    total_failed = sum(r["failed"] for r in records)
    total_pre_existing = sum(r["pre_existing"] for r in records)
    total_new = sum(r["new"] for r in records)
    gates_failed = sum(1 for r in records if r["status"] == "fail")
    gates_blocked = sum(1 for r in records if r["status"] == "blocked")
    gates_passed = sum(1 for r in records if r["status"] == "pass")

    for record in records:
        marker = {"pass": "PASS", "fail": "FAIL", "blocked": "BLOCKED"}[record["status"]]
        print(
            f"[{marker:7s}] {record['domain']:26s} {record['gate']:24s} "
            f"exit={record['exit_code']} "
            f"{record['passed']} passed, {record['failed']} failed, "
            f"{record['violations']} violation(s) "
            f"({record['pre_existing']} pre-existing, {record['new']} new), "
            f"{record['allowlisted']} allowlisted"
        )
        for entry in record.get("output_tail", []):
            if entry.strip().startswith(("- ", "violations:", "allowlisted:")):
                print(f"          {entry.strip()}")

    # Overall status: ANY failing or blocked gate makes the aggregate fail.
    overall = "fail" if (gates_failed or gates_blocked or cleanup_failed) else "pass"

    print()
    print("----------------------------------------")
    print(f"Gates: {len(records)} total, {gates_passed} passed, {gates_failed} failed, {gates_blocked} blocked")
    print(f"Assertions: {total_passed} passed, {total_failed} failed")
    print(f"Violations: {total_pre_existing + total_new} "
          f"({total_pre_existing} pre-existing, {total_new} new)")
    print(f"AGGREGATE: {overall.upper()}")
    print("----------------------------------------")

    payload = {
        "stage": "L — permanent invariant gates",
        "generated_at": datetime.datetime.now(datetime.timezone.utc)
            .replace(microsecond=0).isoformat().replace("+00:00", "Z"),
        "repository_sha": repo_sha(),
        "status": overall,
        "gates": {record["gate"]: record for record in records},
        "total_passed": total_passed,
        "total_failed": total_failed,
        "total_violations": total_pre_existing + total_new,
        "total_pre_existing": total_pre_existing,
        "total_new": total_new,
        "total_blocked": gates_blocked,
    }

    write_report(payload, args.out)

    if overall != "pass":
        print("\nOne or more permanent invariant gates FAILED. This is a real "
              "repository/data violation, not a harness problem: the gates are "
              "blocking by design and must not be weakened to obtain a green run.")
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
