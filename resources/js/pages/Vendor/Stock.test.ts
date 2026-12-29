import { mount } from '@vue/test-utils';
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
