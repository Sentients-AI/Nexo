import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import FollowedStores from './FollowedStores.vue';
import VendorStore from './VendorStore.vue';

const { viewer, post, remove } = vi.hoisted(() => ({
    viewer: { signedIn: false, storeFollowToken: null as string | null }, post: vi.fn(), remove: vi.fn(),
}));

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    usePage: () => ({ props: viewer }),
    useForm: (fields: Record<string, unknown>) => ({
        ...fields,
        processing: false,
        post,
        delete(this: Record<string, unknown>, url: string) {
            remove(url, this.follow);
        },
    }),
}));

describe('followed stores', () => {
    it('offers sign-in to guests and lets customers follow from the localized store', async () => {
        await activateLocale('ms');
        const props = { name: 'Books', slug: 'books', products: [], firstHref: null, nextHref: null };
        expect(mount(VendorStore, { props }).find('a[href="/ms/login?store=books"]').exists()).toBe(true);

        viewer.signedIn = true;
        try {
            const store = mount(VendorStore, { props });
            await store.get('form').trigger('submit');
            expect(post).toHaveBeenCalledWith('/ms/following/stores/books');
            expect(store.find('a[href="/ms/following"]').exists()).toBe(true);
        } finally {
            viewer.signedIn = false;
        }
    });

    it('offers Unfollow on a store the signed-in customer already follows', async () => {
        await activateLocale('en');
        viewer.signedIn = true;
        viewer.storeFollowToken = 'store-page-token';
        try {
            const page = mount(VendorStore, { props: {
                name: 'Books', slug: 'books', products: [], firstHref: null, nextHref: null,
            } });
            expect(page.get('form button').text()).toBe('Unfollow');
            await page.get('form').trigger('submit');
            expect(remove).toHaveBeenCalledWith('/following/stores', 'store-page-token');
        } finally {
            viewer.storeFollowToken = null;
            viewer.signedIn = false;
        }
    });

    it('lists recent products and lets customers unfollow an unavailable store', async () => {
        await activateLocale('ar');
        const page = mount(FollowedStores, { props: {
            stores: [{ name: null, href: null, token: 'opaque-token' }],
            products: [{ title: 'Notebook', price: { amount: 1200, currency: 'MYR' }, href: '/ar/products/notebook' }],
            status: 'followed',
        } });

        expect(page.text()).toContain('متجر غير متاح');
        expect(page.find('a[href="/ar/products/notebook"]').exists()).toBe(true);
        await page.get('button').trigger('click');
        expect(remove).toHaveBeenCalledWith('/ar/following/stores', 'opaque-token');
        expect(page.get('[role=status]').text()).toBe('تمت متابعة المتجر.');
    });
});
