<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';
import { productIdFromHref } from './productPhotos';
import ProductPhotos from '@/storefront/components/ProductPhotos.vue';
import ArrowIcon from '@/storefront/components/ArrowIcon.vue';
import MoneyPrice from '@/shared/ui/MoneyPrice.vue';
import type { Money } from '@/types/money';

defineProps<{
    products: { title: string; price: Money; href: string }[];
    emptyMessage: string;
    firstHref?: string | null;
    nextHref?: string | null;
}>();

const { t } = useI18n();
</script>

<template>
    <ul v-if="products.length" class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="product in products" :key="product.href">
            <Link :href="product.href" class="group flex h-full flex-col overflow-hidden rounded-lg border border-border-subtle bg-surface transition-colors hover:border-accent">
                <ProductPhotos :title="product.title" :public-id="productIdFromHref(product.href)" />
                <div class="flex flex-1 items-center justify-between gap-3 p-5">
                    <div class="min-w-0 space-y-1">
                        <p class="text-xl font-semibold break-words group-hover:text-accent" dir="auto">{{ product.title }}</p>
                        <MoneyPrice :amount="product.price" />
                    </div>
                    <ArrowIcon class="text-accent" />
                </div>
            </Link>
        </li>
    </ul>
    <p v-else class="mt-8 text-fg-muted">{{ emptyMessage }}</p>
    <nav v-if="firstHref || nextHref" :aria-label="t('storefront.categories.pagination')" class="mt-8 flex flex-wrap gap-4">
        <Link v-if="firstHref" class="inline-flex min-h-11 items-center rounded-full border border-accent px-5 font-semibold text-accent hover:bg-subtle" :href="firstHref">{{ t('storefront.categories.first') }}</Link>
        <Link v-if="nextHref" class="inline-flex min-h-11 items-center rounded-full border border-accent px-5 font-semibold text-accent hover:bg-subtle" :href="nextHref">{{ t('storefront.categories.next') }}</Link>
    </nav>
</template>
