<script setup lang="ts">
import AccountNavigation from './AccountNavigation.vue';

defineProps<{
    current: 'profile' | 'addresses' | 'wishlist' | 'following' | 'orders';
    title: string;
}>();
</script>

<template>
    <div class="mx-auto grid w-full max-w-content items-start gap-7 px-gutter py-7 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-12 lg:py-section">
        <AccountNavigation :current="current" />
        <section class="min-w-0 space-y-6" aria-labelledby="customer-title">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 id="customer-title" class="font-[family-name:var(--nx-font-display)] text-4xl leading-tight sm:text-5xl">{{ title }}</h1>
                <slot name="actions" />
            </div>
            <slot />
        </section>
    </div>
</template>

<style scoped>
:slotted([role="status"]) {
    border-inline-start: 3px solid currentColor;
    padding-inline-start: 1rem;
    font-weight: 500;
}
</style>
