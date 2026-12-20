<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { submitDemo, type StoreQuote } from './demo';
import { computed, ref } from 'vue';
import { sessionPath, useI18n } from '@/i18n';
import ProductPhotos from '@/storefront/components/ProductPhotos.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';
import AccountForm from './AccountForm.vue';

defineOptions({ layout: StorefrontLayout });

interface Line {
    id: number;
    product: string | null;
    shop: string | null;
    title: string | null;
    sku: string | null;
    qty: number;
    max: number;
    price: number | null;
    changed: boolean;
    total: number;
}

const props = defineProps<{
    checkout: boolean;
    ready: boolean;
    subtotal: number;
    groups: Record<string, Line[]>;
    checkoutKey?: string | null;
    quotes?: Record<string, { token: string; ready: boolean; total: number; stores: StoreQuote[] }>;
    addresses: { id: string; label: string }[];
}>();
const page = usePage();
const { locale, t, formatMoney } = useI18n();
const address = ref(props.addresses[0]?.id);
const busy = ref(false);
const money = (amount: number) => formatMoney({ amount, currency: 'MYR' });

const quote = computed(() => address.value ? props.quotes?.[address.value] : undefined);
const failed = ref(false);
async function place() {
    if (busy.value || !quote.value?.ready || !props.checkoutKey) return;
    busy.value = true;
    try {
        const id = await submitDemo(sessionPath(locale.value, 'checkout'), {
            address: address.value, key: props.checkoutKey, token: quote.value.token,
        });
        window.location.assign(sessionPath(locale.value, 'orders') + '#' + id);
    } catch {
        failed.value = true;
        busy.value = false;
    }
}

function update(line: Line, qty: number) {
    if (busy.value) return;
    busy.value = true;
    const path = sessionPath(locale.value, 'cart') + '/' + line.id;
    const options = { preserveScroll: true, onFinish: () => { busy.value = false; } };
    if (qty === 0) router.delete(path, options);
    else router.patch(path, { qty, price: line.price }, options);
}
</script>

