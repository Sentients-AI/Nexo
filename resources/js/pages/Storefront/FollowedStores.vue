<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import StorefrontProductGrid from '@/storefront/components/StorefrontProductGrid.vue';
import AccountNavigation from '@/storefront/components/AccountNavigation.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';
import type { Money } from '@/types/money';

defineOptions({ layout: StorefrontLayout });
defineProps<{
    stores: { name: string | null; href: string | null; token: string }[];
    products: { title: string; price: Money; href: string }[];
    status: 'followed' | 'unfollowed' | null;
}>();

const { locale, t } = useI18n();
const form = useForm({ follow: '' });

function unfollow(token: string) {
    form.follow = token;
    form.delete(sessionPath(locale.value, 'following') + '/stores', { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('following.title')" />
    <section class="mx-auto w-full max-w-content px-gutter py-section">
        <AccountNavigation current="following" class="mb-6" />
        <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ t('following.title') }}</h1>
        <p v-if="status" role="status" class="mt-4">{{ status === 'followed' ? t('following.followed') : t('following.unfollowed') }}</p>
        <div v-if="stores.length === 0" class="mt-6 rounded-lg border border-border-subtle bg-surface p-5">
            <p class="text-fg-muted">{{ t('following.empty') }}</p>
            <Link :href="sessionPath(locale, 'categories')" class="mt-3 inline-flex font-medium underline">
                {{ t('following.browse') }}
            </Link>
        </div>
        <template v-else>
            <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                <li v-for="store in stores" :key="store.token" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border-subtle bg-surface p-4">
                    <Link v-if="store.href" :href="store.href" dir="auto" class="font-medium underline">{{ store.name }}</Link>
                    <p v-else class="text-fg-muted">{{ t('following.unavailable') }}</p>
                    <AppButton variant="ghost" :disabled="form.processing" @click="unfollow(store.token)">{{ t('following.unfollow') }}</AppButton>
                </li>
            </ul>

            <section class="mt-10" aria-labelledby="followed-products">
                <h2 id="followed-products" class="text-xl font-semibold">{{ t('following.newProducts') }}</h2>
                <StorefrontProductGrid :products="products" :empty-message="t('following.emptyProducts')" />
            </section>
        </template>
    </section>
</template>
