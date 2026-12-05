# Regression tests

Run all isolated local regressions:

```bash
php tests/run-regressions.php <external-artifact-directory>
node --test tests/frontend.test.cjs
python tests/CashBalanceRegression.py /path/to/php
```

On Windows, replace `/path/to/php` with the PHP executable, for example
`C:\php\php.exe`. `CashBalanceRegression.py` runs the dashboard SQL generated
by the real model on SQLite: balances are the sum of the cash ledger.
`ClosedCashPeriodRegression.php` and `ShiftsCashDatesRegression.php` cover the
closed cash period (payments dated up to 25.03.2026): a non-zero payment there
cannot be created, changed or moved, while zero placeholders stay free.

`DbMigrationsRegression.php` covers `db/migrations.php`: file order, one run per
migration, a failure stops the run and is retried, dry and fake runs, the
`MIGRATIONS_HTTP_KEY` POST-only guard and idempotent migration SQL.

`ImageUploadSecurityRegression.php` verifies that uploads are checked by their
bytes, renamed with an allowlisted extension, and protected by the Apache
policy in `assets/.htaccess`.

The PHP runner also creates real Cyrillic PDFs and reads both XLSX and XLS
through the retained PHPExcel loader. Output and runtime caches go to the
explicit artifact directory, or the system temporary directory when omitted.
These tests do not write CRM business data. Keep regression sources local;
they are not public production endpoints.

The API smoke check is explicitly opt-in because it contacts a running CRM instance. It uses only read endpoints and never writes or clears server logs:

```bash
copy tests/api-smoke.example.json tests/api-smoke.json
php tests/ApiSmoke.php tests/api-smoke.json
```

`tests/api-smoke.json` contains credentials and must stay untracked.
