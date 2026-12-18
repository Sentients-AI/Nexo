<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';

withDefaults(defineProps<{ count?: number }>(), { count: 0 });

const { locale, t, formatNumber } = useI18n();
</script>

<template>
    <Link :href="sessionPath(locale, 'cart')" class="inline-flex h-9 items-center gap-1.5 rounded-md px-2.5 text-sm text-fg" data-test="cart-indicator">
        <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M3.5 6.5h13l-1 9.25a1.5 1.5 0 0 1-1.5 1.25h-8a1.5 1.5 0 0 1-1.5-1.25l-1-9.25Z" stroke-linejoin="round" />
            <path d="M7 8V5.5a3 3 0 0 1 6 0V8" stroke-linecap="round" />
        </svg>
        <span aria-hidden="true">{{ formatNumber(count) }}</span>
        <span class="sr-only">{{ t('storefront.header.cart', { count }) }}</span>
    </Link>
</template>
