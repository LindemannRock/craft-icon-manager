const {test} = require('node:test');
const assert = require('node:assert/strict');
const {existsSync, readFileSync} = require('node:fs');
const path = require('node:path');
const {createRequire} = require('node:module');
const root = path.resolve(__dirname, '../..');
const assetRequire = createRequire(path.join(root, 'src/web/assets/field/package.json'));
const {JSDOM} = assetRequire('jsdom');

function script(partial) {
	const twig = readFileSync(path.join(root, `src/templates/_components/${partial}.twig`), 'utf8');
	return twig.match(/{% js %}([\s\S]*?){% endjs %}/)[1];
}

function sourceFixture(t, source = 'asset-volume', canCreate = true, mode = 'existing', folderName = '') {
	const dom = new JSDOM(
		`<form><input id="name"><input id="handle" value="fixture-icons"><select id="type"><option value="svg-folder">SVG Folder</option><option value="svg-sprite">SVG Sprite</option><option value="web-font">Web Font</option><option value="font-awesome">Font Awesome</option><option value="material-icons">Material Icons</option></select><select id="settings-source" name="settings[source]"><option value="filesystem">Local</option><option value="asset-volume">Assets</option></select><div id="filesystem-source-fields"><select id="settings-folder" name="settings[folder]"><option value="/local">Local</option></select></div><div id="asset-source-fields" data-folder-label="Folder" data-parent-label="Parent Folder"><input name="settings[volumeUid]" value="volume">${canCreate ? '<select id="asset-folder-mode" name="assetFolderMode"><option value="existing">Existing</option><option value="new">New</option></select>' : '<input type="hidden" id="asset-folder-mode" name="assetFolderMode" value="existing">'}<label id="asset-folder-label"></label><select id="settings-folderUid" name="settings[folderUid]"><option value="root" data-id="10" data-path="icons/">/</option><option value="child" data-id="11" data-path="icons/child/">child</option></select>${canCreate ? '<div id="asset-folder-name-field"><input id="asset-folder-name" name="assetFolderName"></div>' : ''}</div></form>`,
		{runScripts: 'outside-only'},
	);
	t.after(() => dom.window.close());
	const {window} = dom;
	const document = window.document;
	document.getElementById('settings-source').value = source;
	document.getElementById('asset-folder-mode').value = mode;
	if (canCreate) document.getElementById('asset-folder-name').value = folderName;
	const requests = [];
	window.Craft = {
		sendActionRequest: (...args) => {
			requests.push(args);
		},
	};
	window.eval(script('_asset-source'));
	return {
		window,
		document,
		requests,
		select: (id, value) => {
			const field = document.getElementById(id);
			field.value = value;
			field.dispatchEvent(new window.Event('change'));
		},
		input: (id, value) => {
			const field = document.getElementById(id);
			field.value = value;
			field.dispatchEvent(new window.Event('input', {bubbles: true}));
		},
		posted: () => new window.FormData(document.querySelector('form')),
	};
}

test('source switching preserves selected paths while submitting only active source controls', (t) => {
	const fixture = sourceFixture(t, 'filesystem');
	const {document} = fixture;
	assert.equal(document.getElementById('settings-folderUid').disabled, true);
	assert.equal(document.getElementById('asset-source-fields').classList.contains('hidden'), true);
	fixture.select('settings-source', 'asset-volume');
	assert.equal(fixture.posted().has('settings[folder]'), false);
	fixture.select('settings-folderUid', 'child');
	fixture.select('settings-source', 'filesystem');
	assert.equal(fixture.posted().has('assetFolderMode'), false);
	fixture.select('settings-source', 'asset-volume');
	assert.equal(fixture.posted().get('settings[folderUid]'), 'child');
	assert.equal(document.querySelector('[name="settings[folder]"]').value, '/local');
});

