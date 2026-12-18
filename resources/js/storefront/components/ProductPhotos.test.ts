import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { activateLocale } from '@/i18n';
import ProductPhotos from './ProductPhotos.vue';
import { productIdFromHref, productPhotos } from './productPhotos';

const publicId = '01MA018ZP9A8H5Y7JC7XQWNE0J';

describe('product photography', () => {
    it('uses the same cover on localized links and cards without loading the detail', () => {
        expect(productIdFromHref('https://example.test/ar/products/' + publicId + '?x=1')).toBe(publicId);
        const card = mount(ProductPhotos, { props: { publicId, title: 'Notebook' } });
        expect(card.findAll('img')).toHaveLength(1);
        expect(card.get('img').attributes('src')).toBe(productPhotos(publicId)[0]);
        expect(card.get('img').attributes('loading')).toBe('lazy');
    });

    it('switches images and clears selection when the product changes', async () => {
        await activateLocale('en');
        const page = mount(ProductPhotos, { props: { publicId, title: 'Notebook', gallery: true } });
        const detail = page.get('button[aria-label="Detail 2"]');
        await detail.trigger('click');
        expect(detail.attributes('aria-pressed')).toBe('true');
        expect(page.get('img').attributes('src')).toBe(productPhotos(publicId)[1]);
        await page.setProps({ publicId: '01MA018ZPB4WCEJYGR8XVA73NS' });
        expect(page.get('button').attributes('aria-pressed')).toBe('true');
        await page.setProps({ publicId: 'unknown' });
        expect(page.find('img').exists()).toBe(false);
        expect(page.find('svg').exists()).toBe(true);
    });

    it('recovers from unavailable files without a broken image', async () => {
        await activateLocale('ar');
        const page = mount(ProductPhotos, { props: { publicId, title: 'دفتر', gallery: true } });
        expect(page.get('[role="group"]').attributes('aria-label')).toBe('صور المنتج');
        await page.get('img').trigger('error');
        expect(page.find('button').exists()).toBe(false);
        await page.get('img').trigger('error');
        expect(page.find('img').exists()).toBe(false);
    });
});
