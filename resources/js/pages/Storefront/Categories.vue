<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';
import StorefrontProductGrid from '@/storefront/components/StorefrontProductGrid.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';
import type { Money } from '@/types/money';

defineOptions({ layout: StorefrontLayout });

defineProps<{
    title?: string;
    categories: { name: string; href: string }[];
    products?: { title: string; price: Money; href: string }[];
    indexHref?: string;
    firstHref?: string | null;
    nextHref?: string | null;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="title ?? t('storefront.categories.title')" />
    <section class="mx-auto w-full max-w-content px-gutter py-section">
        <Link v-if="indexHref" :href="indexHref" class="text-sm font-medium text-fg-muted underline hover:text-fg">
            {{ t('storefront.categories.title') }}
        </Link>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{{ title ?? t('storefront.categories.title') }}</h1>
        <nav v-if="categories.length" :aria-label="t('storefront.categories.title')" class="mt-6">
            <ul class="flex flex-wrap gap-3">
                <li v-for="category in categories" :key="category.href">
                    <Link :href="category.href" class="inline-flex rounded-md border border-border px-4 py-2 font-medium hover:bg-subtle">
                        {{ category.name }}
                    </Link>
                </li>
            </ul>
        </nav>
        <p v-else-if="products === undefined" class="mt-6 text-fg-muted">{{ t('storefront.categories.emptyCategories') }}</p>
        <StorefrontProductGrid
            v-if="products !== undefined"
            :products="products"
            :first-href="firstHref ?? null"
            :next-href="nextHref ?? null"
            :empty-message="t('storefront.categories.emptyProducts')"
        />
    </section>
</template>
