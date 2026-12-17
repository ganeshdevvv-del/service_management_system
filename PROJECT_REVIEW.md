# Service management application review

Reviewed 17 December 2026. This review covers the tracked project layout, route inventory, dependency manifests, selected implementation paths and automated tests. It is not a line-by-line security audit.

## Architecture and workflows

- PHP 8.5 and Laravel 13.46 serve 92 application routes. Web routes use session authentication, role middleware, controllers, Eloquent and Blade. Admins and managers coordinate jobs, employees claim and complete them, customers open tickets, and suppliers interact with purchase orders.
- MySQL 8 stores application records. The migrations under database/migrations define the schema. Receiving locks the purchase order, its items and products inside a transaction. Product ordering reduces conflicting lock acquisition. Stock changes and job history are persisted before admin alerts are sent.
- Database notifications feed the navbar and alerts page. Laravel Reverb 1.15, Echo 2.6 and Pusher JS 8.6 deliver private per-user events. The database queue uses queue_jobs, separate from the service jobs table. Run a queue worker and Reverb alongside the web process. Restart long-running workers after code changes.
- Vite 8 and Tailwind CSS 4 build JavaScript and CSS with npm. Laravel Excel 4 produces spreadsheet exports. Composer manages PHP packages including PHPUnit 12, Pint, Boost and Tinker. The lockfiles contain exact dependency versions.

## Changes in the workspace

- Login now validates password input as a string and limits failures to five per normalized email and IP in a 60-second window. Success clears that counter. This preserves the existing legacy password conversion. Shared cache is needed to enforce a common limit across multiple hosts.
- Disabled users lose their session on the next web request. Browser GET requests redirect to login, blocked browser writes return 403 and JSON requests return 401. Existing WebSocket connections are not forcibly disconnected.
- Marking all notifications read now uses one scoped update instead of hydrating and saving each unread row. This bypasses individual model events. No per-row read observers were identified. Single reads stay on the current page.
- Earlier changes in this workspace added admin receipt, assignment and stock alerts, shared job badges, job search and employee filters, and collapsible work updates. Local Reverb uses 8081 to avoid another project's listener. Keep REVERB_SERVER_PORT, REVERB_PORT and the client port aligned for local use and rebuild assets after Vite environment changes.

## Priorities

1. **Before deployment** resolve the Composer audit findings. The reviewed lockfile returned 28 advisories across seven packages, including eight high severity reports. Advisory counts do not establish exploitability. A minimal dry run selected Guzzle 8.8.1, PSR-7 3.7.0 and Symfony 8.2.2 for error-handler, http-foundation, http-kernel, mailer, mime and routing. Dependency changes require approval. Recheck both audits and repeat the full suite after updates.
2. **Authentication** inventory legacy credentials without logging passwords, plan a reset for any remaining plaintext accounts and retire the fallback. Monitor failures across accounts and IPs before tuning limits. Check trusted proxy settings before deploying behind a load balancer. The development session middleware relies on a single PHP server process ID and needs multi-worker testing.
3. **Reliability** automate the MySQL suite and frontend build in CI. Add a browser test for private channel authorization, reconnects, unread counts and the same admin receiving a broadcast during a redirect. Verify queue retries and email delivery in staging. Database commits and alert delivery are separate operations.
4. **Scale based on measurements** profile the collection-based spreadsheet exports, unbounded product selectors and per-row employee menus. Benchmark query-based exports and remote search with production-sized synthetic data. Measure query plans before adding indexes. Consider a shared cache and queue backend when deploying multiple instances.

## Validation

Run vendor/bin/phpunit with the project test configuration. SQLite needs pdo_sqlite and skips four locking tests. For full coverage use an isolated disposable MySQL 8 instance with PCNTL and a database named receiving_test. The tests rebuild tables. Never point the suite at a shared or application database.

The full isolated MySQL run passed 63 tests and 435 assertions including all four concurrency cases. SQLite passed 59 tests with four expected skips using a temporary PHP extension. Composer validation, platform checks, Pint, git diff --check and npm run build passed. npm audit reported zero advisories. Browser rendering, production configuration, external email and end-to-end private broadcast delivery remain unverified.

## References

- [Laravel rate limiting](https://laravel.com/docs/13.x/rate-limiting)
- [OWASP authentication guidance](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)
- [Composer audit](https://getcomposer.org/doc/03-cli.md#audit)