test('new folder mode posts the selected parent and name only on the set form without an immediate request', (t) => {
	const fixture = sourceFixture(t);
	const {document} = fixture;
	assert.equal(fixture.posted().get('assetFolderMode'), 'existing');
	assert.equal(fixture.posted().has('assetFolderName'), false);
	assert.equal(document.getElementById('asset-folder-name-field').classList.contains('hidden'), true);
	fixture.select('asset-folder-mode', 'new');
	fixture.select('settings-folderUid', 'child');
	fixture.input('asset-folder-name', 'new-icons');
	assert.equal(document.getElementById('asset-folder-label').textContent, 'Parent Folder');
	assert.equal(document.getElementById('asset-folder-name').required, true);
	assert.equal(fixture.posted().get('settings[folderUid]'), 'child');
	assert.equal(fixture.posted().get('assetFolderName'), 'new-icons');
	assert.equal(fixture.posted().get('assetFolderMode'), 'new');
	assert.equal(fixture.requests.length, 0);
	fixture.select('asset-folder-mode', 'existing');
	assert.equal(fixture.posted().has('assetFolderName'), false);
	assert.equal(document.getElementById('asset-folder-label').textContent, 'Folder');
	assert.equal(document.getElementById('asset-folder-name').required, false);
	fixture.select('asset-folder-mode', 'new');
	assert.equal(fixture.posted().get('assetFolderName'), 'new-icons');
	fixture.select('type', 'font-awesome');
	assert.equal(fixture.posted().has('assetFolderName'), false);
	assert.equal(document.getElementById('asset-folder-name').required, false);
});

test('folder name follows the shared Base handle binding during input bubbling until edited', (t) => {
	const fixture = sourceFixture(t);
	const vendor = existsSync(path.join(root, 'vendor/autoload.php')) ? 'vendor' : '../../vendor';
	const base = readFileSync(path.join(root, vendor, 'lindemannrock/craft-plugin-base/src/web/assets/components/dist/js/components.js'), 'utf8');
	fixture.window.eval(base);
	fixture.window.lrIdentifiers.bindSlugHandle('#name', '#handle', {isNew: true});
	fixture.select('asset-folder-mode', 'new');
	fixture.input('name', 'Brand Icons');
	assert.equal(fixture.document.getElementById('asset-folder-name').value, 'brand-icons');
	fixture.input('handle', 'custom-handle');
	assert.equal(fixture.posted().get('assetFolderName'), 'custom-handle');
	fixture.input('asset-folder-name', 'explicit-folder');
	fixture.input('handle', 'another-handle');
	assert.equal(fixture.posted().get('assetFolderName'), 'explicit-folder');
	fixture.input('asset-folder-name', '');
	fixture.input('handle', 'last-handle');
	assert.equal(fixture.posted().get('assetFolderName'), '');
});

test('failed new-folder submissions retain the entered name including an invalid empty name', (t) => {
	for (const name of ['submitted-folder', '']) {
		const fixture = sourceFixture(t, 'asset-volume', true, 'new', name);
		fixture.select('settings-folderUid', 'child');
		assert.equal(fixture.posted().get('assetFolderName'), name);
		assert.equal(fixture.posted().get('assetFolderMode'), 'new');
		assert.equal(fixture.posted().get('settings[folderUid]'), 'child');
		assert.equal(fixture.document.getElementById('asset-folder-name-field').classList.contains('hidden'), false);
	}
});

test('source controls offer only existing folders without folder creation permission', (t) => {
	const fixture = sourceFixture(t, 'asset-volume', false);
	assert.equal(fixture.document.getElementById('asset-folder-name'), null);
	assert.equal(fixture.document.getElementById('asset-folder-mode').type, 'hidden');
	assert.equal(fixture.posted().get('assetFolderMode'), 'existing');
	assert.equal(fixture.posted().has('assetFolderName'), false);
	assert.equal(fixture.document.getElementById('settings-folderUid').disabled, false);
	assert.equal(fixture.requests.length, 0);
});

