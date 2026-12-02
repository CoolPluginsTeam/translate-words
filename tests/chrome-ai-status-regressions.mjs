import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../admin/chrome-ai-setup/js/chrome-ai-setup-framework.js', import.meta.url), 'utf8');
const css = readFileSync(new URL('../admin/chrome-ai-setup/css/chrome-ai-setup-framework.css', import.meta.url), 'utf8');
const sandbox = { window: {} };
vm.runInNewContext(source, sandbox);
const Framework = sandbox.window.ChromeAISetupFramework;
const element = () => ({ style: {}, textContent: '', className: '' });
const setup = Object.assign(Object.create(Framework.prototype), {
    elDot: element(), elTitle: element(), elDesc: element(),
    elActionBtn: element(), elDlWrap: element(), elTestUi: element(), elAccordion: element(),
    options: { availableLanguages: [], sourceLanguage: 'en' },
    texts: { statusHttpError: 'Status title', statusHttpErrorDesc: 'Status description' },
    updateFallbackAccordion() {}, updateCharCount() {}, checkPairSupport() {},
});

// Admin notice collectors must never mistake the status indicator for a notice.
for (const state of ['checking', 'unavailable', 'secure-error', 'downloadable', 'downloading', 'available', 'error']) {
    let notified;
    setup.options.onStatusChange = (value) => { notified = value; };
    setup.renderState(state, 'Status title', 'Status description');
    assert.equal(setup.currentState, state);
    assert.equal(notified, state, 'Public callbacks must keep their existing state values');
    assert.equal(setup.elTitle.textContent, 'Status title');
    assert.equal(setup.elDesc.textContent || setup.elDesc.innerHTML, 'Status description');
    const classes = setup.elDot.className.split(/\s+/);
    assert.ok(classes.every(value => value.startsWith('cais-status-')), `Unscoped class in ${state}`);
    assert.ok(!classes.some(value => ['error', 'updated', 'notice'].includes(value)));
    assert.ok(css.includes(`.cais-status-dot.${classes[1]}`), `Missing styling in ${state}`);
}
assert.ok(!/class="cais-status-dot checking"/.test(source), 'Initial markup must also use the scoped state');
console.log('PASS: all Chrome AI status indicators use scoped styles and retain their callback states');
