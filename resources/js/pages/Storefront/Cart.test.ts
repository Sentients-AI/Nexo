import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import Cart from './Cart.vue';

const { patch, remove } = vi.hoisted(() => ({ patch: vi.fn(), remove: vi.fn() }));
vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    usePage: () => ({ props: { signedIn: true } }),
    router: { patch, delete: remove },
}));

const line = {
    id: 4, product: null, title: 'Notebook', shop: 'Books', sku: 'A',
    qty: 2, max: 3, total: 3200, price: 1600, changed: true,
};
const props = { groups: { books: [line] }, subtotal: 3200, ready: false, checkout: false, addresses: [] };

it('requires price acceptance before opening checkout', async () => {
    await activateLocale('en');
    const page = mount(Cart, { props });
    expect(page.text()).toContain('RM 32.00');
    expect(page.find('a[href="/checkout"]').exists()).toBe(false);
    await page.get('button').trigger('click');
    expect(patch).toHaveBeenCalledWith('/cart/4', { qty: 2, price: 1600 }, expect.anything());
});

it('allows removal of a sold out item in the localized cart', async () => {
    await activateLocale('ms');
    const page = mount(Cart, { props: { ...props, groups: { books: [{ ...line, max: 0 }] } } });
    expect(page.find('select').exists()).toBe(false);
    await page.get('button').trigger('click');
    expect(remove).toHaveBeenCalledWith('/ms/cart/4', expect.anything());
});
