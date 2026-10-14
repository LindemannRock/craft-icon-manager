# Icon Manager tests

Run PHP checks in a Craft 5 project with Icon Manager and its dependencies installed. The bootstrap checks package-local vendor first, then the supported workspace vendor location. Set `CRAFT_TEST_PROJECT_ROOT` for a separate disposable Craft project.

```sh
composer ci          # PHPStan and ECS, including tests
composer test       # PHPUnit integration tests
composer ci:full    # Static checks and PHPUnit
composer quality-gate
```

The complete gate checks Composer platform requirements and advisories against package-local installed dependencies, or the complete shared installed dependency graph in the supported DDEV workspace. Missing installed dependencies fail the gate rather than producing an empty audit. It also checks the JavaScript behavior tests, and the source-to-distribution asset match. Install the field build/test dependencies first with `npm ci --prefix src/web/assets/field`. The JavaScript checks run with `node --test tests/js/*.test.cjs` and need no logged-in browser or Craft user. The distribution check does not rewrite assets; use `npm run build` after a source change.

`Integration/` covers settings, SVG preview/sanitization, field assets, icon-set actions, handle uniqueness and cache lifecycle. `Fixtures/SettingsInstall.php` uses the real installer definitions and seed to create a connection-owned temporary settings table. Persistence tests use that isolated connection; they never alter the installed settings table. Closing the connection removes the temporary table, including when the process exits.

`TestCase.php` isolates the application cache, runtime directory, icon services and mutable settings for each test. Tests that insert icon sets register the returned ID immediately. Cleanup deletes icon rows only for those exact set IDs, then the exact set rows. No prefix sweep or shared cache flush is allowed. Temporary paths are tracked by Base and by an interruption fallback. The bootstrap handles INT, TERM and HUP when PCNTL is available so registered shutdown cleanup runs. As with any process, SIGKILL cannot execute PHP cleanup.

The direct Redis cache test uses a random application ID and key prefix, deletes its exact recorded keys and closes its connection. It skips only when Redis is not configured. All other cache tests use memory doubles or owned temporary directories. The archive test builds temporary Git/Composer artifacts and checks runtime assets and development-file exclusions; Composer checks the current working tree, while Git checks the current commit.

`js/` contains jsdom behavior checks for preview search and the field picker, plus the reproducible Terser build check. Real-browser visual review, standalone CI/Act and supported-PHP release compatibility are separate checkpoints; passing this suite does not substitute for them.

The pre-commit hook runs only read-only `composer ci` through DDEV in this workspace. Standalone clones first validate Composer platform and quality-tool compatibility. The isolated hook tests verify runtime selection, failure propagation, and refusal of host fallback.
