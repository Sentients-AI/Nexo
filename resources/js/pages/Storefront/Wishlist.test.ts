import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import Wishlist from './Wishlist.vue';

const { remove } = vi.hoisted(() => ({ remove: vi.fn() }));

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    useForm: () => ({ delete: remove, processing: false }),
}));

describe('Storefront/Wishlist', () => {
    it('offers a localized route back to browsing when empty', async () => {
        await activateLocale('ms');
        const page = mount(Wishlist, { props: { items: [], firstHref: null, nextHref: null, status: null } });

        expect(page.text()).toContain('Senarai hajat anda kosong.');
        expect(page.find('a[href="/ms/categories"]').exists()).toBe(true);
    });

    it('links the available product and can remove the unavailable one', async () => {
        await activateLocale('ar');
        const page = mount(Wishlist, { props: {
            items: [
                { publicId: 'one', title: 'Notebook', href: '/ar/products/one', removeHref: '/ar/wishlist/one' },
                { publicId: 'two', title: null, href: null, removeHref: '/ar/wishlist/two' },
            ],
            firstHref: null,
            nextHref: '/ar/wishlist?before=cursor-token',
            status: 'saved',
        } });

        const rows = page.findAll('section > ul > li');
        expect(rows[0]!.get('a').attributes('href')).toBe('/ar/products/one');
        expect(rows[1]!.text()).toContain('منتج غير متاح');
        expect(rows[1]!.find('a').exists()).toBe(false);
        await rows[1]!.get('button').trigger('click');
        expect(remove).toHaveBeenCalledWith('/ar/wishlist/two', { preserveScroll: true });
        expect(page.get('[role=status]').text()).toBe('تم حفظ المنتج في المفضلة.');
        expect(page.find('a[href="/ar/wishlist?before=cursor-token"]').exists()).toBe(true);
    });
});
