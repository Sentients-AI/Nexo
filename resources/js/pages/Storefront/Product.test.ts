import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { activateLocale } from '@/i18n';
import Product from './Product.vue';

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    Head: defineComponent({ name: 'Head', render: () => null }),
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

    it('links visible categories using the active locale', async () => {
        await activateLocale('ar');
        const page = mount(Product, {
            props: { product, categoryTrail: [{ slug: 'books', name: { en: 'Books', ar: 'كتب', ms: 'Buku' } }] },
        });

        expect(page.get('a[href="/ar/categories/books"]').text()).toBe('كتب');
        expect(page.get('nav').attributes('aria-label')).toBe('مسار التنقل');
    });
});
