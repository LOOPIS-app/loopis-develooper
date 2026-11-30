// Run from loopis-develooper with: node tests/loopis-webmaster/qr-download.js
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../../loopis-webmaster/includes/qr-codes/functions.php'), 'utf8');
const match = source.match(/<script type="module">([\s\S]*?)<\/script>/);
assert.ok(match, 'QR download script is missing');
const script = match[1].replace(
	"await import('https://cdn.jsdelivr.net/npm/qrcode@1.5.4/+esm')",
	'await loadQrCode()'
);
assert.notEqual(script, match[1], 'QR library import is missing');

async function run() {
	const requests = [];
	const downloads = [];
	const buttons = [{ disabled: false }, { disabled: false }];
	const select = { value: 'https://example.test/qr/?x=a%26b', selectedOptions: [{ value: 'https://example.test/qr/?x=a%26b', dataset: { id: '17', name: 'Fika År 2026' } }] };
	const message = { textContent: '' };
	const form = {
		querySelectorAll: () => buttons,
		addEventListener: (event, callback) => { form.submit = callback; },
	};
	const elements = {
		'loopis-qr-download-form': form,
		'loopis-qr-download-select': select,
		'loopis-qr-download-message': message,
	};
	let fail = false;
	const qr = {
		toString: async (target, options) => { requests.push([target, options]); return '<svg></svg>'; },
		toDataURL: async (target, options) => { requests.push([target, options]); return 'data:image/png;base64,abc'; },
	};
	vm.runInNewContext(script, {
		document: {
			getElementById: (id) => elements[id],
			createElement: () => ({ click() { downloads.push({ href: this.href, filename: this.download }); } }),
		},
		URL: { createObjectURL: () => 'blob:svg', revokeObjectURL: () => {} },
		Blob,
		setTimeout: (callback) => callback(),
		console: { error() {} },
		loadQrCode: async () => {
			assert.ok(buttons.every((button) => button.disabled), 'Both buttons must be disabled during generation');
			if (fail) throw new Error('library unavailable');
			return { default: qr };
		},
	});

	const submit = (format) => form.submit({ preventDefault() {}, submitter: { value: format } });
	await submit('svg');
	await submit('png');
	assert.deepEqual(downloads, [
		{ href: 'blob:svg', filename: 'LOOPIS-QR-Fika År 2026.svg' },
		{ href: 'data:image/png;base64,abc', filename: 'LOOPIS-QR-Fika År 2026.png' },
	]);
	assert.equal(requests[0][0], select.value);
	assert.equal(requests[0][1].type, 'svg');
	assert.equal(requests[1][0], select.value);
	assert.equal(requests[1][1].type, 'image/png');
	assert.equal(requests[1][1].width, 1024);
	assert.ok(buttons.every((button) => !button.disabled), 'Buttons must be re-enabled');

	select.selectedOptions[0].dataset.name = ' A/B:<test>. ';
	await submit('png');
	assert.equal(downloads[2].filename, 'LOOPIS-QR-A-B--test-.png');
	select.selectedOptions[0].dataset.name = ' ... ';
	await submit('svg');
	assert.equal(downloads[3].filename, 'LOOPIS-QR-ID-17.svg');

	fail = true;
	await submit('png');
	assert.match(message.textContent, /Could not generate/);
	assert.ok(buttons.every((button) => !button.disabled), 'Buttons must be re-enabled after errors');
	assert.equal(downloads.length, 4, 'An error must not trigger a download');
	console.log('QR download JavaScript test passed.');
}

run().catch((error) => { console.error(error); process.exitCode = 1; });
