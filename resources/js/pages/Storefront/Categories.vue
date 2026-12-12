<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useI18n, type Locale } from '@/i18n';
import MoneyPrice from '@/shared/ui/MoneyPrice.vue';
import StorefrontBreadcrumbs from '@/storefront/components/StorefrontBreadcrumbs.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';
import type { Money } from '@/types/money';

defineOptions({ layout: StorefrontLayout });

defineProps<{
    title?: string;
    categories: { name: string; href: string }[];
    products?: { title: string; price: Money; href: string }[];
    categoryTrail?: { slug: string; name: Record<Locale, string> }[];
    firstHref?: string | null;
    nextHref?: string | null;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="title ?? t('storefront.categories.title')" />
    <section class="mx-auto w-full max-w-content px-gutter py-section">
        <StorefrontBreadcrumbs v-if="title" :current="title" :trail="categoryTrail ?? []" />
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
        <template v-if="products !== undefined">
            <ul v-if="products.length" class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="product in products" :key="product.href">
                    <Link :href="product.href" class="flex h-full flex-col gap-3 rounded-lg border border-border-subtle bg-surface p-5 hover:bg-subtle">
                        <span class="text-lg font-semibold" dir="auto">{{ product.title }}</span>
                        <MoneyPrice :amount="product.price" />
                    </Link>
                </li>
            </ul>
            <p v-else class="mt-8 text-fg-muted">{{ t('storefront.categories.emptyProducts') }}</p>
            <nav v-if="firstHref || nextHref" :aria-label="t('storefront.categories.pagination')" class="mt-8 flex flex-wrap gap-4">
                <Link v-if="firstHref" class="underline" :href="firstHref">{{ t('storefront.categories.first') }}</Link>
                <Link v-if="nextHref" class="underline" :href="nextHref">{{ t('storefront.categories.next') }}</Link>
            </nav>
        </template>
    </section>
</template>
