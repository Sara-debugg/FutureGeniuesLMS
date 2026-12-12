# FutureGenius REST API v1

Base URL: `/api/v1`. Send `Accept: application/json`. JSON write requests use `Content-Type: application/json`.

## Authentication

`POST /auth/token` with `{"identity":"your-email-or-phone","password":"your-password"}` returns a bearer token valid for 30 days. Store it securely; only its SHA-256 hash is stored in the database. Send `Authorization: Bearer <token>` on protected requests. Tokens are checked against active accounts. `DELETE /auth/token` revokes the current token. Login is limited to 6 attempts/minute; the API is limited to 60 requests/minute.

## Endpoints

- `GET /courses`: public paginated published catalogue, 20 items per page.
- `GET /courses/{slug}`: public course metadata and lesson titles. It does not expose private lesson bodies or quiz answer keys.
- `GET /me`: authenticated account id, name, email, role and points.
- `GET /enrollments`: authenticated user's course/progress records.
- `GET /classes`: sessions scoped to the role's courses or linked children.
- `POST /courses/{slug}/lessons/{id}/complete`: student-only; requires lesson/course match and current course entitlement. Repeats do not award duplicate completion points.
- `DELETE /auth/token`: revoke current bearer token.

Collection endpoints return `data` plus pagination metadata where applicable. Writes return JSON. Typical errors: 401 missing/expired credentials; 403 role or entitlement denial; 404 missing/unpublished resource; 422 validation; 429 rate limit. Instructor/admin management is currently provided through the session-authenticated browser UI, not unrestricted public CRUD endpoints.

The local xAPI statement store is internal application tracking, not an advertised conformant public LRS. External forwarding uses the official xAPI statement format.
