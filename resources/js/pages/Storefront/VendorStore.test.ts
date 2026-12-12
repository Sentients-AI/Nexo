import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { activateLocale } from '@/i18n';
import VendorStore from './VendorStore.vue';

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    Head: defineComponent({ name: 'Head', render: () => null }),
}));

describe('Storefront/VendorStore', () => {
    it('shows product prices and localized pagination in Arabic', async () => {
        await activateLocale('ar');
        const page = mount(VendorStore, {
            props: {
                name: 'Book Shop',
                products: [{ title: 'Notebook', href: '/ar/products/example', price: { amount: 1500, currency: 'MYR' } }],
                firstHref: null,
                nextHref: '/ar/stores/books?after=example',
            },
        });

        expect(page.get('h1').text()).toBe('Book Shop');
        expect(page.get('a[href="/ar/products/example"]').text()).toContain('RM 15.00');
        expect(page.get('a[href="/ar/stores/books?after=example"]').text()).toBe('الصفحة التالية');
    });

    it('shows the store-specific empty state without pagination', async () => {
        await activateLocale('en');
        const page = mount(VendorStore, { props: { name: 'Book Shop', products: [], firstHref: null, nextHref: null } });

        expect(page.text()).toContain('No products are available from this store.');
        expect(page.find('nav').exists()).toBe(false);
    });
});
