const {test} = require('node:test');
const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const path = require('node:path');
const {createRequire} = require('node:module');
const root = path.resolve(__dirname, '../..');
const assetRequire = createRequire(path.join(root, 'src/web/assets/field/package.json'));
const {JSDOM} = assetRequire('jsdom');
const pickerSource = readFileSync(path.join(root, 'src/web/assets/field/src/IconManagerField.js'), 'utf8');

function icon(set, name, label = name, keywords = []) {
	return {
		iconSetHandle: set,
		name,
		label,
		keywords,
		type: 'svg',
		value: name,
		content: '<svg viewBox="0 0 24 24"><path d="M0 0h24v24H0z"/></svg>',
	};
}

function pickerFixture(t, sets = ['first', 'second'], multiple = false) {
	const navigation =
		sets.length <= 4
			? `<nav>${sets.map((set, index) => `<a class="tab ${index ? '' : 'sel'}" data-icon-set="${set}">${set}<span class="icon-count" data-icon-set="${set}"></span></a>`).join('')}</nav>`
			: `<select class="icon-manager-tab-select">${sets.map((set) => `<option>${set}</option>`).join('')}</select><span class="icon-count-dropdown" data-icon-set="${sets[0]}"></span>`;
	const dom = new JSDOM(
		`<div id="field"><input type="hidden"><div class="icon-manager-selected"><div class="icon-manager-placeholder"></div><div class="icon-manager-actions"><button class="icon-manager-select-btn"></button></div></div><div class="icon-manager-picker hidden"><input class="icon-manager-search-input">${navigation}<div class="icon-manager-picker-body"><p class="icon-manager-search-empty hidden"></p>${sets.map((set, index) => `<div class="icon-manager-grid ${index ? 'hidden' : ''}" data-icon-set="${set}"><div class="icon-manager-grid-inner"></div></div>`).join('')}</div><button class="icon-manager-cancel-btn"></button><button class="icon-manager-done-btn"></button></div></div>`,
		{runScripts: 'outside-only'},
	);
	t.after(() => dom.window.close());
	const observers = [];
	dom.window.IntersectionObserver = class {
		constructor(callback) {
			this.callback = callback;
			this.disconnected = false;
			observers.push(this);
		}
		observe(node) {
			this.node = node;
		}
		disconnect() {
			this.disconnected = true;
		}
		intersect() {
			if (!this.disconnected) this.callback([{isIntersecting: true, target: this.node}]);
		}
	};
	dom.window.Craft = {t: (category, message) => message};
	dom.window.eval(pickerSource);
	const picker = new dom.window.IconManager.IconPicker('field', {siteId: 1, allowMultiple: multiple});
	const search = dom.window.document.querySelector('.icon-manager-search-input');
	const input = (value) => {
		search.value = value;
		search.dispatchEvent(new dom.window.Event('input'));
	};
	const visibleSets = () =>
		Array.from(picker.$picker.querySelectorAll('.icon-manager-grid'))
			.filter((grid) => !grid.classList.contains('hidden') && grid.style.display !== 'none')
			.map((grid) => grid.dataset.iconSet);
	return {dom, picker, search, input, visibleSets, observers};
}

for (const multiple of [false, true]) {
	test(`selected ${multiple ? 'multiple' : 'single'} icons display literal labels and fallback names alongside SVGs`, (t) => {
		const {picker} = pickerFixture(t, ['first'], multiple);
		const label = '<em>"East"</em> & West';
		const fallback = "North <b>'South'</b>";
		picker.icons = [icon('first', 'compass', label), icon('first', fallback, '')];
		for (const item of picker.icons) {
			picker.selectIcon(item);
			const cards = picker.$field.querySelectorAll('.icon-manager-selected-icon');
			const expected = multiple && item === picker.icons[1] ? [label, fallback] : [item.label || item.name];
			assert.equal(cards.length, expected.length);
			cards.forEach((card, index) => {
				const caption = card.querySelector('.icon-manager-selected-label');
				assert.equal(caption.textContent, expected[index]);
				assert.equal(caption.childElementCount, 0);
				assert.ok(card.querySelector('svg path'));
			});
		}
	});
}

