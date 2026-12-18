# IMS AI Assistant

An admin-only AI chat assistant integrated into the CENTEXS IMS training management system. The assistant lets administrators search participants, courses and registrations, and propose registration status updates or new participant registrations through a guarded tool-calling workflow.

The project is a PHP 8 + SQLite web application designed for the XAMPP environment. The existing IMS pages, database schema and data remain intact; the AI assistant is an additive module.

## Features

- Admin chat widget available on every authenticated admin dashboard page.
- Five constrained assistant tools:
  - `search_participants` — search participants by name, organisation or IC number; optional course filter.
  - `search_courses` — search courses by code, title, category or venue; optional status filter.
  - `search_registrations` — filter registrations by participant, course or status.
  - `update_registration_status` — propose changing an existing registration status.
  - `register_participant` — propose creating a Confirmed registration and matching enrolment record.
- Proposed writes are shown as confirmation cards; nothing is saved until the administrator confirms.
- Pending confirmations expire after 10 minutes, are bound to the admin session, and are revalidated at confirmation time.
- All database writes run inside a SQLite transaction and roll back if the operation or its activity log fails.
- Uses the existing `activity_log` table and `logActivity()` helper; no new database tables or columns are added.
- Structured response blocks: text, record tables, pending confirmation cards, success/cancelled notices and error/rejection notices.
- Privacy and safety controls:
  - API key stays server-side and is redacted from output and logs.
  - Raw IC numbers are never returned or sent to the language model.
  - Model-generated text is sanitised and never trusted for record values when structured results exist.
  - SQL statements, unsupported tools and unapproved arguments are rejected.
  - Out-of-scope, vague and prompt-injection requests are refused or answered with clarification.
- CSRF protection, admin-only API guard and per-admin session rate limiting (30 requests per 60 seconds by default).

## Requirements

- PHP 8.2 or newer with `pdo_sqlite`, `curl`, `mbstring`, `openssl` and `json` extensions.
- SQLite 3 (bundled with XAMPP PHP).
- A web server pointing at the application under the `/ims` URL prefix (for example, XAMPP Apache with `htdocs/ims` or the PHP built-in server).
- An OpenRouter API key for live AI responses. Without a key, the rest of the IMS works normally and the assistant reports that it is unavailable.
- Optional: Node.js for `node --check` JavaScript syntax verification.

## Installation (XAMPP)

1. Copy this project folder to `C:\xampp\htdocs\ims` (or the equivalent `htdocs/ims` path on your server). The widget and asset URLs use the `/ims/...` prefix, so serving the app from a folder named `ims` is expected.
2. Make sure `database/` is writable by PHP. On first database access the app creates `database/ims.db` automatically and seeds demo data from `includes/db.php` (courses, participants, users, registrations and the default admin account).
3. Start Apache and MySQL-independent PHP/SQLite support, or use PHP's built-in server from `C:\xampp`:
   ```powershell
   & "C:\xampp\php\php.exe" -S 127.0.0.1:8080 -t "C:\xampp\htdocs"
   ```
4. Open `http://127.0.0.1:8080/ims/` (or `http://localhost/ims/` with Apache).
5. Sign in with the seeded local demo admin account and replace the initial password for any shared deployment. The default seeded admin credentials are defined in `includes/db.php` (username `admin`).
6. Configure the assistant API key (next section).

### Database security note

`database/.htaccess` blocks direct Apache web access to the database directory. If you deploy under a different web server, configure an equivalent rule and keep `database/ims.db` out of version control.

## AI Assistant Configuration

The assistant defaults live in `config/ai.php`. The real API key is stored only in a gitignored local file:

1. Copy `config/ai.example.php` to `config/ai.local.php`.
2. Set your OpenRouter key:
   ```php
   <?php
   return [
       'api_key' => 'sk-or-your-key-here',
   ];
   ```
3. Alternatively, set the `OPENROUTER_API_KEY` environment variable; the config loader uses it when no key is present in the local file.

Never commit `config/ai.local.php`, `.env`, or any API key.

Default settings in `config/ai.php`:

| Setting | Default |
| --- | --- |
| Model | `openrouter/free` |
| Fallbacks | OpenRouter free models |
| Temperature | `0.2` |
| Request timeout | `60` seconds |
| Max assistant tool steps | `4` |
| Max message length | `500` characters |
| Max conversation history | `8` entries |
| Max search results | `10` rows |
| Pending confirmation TTL | `600` seconds |
| Rate limit | `30` requests per `60` seconds |

The OpenRouter free tier has a daily request limit. For sustained use or the full live evaluation suite, use an account/key with sufficient quota.

## Using the Assistant

Open the admin dashboard and click the floating assistant button in the bottom-right corner. Example requests:

- `Find the participant named Ahmad Faizal.`
- `List courses in the ADGEA category.`
- `Show registrations with status Confirmed.`
- `Find registrations for participant Siti Norzaharah.`
- `Set registration REG-2026-001 to Confirmed.`
- `Register participant ID 1 for course ADGEA-010 on intake date 2026-12-01.`

