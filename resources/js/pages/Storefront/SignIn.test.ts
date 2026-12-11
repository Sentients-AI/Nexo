import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import SignIn from './SignIn.vue';

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
}));

describe('Storefront sign in', () => {
    it.each([
        ['en', 'Sign in'],
        ['ms', 'Log masuk'],
        ['ar', 'تسجيل الدخول'],
    ] as const)('labels the credential fields and uses POST in %s', async (locale, heading) => {
        await activateLocale(locale);
        const form = mount(SignIn);
        expect(form.get('h1').text()).toBe(heading);
        expect(form.get('form').attributes('method')).toBe('post');
        for (const input of form.findAll('input')) {
            expect(form.get('label[for="' + input.attributes('id') + '"]').text()).toBeTruthy();
        }
        expect(form.get('[type="email"]').attributes('autocomplete')).toBe('username');
        expect(form.get('[type="password"]').attributes('autocomplete')).toBe('current-password');
    });
});
