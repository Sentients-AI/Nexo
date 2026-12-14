<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import FormField from '@/shared/ui/FormField.vue';
import TextInput from '@/shared/ui/TextInput.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });

const props = defineProps<{
    mode: 'register' | 'forgot' | 'reset' | 'expired';
    sent?: boolean;
    formAction?: string;
    signInHref?: string;
}>();
const { locale, t } = useI18n();
const title = computed(() => ({
    register: t('account.register'),
    forgot: t('account.forgot'),
    reset: t('account.reset'),
    expired: t('account.expired'),
})[props.mode]);
const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });

function submit() {
    if (props.mode === 'expired') return;
    const paths = { register: 'register', forgot: 'forgot-password', reset: 'reset-password' } as const;
    form.post(props.formAction ?? sessionPath(locale.value, paths[props.mode]), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="title" />
    <section class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center gap-6 px-gutter py-section">
        <h1 class="text-3xl font-semibold tracking-tight">{{ title }}</h1>
        <Link v-if="mode === 'expired'" class="underline" :href="sessionPath(locale, 'forgot-password')">
            {{ t('account.forgot') }}
        </Link>
        <p v-else-if="sent" role="status">{{ t('account.sent') }}</p>
        <form v-else class="flex flex-col gap-5" method="post" @submit.prevent="submit">
            <p v-if="form.errors.email === 'throttled'" role="alert">{{ t('storefront.session.throttled') }}</p>
            <FormField v-if="mode === 'register'" :label="t('account.name')" :error="form.errors.name ? t('account.nameError') : ''" required>
                <TextInput v-model="form.name" name="name" autocomplete="name" maxlength="255" />
            </FormField>
            <FormField
                v-if="mode !== 'reset'"
                :label="t('storefront.session.email')"
                :error="form.errors.email === 'duplicate' ? t('account.duplicate') : form.errors.email && form.errors.email !== 'throttled' ? t('storefront.session.emailError') : ''"
                required
            >
                <TextInput v-model="form.email" name="email" type="email" autocomplete="email" />
            </FormField>
            <template v-if="mode !== 'forgot'">
                <FormField :label="t('storefront.session.password')" :hint="t('account.hint')" :error="form.errors.password ? t('account.passwordError') : ''" required>
                    <TextInput v-model="form.password" name="password" type="password" autocomplete="new-password" />
                </FormField>
                <FormField :label="t('account.confirm')" required>
                    <TextInput v-model="form.password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
                </FormField>
            </template>
            <AppButton type="submit" :loading="form.processing" block>{{ title }}</AppButton>
        </form>
        <Link class="text-sm underline" :href="signInHref ?? sessionPath(locale, 'login')">{{ t('storefront.session.signIn') }}</Link>
    </section>
</template>
