# Noas starter API

Requires PHP 8.4+, PDO SQLite, and the framework's JSON/mbstring extensions.
Run `composer install`, then `composer serve`, or use `docker compose up --build`.
The image build requires a committed `composer.lock`; generate it after the
required Noas packages are published and verify it contains the release
candidate before building or scanning the image.
The default SQLite file is database.sqlite; DATABASE_DSN can select another
SQLite database, including sqlite::memory: for isolated tests.

The Docker image installs APCu for rate limiting; local PHP installations can
enable it separately, or use the framework's temporary-file fallback. Rate-limit
counters are not shared across pods. Enforce a global limit at the ingress or
service mesh when deploying multiple replicas.

The composition root is bootstrap.php. The public entrypoint reuses the same
Application in FrankenPHP worker mode; request state stays in Request values.
All application classes and DTOs use ordinary PSR-4 autoloading.

- POST /api/login validates email/password and returns the fixed demo token.
- GET /api/me and POST /api/tasks use Authorization: Bearer noas-demo-token.
- GET /api/tasks and GET /api/tasks/{id} read tasks.
- GET /api/tasks/stream emits named tick events; this static route precedes the
  dynamic id route.
- GET /api/_types.ts generates TypeScript contracts.
- GET /api/openapi.json generates OpenAPI 3.1, including Problem Details errors.
- GET /api/docs serves interactive Scalar documentation for that OpenAPI
  document. Scalar is loaded from jsDelivr, so the browser needs network access
  to the CDN.
- GET /healthz checks the database.

Attributes use Noas\Attribute, middleware uses Noas\Middleware, and the explicit
authentication binding uses Noas\Security\TokenVerifierInterface. HTTP errors
use RFC 9457 application/problem+json; validation exposes structured errors.
MCP tool validation uses JSON-RPC error.data.errors instead.

Authentication is demonstrative, not a production credential system. The sample
requires the demo Bearer token on POST /mcp and explicitly authorizes its two
task tools. REST middleware does not authorize MCP tools; replace both the demo
verifier and policy before deployment. SSE uses browser EventSource; custom
Bearer headers are not supported by that browser API.

CI scans the image built from the committed lock file with Trivy and fails for
HIGH or CRITICAL vulnerabilities, including unfixed findings. A passing scan
alone does not establish production readiness.

Run `composer ci` for syntax checks and native assertion integration tests using
an in-memory database. Linting uses find/xargs, as in the framework.
