import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { activateLocale } from '@/i18n';
import Product from './Product.vue';

const { viewer, save, remove } = vi.hoisted(() => ({
    viewer: { signedIn: false, wishlistSaved: false },
    save: vi.fn(),
    remove: vi.fn(),
}));

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    Head: defineComponent({ name: 'Head', render: () => null }),
    usePage: () => ({ props: viewer }),
    useForm: () => ({ post: save, delete: remove, processing: false }),
}));

const product = {
    title: 'Notebook',
    description: 'Lined pages',
    brand: 'Example Stationery',
    price: { amount: 1500, currency: 'MYR' as const },
    compareAt: null,
    hasPriceRange: true,
};

describe('Storefront/Product', () => {
    it.each([
        ['en', 'From', '/'],
        ['ms', 'Dari', '/ms'],
        ['ar', 'ابتداءً من', '/ar'],
    ] as const)('shows the localized starting price and home link in %s', async (locale, label, home) => {
        await activateLocale(locale);
        const page = mount(Product, { props: { product } });

        expect(page.get('h1').text()).toBe('Notebook');
        expect(page.text()).toContain(label);
        expect(page.text()).toContain('RM 15.00');
        expect(page.get('a').attributes('href')).toBe(home);
        expect(page.get('bdi').attributes('dir')).toBe('ltr');
        expect(page.get('[aria-current="page"]').text()).toBe('Notebook');
    });

    it('links guests to sign-in and posts saves for customers in the product locale', async () => {
        await activateLocale('ms');
        const props = { product, publicId: '01J00000000000000000000000' };
        expect(mount(Product, { props }).find('a[href="/ms/login?product=' + props.publicId + '"]').exists()).toBe(true);
        viewer.signedIn = true;
        try {
            await mount(Product, { props }).get('form').trigger('submit');
            expect(save).toHaveBeenCalledWith('/ms/wishlist/' + props.publicId);
        } finally {
            viewer.signedIn = false;
        }
    });

    it('shows Remove for a saved product and deletes it in the product locale', async () => {
        await activateLocale('en');
        viewer.signedIn = true;
        viewer.wishlistSaved = true;
        try {
            const publicId = '01J00000000000000000000000';
            const page = mount(Product, { props: { product, publicId } });
            expect(page.get('button').text()).toBe('Remove');
            await page.get('form').trigger('submit');
            expect(remove).toHaveBeenCalledWith('/wishlist/' + publicId);
        } finally {
            viewer.signedIn = false;
            viewer.wishlistSaved = false;
        }
    });

    it('links visible categories using the active locale', async () => {
        await activateLocale('ar');
        const page = mount(Product, {
            props: { product, categoryTrail: [{ slug: 'books', name: { en: 'Books', ar: 'كتب', ms: 'Buku' } }] },
        });

        expect(page.get('a[href="/ar/categories/books"]').text()).toBe('كتب');
        expect(page.get('nav').attributes('aria-label')).toBe('مسار التنقل');
    });
});
