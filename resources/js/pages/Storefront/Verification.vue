<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { homePath, sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import AccountPanel from '@/storefront/components/AccountPanel.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });

defineProps<{ state: 'pending' | 'invalid' | 'verified'; sent?: boolean; continueHref?: string | null }>();
const { locale, t } = useI18n();
const page = usePage();
const form = useForm({ email: '' });
</script>

<template>
    <Head :title="t('account.verify')" />
    <AccountPanel :title="t('account.verify')">
        <p role="status">{{ state === 'verified' ? t('account.verified') : state === 'invalid' ? t('account.invalid') : t('account.pending') }}</p>
        <p v-if="form.errors.email" role="alert">{{ t('storefront.session.throttled') }}</p>
        <p v-else-if="sent" role="status">{{ t('account.resent') }}</p>
        <AppButton v-if="state !== 'verified' && page.props.needsVerification" :loading="form.processing" @click="form.post(sessionPath(locale, 'verify-email'))">
            {{ t('account.resend') }}
        </AppButton>
        <Link v-if="!page.props.signedIn" class="font-semibold text-accent hover:underline" :href="sessionPath(locale, 'login')">
            {{ t('storefront.session.signIn') }}
        </Link>
        <Link v-else-if="continueHref" class="font-semibold text-accent hover:underline" :href="continueHref">{{ t('account.continueShopping') }}</Link>
        <Link v-else class="font-semibold text-accent hover:underline" :href="homePath(locale)">{{ t('storefront.home.title') }}</Link>
    </AccountPanel>
</template>
