<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });
withDefaults(defineProps<{ categories?: { name: string; href: string }[] }>(), { categories: () => [] });

const { locale, t } = useI18n();
</script>

<template>
    <Head :title="t('storefront.home.title')" />
    <section class="mx-auto flex w-full max-w-content flex-col px-gutter py-section" :class="{ 'flex-1 justify-center': !categories.length }">
        <p class="text-xs font-medium tracking-wide text-fg-muted uppercase">{{ t('storefront.home.eyebrow') }}</p>
        <h1 class="mt-4 text-5xl font-semibold tracking-tight">Nexo</h1>
        <p class="mt-4 max-w-xl text-lg text-fg-muted">{{ t('storefront.home.tagline') }}</p>
        <Link :href="locale === 'en' ? '/categories' : '/' + locale + '/categories'" class="mt-6 w-fit font-semibold underline">
            {{ t('storefront.home.allCategories') }}
        </Link>
    </section>

    <nav v-if="categories.length" aria-labelledby="home-categories" class="mx-auto w-full max-w-content px-gutter pb-section">
        <h2 id="home-categories" class="text-xl font-semibold">{{ t('storefront.categories.title') }}</h2>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="category in categories" :key="category.href">
                <Link
                    :href="category.href"
                    class="flex h-full min-h-14 items-center rounded-md border border-border-subtle bg-surface px-4 py-3 font-medium break-words hover:bg-subtle"
                >
                    {{ category.name }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
