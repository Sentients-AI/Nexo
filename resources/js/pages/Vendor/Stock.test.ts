import { flushPromises, mount } from '@vue/test-utils';
import { expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import Stock from './Stock.vue';

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    usePage: () => ({
        url: '/vendor', flash: {},
        props: { vendorOrdersEnabled: true, alternates: { en: '/vendor', ms: '/ms/vendor', ar: '/ar/vendor' } },
    }),
}));

it.each(['en', 'ms', 'ar'] as const)('shows available quantities and history in %s', async locale => {
    await activateLocale(locale);
    const page = mount(Stock, { props: {
        shop: 'Books', products: false, requestId: 'test', page: 1, more: false,
        item: { sku: 'NOTE', variant: 'abc', on_hand: 19, reserved: 7, version: 2 },
        history: [{ created_at: '2026-12-27', kind: 'return-1', held: 0, delta: 2, reason: null }],
    } });
    expect(page.findAll('dd').map(el => el.text())).toEqual(['19', '7', '12']);
    expect(page.get('ol').text()).toContain('+2');
    expect(page.text()).not.toContain('vendor.inventory');
    await page.get('select').setValue('count');
    expect(page.get('input[type=number]').attributes('min')).toBe('0');
});

it.each(['en', 'ms', 'ar'] as const)('preserves literal SKU filters through the stock detail page in %s', async locale => {
    await activateLocale(locale);
    const row = { sku: 'A&B', variant: 'abc', on_hand: 3, reserved: 3, version: 1 };
    const props = { shop: 'Books', products: false, requestId: 'test', sku: row.sku, availability: 'reserved', more: true };
    const list = mount(Stock, { props: { ...props, page: 2, items: [row] } });
    const prefix = locale === 'en' ? '' : '/' + locale;
    expect(list.get('article a').attributes('href')).toBe(prefix + '/vendor/stock?page=1&sku=A%26B&availability=reserved&variant=abc&listPage=2');
    expect(list.get<HTMLSelectElement>('select').element.value).toBe('reserved');
    expect(list.text()).not.toContain('vendor.inventory');
    const detail = mount(Stock, { props: { ...props, page: 1, listPage: 2, item: row } });
    expect(detail.get('section a').attributes('href')).toBe(prefix + '/vendor/stock?page=2&sku=A%26B&availability=reserved');
});

it.each(['en', 'ms', 'ar'] as const)('keeps the movement filter on history pages only in %s', async locale => {
    await activateLocale(locale);
    const page = mount(Stock, { props: {
        shop: 'Books', products: false, requestId: 'test', page: 2, more: true,
        sku: 'A&B', availability: 'reserved', listPage: 3, movement: 'returned',
        item: { sku: 'A&B', variant: 'abc', on_hand: 4, reserved: 4, version: 2 },
        history: [],
    } });
    expect(page.get<HTMLSelectElement>('select[name=movement]').element.value).toBe('returned');
    expect(page.get('input[name=listPage]').attributes('value')).toBe('3');
    const links = page.findAll('section a').map(a => a.attributes('href'));
    expect(links.filter(href => href?.includes('movement=returned'))).toHaveLength(2);
    expect(links[0]).toMatch(/stock\?page=3&sku=A%26B&availability=reserved$/);
    expect(page.text()).not.toContain('vendor.inventory');
});

it.each(['en', 'ms', 'ar'] as const)('distinguishes zero from disabled and shows low stock alongside reserved stock in %s', async locale => {
    await activateLocale(locale);
    const item = { sku: 'TEST', variant: 'abc', on_hand: 4, reserved: 4, version: 2, threshold: 0, low: 1 };
    const page = mount(Stock, { props: {
        shop: 'Books', products: true, requestId: 'test', page: 1, more: false, item,
    } });
    expect(page.get<HTMLInputElement>('input[name=threshold]').element.value).toBe('0');
    expect(page.get('article strong').text()).not.toContain('vendor.alerts');
    expect(page.get('article').findAll('p')).toHaveLength(2);
    await page.setProps({ item: { ...item, variant: 'def', threshold: null, low: 0 } });
    expect(page.get<HTMLInputElement>('input[name=threshold]').element.value).toBe('');
    expect(page.find('article strong').exists()).toBe(false);
});

it('sends null to disable a zero threshold and keeps a conflicting edit from overwriting another user', async () => {
    await activateLocale('en');
    const request = vi.fn().mockResolvedValue({ status: 409, ok: false, json: async () => ({ conflict: true, threshold: 7 }) });
    vi.stubGlobal('fetch', request);
    try {
        const page = mount(Stock, { props: {
            shop: 'Books', products: true, requestId: 'test', page: 1, more: false,
            item: { sku: 'TEST', variant: 'abc', on_hand: 1, reserved: 0, version: 2, threshold: 0, low: 0 },
        } });
        const input = page.get('input[name=threshold]');
        await input.setValue('');
        await page.get('form:has(input[name=threshold])').trigger('submit');
        await flushPromises();
        expect(request).toHaveBeenCalledWith('/vendor/stock/threshold', expect.objectContaining({
            body: JSON.stringify({ variant: 'abc', expected: 0, threshold: null }),
        }));
        expect(input.attributes('disabled')).toBeDefined();
        expect(page.get('[role=status]').text()).toContain('7');
    } finally {
        vi.unstubAllGlobals();
    }
});
