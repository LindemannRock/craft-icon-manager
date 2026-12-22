const test = require('node:test');
const assert = require('node:assert/strict');
const {mkdtempSync, mkdirSync, copyFileSync, writeFileSync, readFileSync, readdirSync, existsSync, realpathSync, rmSync} = require('node:fs');
const {tmpdir} = require('node:os');
const path = require('node:path');
const {spawnSync} = require('node:child_process');

const source = path.resolve(__dirname, '../../scripts/check-composer-environment');
const manifest = JSON.stringify({name: 'fixture/icon-manager', require: {'fixture/dependency': '^1.0'}});

// The mock records every invocation, the selected COMPOSER value and the manifest
// it sees, and writes a lock on update. Update and audit can fail on request, and
// every other command succeeds. The signal is sent only from an update inside the
// helper's own temporary worktree, where the helper runs the mock as a child, so
// a helper that replaced itself with the mock can never signal the test runner.
const mockComposer = `#!/usr/bin/env bash
command=""
dir=""
for argument in "$@"; do
    case "$argument" in
        --working-dir=*) dir="\${argument#--working-dir=}" ;;
        -*) ;;
        *) [ -z "$command" ] && command="$argument" ;;
    esac
done
{
    printf 'call %s\\n' "$command"
    printf 'COMPOSER=%s\\n' "\${COMPOSER-<unset>}"
    printf '%s\\n' "$@"
    [ -f "$dir/composer.json" ] && printf 'manifest=%s\\n' "$(cat "$dir/composer.json")"
} >> "$ICON_MANAGER_GATE_ARGUMENTS"
temp_root="\${TMPDIR:-/tmp}"
temp_root="\${temp_root%/}"
case "$command" in
    update)
        printf '{}' > "$dir/composer.lock"
        if [ "\${ICON_MANAGER_GATE_SIGNAL_UPDATE:-}" = 1 ]; then
            case "$dir" in
                "$temp_root"/icon-manager-composer-audit.*) kill -TERM "$PPID" ;;
            esac
        fi
        exit "\${ICON_MANAGER_GATE_EXIT_UPDATE:-0}"
        ;;
    audit)
        exit "\${ICON_MANAGER_GATE_EXIT_AUDIT:-0}"
        ;;
    *)
        exit 0
        ;;
esac
`;

function fixture(t, {workspace = false, packageVendor = false, packageLock = false} = {}) {
    const root = realpathSync(mkdtempSync(path.join(tmpdir(), 'icon-manager-composer-gate-')));
    const cleanup = () => rmSync(root, {recursive: true, force: true});
    const signals = new Map([['SIGINT', 130], ['SIGTERM', 143], ['SIGHUP', 129]].map(([signal, code]) => [signal, () => { cleanup(); process.exit(code); }]));
    process.once('exit', cleanup);
    for (const [signal, handler] of signals) process.once(signal, handler);
    t.after(() => {
        cleanup();
        process.removeListener('exit', cleanup);
        for (const [signal, handler] of signals) process.removeListener(signal, handler);
    });
    const packageRoot = workspace ? path.join(root, 'plugins/icon-manager') : path.join(root, 'package');
    mkdirSync(path.join(packageRoot, 'scripts'), {recursive: true});
    copyFileSync(source, path.join(packageRoot, 'scripts/check-composer-environment'));
    writeFileSync(path.join(packageRoot, 'composer.json'), manifest);
    const installed = JSON.stringify({packages: [{name: 'fixture/dependency', version: '1.0.0'}]});
    if (packageVendor) {
        mkdirSync(path.join(packageRoot, 'vendor/composer'), {recursive: true});
        writeFileSync(path.join(packageRoot, 'vendor/composer/installed.json'), installed);
    }
    if (packageLock) writeFileSync(path.join(packageRoot, 'composer.lock'), '{}');
    if (workspace) {
        mkdirSync(path.join(root, 'vendor/composer'), {recursive: true});
        writeFileSync(path.join(root, 'vendor/composer/installed.json'), installed);
        mkdirSync(path.join(root, '.ddev'));
        writeFileSync(path.join(root, '.ddev/config.yaml'), 'name: owned-gate-fixture\n');
    }
    // Owned stand-in for the shared temporary directory, with an unrelated
    // sentinel that uses the audit prefix and must survive every cleanup.
    const temp = path.join(root, 'tmp');
    const sentinel = path.join(temp, 'icon-manager-composer-audit.unrelated');
    mkdirSync(sentinel, {recursive: true});
    writeFileSync(path.join(sentinel, 'keep'), 'unrelated');
    mkdirSync(path.join(root, 'bin'));
    writeFileSync(path.join(root, 'bin/composer'), mockComposer, {mode: 0o755});
    const record = path.join(root, 'arguments');
    const run = (mode, env = {}) => spawnSync('bash', [path.join(packageRoot, 'scripts/check-composer-environment'), mode], {
        cwd: tmpdir(),
        encoding: 'utf8',
        env: {
            PATH: [path.join(root, 'bin'), '/usr/bin', '/bin'].join(path.delimiter),
            TMPDIR: `${temp}/`,
            COMPOSER: 'unrelated.json',
            ICON_MANAGER_GATE_ARGUMENTS: record,
            ...env,
        },
    });
    const calls = () => existsSync(record)
        ? readFileSync(record, 'utf8').trim().split(/^call /m).filter(Boolean).map((block) => {
            const [command, composer, ...rest] = block.trim().split('\n');
            const manifestLine = rest.find((line) => line.startsWith('manifest='));
            return {command, composer, args: rest.filter((line) => !line.startsWith('manifest=')), manifest: manifestLine?.slice('manifest='.length)};
        })
        : [];
    const tempEntries = () => readdirSync(temp).sort();
    const assertOnlySentinelRemains = () => {
        assert.deepEqual(tempEntries(), ['icon-manager-composer-audit.unrelated']);
        assert.equal(readFileSync(path.join(sentinel, 'keep'), 'utf8'), 'unrelated');
        if (workspace) assert.ok(existsSync(path.join(root, 'vendor/composer/installed.json')));
    };
    return {root, packageRoot, temp, calls, run, assertOnlySentinelRemains};
}