function defaultsFixture(t, selected, overridden = false, selectedVolume = 'one') {
	const dom = new JSDOM(
		`<form><div id="asset-volume-defaults" data-root-label="Volume Root" data-unavailable-label="Unavailable" data-folder-overridden="${overridden ? '1' : '0'}"><select id="iconSetsVolumeUid" name="settings[iconSetsVolumeUid]"><option value="">None</option><option value="one" selected>One</option><option value="two">Two</option></select><div id="asset-main-folder-field"><select id="iconSetsFolderUid" name="settings[iconSetsFolderUid]"></select><p>Folder instructions</p></div></div></form>`,
		{runScripts: 'outside-only'},
	);
	t.after(() => dom.window.close());
	const wrapper = dom.window.document.getElementById('asset-volume-defaults');
	dom.window.document.getElementById('iconSetsVolumeUid').value = selectedVolume;
	wrapper.dataset.selectedFolder = selected;
	wrapper.dataset.folders = JSON.stringify({
		one: [
			{value: 'root-one', label: '/'},
			{value: 'child-one', label: 'icons'},
		],
		two: [{value: 'root-two', label: '/'}],
	});
	dom.window.eval(script('_asset-volume-settings'));
	return dom.window;
}

test('default volume changes replace folder choices and reset to the new volume root', (t) => {
	const window = defaultsFixture(t, 'child-one');
	const folder = window.document.getElementById('iconSetsFolderUid');
	const volume = window.document.getElementById('iconSetsVolumeUid');
	assert.equal(folder.value, 'child-one');
	volume.value = 'two';
	volume.dispatchEvent(new window.Event('change'));
	assert.equal(folder.value, '');
	assert.equal(folder.options.length, 1);
	assert.equal(folder.options[0].textContent, 'Volume Root');
	volume.value = '';
	volume.dispatchEvent(new window.Event('change'));
	assert.equal(folder.disabled, true);
	assert.equal(window.document.getElementById('asset-main-folder-field').classList.contains('hidden'), true);
	const posted = new window.FormData(window.document.querySelector('form'));
	assert.equal(posted.get('settings[iconSetsVolumeUid]'), '');
	assert.equal(posted.get('settings[iconSetsFolderUid]'), '');
});

test('missing or overridden folders remain visibly selected rather than silently falling back', (t) => {
	const window = defaultsFixture(t, 'missing-folder', true);
	const folder = window.document.getElementById('iconSetsFolderUid');
	assert.equal(folder.value, 'missing-folder');
	assert.equal(folder.selectedOptions[0].disabled, true);
	assert.equal(folder.disabled, true);
	const volume = window.document.getElementById('iconSetsVolumeUid');
	volume.value = 'two';
	volume.dispatchEvent(new window.Event('change'));
	assert.equal(folder.value, 'missing-folder');
	volume.value = '';
	volume.dispatchEvent(new window.Event('change'));
	const posted = new window.FormData(window.document.querySelector('form'));
	assert.equal(posted.has('settings[iconSetsFolderUid]'), false);
});

test('main folder and its instructions stay hidden until an asset volume is selected', (t) => {
	const window = defaultsFixture(t, '', false, '');
	const field = window.document.getElementById('asset-main-folder-field');
	assert.equal(field.classList.contains('hidden'), true);
	const posted = new window.FormData(window.document.querySelector('form'));
	assert.equal(posted.get('settings[iconSetsFolderUid]'), '');
	const volume = window.document.getElementById('iconSetsVolumeUid');
	volume.value = 'one';
	volume.dispatchEvent(new window.Event('change'));
	assert.equal(field.classList.contains('hidden'), false);
});

