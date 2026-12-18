<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import ProductPhotos from '@/storefront/components/ProductPhotos.vue';
import CustomerPage from '@/storefront/components/CustomerPage.vue';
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
    <CustomerPage current="wishlist" :title="t('wishlist.title')">
        <p v-if="status" role="status" class="mt-4">{{ status === 'saved' ? t('wishlist.saved') : t('wishlist.removed') }}</p>
        <div v-if="items.length === 0" class="rounded-lg bg-subtle px-5 py-12 text-center">
            <p class="text-fg-muted">{{ t('wishlist.empty') }}</p>
            <Link :href="sessionPath(locale, 'categories')" class="mt-5 inline-flex min-h-11 items-center rounded-full bg-accent px-6 font-semibold text-on-accent hover:bg-accent-hover">
                {{ t('wishlist.browse') }}
            </Link>
        </div>
        <ul v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="item in items" :key="item.publicId" class="flex min-w-0 flex-col items-start overflow-hidden rounded-lg border border-border-subtle bg-surface pb-2">
                <Link v-if="item.href && item.title" :href="item.href" class="w-full flex-1 hover:text-accent">
                    <ProductPhotos :title="item.title" :public-id="item.publicId" />
                    <bdi class="block px-4 pt-4 pb-2 text-lg font-semibold break-words">{{ item.title }}</bdi>
                </Link>
                <p v-else class="grid min-h-32 w-full flex-1 place-items-center bg-subtle p-4 text-fg-muted">{{ t('wishlist.unavailable') }}</p>
                <AppButton variant="ghost" :disabled="form.processing" @click="form.delete(item.removeHref, { preserveScroll: true })">
                    {{ t('wishlist.remove') }}
                </AppButton>
            </li>
        </ul>
        <nav v-if="firstHref || nextHref" :aria-label="t('wishlist.pagination')" class="mt-6 flex flex-wrap gap-5">
            <Link v-if="firstHref" :href="firstHref" class="font-semibold text-accent hover:underline">{{ t('wishlist.first') }}</Link>
            <Link v-if="nextHref" :href="nextHref" class="font-semibold text-accent hover:underline">{{ t('wishlist.next') }}</Link>
        </nav>
    </CustomerPage>
</template>
