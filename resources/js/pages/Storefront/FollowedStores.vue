<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import StorefrontProductGrid from '@/storefront/components/StorefrontProductGrid.vue';
import CustomerPage from '@/storefront/components/CustomerPage.vue';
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
    <CustomerPage current="following" :title="t('following.title')">
        <p v-if="status" role="status" class="mt-4">{{ status === 'followed' ? t('following.followed') : t('following.unfollowed') }}</p>
        <div v-if="stores.length === 0" class="rounded-lg bg-subtle px-5 py-12 text-center">
            <p class="text-fg-muted">{{ t('following.empty') }}</p>
            <Link :href="sessionPath(locale, 'categories')" class="mt-5 inline-flex min-h-11 items-center rounded-full bg-accent px-6 font-semibold text-on-accent hover:bg-accent-hover">
                {{ t('following.browse') }}
            </Link>
        </div>
        <template v-else>
            <ul class="grid gap-4 xl:grid-cols-2">
                <li v-for="store in stores" :key="store.token" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border-subtle bg-surface p-4">
                    <Link v-if="store.href && store.name" :href="store.href" class="flex min-w-0 items-center gap-3 font-semibold hover:text-accent">
                        <span aria-hidden="true" class="grid size-12 shrink-0 place-items-center rounded-full bg-accent font-[family-name:var(--nx-font-display)] text-2xl text-on-accent">{{ Array.from(store.name)[0] }}</span>
                        <bdi class="min-w-0 break-words">{{ store.name }}</bdi>
                    </Link>
                    <p v-else class="text-fg-muted">{{ t('following.unavailable') }}</p>
                    <AppButton variant="ghost" :disabled="form.processing" @click="unfollow(store.token)">{{ t('following.unfollow') }}</AppButton>
                </li>
            </ul>

            <section class="mt-10" aria-labelledby="followed-products">
                <h2 id="followed-products" class="text-2xl font-semibold">{{ t('following.newProducts') }}</h2>
                <StorefrontProductGrid :products="products" :empty-message="t('following.emptyProducts')" />
            </section>
        </template>
    </CustomerPage>
</template>
