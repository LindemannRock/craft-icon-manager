const {test} = require('node:test');
const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const path = require('node:path');
const {createRequire} = require('node:module');
const assetRoot = path.resolve(__dirname, '../../src/web/assets/field');
const assetRequire = createRequire(path.join(assetRoot, 'package.json'));
const {minify} = assetRequire('terser');

test('shipped field asset matches the authored source build', async () => {
	const source = readFileSync(path.join(assetRoot, 'src/IconManagerField.js'), 'utf8');
	const built = await minify(source, {compress: true, mangle: true});
	const shipped = readFileSync(path.join(assetRoot, 'dist/IconManagerField.js'), 'utf8');
	assert.equal(shipped.trim(), built.code);
});
