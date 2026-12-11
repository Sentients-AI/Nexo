import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import AccountForm from './AccountForm.vue';
import Verification from './Verification.vue';

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    usePage: () => ({ props: { signedIn: true, needsVerification: true } }),
}));

describe('Customer accounts', () => {
    it.each(['en', 'ar', 'ms'] as const)('uses the correct fields and recovery actions in %s', async (locale) => {
        await activateLocale(locale);
        for (const mode of ['register', 'forgot', 'reset'] as const) {
            const form = mount(AccountForm, { props: { mode } });
            expect(form.get('form').attributes('method')).toBe('post');
            expect(form.find('[name="name"]').exists()).toBe(mode === 'register');
            expect(form.find('[type="email"]').exists()).toBe(mode !== 'reset');
            expect(form.findAll('[autocomplete="new-password"]')).toHaveLength(mode === 'forgot' ? 0 : 2);
        }
        const expired = mount(AccountForm, { props: { mode: 'expired' } });
        expect(expired.find('form').exists()).toBe(false);
        expect(expired.get('a').attributes('href')).toBe((locale === 'en' ? '' : '/' + locale) + '/forgot-password');
        expect(mount(Verification, { props: { state: 'invalid' } }).find('button').exists()).toBe(true);
        expect(mount(Verification, { props: { state: 'verified' } }).find('button').exists()).toBe(false);
    });
});
