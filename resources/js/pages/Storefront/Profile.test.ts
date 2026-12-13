import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';
import { activateLocale } from '@/i18n';
import Profile from './Profile.vue';

const { patch } = vi.hoisted(() => ({ patch: vi.fn() }));

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
    useForm: (data: Record<string, string>) =>
        reactive({
            ...data,
            errors: {},
            processing: false,
            patch(this: Record<string, unknown>, path: string) {
                patch(path, { name: this.name, preferred_locale: this.preferred_locale });
            },
        }),
}));

describe('Customer profile', () => {
    it('submits the editable fields to the current localized route', async () => {
        await activateLocale('ms');
        const wrapper = mount(Profile, {
            props: { profile: { name: 'Amina', preferredLocale: 'ms' }, saved: false },
        });

        expect(wrapper.get('select').element.value).toBe('ms');
        expect(wrapper.get('input').element.value).toBe('Amina');
        await wrapper.get('input').setValue('Amina Tan');
        await wrapper.get('select').setValue('ar');
        await wrapper.get('form').trigger('submit');

        expect(patch).toHaveBeenCalledWith('/ms/profile', { name: 'Amina Tan', preferred_locale: 'ar' });
    });

    it('announces a saved profile in Arabic', async () => {
        await activateLocale('ar');
        const wrapper = mount(Profile, {
            props: { profile: { name: 'Amina Tan', preferredLocale: 'ar' }, saved: true },
        });

        expect(wrapper.get('[role="status"]').text()).toBe('تم حفظ الملف الشخصي.');
    });
});
