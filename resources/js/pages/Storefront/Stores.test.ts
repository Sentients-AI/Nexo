import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { activateLocale } from '@/i18n';
import Stores from './Stores.vue';

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    Head: defineComponent({ name: 'Head', render: () => null }),
}));

describe('Storefront/Stores', () => {
    it('renders the localized directory with direction-aware store names and page links', async () => {
        await activateLocale('ar');
        const page = mount(Stores, {
            props: {
                stores: [{ name: 'Book Shop', href: '/ar/stores/books' }],
                firstHref: '/ar/stores',
                nextHref: '/ar/stores?after=books',
            },
        });

        expect(page.get('h1').text()).toBe('المتاجر');
        expect(page.get('li a').attributes('href')).toBe('/ar/stores/books');
        expect(page.get('li [dir="auto"]').text()).toBe('Book Shop');
        expect(page.get('nav').attributes('aria-label')).toBe('صفحات المتاجر');
        expect(page.get('nav a[href="/ar/stores"]').text()).toBe('الصفحة الأولى');
        expect(page.get('nav a[href="/ar/stores?after=books"]').text()).toBe('الصفحة التالية');
    });

    it('shows the empty state without pagination when there are no stores', async () => {
        await activateLocale('ms');
        const page = mount(Stores, { props: { stores: [], firstHref: null, nextHref: null } });

        expect(page.get('p').text()).toBe('Tiada kedai tersedia.');
        expect(page.find('nav').exists()).toBe(false);
    });
});
