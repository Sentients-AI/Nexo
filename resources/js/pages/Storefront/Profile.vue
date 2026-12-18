<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { LOCALES, LOCALE_NAMES, sessionPath, useI18n, type Locale } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import FormField from '@/shared/ui/FormField.vue';
import SelectInput from '@/shared/ui/SelectInput.vue';
import TextInput from '@/shared/ui/TextInput.vue';
import CustomerPage from '@/storefront/components/CustomerPage.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });

const props = defineProps<{ profile: { name: string; preferredLocale: Locale }; saved: boolean }>();
const { locale, t } = useI18n();
const languages = LOCALES.map((value) => ({ value, label: LOCALE_NAMES[value] }));
const form = useForm<{ name: string; preferred_locale: string }>({ name: props.profile.name, preferred_locale: props.profile.preferredLocale });
</script>

<template>
    <Head :title="t('account.profile')" />
    <CustomerPage current="profile" :title="t('account.profile')">
        <p v-if="saved" role="status">{{ t('account.profileSaved') }}</p>
        <form class="flex max-w-2xl flex-col gap-6 rounded-lg border border-border-subtle bg-surface p-5 sm:p-8" @submit.prevent="form.patch(sessionPath(locale, 'profile'))">
            <div class="flex items-center gap-4 border-b border-border-subtle pb-5">
                <span class="grid size-16 shrink-0 place-items-center rounded-full bg-accent font-[family-name:var(--nx-font-display)] text-3xl text-on-accent" aria-hidden="true">{{ Array.from(profile.name)[0] }}</span>
                <bdi class="min-w-0 text-xl font-semibold break-words">{{ profile.name }}</bdi>
            </div>
            <FormField :label="t('account.name')" :error="form.errors.name ? t('account.nameError') : ''" required>
                <TextInput v-model="form.name" name="name" autocomplete="name" maxlength="255" />
            </FormField>
            <FormField
                :label="t('account.preferredLanguage')"
                :error="form.errors.preferred_locale ? t('account.languageError') : ''"
                required
            >
                <SelectInput v-model="form.preferred_locale" :options="languages" />
            </FormField>
            <AppButton class="sm:self-start" type="submit" :loading="form.processing">{{ t('account.saveProfile') }}</AppButton>
        </form>
    </CustomerPage>
</template>
