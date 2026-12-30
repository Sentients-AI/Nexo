import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import Orders from './Orders.vue';

const { get } = vi.hoisted(() => ({ get: vi.fn() }));
vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    useForm: (fields: object) => ({ ...fields, get, errors: {} }),
    usePage: () => ({
        url: '/vendor', flash: {},
        props: { vendorOrdersEnabled: true, alternates: { en: '/vendor', ms: '/ms/vendor', ar: '/ar/vendor' } },
    }),
}));

const props = {
    shop: 'Paper Moon', dashboard: true, canViewProducts: false,
    counts: { awaiting_fulfilment: 1 }, filters: {}, previous: null, next: null,
    orders: [{
        reference: '123456789ABC', status: 'awaiting_fulfilment' as const, placed: '2026-12-20T18:30:00Z',
        address: null, goods: 1800, shipping: 800, total: 2600,
        lines: [{ title: 'Notebook', sku: 'BOOK-1', price: 1800, qty: 1 }],
    }],
};

it('links to the fulfilment queue and hides restricted product navigation', async () => {
    await activateLocale('en');
    const page = mount(Orders, { props });
    expect(page.find('a[href="/vendor/orders?status=awaiting_fulfilment"]').exists()).toBe(true);
    expect(page.find('a[href="/vendor/products"]').exists()).toBe(false);
    expect(page.get('summary').text()).toContain('RM 26.00');
    expect(page.text()).not.toContain('Delivery address');
});

it('shows store line details and submits localized filters', async () => {
    await activateLocale('ms');
    const page = mount(Orders, { props: {
        ...props, dashboard: false, canViewProducts: true,
        orders: [{ ...props.orders[0]!, address: 'Kangar' }],
    } });
    expect(page.get('details').text()).toContain('Kangar');
    expect(page.get('details').text()).toContain('BOOK-1');
    expect(page.find('a[href="/ms/vendor/products"]').exists()).toBe(true);
    await page.get('form').trigger('submit');
    expect(get).toHaveBeenCalledWith('/ms/vendor/orders', expect.anything());
});

it('shows localized empty results and clear filters in Arabic', async () => {
    await activateLocale('ar');
    const page = mount(Orders, { props: { ...props, dashboard: false, orders: [] } });
    expect(page.find('details').exists()).toBe(false);
    expect(page.get('form a').attributes('href')).toBe('/ar/vendor/orders');
    expect(page.text()).not.toContain('seller.empty');
});

it('requires both shipping fields and hides cancellation from fulfilment staff', async () => {
    await activateLocale('en');
    const page = mount(Orders, { props: { ...props, dashboard: false,
        orders: [{ ...props.orders[0]!, token: 'sample', status: 'processing', canCancel: false }],
    } });
    const form = page.get('details form');
    expect(form.findAll('button')).toHaveLength(1);
    expect(form.get('button').attributes('disabled')).toBeDefined();
    const [carrier, tracking] = form.findAll('input');
    await carrier!.setValue('Demo Post');
    expect(form.get('button').attributes('disabled')).toBeDefined();
    await tracking!.setValue('12345');
    expect(form.get('button').attributes('disabled')).toBeUndefined();
});

it('shows the store refund and requires a reason before confirming cancellation', async () => {
    await activateLocale('en');
    const page = mount(Orders, { props: { ...props, dashboard: false,
        orders: [{ ...props.orders[0]!, token: 'sample', canCancel: true }],
    } });
    const form = page.get('details form');
    await form.get('button[type=button]').trigger('click');
    expect(form.text()).toContain('RM 26.00');
    expect(form.get('button[type=submit]').attributes('disabled')).toBeDefined();
    await form.get('textarea').setValue('Damaged');
    expect(form.get('button[type=submit]').attributes('disabled')).toBeUndefined();
});

it('links only to permitted return queues with localized counts', async () => {
    await activateLocale('ms');
    const page = mount(Orders, { props: { ...props, returnCounts: { requested: 2 } } });
    expect(page.get('a[href="/ms/vendor/orders?returns=requested"]').text()).toContain('Menunggu keputusan');
    expect(page.get('a[href="/ms/vendor/orders?returns=requested"]').text()).toContain('2');
    expect(page.find('a[href*="returns=approved"]').exists()).toBe(false);
});

it('opens orders in the selected queue and keeps date filters available', async () => {
    await activateLocale('en');
    const page = mount(Orders, { props: { ...props, dashboard: false, returnCounts: { approved: 1 }, filters: { returns: 'approved' } } });
    expect(page.get('a[aria-current="page"][href*="returns=approved"]').text()).toContain('Awaiting receipt');
    expect(page.get('details').attributes('open')).toBeDefined();
    expect(page.find('form select').exists()).toBe(false);
    expect(page.findAll('input[type=date]')).toHaveLength(2);
});

it.each(['en', 'ms', 'ar'] as const)('links the scoped low-stock count to the localized stock filter in %s', async locale => {
    await activateLocale(locale);
    const page = mount(Orders, { props: { ...props, canAdjustStock: true, lowStockCount: 2 } });
    const path = (locale === 'en' ? '' : '/' + locale) + '/vendor/stock?availability=low';
    expect(page.get('a[href="' + path + '"]').text()).toContain('2');
    await page.setProps({ canAdjustStock: false });
    expect(page.find('a[href="' + path + '"]').exists()).toBe(false);
});
