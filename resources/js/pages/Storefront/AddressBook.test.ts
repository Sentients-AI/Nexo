import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';
import { activateLocale } from '@/i18n';
import AddressBook from './AddressBook.vue';

const { post, patch, remove } = vi.hoisted(() => ({ post: vi.fn(), patch: vi.fn(), remove: vi.fn() }));

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    useForm: (fields: Record<string, unknown>) => reactive({
        ...fields,
        errors: {},
        processing: false,
        clearErrors() {},
        post(this: Record<string, unknown>, path: string) {
            post(path, { postcode: this.postcode, is_default: this.is_default, state: this.state });
        },
        patch(this: Record<string, unknown>, path: string) {
            patch(path, { postcode: this.postcode, is_default: this.is_default, state: this.state });
        },
        delete(path: string) {
            remove(path);
        },
    }),
}));

const address = {
    id: '9',
    recipient_name: 'Amina Tan',
    phone: '+60123456789',
    line1: '10 Jalan Contoh',
    line2: null,
    city: 'Kangar',
    postcode: '01000',
    state: 'perlis',
    zone_code: 'peninsular' as const,
    is_default: true,
};

describe('Customer address book', () => {
    it('adds an address from the localized page and preserves a leading zero in the postcode', async () => {
        await activateLocale('ms');
        const wrapper = mount(AddressBook, { props: { addresses: [], states: ['perlis'], status: null } });

        expect(wrapper.text()).toContain('Anda belum menyimpan sebarang alamat.');
        await wrapper.get('button').trigger('click');
        await wrapper.get('input[name="postcode"]').setValue('01000');
        await wrapper.get('select').setValue('perlis');
        await wrapper.get('input[type=checkbox]').setValue(true);
        await wrapper.get('form').trigger('submit');

        expect(post).toHaveBeenCalledWith('/ms/addresses', { postcode: '01000', is_default: true, state: 'perlis' });
    });

    it('edits an existing address and requires a separate confirmation to delete it', async () => {
        await activateLocale('ar');
        const wrapper = mount(AddressBook, { props: { addresses: [address], states: ['perlis', 'sabah'], status: 'saved' } });
        const button = (label: string) => wrapper.findAll('button').find((item) => item.text() === label)!;

        expect(wrapper.get('[role=status]').text()).toBe('تم حفظ العنوان.');
        expect(wrapper.get('bdi[dir=ltr]').text()).toBe('01000');
        await button('تعديل العنوان').trigger('click');
        await wrapper.get('select').setValue('sabah');
        await wrapper.get('form').trigger('submit');
        expect(patch).toHaveBeenCalledWith('/ar/addresses/9', { postcode: '01000', is_default: true, state: 'sabah' });

        await button('حذف').trigger('click');
        expect(remove).not.toHaveBeenCalled();
        expect(wrapper.text()).toContain('هل تريد حذف عنوان Amina Tan؟');
        await button('حذف').trigger('click');
        expect(remove).toHaveBeenCalledWith('/ar/addresses/9');
    });
});
