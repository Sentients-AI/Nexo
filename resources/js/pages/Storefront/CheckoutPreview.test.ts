import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import CheckoutPreview from './CheckoutPreview.vue';

vi.mock('@inertiajs/vue3', () => ({
    Head: { render: () => null },
    Link: { template: '<a><slot /></a>' },
    usePage: () => ({ props: {} }),
}));

describe('checkout preview', () => {
    it('uses the supplied quote and completes without a purchase request', async () => {
        await activateLocale('en');
        const page = mount(CheckoutPreview, { props: {
            prices: [1800, 3900],
            quotes: {
                '1-1-standard': { subtotal: 5700, delivery: 1200, total: 6900 },
                '2-1-standard': { subtotal: 7500, delivery: 1200, total: 8700 },
                '2-0-standard': { subtotal: 3600, delivery: 600, total: 4200 },
                '2-0-express': { subtotal: 3600, delivery: 1200, total: 4800 },
            },
        } });
        await page.get('select').setValue('2');
        expect(page.get('aside').text()).toContain('RM 87.00');
        await page.findAll('article button')[1]!.trigger('click');
        expect(page.get('aside').text()).toContain('RM 42.00');
        await page.get('aside button').trigger('click');
        await page.get('input[value="express"]').setValue();
        expect(page.get('aside').text()).toContain('RM 48.00');
        await page.get('aside button').trigger('click');
        expect(page.text()).toContain('Demo card');
        await page.get('aside button').trigger('click');
        expect(page.get('h1').text()).toBe('Preview complete');
    });
});
