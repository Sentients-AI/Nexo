<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ArrowIcon from './ArrowIcon.vue';

defineProps<{ categories: { name: string; href: string }[] }>();

const photography = new Set(['stationery', 'home', 'outdoors']);
function categoryArt(href: string): string | undefined {
    const slug = href.split('/').at(-1);
    return slug && photography.has(slug) ? `/images/home/${slug}.webp` : undefined;
}
</script>

<template>
    <ul class="grid gap-4 sm:grid-cols-3 sm:gap-5">
        <li v-for="category in categories" :key="category.href">
            <Link :href="category.href" class="group flex h-full flex-col overflow-hidden rounded-lg border border-border-subtle bg-surface">
                <div class="art overflow-hidden bg-subtle">
                    <img v-if="categoryArt(category.href)" :src="categoryArt(category.href)" class="size-full object-cover transition-transform motion-safe:group-hover:scale-105" width="504" height="814" alt="" />
                    <svg v-else viewBox="0 0 100 60" class="size-full text-accent" fill="none" stroke="currentColor" aria-hidden="true">
                        <ellipse v-for="i in 10" :key="i" cx="50" cy="30" rx="22" ry="10" :transform="`rotate(${18 * i} 50 30)`" />
                    </svg>
                </div>
                <div class="flex flex-1 items-center justify-between gap-3 px-5 py-4 text-lg font-semibold group-hover:text-accent">
                    <span dir="auto" class="min-w-0 break-words">{{ category.name }}</span>
                    <ArrowIcon />
                </div>
            </Link>
        </li>
    </ul>
</template>

<style scoped>
.art { aspect-ratio: 1.65; }
@media (min-width: 40rem) {
    .art { aspect-ratio: 1.12; }
}
</style>
