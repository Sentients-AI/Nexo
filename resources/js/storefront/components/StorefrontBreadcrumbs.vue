<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { homePath, useI18n } from '@/i18n';
import type { Locale } from '@/i18n';

defineProps<{
    trail: { slug: string; name: Record<Locale, string> }[];
    current: string;
}>();

const { locale, t } = useI18n();
const categoriesHref = computed(() => homePath(locale.value).replace(/\/$/, '') + '/categories');
</script>

<template>
    <nav :aria-label="t('storefront.categories.breadcrumbs')">
        <ol class="flex flex-wrap items-baseline gap-x-2 gap-y-1 text-sm text-fg-muted">
            <li>
                <Link :href="homePath(locale)" class="underline hover:text-fg">{{ t('storefront.home.title') }}</Link>
            </li>
            <li class="flex items-baseline gap-2">
                <span aria-hidden="true">/</span>
                <Link :href="categoriesHref" class="underline hover:text-fg">
                    {{ t('storefront.categories.title') }}
                </Link>
            </li>
            <li v-for="category in trail" :key="category.slug" class="flex items-baseline gap-2">
                <span aria-hidden="true">/</span>
                <Link :href="categoriesHref + '/' + encodeURIComponent(category.slug)" class="underline hover:text-fg">
                    {{ category.name[locale] }}
                </Link>
            </li>
            <li class="flex items-baseline gap-2">
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="font-semibold text-fg" dir="auto">{{ current }}</span>
            </li>
        </ol>
    </nav>
</template>
