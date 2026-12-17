<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { sessionPath, useI18n, type Locale } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import ProductArt from '@/storefront/components/ProductArt.vue';
import ArrowIcon from '@/storefront/components/ArrowIcon.vue';
import MoneyPrice from '@/shared/ui/MoneyPrice.vue';
import StorefrontBreadcrumbs from '@/storefront/components/StorefrontBreadcrumbs.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';
import type { Money } from '@/types/money';

defineOptions({ layout: StorefrontLayout });

defineProps<{
    publicId?: string;
    categoryTrail?: { slug: string; name: Record<Locale, string> }[];
    store?: { name: string; href: string };
    product: {
        title: string;
        description: string;
        brand: string | null;
        price: Money;
        compareAt: Money | null;
        hasPriceRange: boolean;
    };
}>();

const { locale, t } = useI18n();
const page = usePage();
const wishlist = useForm({});

function updateWishlist(publicId: string) {
    const path = sessionPath(locale.value, 'wishlist') + '/' + publicId;
    if (page.props.wishlistSaved) {
        wishlist.delete(path);
        return;
    }

    wishlist.post(path);
}
</script>

<template>
    <Head :title="product.title" />
    <article class="mx-auto w-full max-w-content px-gutter py-section">
        <StorefrontBreadcrumbs :current="product.title" :trail="categoryTrail ?? []" />
        <div class="mt-6 grid gap-6 lg:grid-cols-2 lg:gap-14">
            <ProductArt :title="product.title" class="aspect-[2/1] rounded-lg sm:aspect-[4/3] lg:aspect-square" />
            <div class="min-w-0 self-center">
                <p v-if="product.brand" class="text-sm text-fg-muted" dir="auto">{{ product.brand }}</p>
                <h1 class="mt-2 font-[family-name:var(--nx-font-display)] text-4xl leading-tight break-words sm:text-5xl" dir="auto">{{ product.title }}</h1>
                <Link v-if="store" :href="store.href" class="mt-3 inline-flex items-center gap-2 font-semibold text-accent hover:underline" dir="auto">
                    {{ store.name }} <ArrowIcon />
                </Link>
                <p class="mt-5 flex flex-wrap items-baseline gap-x-2">
                    <span v-if="product.hasPriceRange" class="text-sm text-fg-muted">{{ t('storefront.product.from') }}</span>
                    <MoneyPrice :amount="product.price" :compare-at="product.compareAt" size="lg" />
                </p>
                <p v-if="product.description" class="mt-6 max-w-prose break-words whitespace-pre-wrap text-fg" dir="auto">{{ product.description }}</p>
                <div v-if="publicId" class="mt-6">
                    <form v-if="page.props.signedIn" @submit.prevent="updateWishlist(publicId)">
                        <AppButton type="submit" :loading="wishlist.processing">
                            {{ t(page.props.wishlistSaved ? 'wishlist.remove' : 'wishlist.add') }}
                        </AppButton>
                    </form>
                    <Link v-else :href="sessionPath(locale, 'login') + '?product=' + encodeURIComponent(publicId)" class="inline-flex min-h-12 items-center rounded-full bg-accent px-6 font-semibold text-on-accent hover:bg-accent-hover">
                        {{ t('wishlist.signIn') }}
                    </Link>
                </div>
            </div>
        </div>
    </article>
</template>
