import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import AccountForm from './AccountForm.vue';
import Verification from './Verification.vue';

const { post } = vi.hoisted(() => ({ post: vi.fn() }));

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    usePage: () => ({ props: { signedIn: true, needsVerification: true } }),
    useForm: () => ({ name: '', email: '', password: '', password_confirmation: '', errors: {}, post, processing: false }),
}));

describe('Customer accounts', () => {
    it('posts registration with its destination and offers the storefront link at verification', async () => {
        await activateLocale('en');
        const formAction = '/register?store=books';
        const signInHref = '/login?store=books';
        const form = mount(AccountForm, { props: { mode: 'register', formAction, signInHref } });

        expect(form.find('a[href="/login?store=books"]').exists()).toBe(true);
        await form.get('form').trigger('submit');
        expect(post).toHaveBeenCalledWith(formAction, { onFinish: expect.any(Function) });

        const notice = mount(Verification, { props: { state: 'pending', continueHref: '/stores/books' } });
        expect(notice.get('a[href="/stores/books"]').text()).toBe('Continue shopping');
    });

    it('shows a neutral inbox confirmation without another reset form', async () => {
        await activateLocale('en');
        const page = mount(AccountForm, { props: { mode: 'forgot', sent: true } });
        expect(page.get('h1').text()).toBe('Check your inbox');
        expect(page.get('[role="status"]').text()).toContain('If this address belongs to an eligible account');
        expect(page.find('form').exists()).toBe(false);
    });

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
