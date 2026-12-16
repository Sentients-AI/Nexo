<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { sessionPath, useI18n } from '@/i18n';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });
type DiscoveryLink = { name: string; href: string };

const props = withDefaults(defineProps<{ categories?: DiscoveryLink[]; stores?: DiscoveryLink[] }>(), {
    categories: () => [],
    stores: () => [],
});

const { locale, t } = useI18n();
const sections = computed(() => [
    { id: 'home-categories', title: 'storefront.categories.title', links: props.categories },
    { id: 'home-stores', title: 'storefront.home.storesToFollow', links: props.stores },
].filter((section) => section.links.length > 0));
</script>

<template>
    <Head :title="t('storefront.home.title')" />
    <section class="mx-auto flex w-full max-w-content flex-col px-gutter py-section" :class="{ 'flex-1 justify-center': !sections.length }">
        <p class="text-xs font-medium tracking-wide text-fg-muted uppercase">{{ t('storefront.home.eyebrow') }}</p>
        <h1 class="mt-4 text-5xl font-semibold tracking-tight">Nexo</h1>
        <p class="mt-4 max-w-xl text-lg text-fg-muted">{{ t('storefront.home.tagline') }}</p>
        <Link :href="sessionPath(locale, 'categories')" class="mt-6 w-fit font-semibold underline">
            {{ t('storefront.home.allCategories') }}
        </Link>
    </section>

    <nav v-for="section in sections" :key="section.id" :aria-labelledby="section.id" class="mx-auto w-full max-w-content px-gutter pb-section">
        <h2 :id="section.id" class="text-xl font-semibold">{{ t(section.title) }}</h2>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="link in section.links" :key="link.href">
                <Link
                    :href="link.href"
                    class="flex h-full min-h-14 items-center rounded-md border border-border-subtle bg-surface px-4 py-3 font-medium break-words hover:bg-subtle"
                >
                    <span dir="auto">{{ link.name }}</span>
                </Link>
            </li>
        </ul>
    </nav>
</template>
