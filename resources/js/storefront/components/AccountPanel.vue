<script setup lang="ts">
import { useI18n } from '@/i18n';

defineProps<{ title: string }>();
const { t } = useI18n();
const image = '/images/home/stationery.webp';
</script>

<template>
    <section class="mx-auto my-auto grid w-full max-w-md gap-8 px-5 py-8 sm:px-gutter lg:max-w-5xl lg:grid-cols-2 lg:gap-16 lg:py-12">
        <div class="relative hidden min-h-[32rem] overflow-hidden rounded-lg bg-subtle lg:block">
            <img :src="image" alt="" class="absolute inset-0 size-full object-cover" width="504" height="814" />
        </div>
        <div class="flex min-w-0 flex-col justify-center gap-6">
            <div>
                <p class="mb-3 flex items-center gap-2 text-sm font-semibold text-accent">
                    <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true" stroke="currentColor" stroke-width="3">
                        <path d="M12 0v24M0 12h24M3.5 3.5l17 17m0-17-17 17" />
                    </svg>
                    {{ t('account.navigation') }}
                </p>
                <h1 class="font-[family-name:var(--nx-font-display)] text-4xl leading-tight sm:text-5xl">{{ title }}</h1>
            </div>
            <slot />
        </div>
    </section>
</template>