test('search matches names, labels and keywords across sets without losing the chosen tab', (t) => {
	const {picker, input, visibleSets} = pickerFixture(t, ['first', 'second', 'third']);
	picker.icons = [icon('first', 'home'), icon('second', 'mail', 'Inbox', ['contact']), icon('third', 'contact-person')];
	input(' CONTACT ');
	assert.deepEqual(visibleSets(), ['second', 'third']);
	assert.equal(picker.$picker.querySelector('[data-icon-set="first"] .icon-count').textContent, '(0)');
	assert.equal(picker.$picker.querySelector('.tab.sel').dataset.iconSet, 'first');
	input('INBOX');
	assert.deepEqual(visibleSets(), ['second']);
	input('HOME');
	assert.deepEqual(visibleSets(), ['first']);
	input('   ');
	assert.deepEqual(visibleSets(), ['first']);
	assert.equal(picker.$picker.classList.contains('searching'), false);
});

test('no-match message appears and Escape restores tab results', (t) => {
	const {dom, picker, input, search, visibleSets} = pickerFixture(t);
	picker.icons = [icon('first', 'home'), icon('second', 'mail')];
	input('not-present');
	assert.deepEqual(visibleSets(), []);
	assert.equal(picker.$picker.querySelector('.icon-manager-search-empty').classList.contains('hidden'), false);
	search.dispatchEvent(new dom.window.KeyboardEvent('keyup', {key: 'Escape'}));
	assert.equal(search.value, '');
	assert.deepEqual(visibleSets(), ['first']);
	assert.equal(picker.$picker.querySelector('.icon-manager-search-empty').classList.contains('hidden'), true);
});

test('dropdown navigation restores its set after all-set search', (t) => {
	const {picker, input, visibleSets} = pickerFixture(t, ['one', 'two', 'three', 'four', 'five']);
	picker.icons = [icon('one', 'home'), icon('two', 'mail'), icon('five', 'mail-outline')];
	picker.switchTab('one');
	input('mail');
	assert.deepEqual(visibleSets(), ['two', 'five']);
	assert.equal(picker.$picker.querySelector('.icon-count-dropdown').textContent, '(0)');
	input('');
	assert.deepEqual(visibleSets(), ['one']);
	assert.equal(picker.$picker.querySelector('.icon-manager-tab-select').value, 'one');
});

test('search arriving before icons finishes uses the entered query after loading', (t) => {
	const {picker, input, visibleSets} = pickerFixture(t);
	input('mail');
	picker.icons = [icon('first', 'home'), icon('second', 'mail')];
	picker.showIconsInPicker();
	assert.deepEqual(visibleSets(), ['second']);
	assert.equal(picker.$picker.querySelector('.icon-manager-search-empty').classList.contains('hidden'), true);
});

test('new search disconnects old batches, and scrolling appends without duplicates', (t) => {
	const {picker, input, observers} = pickerFixture(t, ['first']);
	picker.icons = Array.from({length: 121}, (_, index) => icon('first', `icon-${index}`));
	input('');
	const cards = () => picker.$picker.querySelectorAll('.icon-manager-grid-item');
	assert.equal(cards().length, 50);
	observers[0].intersect();
	assert.equal(cards().length, 100);
	input('icon-120');
	assert.equal(observers[0].disconnected, true);
	assert.equal(cards().length, 1);
	observers[0].intersect();
	assert.equal(cards().length, 1);
	input('');
	observers[1].intersect();
	observers[1].intersect();
	assert.equal(cards().length, 121);
	assert.equal(new Set(Array.from(cards(), (card) => JSON.parse(card.dataset.iconData).name)).size, 121);
	assert.equal(observers[1].disconnected, true);
});

test('search and clear preserve selected icons and per-site labels; selection cancel still restores values', (t) => {
	const {picker, input} = pickerFixture(t, ['first', 'second'], true);
	picker.icons = [icon('first', 'home'), icon('second', 'mail')];
	const original = [
		{iconSetHandle: 'first', name: 'home', type: 'svg', value: 'home', customLabels: {1: 'Home label', 2: 'Haus'}},
	];
	picker.$input.value = JSON.stringify(original);
	picker.selectedIcons = JSON.parse(picker.$input.value);
	picker.currentValue = picker.selectedIcons;
	picker.savedSelectedIcons = picker.selectedIcons.slice();
	const originalValue = picker.$input.value;
	input('mail');
	input('missing');
	input('');
	assert.equal(picker.$input.value, originalValue);
	input('mail');
	picker.$picker.querySelector('[data-icon-set="second"] .icon-manager-grid-item').click();
	assert.equal(JSON.parse(picker.$input.value).length, 2);
	assert.deepEqual(JSON.parse(picker.$input.value)[0].customLabels, original[0].customLabels);
	picker.cancelSelection();
	assert.deepEqual(JSON.parse(picker.$input.value), original);
});

