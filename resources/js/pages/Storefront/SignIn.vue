<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import FormField from '@/shared/ui/FormField.vue';
import TextInput from '@/shared/ui/TextInput.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });

const props = defineProps<{ loginAction?: string; registerHref?: string; forgotHref?: string }>();
const { locale, t } = useI18n();
const form = useForm({ email: '', password: '' });

function submit() {
    form.post(props.loginAction ?? sessionPath(locale.value, 'login'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head :title="t('storefront.session.signIn')" />
    <section class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center px-gutter py-section">
        <h1 class="mb-8 text-3xl font-semibold tracking-tight">{{ t('storefront.session.signIn') }}</h1>
        <form class="flex flex-col gap-5" method="post" @submit.prevent="submit">
            <div aria-live="polite">
                <FormField :label="t('storefront.session.email')" :error="form.errors.email ? t(form.errors.email) : ''" required>
                    <TextInput v-model="form.email" name="email" type="email" autocomplete="username" />
                </FormField>
            </div>
            <div aria-live="polite">
                <FormField
                    :label="t('storefront.session.password')"
                    :error="form.errors.password ? t(form.errors.password) : ''"
                    required
                >
                    <TextInput v-model="form.password" name="password" type="password" autocomplete="current-password" />
                </FormField>
            </div>
            <AppButton type="submit" :loading="form.processing" block>{{ t('storefront.session.signIn') }}</AppButton>
        </form>
        <div class="mt-6 flex flex-wrap justify-between gap-4 text-sm">
            <Link class="underline" :href="registerHref ?? sessionPath(locale, 'register')">{{ t('account.register') }}</Link>
            <Link class="underline" :href="forgotHref ?? sessionPath(locale, 'forgot-password')">{{ t('account.forgot') }}</Link>
        </div>
    </section>
</template>
