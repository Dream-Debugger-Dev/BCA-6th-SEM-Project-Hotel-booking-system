# Project audit and submission plan

## Audit scope

Reviewed the repository README, PHP page controllers, shared helpers, SQL schema, CSS/JavaScript assets and the existing Windows setup checklist. The source is a PHP 8.1+ application using PDO and MySQL/MariaDB. It includes guest registration, login, room search, booking, simulated payment, cancellation, profile management and a separate admin area for room types, rooms, bookings, customers and reports.

## Prioritized findings

| Priority | Finding | Action |
|---|---|---|
| P1 | Admin booking status changes could activate a booking without rechecking room capacity. | Added a room-row lock and capacity recheck for active statuses. |
| P1 | The payments table allowed multiple rows for one booking although the application assumes one. | Added a unique constraint to `payments.booking_id`. |
| P1 | Date parsing accepted some noncanonical or invalid calendar input through PHP's permissive parser. | Added strict `YYYY-MM-DD` parsing to shared date validation and night calculation. |
| P2 | Session cookie flags relied on server defaults. | Set HTTP-only and SameSite=Lax; enable Secure when the request uses HTTPS. |
| P2 | The repository had no runnable database-independent business-rule tests. | Added `tests/run.php` and the README command. |
| P2 | Full PHP, database and browser verification depends on XAMPP. | Added a test plan and explicit status fields. The editing environment has no PHP, Apache or MySQL runtime, so those checks remain pending. |
| P3 | The repository contains demonstration credentials and simulated payments. | Retained for local academic demonstration and documented the production boundary. Replace credentials before public exposure. |
| P3 | The university's full report guideline was not present in the repository. | Prepared a DCA3202-oriented report template with editable certificate/declaration fields and a final formatting check. |

## Execution order

1. Install XAMPP with PHP 8.1 or newer and enable `pdo_mysql` and `mbstring`.
2. Import `database.sql` and confirm all six tables are created.
3. Run `php -l` against every PHP file and `php tests/run.php`.
4. Walk through the customer and administrator workflow checklist in the README.
5. Test overlapping dates and simultaneous attempts for the last room unit.
6. Capture genuine screenshots and record only observed results in the project report.
7. Compare report layout and declaration language with the official DCA3202 instructions before final submission.

## Current verification boundary

Source changes and artifacts are present. The PHP test script, SQL import, and browser workflows have not been executed in this editing environment. The slide deck was rendered and structurally checked. The report's native footnote structure was checked; final page rendering could not run because bundled LibreOffice was unavailable.
