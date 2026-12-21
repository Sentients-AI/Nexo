import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import Orders from './Orders.vue';

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    usePage: () => ({ props: { canViewOrders: true } }),
}));

const order = {
    id: '12345678-abcd', status: 'paid', attempt: 'sample', total: 2300,
    address: 'Kangar', created_at: '2026-12-21T10:00:00Z', expires_at: '2026-12-21T10:15:00Z',
    stores: [{ shop: 'Books', fee: 800, goods: 1500, lines: [{ sku: 'BOOK', title: 'Notebook', qty: 1, price: 1500 }] }],
};
const props = { previous: null, next: null };

it('keeps historical receipts collapsed and removes payment controls after payment', async () => {
    await activateLocale('en');
    const page = mount(Orders, { props: { ...props, orders: [order] } });
    expect(page.get('summary').text()).toBe('View receipt');
    expect(page.get('details').attributes('open')).toBeUndefined();
    expect(page.text()).toContain('RM 23.00');
    expect(page.find('button').exists()).toBe(false);
});

it('separates retry from simulated failures and shows the pending order details', async () => {
    await activateLocale('en');
    const page = mount(Orders, { props: { ...props, orders: [{ ...order, status: 'declined' }] } });
    expect(page.get('details').attributes('open')).toBeDefined();
    expect(page.get('button').text()).toBe('Simulate approval');
    expect(page.get('details button').text()).toBe('Decline');
});

it('links an empty Arabic account back to shopping', async () => {
    await activateLocale('ar');
    const page = mount(Orders, { props: { ...props, orders: [] } });
    expect(page.get('[aria-current="page"]').attributes('href')).toBe('/ar/orders');
    expect(page.find('a[href="/ar/categories"]').exists()).toBe(true);
    expect(page.find('article').exists()).toBe(false);
});
