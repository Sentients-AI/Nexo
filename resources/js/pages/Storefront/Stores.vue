<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';
import ArrowIcon from '@/storefront/components/ArrowIcon.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });

defineProps<{
    stores: { name: string; href: string }[];
    firstHref: string | null;
    nextHref: string | null;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('storefront.stores.title')" />
    <section class="mx-auto w-full max-w-content px-gutter py-section">
        <h1 class="mt-4 font-[family-name:var(--nx-font-display)] text-4xl leading-tight break-words sm:text-5xl">{{ t('storefront.stores.title') }}</h1>
        <ul v-if="stores.length" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="store in stores" :key="store.href">
                <Link
                    :href="store.href"
                    class="flex h-full min-h-14 items-center gap-4 rounded-lg border border-border-subtle bg-surface p-4 font-semibold transition-colors hover:border-accent hover:text-accent"
                >
                    <span dir="auto" class="min-w-0 flex-1 break-words">{{ store.name }}</span>
                    <ArrowIcon />
                </Link>
            </li>
        </ul>
        <p v-else class="mt-6 text-fg-muted">{{ t('storefront.stores.empty') }}</p>
        <nav v-if="firstHref || nextHref" :aria-label="t('storefront.stores.pagination')" class="mt-8 flex flex-wrap gap-4">
            <Link v-if="firstHref" :href="firstHref" class="underline">{{ t('storefront.categories.first') }}</Link>
            <Link v-if="nextHref" :href="nextHref" class="underline">{{ t('storefront.categories.next') }}</Link>
        </nav>
    </section>
</template>