<template>
    <Head :title="t(checkout ? 'storefront.basket.review' : 'storefront.basket.cart')" />
    <article class="mx-auto max-w-content px-gutter py-section">
        <h1 class="mb-8 font-[family-name:var(--nx-font-display)] text-4xl sm:text-5xl">
            {{ t(checkout ? 'storefront.basket.review' : 'storefront.basket.cart') }}
        </h1>
        <p v-if="!Object.keys(groups).length" class="mb-6 text-xl">{{ t('storefront.basket.empty') }}</p>
        <Link v-if="checkoutKey && !Object.keys(groups).length && page.props.signedIn && !page.props.needsVerification" class="me-4 underline" :href="sessionPath(locale, 'orders')">{{ t('demo.orders') }}</Link>
        <div v-if="Object.keys(groups).length" class="mb-8 grid items-start gap-10 lg:grid-cols-[1fr_22rem]">
            <div class="grid min-w-0 gap-8">
                <section v-for="(lines, store) in groups" :key="store">
                    <h2 class="mb-3 text-xl font-semibold" dir="auto">{{ lines[0]?.shop ?? t('storefront.basket.sold') }}</h2>
                    <div v-for="line in lines" :key="line.id" class="flex gap-4 border-t border-current/15 py-5">
                        <div v-if="line.product && line.title" class="w-20 shrink-0 sm:w-32">
                            <ProductPhotos :public-id="line.product" :title="line.title" />
                        </div>
                        <div class="min-w-0 flex-1 space-y-3">
                            <div class="flex flex-wrap justify-between gap-2 font-semibold">
                                <span dir="auto" class="break-words">{{ line.title }}</span>
                                <bdi v-if="line.price">{{ money(line.total) }}</bdi>
                            </div>
                            <p v-if="line.price" class="break-words text-sm text-fg-muted">{{ line.sku }} · {{ line.qty }} × {{ money(line.price) }}</p>
                            <p v-if="line.qty > line.max" role="alert">{{ line.max ? t('storefront.basket.available') + ' ' + line.max : t('storefront.basket.sold') }}</p>
                            <div v-if="!checkout" class="flex flex-wrap items-center gap-4">
                                <label v-if="line.max">{{ t('storefront.basket.quantity') }}
                                    <select class="ms-1 rounded-xl border p-2" :disabled="busy" :value="line.qty"
                                        @change="update(line, Number(($event.target as HTMLSelectElement).value))">
                                        <option v-if="line.qty > line.max" disabled :value="line.qty">{{ line.qty }}</option>
                                        <option v-for="n in line.max" :key="n" :value="n">{{ n }}</option>
                                    </select>
                                </label>
                                <button v-if="line.changed && line.qty <= line.max" class="font-semibold text-accent underline" :disabled="busy" @click="update(line, line.qty)">{{ t('storefront.basket.accept') }}</button>
                                <button class="underline" :disabled="busy" @click="update(line, 0)">{{ t('storefront.basket.remove') }}</button>
                            </div>
                        </div>
                    </div>
                </section>
                <template v-if="checkout">
                    <AccountForm v-if="!page.props.signedIn" mode="register" :form-action="sessionPath(locale, 'register') + '?account=checkout'" :sign-in-href="sessionPath(locale, 'login') + '?account=checkout'" />
                    <Link v-else-if="page.props.needsVerification" class="underline" :href="sessionPath(locale, 'verify-email')">{{ t('storefront.basket.verify') }}</Link>
                    <fieldset v-else class="grid gap-3">
                        <legend class="mb-3 text-xl font-semibold">{{ t('storefront.basket.address') }}</legend>
                        <label v-for="item in addresses" :key="item.id" class="flex gap-3 rounded-xl border p-4">
                            <input v-model="address" type="radio" name="address" :value="item.id" />{{ item.label }}
                        </label>
                        <Link class="underline" :href="sessionPath(locale, 'addresses')">{{ t('storefront.basket.manage') }}</Link>
                    </fieldset>
                </template>
            </div>
            <aside class="grid gap-5 rounded-3xl border border-current/15 p-6">
                <h2 class="text-xl font-semibold">{{ t('storefront.basket.summary') }}</h2>
                <div class="flex justify-between font-semibold">{{ t('storefront.basket.items') }} <bdi>{{ money(subtotal) }}</bdi></div>
                <p v-if="!ready || page.props.errors?.cart" role="alert">{{ t('storefront.basket.warning') }}</p>
                <Link v-if="checkout" class="underline" :href="sessionPath(locale, 'cart')">{{ t('storefront.basket.back') }}</Link>
                <Link v-else-if="ready && !busy" class="rounded-full bg-accent px-5 py-3 text-center font-semibold text-on-accent" :href="sessionPath(locale, 'checkout')">{{ t('storefront.basket.check') }}</Link>
                <template v-if="checkoutKey">
                    <p class="text-sm text-fg-muted">{{ t('demo.notice') }}</p>
                    <template v-if="checkout && quote">
                        <h3 class="font-semibold">{{ t('storefront.basket.shipping') }}</h3>
                        <div v-for="store in quote.stores" :key="store.shop" class="flex justify-between gap-3">
                            <span>{{ store.shop }}</span>
                            <bdi>{{ store.fee === null ? t('demo.missing') : money(store.fee) }}</bdi>
                        </div>
                        <template v-if="quote.ready">
                            <div class="flex justify-between border-t pt-4 text-xl font-semibold">
                                {{ t('storefront.basket.total') }} <bdi>{{ money(quote.total) }}</bdi>
                            </div>
                            <a v-if="failed" :href="sessionPath(locale, 'checkout')" role="alert" class="underline">{{ t('demo.refresh') }}</a>
                            <button v-else class="rounded-full bg-accent px-4 py-3 font-semibold text-on-accent disabled:opacity-50" :disabled="busy" @click="place">{{ t('demo.place') }}</button>
                        </template>
                    </template>
                    <Link v-if="page.props.signedIn && !page.props.needsVerification" class="underline" :href="sessionPath(locale, 'orders')">{{ t('demo.orders') }}</Link>
                </template>
                <p v-else class="text-sm text-fg-muted">{{ t('storefront.basket.notice') }}</p>
            </aside>
        </div>
        <Link class="underline" :href="sessionPath(locale, 'categories')">{{ t('storefront.basket.browse') }}</Link>
    </article>
</template>
