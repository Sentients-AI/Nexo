<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';
import ArrowIcon from '@/storefront/components/ArrowIcon.vue';

defineOptions({ layout: StorefrontLayout });
type DiscoveryLink = { name: string; href: string };

withDefaults(defineProps<{ categories?: DiscoveryLink[]; stores?: DiscoveryLink[] }>(), {
    categories: () => [],
    stores: () => [],
});

const { locale, t } = useI18n();

// The same public slug is used in each locale. Only request art we ship.
const heroImage = '/images/home/everyday.webp';
const photography = new Set(['stationery', 'home', 'outdoors']);
function categoryArt(href: string): string | undefined {
    const slug = href.split('/').at(-1);
    return slug && photography.has(slug) ? `/images/home/${slug}.webp` : undefined;
}
</script>

<template>
    <Head :title="t('storefront.home.title')" />
    <div class="mx-auto w-full max-w-content px-4 pb-section sm:px-gutter">
        <section class="edit relative isolate mt-4 overflow-hidden rounded-lg sm:mt-6">
            <div class="copy">
                <p class="flex items-center gap-2 text-xs font-semibold tracking-wide uppercase">
                    <svg class="size-5 text-accent" viewBox="0 0 24 24" aria-hidden="true" stroke="currentColor" stroke-width="3.5">
                        <path d="M12 0v24M0 12h24M3.5 3.5l17 17m0-17-17 17" />
                    </svg>
                    {{ t('storefront.home.eyebrow') }}
                </p>
                <h1 class="headline mt-5">
                    {{ t('storefront.home.headline') }}
                    <em class="block text-accent">{{ t('storefront.home.highlight') }}</em>
                </h1>
                <p class="mt-4 max-w-sm text-base">{{ t('storefront.home.tagline') }}</p>
                <Link :href="sessionPath(locale, 'categories')" class="mt-6 inline-flex min-h-12 items-center gap-5 rounded-full bg-accent px-6 text-sm font-semibold text-on-accent transition-colors hover:bg-accent-hover">
                    {{ t('storefront.home.explore') }}
                    <ArrowIcon />
                </Link>
            </div>
            <img class="still" :src="heroImage" fetchpriority="high" width="1536" height="1024" alt="" />
        </section>

        <nav v-if="categories.length" aria-labelledby="home-categories" class="mt-10 sm:mt-14">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
                <h2 id="home-categories" class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ t('storefront.home.shopByCategory') }}</h2>
                <Link :href="sessionPath(locale, 'categories')" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline">
                    {{ t('storefront.home.allCategories') }} <ArrowIcon />
                </Link>
            </div>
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
        </nav>

        <nav v-if="stores.length" id="stores" aria-labelledby="home-stores" class="mt-10 scroll-mt-6 sm:mt-14">
            <h2 id="home-stores" class="mb-5 text-2xl font-semibold tracking-tight sm:text-3xl">{{ t('storefront.home.storesToFollow') }}</h2>
            <ul class="grid gap-4 sm:grid-cols-3 sm:gap-5">
                <li v-for="store in stores" :key="store.href">
                    <Link :href="store.href" class="flex h-full items-center gap-4 rounded-lg border border-border-subtle bg-surface p-4 font-semibold transition-colors hover:border-accent hover:text-accent">
                        <span aria-hidden="true" class="monogram grid size-12 shrink-0 place-items-center rounded-full bg-subtle text-2xl text-accent">{{ Array.from(store.name)[0] }}</span>
                        <span dir="auto" class="min-w-0 flex-1 break-words">{{ store.name }}</span>
                        <ArrowIcon />
                    </Link>
                </li>
            </ul>
        </nav>
    </div>
</template>

<style scoped>
.edit {
    background: var(--nx-color-bg-butter);
}
.copy {
    padding: clamp(1.5rem, 5vw, 4.5rem);
}
.headline, .monogram {
    font-family: var(--nx-font-display);
}
.headline {
    font-size: clamp(3rem, 6.7vw, 5.75rem);
    line-height: 0.98;
    letter-spacing: -0.055em;
    overflow-wrap: anywhere;
}
.headline:lang(ar) {
    font-size: clamp(2.25rem, 5.2vw, 4.25rem);
    line-height: 1.35;
    letter-spacing: normal;
}
.headline:lang(ar) em {
    font-style: normal;
}
.still {
    inline-size: 100%;
    mask-image: linear-gradient(transparent, black 5%);
}
.art {
    aspect-ratio: 1.65;
}
@media (min-width: 40rem) {
    .art { aspect-ratio: 1.12; }
    .copy { inline-size: 53%; }
    .headline:lang(ms) { font-size: clamp(2.5rem, 6vw, 5.25rem); }
    .still {
        position: absolute;
        z-index: -1;
        inset-inline-end: 0;
        inset-block: 0;
        inline-size: 56%;
        block-size: 100%;
        object-fit: contain;
        mask-image: linear-gradient(90deg, transparent, black 11%), linear-gradient(transparent, black 4%, black 96%, transparent);
        mask-composite: intersect;
    }
    .still:dir(rtl) { transform: scaleX(-1); }
}
</style>