function previewFixture(t) {
	const dom = new JSDOM(
		'<form><section class="icon-set-preview"><input name="search"><button type="button" class="clear-btn hidden"></button><span data-preview-count>3</span><select id="icon-size-select"><option value="32">32</option><option value="64" selected>64</option><option value="86">86</option><option value="128">128</option></select><div class="icon-preview-grid"><div class="icon-preview-item" data-search="home Home dashboard"><div class="icon-preview-container"><svg width="64" height="64"></svg></div></div><div class="icon-preview-item" data-search="mail Inbox contact"><div class="icon-preview-container"><i></i></div></div><div class="icon-preview-item" data-search="person Profile account"><div class="icon-preview-container"><span class="material-icons">person</span></div></div></div><p class="hidden" data-preview-empty></p></section></form>',
		{runScripts: 'outside-only'},
	);
	t.after(() => dom.window.close());
	const template = readFileSync(path.join(root, 'src/templates/icon-sets/_partials/preview.twig'), 'utf8');
	dom.window.eval(template.match(/{% js %}([\s\S]*?){% endjs %}/)[1]);
	const document = dom.window.document;
	const search = document.querySelector('input');
	const input = (value) => {
		search.value = value;
		search.dispatchEvent(new dom.window.Event('input'));
	};
	return {dom, document, search, input};
}

test('preview filters name, label and keyword, reports counts and clears empty results', (t) => {
	const {dom, document, search, input} = previewFixture(t);
	for (const query of ['HOME', ' Inbox ', 'account']) {
		input(query);
		assert.equal(document.querySelector('[data-preview-count]').textContent, '1');
		assert.equal(document.querySelectorAll('.icon-preview-item:not(.hidden)').length, 1);
	}
	input('absent');
	assert.equal(document.querySelector('[data-preview-count]').textContent, '0');
	assert.equal(document.querySelector('[data-preview-empty]').classList.contains('hidden'), false);
	document.querySelector('.clear-btn').click();
	assert.equal(search.value, '');
	assert.equal(document.querySelector('[data-preview-count]').textContent, '3');
	assert.equal(document.querySelector('[data-preview-empty]').classList.contains('hidden'), true);
	assert.equal(document.activeElement, search);
	input('mail');
	search.dispatchEvent(new dom.window.KeyboardEvent('keydown', {key: 'Escape', cancelable: true}));
	assert.equal(search.value, '');
	const enter = new dom.window.KeyboardEvent('keydown', {key: 'Enter', cancelable: true});
	search.dispatchEvent(enter);
	assert.equal(enter.defaultPrevented, true);
});

test('preview sizes update SVG and both font renderers, including filtered icons', (t) => {
	const {dom, document, input} = previewFixture(t);
	input('home');
	const size = document.querySelector('select');
	for (const value of ['32', '86', '128', '64']) {
		size.value = value;
		size.dispatchEvent(new dom.window.Event('change'));
		assert.equal(document.querySelector('svg').getAttribute('width'), value);
		assert.equal(document.querySelector('svg').getAttribute('height'), value);
		assert.equal(document.querySelector('i').style.fontSize, value + 'px');
		assert.equal(document.querySelector('span.material-icons').style.fontSize, value + 'px');
	}
});

test('single selection remains selectable after search and cancel restores the original icon', (t) => {
	const {picker, input} = pickerFixture(t);
	picker.icons = [icon('first', 'home'), icon('second', 'mail')];
	const original = {iconSetHandle: 'first', name: 'home', type: 'svg', value: 'home'};
	picker.$input.value = JSON.stringify(original);
	picker.currentValue = original;
	picker.savedValue = original;
	input('mail');
	picker.$picker.querySelector('[data-icon-set="second"] .icon-manager-grid-item').click();
	assert.equal(JSON.parse(picker.$input.value).name, 'mail');
	input('missing');
	assert.equal(JSON.parse(picker.$input.value).name, 'mail');
	picker.cancelSelection();
	assert.deepEqual(JSON.parse(picker.$input.value), original);
});
