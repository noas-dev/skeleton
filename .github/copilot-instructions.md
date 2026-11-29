# Noas Skeleton — Copilot Instructions

## Project boundaries

- This repository owns the Noas starter application, not the framework or its
  extensions. Read [README.md](../README.md) and the local
  [OpenSpec specifications](../openspec/specs/) before changing behavior.
- Keep PHP 8.4–8.6 compatibility, use `declare(strict_types=1);`, native
  attributes and explicit dependency bindings. Prefer small `final readonly`
  classes where appropriate.
- The application runs with SQLite/PDO and can reuse one application instance
  in FrankenPHP worker mode. Do not retain request identities or other
  request-scoped state between requests.

## Contracts and security

- Keep DTO changes consistent across REST, generated TypeScript and MCP where
  applicable; verify OpenAPI output when the HTTP contract changes.
- Authentication in this skeleton is a demonstration, not production-ready
  credential management. Do not present its fixed token or login as secure
  production authentication.
- Protect Internet-facing MCP with verified request-local identity and an
  explicit per-tool authorization policy. REST middleware does not authorize
  MCP tools. Treat framework compatibility and migration as explicit work.
- Trust forwarded addresses only through explicitly configured proxies; do not
  weaken body limits or worker-state cleanup to preserve compatibility.
- For production release evidence, scan the actual deployable image built with
  the exact locked framework candidate. High and critical findings, including
  unfixed findings, block release unless an accountable exception is approved.

## Testing and workflow

- Add focused native PHP `assert()` coverage for behavior changes in
  [tests/run.php](../tests/run.php). Restore environment and global state and
  clean test resources.
- Run `composer ci` when PHP and dependencies are available; it runs lint and
  native tests. Its lint script requires Unix `find` and `xargs`.
- Maintain this repository's own OpenSpec changes and workflows. Do not assume
  that a configured workflow, passing unit tests or a demo image proves
  production readiness.
