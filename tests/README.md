# Icon Manager tests

Run PHP checks in a Craft 5 project with Icon Manager and its dependencies installed. The bootstrap checks package-local vendor first, then the supported workspace vendor location. Set `CRAFT_TEST_PROJECT_ROOT` for a separate disposable Craft project.

```sh
composer ci          # PHPStan and ECS, including tests
composer test       # PHPUnit integration tests
composer ci:full    # Static checks and PHPUnit
composer quality-gate
```

The complete gate checks Composer platform requirements against the runtime that runs Icon Manager. That is the package-local installed dependencies when present. In the supported DDEV workspace it is the shared installed runtime instead. When neither has installed dependencies, the platform check fails.

The package audit covers only Icon Manager's own dependency resolution. It audits the package-local installed dependencies when present. Without them it audits the package `composer.lock`. Without a lock it resolves a copy of `composer.json` in a temporary directory and audits that result. The check removes this directory on success, failure and interruption. The audit never runs empty, and a shared workspace's unrelated packages are never audited here.

Audit the host project separately. From the host project root, run

```sh
composer audit --abandoned=report
```

The gate also runs the JavaScript behavior tests and checks that the distribution assets match their source. Install the field build and test dependencies first with `npm ci --prefix src/web/assets/field`. The JavaScript checks run with `node --test tests/js/*.test.cjs` and need no logged-in browser or Craft user. The distribution check does not rewrite assets. Run `npm run build` after a source change.

`Integration/` covers settings, SVG preview/sanitization, field assets, icon-set actions, handle uniqueness and cache lifecycle. `Fixtures/SettingsInstall.php` uses the real installer definitions and seed to create a connection-owned temporary settings table. Persistence tests use that isolated connection; they never alter the installed settings table. Closing the connection removes the temporary table, including when the process exits.

`TestCase.php` isolates the application cache, runtime directory, icon services and mutable settings for each test. Tests that insert icon sets register the returned ID immediately. Cleanup deletes icon rows only for those exact set IDs, then the exact set rows. No prefix sweep or shared cache flush is allowed. Temporary paths are tracked by Base and by an interruption fallback. The bootstrap handles INT, TERM and HUP when PCNTL is available so registered shutdown cleanup runs. As with any process, SIGKILL cannot execute PHP cleanup.

The direct Redis cache test uses a random application ID and key prefix, deletes its exact recorded keys and closes its connection. It skips only when Redis is not configured. All other cache tests use memory doubles or owned temporary directories. The archive test builds temporary Git/Composer artifacts and checks runtime assets and development-file exclusions; Composer checks the current working tree, while Git checks the current commit.

`Integration/AssetSourceTest.php` covers folder ancestry, stable asset references, replacement and deletion, sanitizer behavior, local and remote filesystem reads, source switching, and SVGO exclusion. Craft catalog services are isolated fixtures; owned plugin rows and temporary files are cleaned by the test lifecycle. `SettingsAssetSourceTest.php` uses the real installer in a temporary table, and `AssetSourceControllerTest.php` verifies permission and server-owned folder bindings, Save-time creation, collision handling, and retry after a failed set save. It calls Craft’s folder creation service against an owned temporary Local filesystem with an in-memory folder catalog. These tests do not create project-config volumes or change installed settings.

`js/` contains jsdom behavior checks for source controls, Save-only folder setup and handle suggestions, preview search and the field picker, plus the reproducible Terser build check. Real-browser visual review, standalone CI/Act and supported-PHP release compatibility are separate checkpoints; passing this suite does not substitute for them.

The pre-commit hook runs only read-only `composer ci` through DDEV in this workspace. Standalone clones first validate Composer platform and quality-tool compatibility. The isolated hook tests verify runtime selection, failure propagation, and refusal of host fallback.

`Integration/SettingsSchemaUpgradeTest.php` exercises the real upgrade migration against connection-owned temporary settings tables: legacy columns, an existing folder selection, partial cleanup, and repeated upgrades. Retained values and schema definitions must remain unchanged.

The default `composer test` command creates its own Craft project and MySQL database and installs Icon Manager there. The runner checks cleanup after ordinary failure, shutdown and SIGTERM. CI also starts a Redis service for the direct Redis test.
