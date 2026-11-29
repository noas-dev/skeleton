# Starter integration Specification

## Purpose

Describe application composition and integration with the installed framework and OpenAPI extension.

## Requirements

### Requirement: Explicit application composition
The bootstrap SHALL register the controllers, demonstration verifier, SQLite PDO connection and database health check. `DATABASE_DSN` SHALL select the database when set; otherwise the application SHALL use its local SQLite file.

#### Scenario: Database health
- **WHEN** the configured database answers its health query
- **THEN** `GET /healthz` reports a healthy status

#### Scenario: In-memory database
- **WHEN** `DATABASE_DSN` is `sqlite::memory:`
- **THEN** bootstrap creates the task table in the in-memory database

### Requirement: Generated contracts and MCP metadata
The application SHALL expose framework-generated TypeScript routes and an OpenAPI document for its authentication and task controllers. Task listing and creation SHALL carry MCP tool metadata. MCP authentication and authorization SHALL depend on the installed framework and explicit application configuration, not on REST middleware.

#### Scenario: Generated OpenAPI
- **WHEN** `GET /api/openapi.json` is requested
- **THEN** the application returns the OpenAPI 3.1 document generated for its controllers

#### Scenario: Interactive OpenAPI documentation
- **WHEN** `GET /api/docs` is requested
- **THEN** the application returns the extension's Scalar HTML response configured to load `/api/openapi.json`
- **AND** the browser loads Scalar from jsDelivr to display the interactive documentation

#### Scenario: MCP demo authentication and authorization
- **WHEN** a caller sends a valid demo Bearer token to `POST /mcp`
- **THEN** the application supplies the verified identity and a policy allowing its task tools

#### Scenario: Unauthenticated MCP request
- **WHEN** a caller omits the demo token or supplies an invalid token
- **THEN** the request is rejected before MCP tool discovery or invocation

### Requirement: Persistent-worker entrypoint
The entrypoint SHALL construct the application once and invoke it for each FrankenPHP worker request when the worker API is available. Otherwise it SHALL process one request.

#### Scenario: Worker runtime
- **WHEN** FrankenPHP provides its request-handler function
- **THEN** the entrypoint reuses the application across worker iterations
