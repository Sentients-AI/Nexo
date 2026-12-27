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

test('catalogue search combines store, category and visibility filters', t => {
    const { get, window } = preview(t, '#catalogue');
    get('#query').value = 'meranti';
    get('#query').dispatchEvent(new window.Event('input'));
    assert.equal(get('#rows').childElementCount, 2);
    get('#filter').value = 'Blocked';
    get('#filter').dispatchEvent(new window.Event('change'));
    assert.equal(get('#detail small').textContent, 'HM-318');
    get('#query').value = 'stationery';
    get('#query').dispatchEvent(new window.Event('input'));
    assert.equal(get('#detail small').textContent, 'BK-715');
});

test('blocking and unblocking require reasons and update history and totals', t => {
    const { get, window } = preview(t, '#catalogue');
    const type = value => {
        get('textarea').value = value;
        get('textarea').dispatchEvent(new window.Event('input'));
    };
    get('#filter').value = 'Visible';
    get('#filter').dispatchEvent(new window.Event('change'));
    type('   ');
    assert.ok(get('form button').disabled);
    type('Incorrect <em>size</em>');
    assert.equal(get('form output').textContent, 'Listing hidden. Incorrect <em>size</em>');
    get('form button').click();
    assert.equal(get('#detail small').textContent, 'BK-701');
    assert.equal(get('#filter').value, '');
    assert.match(get('#summary').textContent, /Blocked 3/);
    assert.equal(get('ol li').textContent, 'Blocked · Incorrect <em>size</em>');
    assert.equal(get('ol em'), null);
    assert.ok(get('form button').disabled);
    type('Size corrected');
    get('form button').click();
    assert.equal(get('ol li').textContent, 'Unblocked · Size corrected');
    assert.equal(get('ol').childElementCount, 2);
    assert.match(get('#summary').textContent, /Visible 3/);
    assert.equal(preview(t, '#catalogue').get('#rows b').textContent, 'Visible');
});

test('a draft belongs to its SKU and survives queue navigation', async t => {
    const { get, follow, window } = preview(t, '#catalogue');
    get('textarea').value = 'Check page count';
    get('textarea').dispatchEvent(new window.Event('input'));
    get('#rows button:nth-child(2)').click();
    assert.equal(get('textarea').value, '');
    get('#rows button:first-child').click();
    await follow('[href="#orders"]');
    assert.equal(get('textarea'), null);
    await follow('[href="#catalogue"]');
    assert.equal(get('textarea').value, 'Check page count');
});

function balance(window) {
    return [...window.document.querySelectorAll('dl[aria-label="Store order balance"] dd')].map(el => el.textContent);
}

test('a timeout reserves the submitted amount without counting it as refunded', t => {
    const { get, window } = preview(t, '#refunds');
    assert.equal(get('[aria-current="step"]').textContent, 'Submitted');
    assert.deepEqual(balance(window), ['RM 96.00','RM 12.00','RM 48.00','RM 36.00']);
    assert.equal(get('#detail form'), null);
});

test('a disputed order has no available balance and a failed refund releases its amount', t => {
    const { get, window } = preview(t, '#refunds');
    get('#query').value = 'so-8200';
    get('#query').dispatchEvent(new window.Event('input'));
    assert.equal(get('#detail small').textContent, 'RF-303');
    assert.match(get('#detail p').textContent, /open dispute/);
    assert.deepEqual(balance(window), ['RM 54.00','RM 0.00','RM 0.00','RM 0.00']);
    get('#clear').click();
    get('#filter').value = 'Failed';
    get('#filter').dispatchEvent(new window.Event('change'));
    assert.equal(get('[aria-current="step"]').textContent, 'Failed');
    assert.deepEqual(balance(window), ['RM 35.00','RM 0.00','RM 0.00','RM 35.00']);
});

test('a completed refund connects the right return and store order in both directions', async t => {
    const { get, follow, window } = preview(t, '#returns/RT-207');
    await follow('[href="#refunds/RF-302"]');
    assert.deepEqual(balance(window), ['RM 156.00','RM 78.00','RM 0.00','RM 78.00']);
    assert.equal(get('[aria-current="step"]').textContent, 'Succeeded');
    await follow('[href="#orders/SO-8204"]');
    assert.equal(get('#detail h2').textContent, 'Suri Ceramics');
    await follow('[href="#refunds/RF-302"]');
    await follow('[href="#returns/RT-207"]');
    assert.equal(get('#detail small').textContent, 'RT-207');
});
