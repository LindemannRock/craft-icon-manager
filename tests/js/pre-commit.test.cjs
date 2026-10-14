const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {tmpdir} = require('node:os');
const {spawnSync} = require('node:child_process');

function fixture(t, workspace = true) {
    const root = fs.realpathSync(fs.mkdtempSync(path.join(tmpdir(), 'icon-manager-hook-')));
    const cleanup = () => fs.rmSync(root, {recursive: true, force: true});
    const signals = new Map([['SIGINT', 130], ['SIGTERM', 143], ['SIGHUP', 129]].map(([signal, code]) => [signal, () => { cleanup(); process.exit(code); }]));
    process.once('exit', cleanup);
    for (const [signal, handler] of signals) process.once(signal, handler);
    t.after(() => {
        cleanup();
        process.removeListener('exit', cleanup);
        for (const [signal, handler] of signals) process.removeListener(signal, handler);
    });
    const packageRoot = path.join(root, workspace ? 'plugins/icon-manager' : 'standalone');
    const hook = path.join(packageRoot, '.githooks/pre-commit');
    fs.mkdirSync(path.dirname(hook), {recursive: true});
    fs.copyFileSync(path.resolve(__dirname, '../../.githooks/pre-commit'), hook);
    if (workspace) {
        fs.mkdirSync(path.join(root, '.ddev'));
        fs.writeFileSync(path.join(root, '.ddev/config.yaml'), 'name: owned-hook-fixture\n');
    }
    const bin = path.join(root, 'bin');
    fs.mkdirSync(bin);
    // Restrict PATH to owned command doubles and the utilities used by the hook.
    for (const command of ['bash', 'dirname']) {
        const resolved = spawnSync('/bin/sh', ['-c', `command -v ${command}`], {encoding: 'utf8'}).stdout.trim();
        fs.symlinkSync(resolved, path.join(bin, command));
    }
    const record = path.join(root, 'calls');
    for (const command of ['ddev', 'php', 'composer']) {
        fs.writeFileSync(path.join(bin, command), `#!/bin/bash\nprintf '%s:%s\\n' '${command}' "$*" >> "$ICON_HOOK_RECORD"\nif [ '${command}' = "$ICON_HOOK_FAIL" ]; then exit 37; fi\n`, {mode: 0o755});
    }
    const run = (fail = '') => spawnSync('/bin/bash', [hook], {
        cwd: tmpdir(), encoding: 'utf8',
        env: {...process.env, PATH: bin, ICON_HOOK_RECORD: record, ICON_HOOK_FAIL: fail},
    });
    const calls = () => fs.existsSync(record) ? fs.readFileSync(record, 'utf8').trim().split('\n') : [];
    return {bin, run, calls};
}

test('workspace hook runs only read-only Composer CI in DDEV and preserves failure', t => {
    const f = fixture(t);
    const result = f.run('ddev');
    assert.equal(result.status, 37, result.stderr);
    assert.equal(f.calls().length, 1);
    assert.match(f.calls()[0], /^ddev:exec cd plugins\/icon-manager .* && composer ci$/);
    assert.doesNotMatch(f.calls()[0], /fix-cs|quality-gate|ci:full|--fix/);
});

test('workspace hook refuses host fallback when DDEV is missing', t => {
    const f = fixture(t);
    fs.unlinkSync(path.join(f.bin, 'ddev'));
    const result = f.run();
    assert.equal(result.status, 127, result.stderr);
    assert.deepEqual(f.calls(), []);
});

test('standalone hook validates platform and tool compatibility before CI', t => {
    const f = fixture(t, false);
    const result = f.run();
    assert.equal(result.status, 0, result.stderr);
    assert.deepEqual(f.calls(), [
        'composer:check-platform-reqs --no-interaction',
        'php:scripts/check-quality-platform.php',
        'composer:ci',
    ]);
});

test('standalone hook stops on platform failure without running CI', t => {
    const f = fixture(t, false);
    assert.equal(f.run('composer').status, 37);
    assert.deepEqual(f.calls(), ['composer:check-platform-reqs --no-interaction']);
});
