# RankGrow API

Phase 1 exposes a single health endpoint through the front controller:

- `GET /api/health` — returns JSON with application and database status.

Authenticated API endpoints (SEO audit, keyword data) are added in
Phases 3–4. API keys and OAuth tokens are never exposed to the frontend.
