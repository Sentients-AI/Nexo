<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { sessionPath, useI18n } from '@/i18n';
import StoreProgress, { type Progress } from '@/shared/ui/StoreProgress.vue';
import CustomerPage from '@/storefront/components/CustomerPage.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';
import CancelStoreOrder from './CancelStoreOrder.vue';
import { submitDemo, type StoreQuote } from './demo';

defineOptions({ layout: StorefrontLayout });
interface Order {
    id: string;
    status: string;
    attempt: string;
    total: number;
    address: string;
    created_at: string;
    expires_at: string;
    stores: (StoreQuote & Progress & { cancelToken?: string | null })[];
}
type ReturnFilter = 'open' | 'resolved';
defineProps<{ returnFilter?: ReturnFilter | null; orders: Order[]; previous: string | null; next: string | null }>();
const { locale, t, formatMoney, formatDateTime: date } = useI18n();
const money = (amount: number) => formatMoney({ amount, currency: 'MYR' });
const refunded = (order: Order) => order.stores.reduce((total, store) => total + (store.refund ?? 0), 0);
const views = [
    { value: null, label: () => t('returns.allOrders') },
    { value: 'open', label: () => t('returns.openOrders') },
    { value: 'resolved', label: () => t('returns.resolvedOrders') },
] as const;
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
const scenarios = ['decline', 'offline', 'wait', 'fail'];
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
    <CustomerPage current="orders" :title="t('demo.orders')">
        <template #actions>
            <Link class="font-semibold text-accent underline" :href="sessionPath(locale, 'categories')">{{ t('storefront.basket.browse') }}</Link>
        </template>
        <p class="text-sm text-fg-muted">{{ t('demo.notice') }}</p>
        <nav :aria-label="t('returns.track')" class="flex flex-wrap gap-2">
            <Link v-for="view in views" :key="view.value ?? 'all'"
                :href="sessionPath(locale, 'orders') + (view.value ? '?returns=' + view.value : '')"
                :aria-current="(returnFilter ?? null) === view.value ? 'true' : undefined"
                class="inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-semibold"
                :class="(returnFilter ?? null) === view.value ? 'border-accent bg-accent text-on-accent' : 'border-border-subtle bg-surface hover:border-accent'">
                {{ view.label() }}
            </Link>
        </nav>
        <div v-if="!orders.length && returnFilter" class="rounded-3xl border border-border-subtle bg-surface p-8 text-center">
            <h2 class="text-xl font-semibold">{{ returnFilter === 'open' ? t('returns.noOpen') : t('returns.noResolved') }}</h2>
            <Link :href="sessionPath(locale, 'orders')" class="mt-4 inline-block text-accent underline">{{ t('returns.allOrders') }}</Link>
        </div>
        <div v-else-if="!orders.length" class="rounded-3xl border border-border-subtle bg-surface px-6 py-16 text-center">
            <svg class="mx-auto mb-5 size-14 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
                <path d="M3 6l9-4 9 4v12l-9 4-9-4Z M3 6l9 4 9-4M12 10v12M8 4l9 4" stroke-linejoin="round" />
            </svg>
            <h2 class="text-2xl font-semibold">{{ t('demo.empty') }}</h2>
            <p class="mt-2 text-fg-muted">{{ t('demo.emptyHelp') }}</p>
        </div>
        <article v-for="order in orders" :id="order.id" :key="order.id" class="scroll-mt-6 rounded-3xl border border-border-subtle bg-surface p-5 sm:p-8">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-fg-muted"><time :datetime="order.created_at">{{ date(order.created_at) }}</time></p>
                    <h2 class="mt-1 text-xl font-semibold">{{ t('demo.order') }} <bdi>#{{ order.id.slice(0, 8).toUpperCase() }}</bdi></h2>
                </div>
                <span class="rounded-full bg-accent/10 px-4 py-2 text-sm font-semibold text-accent">{{ labels[order.status]?.() }}</span>
            </header>
            <details class="my-5 border-y border-border-subtle py-4" :open="!!returnFilter || order.stores.some(store => store.deliveryToken) || ['pending', 'declined', 'unavailable', 'processing'].includes(order.status)">
                <summary class="cursor-pointer font-semibold">{{ t(order.status === 'paid' ? 'demo.receipt' : 'demo.details') }}</summary>
                <p class="mt-4 font-mono text-xs break-all text-fg-muted"><bdi>{{ order.id }}</bdi></p>
                <section v-for="store in order.stores" :key="store.shop" class="mt-5 space-y-3">
                    <h3 class="flex justify-between gap-3 font-semibold"><bdi>{{ store.shop }}</bdi> <bdi>{{ money(store.goods) }}</bdi></h3>
                    <StoreProgress :progress="store" :show-returns="!!returnFilter && !!store.returnLines?.some(line => line.history.length)" />
                    <div v-for="line in store.lines"  :key="line.sku" class="flex flex-wrap justify-between gap-2">
                        <div class="min-w-0 break-words">
                            <p dir="auto">{{ line.title }}</p>
                            <bdi class="text-sm text-fg-muted">{{ line.sku }}</bdi>
                        </div>
                        <bdi>{{ line.qty }} × {{ money(line.price) }}</bdi>
                    </div>
                    <p class="flex justify-between gap-3 text-sm text-fg-muted">{{ t('storefront.basket.shipping') }} <bdi>{{ money(store.fee ?? 0) }}</bdi></p>
                    <CancelStoreOrder v-if="order.status === 'paid' && store.status === 'awaiting_fulfilment' && store.cancelToken"
                        :key="store.cancelToken" :token="store.cancelToken" :shop="store.shop" :total="store.goods + (store.fee ?? 0)" />
                </section>
                <h3 class="mt-6 font-semibold">{{ t('storefront.basket.address') }}</h3>
                <p class="mt-1 break-words text-fg-muted" dir="auto">{{ order.address }}</p>
            </details>
            <p class="flex justify-between gap-4 text-xl font-semibold">{{ t('storefront.basket.total') }} <bdi>{{ money(order.total) }}</bdi></p>
            <dl v-if="refunded(order)" class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-4 text-accent">
                    <dt>{{ t('returns.totalRefunded') }}</dt><dd><bdi>{{ money(refunded(order)) }}</bdi></dd>
                </div>
                <div class="flex justify-between gap-4 font-semibold">
                    <dt>{{ t('returns.afterRefunds') }}</dt><dd><bdi>{{ money(order.total - refunded(order)) }}</bdi></dd>
                </div>
            </dl>
            <section v-if="['pending', 'processing', 'declined', 'unavailable'].includes(order.status)" class="mt-6 space-y-4">
                <p class="text-sm text-fg-muted">{{ t('demo.until') }} <time :datetime="order.expires_at">{{ date(order.expires_at) }}</time></p>
                <div class="flex flex-wrap items-center gap-3">
                    <button v-if="order.status !== 'processing'" :disabled="busy" class="rounded-full bg-accent px-6 py-3 font-semibold text-on-accent disabled:opacity-50" @click="pay(order, 'approve')">{{ t('demo.approve') }}</button>
                    <button :disabled="busy" class="px-3 py-3 underline" @click="pay(order, 'cancel')">{{ t('demo.cancel') }}</button>
                </div>
                <details v-if="order.status !== 'processing'">
                    <summary class="cursor-pointer text-sm font-semibold">{{ t('demo.scenarios') }}</summary>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button v-for="scenario in scenarios" :key="scenario" :disabled="busy" class="rounded-full border border-border-subtle px-4 py-3 text-sm" @click="pay(order, scenario)">{{ labels[scenario]?.() }}</button>
                    </div>
                </details>
                <a v-if="error === order.id" role="alert" class="underline" href="">{{ t('demo.refresh') }}</a>
            </section>
        </article>
        <nav v-if="previous || next" class="flex gap-5 underline">
            <Link v-if="previous" :href="previous">{{ t('demo.previous') }}</Link>
            <Link v-if="next" :href="next">{{ t('demo.next') }}</Link>
        </nav>
    </CustomerPage>
</template>
