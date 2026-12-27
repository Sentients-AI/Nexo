// Run with node --test docs/design/admin-preview.test.mjs
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const html = readFileSync(new URL('./admin-preview.html', import.meta.url), 'utf8');

function preview(t, hash = '') {
    const { window } = new JSDOM(html, { url: 'https://example.invalid/'+hash, runScripts: 'dangerously' });
    t.after(() => window.close());
    const get = selector => window.document.querySelector(selector);
    const follow = async selector => {
        const done = new Promise(resolve => window.addEventListener('hashchange', resolve, { once: true }));
        get(selector).click();
        await done;
    };
    return { get, follow, window };
}

test('applications retain the selected store after a queue change', async t => {
    const { get, follow } = preview(t);
    get('#rows button:nth-child(2)').click();
    await follow('[href="#orders"]');
    assert.equal(get('#title').textContent, 'Store orders');
    await follow('[href="#applications"]');
    assert.equal(get('#detail h2').textContent, 'Bayu Home');
});

test('related items bypass filters without discarding the saved queue', async t => {
    const { get, follow, window } = preview(t, '#orders');
    get('#filter').value = 'Processing';
    get('#filter').dispatchEvent(new window.Event('change'));
    await follow('[href="#returns"]');
    await follow('#detail a');
    assert.equal(get('#detail small').textContent, 'SO-8206');
    assert.equal(get('#detail a').hash, '#returns/RT-208');
    await follow('#detail a');
    assert.equal(get('#detail small').textContent, 'RT-208');
    await follow('[href="#orders"]');
    assert.equal(get('#filter').value, 'Processing');
    assert.equal(get('#rows').childElementCount, 1);
});

test('search, empty results and reset work without network requests', t => {
    const { get, window } = preview(t, '#returns');
    get('#query').value = 'rt-207';
    get('#query').dispatchEvent(new window.Event('input'));
    assert.equal(get('#detail h2').textContent, 'Suri Ceramics');
    get('#query').value = 'absent';
    get('#query').dispatchEvent(new window.Event('input'));
    assert.ok(get('#detail').hidden && !get('#empty').hidden);
    get('#clear').click();
    assert.equal(get('#rows').childElementCount, 3);
    assert.equal(window.document.activeElement, get('#query'));
});

test('invalid preview links fall back to applications', t => {
    const { get } = preview(t, '#constructor');
    assert.equal(get('[aria-current]').hash, '#applications');
});
