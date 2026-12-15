import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { activateLocale } from '@/i18n';
import { axeViolations } from '@/test/axe';
import AccountNavigation from './AccountNavigation.vue';

describe('customer account navigation', () => {
    it.each([
        ['en', '', 'Customer account'],
        ['ms', '/ms', 'Akaun pelanggan'],
        ['ar', '/ar', 'حساب العميل'],
    ] as const)('uses localized destinations and identifies the current page in %s', async (locale, prefix, label) => {
        await activateLocale(locale);
        const nav = mount(AccountNavigation, { props: { current: 'wishlist' }, attachTo: document.body });
        expect(nav.get('nav').attributes('aria-label')).toBe(label);
        expect(nav.findAll('a').map((link) => link.attributes('href'))).toEqual(
            ['profile', 'addresses', 'wishlist', 'following'].map((page) => prefix + '/' + page),
        );
        expect(nav.findAll('[aria-current="page"]')).toHaveLength(1);
        expect(nav.get('[aria-current="page"]').attributes('href')).toBe(prefix + '/wishlist');
        expect(await axeViolations(nav.element)).toEqual([]);
    });
});
