import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import SignIn from './SignIn.vue';

const { post } = vi.hoisted(() => ({ post: vi.fn() }));

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    useForm: () => ({ email: '', password: '', errors: {}, post, processing: false }),
}));

describe('Storefront sign in', () => {
    it('submits credentials to the localized action supplied by the server', async () => {
        await activateLocale('ms');
        const loginAction = '/ms/login?store=books';
        const registerHref = '/ms/register?store=books';
        const forgotHref = '/ms/forgot-password?store=books';
        const form = mount(SignIn, { props: { loginAction, registerHref, forgotHref } });
        expect(form.find('a[href="/ms/forgot-password?store=books"]').exists()).toBe(true);
        expect(form.find('a[href="/ms/register?store=books"]').exists()).toBe(true);

        await form.get('form').trigger('submit');
        expect(post).toHaveBeenCalledWith(loginAction, { onFinish: expect.any(Function) });
    });

    it('reveals and masks the password without submitting credentials', async () => {
        await activateLocale('en');
        const form = mount(SignIn);
        const toggle = form.get('button[type="button"]');
        expect(toggle.attributes('aria-label')).toBe('Show password');
        await toggle.trigger('click');
        expect(form.get('[name="password"]').attributes('type')).toBe('text');
        expect(toggle.attributes('aria-label')).toBe('Hide password');
        await toggle.trigger('click');
        expect(form.get('[name="password"]').attributes('type')).toBe('password');
        expect(form.emitted('submit')).toBeUndefined();
    });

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
