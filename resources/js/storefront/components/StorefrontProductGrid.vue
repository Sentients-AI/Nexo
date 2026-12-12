<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';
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
    <ul v-if="products.length" class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="product in products" :key="product.href">
            <Link :href="product.href" class="flex h-full flex-col gap-3 rounded-lg border border-border-subtle bg-surface p-5 hover:bg-subtle">
                <span class="text-lg font-semibold" dir="auto">{{ product.title }}</span>
                <MoneyPrice :amount="product.price" />
            </Link>
        </li>
    </ul>
    <p v-else class="mt-8 text-fg-muted">{{ emptyMessage }}</p>
    <nav v-if="firstHref || nextHref" :aria-label="t('storefront.categories.pagination')" class="mt-8 flex flex-wrap gap-4">
        <Link v-if="firstHref" class="underline" :href="firstHref">{{ t('storefront.categories.first') }}</Link>
        <Link v-if="nextHref" class="underline" :href="nextHref">{{ t('storefront.categories.next') }}</Link>
    </nav>
</template>