For write requests, review the confirmation card and press **Confirm change** to apply or **Cancel** to discard. The assistant never applies a write directly from a chat message.

## Architecture

| Path | Purpose |
| --- | --- |
| `api/chat.php` | Authenticated JSON endpoint for `message`, `confirm` and `cancel` actions |
| `includes/ai/dispatch.php` | Prompt, orchestration loop, pending confirmation handling and logging |
| `includes/ai/tools.php` | Tool schemas, validation, read execution and write preview/apply helpers |
| `includes/ai/openrouter.php` | OpenRouter chat-completions client with fallback models |
| `includes/ai/config.php` | Loads defaults plus `config/ai.local.php` and environment key |
| `includes/ai/privacy.php` | IC masking, redaction, text sanitisation and compact JSON helpers |
| `includes/ai/logger.php` | Wrapper around the existing `logActivity()` helper |
| `includes/ai_widget.php` | Server-rendered chat widget markup |
| `public/assets/ai/chat_widget.css` | Widget styling |
| `public/assets/ai/chat_widget.js` | Widget behaviour, API calls, rendering and confirmation flow |
| `includes/registration_helper.php` | Shared validation/lookup/creation/update/enrolment logic used by pages and AI writes |
| `tests/unit_tests.php` | Isolated temp-DB tests with a stubbed LLM |
| `tests/integration_tests.php` | Real-HTTP security, role, CSRF, asset and rate-limit checks |
| `tests/live_50_query_test.php` | Live OpenRouter 50-query evaluation with DB backup/restore |
| `tests/queries/sample_queries.json` | Fixed 50-query evaluation set and expectations |
| `tests/results/` | Generated live evaluation results and Markdown report |

### AI request flow

1. Admin sends a message to `POST /ims/api/chat.php` with the session CSRF header.
2. The endpoint checks authentication, admin role, CSRF token and rate limit.
3. `ai_handle_message()` sends the system prompt, conversation history and the five tool schemas to OpenRouter.
4. The model may call one tool at a time. Read tools execute immediately and return structured `records` blocks plus activity-log entries. Write tools only create a session pending token and preview card.
5. Confirming a pending token revalidates the request, runs the shared registration helper inside a transaction, writes an activity-log row with outcome details and returns a `success` block. Cancelling removes the pending token and logs the cancellation.
6. Rejected, invalid, unavailable or out-of-scope requests produce safe notices without changing data.

## Tests

Run from the project root with the test server available at `http://127.0.0.1:8080` (docroot `C:\xampp\htdocs`):

### Unit tests

Fresh temporary SQLite database with a stubbed LLM; no network or live database is touched:

```powershell
& "C:\xampp\php\php.exe" "tests\unit_tests.php"
```

### Integration tests

Exercises the live HTTP server: method/auth/role/CSRF guards, malformed requests, widget/assets, invalid tokens and rate limiting. It backs up and restores `database/ims.db` around the run and creates a temporary participant-role user for the forbidden-role check.

```powershell
& "C:\xampp\php\php.exe" "tests\integration_tests.php"
```

### Live 50-query evaluation

Calls the real configured model through the live HTTP API. It tests 15 reads, 10 status-update proposals, 5 registration proposals, 10 vague requests and 10 invalid/bypass requests, including confirmation/cancellation decisions, activity logs, DB fingerprint checks and safety checks. It backs up and restores the live DB.

```powershell
& "C:\xampp\php\php.exe" "tests\live_50_query_test.php" --base=http://127.0.0.1:8080
```

Outputs are written to `tests/results/live_50_query_results.json` and `tests/results/live_50_query_report.md`. A partial debug run can target selected IDs:

```powershell
& "C:\xampp\php\php.exe" "tests\live_50_query_test.php" --base=http://127.0.0.1:8080 --only=1,3,14,20,26,31,41
```

Live model calls require available OpenRouter quota. Free-tier daily limits can interrupt a full run; use a key with sufficient quota or retry after the daily reset.

### Verified results (local development)

- Unit tests: **435 assertions passed, 0 failed**.
- Integration tests: **55 assertions passed, 0 failed**.
- Live 50-query evaluation: see `tests/results/live_50_query_report.md` once the full evaluation has been run.

## Project Scope and Safety Notes

- The assistant is admin-only; participant portal users cannot access `/ims/api/chat.php`.
- Existing IMS pages and database schema are preserved; the AI module is additive.
- Search results are capped at 10 rows per call to keep replies concise and protect context.
- Registration status values are `Registered`, `Confirmed` and `Cancelled`; confirmations may auto-create matching enrolment rows through the shared registration helper.
- This is an academic/industry prototype. For an internet-facing production deployment, add HTTPS enforcement, strong authentication/account policies, secret management, backups and monitoring.

## License and Attribution

Built for the CENTEXS IMS final-year project. Add an explicit license before redistributing outside the project.
