import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { activateLocale } from '@/i18n';
import Home from './Home.vue';

// Inertia's <Head> needs a running Inertia app; render it as a no-op here.
vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    Head: defineComponent({ name: 'Head', render: () => null }),
}));

describe('Storefront/Home', () => {
    it('renders the storefront heading', async () => {
        await activateLocale('en');

        expect(mount(Home).get('h1').text()).toBe('Nexo');
    });

    it.each([
        ['en', 'Explore the marketplace by category.', '/categories'],
        ['ms', 'Terokai pasaran mengikut kategori.', '/ms/categories'],
        ['ar', 'استكشف السوق حسب الفئة.', '/ar/categories'],
    ] as const)('renders its copy in %s', async (locale, tagline, href) => {
        await activateLocale(locale);

        const page = mount(Home);
        expect(page.text()).toContain(tagline);
        expect(page.get('a').attributes('href')).toBe(href);
        expect(document.documentElement.dir).toBe(locale === 'ar' ? 'rtl' : 'ltr');
    });
});
