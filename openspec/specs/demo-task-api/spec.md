# Demo task API Specification

## Purpose

Describe the starter application's current task and demonstration authentication behavior. This baseline does not certify production security.

## Requirements

### Requirement: Demonstration authentication
The application SHALL expose `POST /api/login` with email and password DTO validation and a five-requests-per-60-seconds rate limit. A valid DTO SHALL return the fixed demonstration token and its nominal 3600-second lifetime; it SHALL NOT be described as a production credential system.

#### Scenario: Invalid login DTO
- **WHEN** a login request has an invalid email and a password shorter than six characters
- **THEN** validation reports HTTP 422 Problem Details with field errors

#### Scenario: Valid login DTO
- **WHEN** a valid email and sufficiently long password are supplied within the rate limit
- **THEN** the application returns the fixed demonstration token rather than verifying a real account

### Requirement: Protected demonstration identity and creation
The application SHALL bind the demonstration verifier to the framework token-verifier port. `GET /api/me` and `POST /api/tasks` SHALL use bearer middleware; the fixed token maps to the demonstration identity.

#### Scenario: Missing bearer token
- **WHEN** a request to a protected operation has no bearer token
- **THEN** it receives HTTP 401 with `WWW-Authenticate`

#### Scenario: Authenticated identity
- **WHEN** the fixed demonstration token is sent to `GET /api/me`
- **THEN** the response contains the demonstration identity

### Requirement: SQLite task operations
The application SHALL support task creation, paginated listing and lookup using SQLite-backed storage. New tasks SHALL have an ID, a title and `done: false`; a missing task SHALL produce HTTP 404. The title DTO SHALL require between 2 and 120 characters.

#### Scenario: Create and retrieve a task
- **WHEN** an authenticated caller creates a valid task and subsequently fetches its ID
- **THEN** the returned task contains the persisted title and an initially false completion flag

#### Scenario: Missing task
- **WHEN** a caller fetches an ID absent from the database
- **THEN** the application returns a 404 Problem Details response

#### Scenario: Pagination defaults
- **WHEN** a listing omits pagination fields
- **THEN** the query DTO defaults to page 1 and limit 10

### Requirement: Task event stream
`GET /api/tasks/stream` SHALL return a native server-sent-event stream with three `tick` events. Its static route SHALL precede the dynamic task-ID route.

#### Scenario: Streaming endpoint
- **WHEN** the stream route is requested
- **THEN** it resolves as a stream rather than treating `stream` as a task ID