function isolatedWorktree(f, calls) {
    const directory = calls[0].args.find((argument) => argument.startsWith('--working-dir=')).slice('--working-dir='.length);
    assert.match(directory, new RegExp(`^${f.temp}/icon-manager-composer-audit\\.[A-Za-z0-9]+$`));
    return directory;
}

test('platform check resolves standalone installed dependencies from any working directory', (t) => {
    const f = fixture(t, {packageVendor: true});
    const result = f.run('platform');
    assert.equal(result.status, 0, result.stderr);
    assert.deepEqual(f.calls(), [{command: 'check-platform-reqs', composer: 'COMPOSER=<unset>', args: [`--working-dir=${f.packageRoot}`, 'check-platform-reqs', '--no-interaction'], manifest}]);
});

test('workspace platform check keeps using the shared installed runtime', (t) => {
    const f = fixture(t, {workspace: true});
    const result = f.run('platform');
    assert.equal(result.status, 0, result.stderr);
    assert.deepEqual(f.calls().map((call) => call.args), [[`--working-dir=${f.root}`, 'check-platform-reqs', '--no-interaction']]);
});

test('platform check fails when installed dependencies are missing', (t) => {
    const f = fixture(t);
    const result = f.run('platform');
    assert.equal(result.status, 2);
    assert.match(result.stderr, /No installed Composer environment/);
    assert.deepEqual(f.calls(), []);
});

test('advisory check audits package-local installed dependencies and preserves failure status', (t) => {
    const f = fixture(t, {packageVendor: true, packageLock: true});
    const result = f.run('audit', {ICON_MANAGER_GATE_EXIT_AUDIT: '37'});
    assert.equal(result.status, 37, result.stderr);
    assert.deepEqual(f.calls(), [{command: 'audit', composer: 'COMPOSER=<unset>', args: [`--working-dir=${f.packageRoot}`, 'audit', '--abandoned=report', '--no-interaction'], manifest}]);
    f.assertOnlySentinelRemains();
});

test('advisory check audits the package lock when no dependencies are installed locally', (t) => {
    const f = fixture(t, {workspace: true, packageLock: true});
    const result = f.run('audit', {ICON_MANAGER_GATE_EXIT_AUDIT: '37'});
    assert.equal(result.status, 37, result.stderr);
    assert.deepEqual(f.calls(), [{command: 'audit', composer: 'COMPOSER=<unset>', args: [`--working-dir=${f.packageRoot}`, 'audit', '--locked', '--abandoned=report', '--no-interaction'], manifest}]);
    f.assertOnlySentinelRemains();
});

test('workspace advisory check resolves only the package manifest in an owned temporary directory', (t) => {
    const f = fixture(t, {workspace: true});
    const result = f.run('audit');
    assert.equal(result.status, 0, result.stderr);
    const calls = f.calls();
    const worktree = isolatedWorktree(f, calls);
    assert.deepEqual(calls, [
        {command: 'update', composer: 'COMPOSER=<unset>', args: ['--no-plugins', `--working-dir=${worktree}`, 'update', '--no-install', '--no-scripts', '--no-interaction'], manifest},
        {command: 'audit', composer: 'COMPOSER=<unset>', args: [`--working-dir=${worktree}`, 'audit', '--locked', '--abandoned=report', '--no-interaction'], manifest},
    ]);
    assert.ok(!calls.some((call) => call.args.includes(`--working-dir=${f.root}`)));
    f.assertOnlySentinelRemains();
});

test('isolated advisory failures propagate and remove only the owned temporary directory', (t) => {
    const f = fixture(t, {workspace: true});
    const result = f.run('audit', {ICON_MANAGER_GATE_EXIT_AUDIT: '37'});
    assert.equal(result.status, 37, result.stderr);
    assert.deepEqual(f.calls().map((call) => call.command), ['update', 'audit']);
    f.assertOnlySentinelRemains();
});

test('resolution failure prevents advisory scanning and cleans up the temporary directory', (t) => {
    const f = fixture(t);
    const result = f.run('audit', {ICON_MANAGER_GATE_EXIT_UPDATE: '37'});
    assert.equal(result.status, 37, result.stderr);
    assert.deepEqual(f.calls().map((call) => call.command), ['update']);
    f.assertOnlySentinelRemains();
});

test('interrupted isolated resolution cleans up and reports the signal', (t) => {
    const f = fixture(t, {workspace: true});
    const result = f.run('audit', {ICON_MANAGER_GATE_SIGNAL_UPDATE: '1'});
    assert.equal(result.status, 143, result.stderr);
    assert.deepEqual(f.calls().map((call) => call.command), ['update']);
    f.assertOnlySentinelRemains();
});