function locationFixture(t, initialFolder = '/local', localRoot = '/project/icons/') {
	const fixture = sourceFixture(t, 'filesystem');
	const {document, window} = fixture;
	const controls = document.createElement('div');
	controls.innerHTML =
		'<select id="settings-spriteFile"><option value="sprites/icons.svg">Sprite</option></select><select id="settings-fontFile"><option value="fonts/icons.woff">Font</option></select><div id="icon-source-location"><div id="icon-source-location-box" class="is-hidden"><code id="icon-source-location-value"></code></div></div>';
	document.body.append(controls);
	const wrapper = document.getElementById('icon-source-location');
	wrapper.dataset.localRoot = localRoot;
	wrapper.dataset.volumeName = 'Brand Assets';
	wrapper.dataset.initial = JSON.stringify({type: 'svg-folder', folder: initialFolder, sprite: '', font: ''});
	window.eval(script('_source-location'));
	fixture.location = () => document.getElementById('icon-source-location-value').textContent;
	fixture.locationHidden = () => document.getElementById('icon-source-location-box').classList.contains('is-hidden');
	fixture.select = (id, value) => {
		const field = document.getElementById(id);
		field.value = value;
		field.dispatchEvent(new window.Event('change'));
	};
	return fixture;
}

test('source location follows local folders, sprite files, fonts and asset folders without leaking the local root', (t) => {
	const fixture = locationFixture(t);
	assert.equal(fixture.location(), '/project/icons/local');
	fixture.select('type', 'svg-sprite');
	assert.equal(fixture.location(), '/project/icons/sprites/icons.svg');
	fixture.select('type', 'web-font');
	assert.equal(fixture.location(), '/project/icons/fonts/icons.woff');
	fixture.select('type', 'font-awesome');
	assert.equal(fixture.locationHidden(), true);
	assert.equal(fixture.location(), '');
	fixture.select('type', 'svg-folder');
	fixture.select('settings-source', 'asset-volume');
	assert.equal(fixture.location(), 'Brand Assets/icons');
	fixture.select('settings-folderUid', 'child');
	assert.equal(fixture.location(), 'Brand Assets/icons/child');
	fixture.select('settings-folderUid', 'missing');
	assert.equal(fixture.locationHidden(), true);
	assert.equal(fixture.location(), '');
	fixture.select('settings-folderUid', 'root');
	fixture.document.getElementById('icon-source-location').dataset.volumeName = '';
	fixture.select('settings-source', 'asset-volume');
	assert.equal(fixture.locationHidden(), true);
});

test('source location previews the new folder under its chosen parent and follows unedited handle suggestions', async (t) => {
	const fixture = locationFixture(t);
	fixture.select('settings-source', 'asset-volume');
	fixture.select('asset-folder-mode', 'new');
	assert.equal(fixture.location(), 'Brand Assets/icons/fixture-icons');
	fixture.select('settings-folderUid', 'child');
	fixture.input('handle', 'handle-icons');
	assert.equal(fixture.location(), 'Brand Assets/icons/child/handle-icons');
	fixture.input('asset-folder-name', '<img src=x>');
	assert.equal(fixture.location(), 'Brand Assets/icons/child/<img src=x>');
	assert.equal(fixture.document.querySelector('img'), null);
	fixture.select('asset-folder-mode', 'existing');
	assert.equal(fixture.location(), 'Brand Assets/icons/child');
	fixture.select('asset-folder-mode', 'new');
	fixture.input('asset-folder-name', '');
	assert.equal(fixture.locationHidden(), true);
	fixture.select('asset-folder-mode', 'existing');
	fixture.select('settings-folderUid', 'root');
	fixture.document.querySelector('option[value="root"]').dataset.path = '';
	fixture.select('settings-folderUid', 'root');
	assert.equal(fixture.location(), 'Brand Assets/');
	assert.equal(fixture.requests.length, 0);
});

test('unavailable saved local paths hide the location and displayed path characters remain text', (t) => {
	const fixture = locationFixture(t, 'missing', '/project/<img src=x>/icons/');
	assert.equal(fixture.locationHidden(), true);
	fixture.select('settings-folder', '/local');
	assert.equal(fixture.location(), '/project/<img src=x>/icons/local');
	assert.equal(fixture.document.querySelector('img'), null);
});
