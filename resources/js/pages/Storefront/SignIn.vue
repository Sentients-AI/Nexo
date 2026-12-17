<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import FormField from '@/shared/ui/FormField.vue';
import TextInput from '@/shared/ui/TextInput.vue';
import AccountPanel from '@/storefront/components/AccountPanel.vue';
import PasswordInput from '@/storefront/components/PasswordInput.vue';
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
    <AccountPanel :title="t('storefront.session.signIn')">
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
                    <PasswordInput v-model="form.password" name="password" autocomplete="current-password" />
                </FormField>
            </div>
            <Link class="-mt-2 self-end text-sm font-semibold text-accent hover:underline" :href="forgotHref ?? sessionPath(locale, 'forgot-password')">
                {{ t('account.forgotTitle') }}
            </Link>
            <AppButton type="submit" :loading="form.processing" block>{{ t('storefront.session.signIn') }}</AppButton>
        </form>
        <p class="border-t border-border-subtle pt-5 text-center text-sm">
            {{ t('account.newCustomer') }}
            <Link class="ms-1 font-semibold text-accent hover:underline" :href="registerHref ?? sessionPath(locale, 'register')">{{ t('account.register') }}</Link>
        </p>
    </AccountPanel>
</template>
