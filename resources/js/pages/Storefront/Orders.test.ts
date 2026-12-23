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

it('opens shipped receipts and lets the customer back out before confirming', async () => {
    await activateLocale('en');
    const store = { ...order.stores[0]!, status: 'shipped', deliveryToken: 'sample' };
    const page = mount(Orders, { props: { ...props, orders: [{ ...order, stores: [store] }] } });
    expect(page.get('details').attributes('open')).toBeDefined();
    await page.get('button').trigger('click');
    expect(page.text()).toContain('Has this shipment arrived?');
    await page.findAll('button')[1]!.trigger('click');
    expect(page.get('button').text()).toBe('Confirm delivery');
});

it('displays the confirmation source and time without another action', async () => {
    await activateLocale('en');
    const store = { ...order.stores[0]!, status: 'delivered', delivery: { actor: 'system' as const, time: order.created_at } };
    const page = mount(Orders, { props: { ...props, orders: [{ ...order, stores: [store] }] } });
    expect(page.get('section[role=status]').text()).toContain('Automatically confirmed');
    expect(page.get('section[role=status] time').attributes('datetime')).toBe(order.created_at);
    expect(page.find('button').exists()).toBe(false);
});

it('offers a bounded return for a delivered line and shows the goods refund', async () => {
    await activateLocale('en');
    const line = { sku: 'Tea', title: 'Green tea', remaining: 2, token: 'request', history: [{
        status: 'closed' as const, qty: 1, received: 1, resellable: 0, reason: 'Damaged', rejection: null, amount: 500, token: null,
    }] };
    const store = { ...order.stores[0]!, status: 'delivered', returnLines: [line], returnDeadline: order.created_at };
    const page = mount(Orders, { props: { ...props, orders: [{ ...order, stores: [store] }] } });
    expect(page.text()).toContain('Simulated refund');
    expect(page.text()).toContain('RM 5.00');
    expect(page.get('input[name=qty]').attributes('max')).toBe('2');
    expect(page.get('input[name=reason]').attributes('required')).toBeDefined();
    expect(page.text()).toContain('Request return');
});

it('links to localized return filters and distinguishes empty returns from empty orders', async () => {
    await activateLocale('ms');
    const page = mount(Orders, { props: { ...props, orders: [], returnFilter: 'open' } });
    expect(page.get('a[aria-current="true"]').attributes('href')).toBe('/ms/orders?returns=open');
    expect(page.find('a[href="/ms/orders?returns=resolved"]').exists()).toBe(true);
    expect(page.text()).toContain('Tiada pemulangan aktif');
});

it('expands filtered receipts and totals refunds across stores without changing the original amount', async () => {
    await activateLocale('en');
    const line = { title: 'Book', sku: 'B', remaining: 0, token: null, history: [{
        status: 'closed' as const, qty: 1, received: 1, resellable: 1, amount: 500, token: null, reason: 'Damaged', rejection: null,
    }] };
    const stores = [{ ...order.stores[0]!, refund: 500, returnLines: [line] }, { ...order.stores[0]!, shop: 'Other', refund: 300 }];
    const page = mount(Orders, { props: { ...props, returnFilter: 'resolved', orders: [{ ...order, stores }] } });
    expect(page.findAll('article details[open]')).toHaveLength(2);
    expect(page.get('article').text()).toContain('RM 23.00');
    expect(page.get('dl').text()).toContain('RM 8.00');
    expect(page.get('dl').text()).toContain('RM 15.00');
});

it('shows shipment events in Malaysia time and replaces the automatic deadline on delivery', async () => {
    await activateLocale('en');
    const shipped = '2026-12-21T18:15:00+00:00';
    const deadline = '2026-12-31T18:15:00+00:00';
    const store = {
        ...order.stores[0]!, status: 'shipped', autoConfirmAt: deadline,
        events: [
            { status: 'processing' as const, time: order.created_at, carrier: null, tracking: null, reason: null },
            { status: 'shipped' as const, time: shipped, carrier: 'Demo Post', tracking: 'T123', reason: null },
        ],
    };
    const page = mount(Orders, { props: { ...props, orders: [{ ...order, stores: [store] }] } });
    expect(page.findAll('article ol time').map(time => time.attributes('datetime'))).toEqual([order.created_at, shipped]);
    expect(page.get('time[datetime="' + shipped + '"]').text()).toContain('22');
    expect(page.get('article ol').text()).toContain('T123');
    expect(page.find('time[datetime="' + deadline + '"]').exists()).toBe(true);
    const delivery = { actor: 'buyer' as const, time: '2026-12-23T02:00:00Z' };
    await page.setProps({ orders: [{ ...order, stores: [{ ...store, status: 'delivered', delivery }] }] });
    expect(page.find('time[datetime="' + deadline + '"]').exists()).toBe(false);
    expect(page.get('section[role=status] time').attributes('datetime')).toBe(delivery.time);
});

it('confirms only the selected store refund and lets the buyer back out', async () => {
    await activateLocale('en');
    const stores = [
        { ...order.stores[0]!, status: 'awaiting_fulfilment', cancelToken: 'sample' },
        { ...order.stores[0]!, shop: 'Paper', status: 'processing' },
    ];
    const page = mount(Orders, { props: { ...props, orders: [{ ...order, total: 4600, stores }] } });
    expect(page.findAll('article button')).toHaveLength(1);
    await page.get('article button').trigger('click');
    const form = page.get('article form');
    expect(form.text()).toContain('Books');
    expect(form.text()).toContain('RM 23.00');
    expect(form.text()).not.toContain('RM 46.00');
    await form.get('textarea').setValue('   ');
    expect(form.get('button[type=submit]').attributes('disabled')).toBeDefined();
    await form.get('textarea').setValue('Wrong item');
    expect(form.get('button[type=submit]').attributes('disabled')).toBeUndefined();
    await form.get('button[type=button]').trigger('click');
    expect(page.find('article form').exists()).toBe(false);
});
