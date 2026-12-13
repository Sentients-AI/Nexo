<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LOCALES, LOCALE_NAMES, sessionPath, useI18n, type Locale } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import FormField from '@/shared/ui/FormField.vue';
import SelectInput from '@/shared/ui/SelectInput.vue';
import TextInput from '@/shared/ui/TextInput.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });

const props = defineProps<{ profile: { name: string; preferredLocale: Locale }; saved: boolean }>();
const { locale, t } = useI18n();
const languages = LOCALES.map((value) => ({ value, label: LOCALE_NAMES[value] }));
const form = useForm<{ name: string; preferred_locale: string }>({ name: props.profile.name, preferred_locale: props.profile.preferredLocale });
</script>

<template>
    <Head :title="t('account.profile')" />
    <section class="mx-auto flex w-full max-w-md flex-1 flex-col gap-6 px-gutter py-section">
        <h1 class="text-3xl font-semibold tracking-tight">{{ t('account.profile') }}</h1>
        <nav class="flex flex-wrap gap-4">
            <Link :href="sessionPath(locale, 'addresses')" class="text-sm font-medium underline">
                {{ t('addresses.title') }}
            </Link>
            <Link :href="sessionPath(locale, 'wishlist')" class="text-sm font-medium underline">
                {{ t('wishlist.title') }}
            </Link>
        </nav>
        <p v-if="saved" role="status">{{ t('account.profileSaved') }}</p>
        <form class="flex flex-col gap-5" @submit.prevent="form.patch(sessionPath(locale, 'profile'))">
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
            <AppButton type="submit" :loading="form.processing">{{ t('account.saveProfile') }}</AppButton>
        </form>
        <Link :href="sessionPath(locale, 'following')" class="self-start text-sm font-medium underline">
            {{ t('following.title') }}
        </Link>
    </section>
</template>
