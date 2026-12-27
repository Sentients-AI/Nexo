import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import Shipping from './Shipping.vue';

const { get } = vi.hoisted(() => ({ get: vi.fn() }));
vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    useForm: (fields: object) => ({ ...fields, get, errors: {} }),
    usePage: () => ({
        url: '/vendor', flash: {},
        props: { vendorOrdersEnabled: true, alternates: { en: '/vendor', ms: '/ms/vendor', ar: '/ar/vendor' } },
    }),
}));

it.each(['en', 'ms', 'ar'] as const)('distinguishes free delivery and disabled zones in %s', async locale => {
    await activateLocale(locale);
    const page = mount(Shipping, { props: {
        name: 'Books', token: 'test', values: { peninsular: 0, east_malaysia: null, threshold: 10005 },
    } });
    expect(page.get<HTMLInputElement>('input[name=peninsular]').element.value).toBe('0.00');
    expect(page.get<HTMLInputElement>('input[name=threshold]').element.value).toBe('100.05');
    expect(page.find('input[name=east_malaysia]').exists()).toBe(false);
    await page.get('input[type=checkbox]').setValue(false);
    expect(page.get('[role=alert]').text()).not.toContain('vendor.shipping');
    expect(page.find('input[name=threshold]').exists()).toBe(false);
});
