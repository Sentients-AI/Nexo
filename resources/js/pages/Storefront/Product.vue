<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { sessionPath, useI18n, type Locale } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import ProductPhotos from '@/storefront/components/ProductPhotos.vue';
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
const selected = ref('');
const choices = computed(() => page.props.choices ?? []);
const choice = computed(() => choices.value.find(row => row.id === selected.value)
    ?? choices.value.find(row => row.max > 0) ?? choices.value[0]);
const cart = useForm({ variant: '', qty: 1, price: 0 });

function add() {
    if (!choice.value?.max) return;
    cart.variant = choice.value.id;
    cart.price = choice.value.price;
    cart.post(sessionPath(locale.value, 'cart'));
}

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
            <ProductPhotos :title="product.title" :public-id="publicId" gallery />
            <div class="min-w-0 self-center">
                <p v-if="product.brand" class="text-sm text-fg-muted" dir="auto">{{ product.brand }}</p>
                <h1 class="mt-2 font-[family-name:var(--nx-font-display)] text-4xl leading-tight break-words sm:text-5xl" dir="auto">{{ product.title }}</h1>
                <Link v-if="store" :href="store.href" class="mt-3 inline-flex items-center gap-2 font-semibold text-accent hover:underline" dir="auto">
                    {{ store.name }} <ArrowIcon />
                </Link>
                <p class="mt-5 flex flex-wrap items-baseline gap-x-2">
                    <span v-if="!choice && product.hasPriceRange" class="text-sm text-fg-muted">{{ t('storefront.product.from') }}</span>
                    <MoneyPrice :amount="choice ? { amount: choice.price, currency: 'MYR' } : product.price" :compare-at="!choice || choice.price === product.price.amount ? product.compareAt : null"  size="lg" />
                </p>
                <p v-if="product.description" class="mt-6 max-w-prose break-words whitespace-pre-wrap text-fg" dir="auto">{{ product.description }}</p>
                <form v-if="choice" class="mt-6 grid gap-4" @submit.prevent="add">
                    <label class="grid gap-2">{{ t('storefront.basket.variant') }}
                        <select class="rounded-xl border p-3" :value="choice.id" @change="selected = ($event.target as HTMLSelectElement).value; cart.qty = 1">
                            <option v-for="row in choices" :key="row.id" :value="row.id">{{ row.sku }} · {{ row.max ? t('storefront.basket.available') + ' ' + row.max : t('storefront.basket.sold') }}</option>
                        </select>
                    </label>
                    <div v-if="choice.max" class="flex flex-wrap items-center gap-4">
                        <label>{{ t('storefront.basket.quantity') }}
                            <select v-model.number="cart.qty" class="ms-2 rounded-xl border p-3">
                                <option v-for="n in choice.max" :key="n" :value="n">{{ n }}</option>
                            </select>
                        </label>
                        <AppButton type="submit" :loading="cart.processing">{{ t('storefront.basket.add') }}</AppButton>
                    </div>
                    <Link v-if="page.props.errors?.cart" role="alert" class="underline" :href="sessionPath(locale, 'cart')">{{ t('storefront.basket.warning') }}</Link>
                </form>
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
