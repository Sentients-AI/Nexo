import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { activateLocale } from '@/i18n';
import VendorPhotos from './VendorPhotos.vue';

const { post, remove } = vi.hoisted(() => ({ post: vi.fn(), remove: vi.fn() }));
vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');
    return {
        useForm: (fields: object) => reactive({ ...fields, errors: {}, post, delete: remove, clearErrors: vi.fn() }),
    };
});

const props = { title: 'Notebook', images: ['/first.webp'], uploadHref: '/ms/vendor/products/book/images' };

describe('vendor product photos', () => {
    it('submits a file to the server-supplied localized destination', async () => {
        await activateLocale('ms');
        const page = mount(VendorPhotos, { props });
        const picker = page.get('input');
        expect(page.get('[type="submit"]').attributes('disabled')).toBeDefined();
        Object.defineProperty(picker.element, 'files', { value: [new File(['sample'], 'sample.png', { type: 'image/png' })] });
        await picker.trigger('change');
        await page.get('form').trigger('submit');
        expect(post).toHaveBeenCalledWith(props.uploadHref, expect.objectContaining({ forceFormData: true }));
    });

    it('requires confirmation and hides the picker at the limit', async () => {
        await activateLocale('ar');
        const images = Array.from({ length: 6 }, (_, i) => '/photo-' + i + '.webp');
        const page = mount(VendorPhotos, { props: { ...props, images } });
        expect(page.find('input').exists()).toBe(false);
        await page.get('button').trigger('click');
        expect(remove).not.toHaveBeenCalled();
        await page.get('button').trigger('click');
        expect(remove).toHaveBeenCalledWith(images[0], expect.objectContaining({ preserveScroll: true }));
    });
});
