<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import AccountNavigation from '@/storefront/components/AccountNavigation.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });
defineProps<{
    items: { publicId: string; title: string | null; href: string | null; removeHref: string }[];
    firstHref: string | null;
    nextHref: string | null;
    status: 'saved' | 'removed' | null;
}>();

const { locale, t } = useI18n();
const form = useForm({});
</script>

<template>
    <Head :title="t('wishlist.title')" />
    <section class="mx-auto w-full max-w-content px-gutter py-section">
        <AccountNavigation current="wishlist" class="mb-6" />
        <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ t('wishlist.title') }}</h1>
        <p v-if="status" role="status" class="mt-4">{{ status === 'saved' ? t('wishlist.saved') : t('wishlist.removed') }}</p>
        <div v-if="items.length === 0" class="mt-6 rounded-lg border border-border-subtle bg-surface p-5">
            <p class="text-fg-muted">{{ t('wishlist.empty') }}</p>
            <Link :href="sessionPath(locale, 'categories')" class="mt-3 inline-flex font-medium underline">
                {{ t('wishlist.browse') }}
            </Link>
        </div>
        <ul v-else class="mt-6 grid gap-3">
            <li v-for="item in items" :key="item.publicId" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border-subtle bg-surface p-5">
                <Link v-if="item.href" :href="item.href" dir="auto" class="font-medium underline">{{ item.title }}</Link>
                <p v-else class="text-fg-muted">{{ t('wishlist.unavailable') }}</p>
                <AppButton variant="ghost" :disabled="form.processing" @click="form.delete(item.removeHref, { preserveScroll: true })">
                    {{ t('wishlist.remove') }}
                </AppButton>
            </li>
        </ul>
        <nav v-if="firstHref || nextHref" :aria-label="t('wishlist.pagination')" class="mt-6 flex flex-wrap gap-5">
            <Link v-if="firstHref" :href="firstHref" class="font-medium underline">{{ t('wishlist.first') }}</Link>
            <Link v-if="nextHref" :href="nextHref" class="font-medium underline">{{ t('wishlist.next') }}</Link>
        </nav>
    </section>
</template>
