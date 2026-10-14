const test = require('node:test');
const assert = require('node:assert/strict');
const {mkdtempSync, mkdirSync, copyFileSync, writeFileSync, readFileSync, realpathSync, rmSync} = require('node:fs');
const {tmpdir} = require('node:os');
const path = require('node:path');
const {spawnSync} = require('node:child_process');

const source = path.resolve(__dirname, '../../scripts/check-composer-environment');

function fixture(t, workspace) {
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
    const installedRoot = workspace ? root : packageRoot;
    mkdirSync(path.join(packageRoot, 'scripts'), {recursive: true});
    copyFileSync(source, path.join(packageRoot, 'scripts/check-composer-environment'));
    mkdirSync(path.join(installedRoot, 'vendor/composer'), {recursive: true});
    writeFileSync(path.join(installedRoot, 'vendor/composer/installed.json'), JSON.stringify({packages: [{name: 'fixture/dependency', version: '1.0.0'}]}));
    if (workspace) {
        mkdirSync(path.join(root, '.ddev'));
        writeFileSync(path.join(root, '.ddev/config.yaml'), 'name: owned-gate-fixture\n');
    }
    mkdirSync(path.join(root, 'bin'));
    const record = path.join(root, 'arguments');
    writeFileSync(path.join(root, 'bin/composer'), '#!/usr/bin/env bash\nprintf "%s\\n" "$@" > "$ICON_MANAGER_GATE_ARGUMENTS"\nexit "${ICON_MANAGER_GATE_EXIT:-0}"\n', {mode: 0o755});
    const run = (mode, code = 0) => spawnSync('bash', [path.join(packageRoot, 'scripts/check-composer-environment'), mode], {
        cwd: tmpdir(),
        encoding: 'utf8',
        env: {...process.env, PATH: path.join(root, 'bin') + path.delimiter + process.env.PATH, ICON_MANAGER_GATE_ARGUMENTS: record, ICON_MANAGER_GATE_EXIT: String(code)},
    });
    return {root, packageRoot, installedRoot, record, run};
}

test('platform check resolves standalone installed dependencies from any working directory', (t) => {
    const f = fixture(t, false);
    const result = f.run('platform');
    assert.equal(result.status, 0, result.stderr);
    assert.deepEqual(readFileSync(f.record, 'utf8').trim().split('\n'), [`--working-dir=${f.installedRoot}`, 'check-platform-reqs', '--no-interaction']);
});

test('workspace security audit checks the shared installed graph and preserves failure status', (t) => {
    const f = fixture(t, true);
    const result = f.run('audit', 37);
    assert.equal(result.status, 37, result.stderr);
    assert.deepEqual(readFileSync(f.record, 'utf8').trim().split('\n'), [`--working-dir=${f.installedRoot}`, 'audit', '--abandoned=report', '--no-interaction']);
});

test('missing installed dependencies fail instead of producing an empty audit', (t) => {
    const f = fixture(t, false);
    rmSync(path.join(f.installedRoot, 'vendor'), {recursive: true});
    const result = f.run('audit');
    assert.equal(result.status, 2);
    assert.match(result.stderr, /No installed Composer environment/);
});
