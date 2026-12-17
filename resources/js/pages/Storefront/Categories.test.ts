import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { activateLocale } from '@/i18n';
import Categories from './Categories.vue';

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    Head: defineComponent({ name: 'Head', render: () => null }),
}));

describe('Storefront/Categories', () => {
    it('uses local photography for known category slugs and preserves links without art', async () => {
        await activateLocale('ms');
        const categories = [
            { name: 'Rumah', href: 'https://example.test/ms/categories/home' },
            { name: 'Buku', href: '/ms/categories/books' },
        ];
        const page = mount(Categories, { props: { categories } });

        expect(page.get('img').attributes('src')).toBe('/images/home/home.webp');
        expect(page.get('img').attributes('alt')).toBe('');
        expect(page.findAll('img')).toHaveLength(1);
        expect(page.get('a[href="/ms/categories/books"]').text()).toBe('Buku');
    });

    it('renders product links, category links and pagination in Arabic', async () => {
        await activateLocale('ar');
        const page = mount(Categories, {
            props: {
                title: 'كتب',
                categories: [{ name: 'روايات', href: '/ar/categories/fiction' }],
                products: [{ title: 'Notebook', href: '/ar/products/example', price: { amount: 1500, currency: 'MYR' } }],
                nextHref: '/ar/categories/books?after=example',
            },
        });

        expect(page.get('h1').text()).toBe('كتب');
        expect(page.get('a[href="/ar/categories/fiction"]').text()).toBe('روايات');
        expect(page.get('a[href="/ar/products/example"]').text()).toContain('RM 15.00');
        expect(page.get('a[href="/ar/categories/books?after=example"]').text()).toBe('الصفحة التالية');
        expect(document.documentElement.dir).toBe('rtl');
    });

    it('distinguishes empty category navigation from an empty listing', async () => {
        await activateLocale('en');
        expect(mount(Categories, { props: { categories: [] } }).text()).toContain('No categories are available.');
        expect(mount(Categories, { props: { categories: [], products: [] } }).text()).toContain('No products are available in this category.');
    });
});
