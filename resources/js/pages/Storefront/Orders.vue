<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { sessionPath, useI18n } from '@/i18n';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';
import { submitDemo, type StoreQuote } from './demo';

defineOptions({ layout: StorefrontLayout });
interface Order {
    id: string;
    status: string;
    attempt: string;
    total: number;
    address: string;
    expires_at: string;
    stores: StoreQuote[];
}
defineProps<{ orders: Order[]; previous: string | null; next: string | null }>();
const { locale, t, formatMoney } = useI18n();
const money = (amount: number) => formatMoney({ amount, currency: 'MYR' });
const busy = ref(false);
const error = ref('');
const labels: Record<string, () => string> = {
    pending: () => t('demo.pending'),
    processing: () => t('demo.processing'),
    paid: () => t('demo.paid'),
    expired: () => t('demo.expired'),
    cancelled: () => t('demo.cancelled'),
    failed: () => t('demo.failed'),
    declined: () => t('demo.declined'),
    unavailable: () => t('demo.unavailable'),
    approve: () => t('demo.approve'),
    decline: () => t('demo.decline'),
    offline: () => t('demo.offline'),
    wait: () => t('demo.wait'),
    fail: () => t('demo.fail'),
    cancel: () => t('demo.cancel'),
};
const scenarios = ['approve', 'decline', 'offline', 'wait', 'fail', 'cancel'];
async function pay(order: Order, scenario: string) {
    if (busy.value) return;
    busy.value = true;
    try {
        await submitDemo(sessionPath(locale.value, 'orders') + '/' + order.id + '/payment', {
            attempt: order.attempt, scenario,
        });
        window.location.reload();
    } catch {
        error.value = order.id;
        busy.value = false;
    }
}
</script>

<template>
    <Head :title="t('demo.orders')" />
    <main class="mx-auto max-w-4xl space-y-6 px-gutter py-section">
        <h1 class="font-[family-name:var(--nx-font-display)] text-4xl">{{ t('demo.orders') }}</h1>
        <p class="text-fg-muted">{{ t('demo.notice') }}</p>
        <article v-for="order in orders" :id="order.id" :key="order.id" class="space-y-5 rounded-3xl border border-current/15 p-5 sm:p-8">
            <header class="flex flex-wrap justify-between gap-3">
                <h2 class="text-xl font-semibold" role="status">{{ labels[order.status]?.() }}</h2>
                <bdi class="font-mono text-sm">{{ order.id }}</bdi>
            </header>
            <p dir="auto">{{ order.address }}</p>
            <section v-for="store in order.stores" :key="store.shop" class="space-y-2 border-t border-current/15 pt-4">
                <h3 class="flex justify-between font-semibold">{{ store.shop }} <bdi>{{ money(store.goods) }}</bdi></h3>
                <p v-for="line in store.lines" :key="line.sku">{{ line.title }} · {{ line.sku }} · {{ line.qty }} × {{ money(line.price) }}</p>
                <p class="flex justify-between text-fg-muted">{{ t('storefront.basket.shipping') }} <bdi>{{ money(store.fee ?? 0) }}</bdi></p>
            </section>
            <p class="flex justify-between text-xl font-semibold">{{ t('storefront.basket.total') }} <bdi>{{ money(order.total) }}</bdi></p>
            <template v-if="['pending', 'processing', 'declined', 'unavailable'].includes(order.status)">
                <p>{{ t('demo.until') }} <time :datetime="order.expires_at">{{ new Date(order.expires_at).toLocaleString(locale) }}</time></p>
                <div class="flex flex-wrap gap-3">
                    <button v-for="scenario in order.status === 'processing' ? ['cancel'] : scenarios" :key="scenario"
                        :disabled="busy" class="rounded-full border px-4 py-3 font-semibold disabled:opacity-50"
                        :class="{ 'bg-accent text-on-accent': scenario === 'approve' }"
                        @click="pay(order, scenario)">{{ labels[scenario]?.() }}</button>
                </div>
                <a v-if="error === order.id" role="alert" class="underline" href="">{{ t('demo.refresh') }}</a>
            </template>
        </article>
        <nav class="flex gap-5 underline">
            <Link v-if="previous" :href="previous">{{ t('demo.previous') }}</Link>
            <Link v-if="next" :href="next">{{ t('demo.next') }}</Link>
            <Link :href="sessionPath(locale, 'categories')">{{ t('storefront.basket.browse') }}</Link>
        </nav>
    </main>
</template>
