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

        expect(mount(Home).get('h1').text()).toContain('Big finds.');
    });

    it('shows localized category cards alongside the full index link', async () => {
        await activateLocale('ar');
        const page = mount(Home, { props: { categories: [{ name: 'كتب', href: '/ar/categories/books' }] } });

        expect(page.get('nav li a').text()).toBe('كتب');
        expect(page.get('nav li a').attributes('href')).toBe('/ar/categories/books');
        expect(page.get('section a').attributes('href')).toBe('/ar/categories');
    });

    it('links to the localized store directory even without featured stores', async () => {
        await activateLocale('ar');
        const page = mount(Home);
        const directory = page.findAll('a').find((link) => link.attributes('href') === '/ar/stores');

        expect(directory?.text()).toBe('عرض كل المتاجر');
    });

    it('selects local art by slug across locales and keeps new categories usable', async () => {
        await activateLocale('ms');
        const page = mount(Home, { props: { categories: [
            { name: 'Rumah', href: '/ms/categories/home' },
            { name: 'Buku', href: '/ms/categories/books' },
        ] } });

        expect(page.get('nav img').attributes('src')).toBe('/images/home/home.webp');
        expect(page.findAll('nav img')).toHaveLength(1);
        expect(page.get('a[href="/ms/categories/books"]').text()).toBe('Buku');
        expect(page.find('#home-stores').exists()).toBe(false);
    });

    it('shows public store links under the localized heading and hides the section when empty', async () => {
        await activateLocale('ar');
        expect(mount(Home).find('#home-stores').exists()).toBe(false);

        const page = mount(Home, { props: { stores: [{ name: 'Books', href: '/ar/stores/books' }] } });
        const stores = page.get('nav[aria-labelledby="home-stores"]');
        expect(stores.get('h2').text()).toBe('متاجر للمتابعة');
        expect(stores.get('a').attributes('href')).toBe('/ar/stores/books');
        expect(stores.get('a [dir="auto"]').text()).toBe('Books');
    });

    it.each([
        ['en', 'Discover everyday goods from independent shops across Malaysia.', '/categories'],
        ['ms', 'Temui barangan harian dari kedai bebas di seluruh Malaysia.', '/ms/categories'],
        ['ar', 'اكتشف منتجات يومية من متاجر مستقلة في أنحاء ماليزيا.', '/ar/categories'],
    ] as const)('renders its copy in %s', async (locale, tagline, href) => {
        await activateLocale(locale);

        const page = mount(Home);
        expect(page.text()).toContain(tagline);
        expect(page.get('a').attributes('href')).toBe(href);
        expect(document.documentElement.dir).toBe(locale === 'ar' ? 'rtl' : 'ltr');
    });
});
