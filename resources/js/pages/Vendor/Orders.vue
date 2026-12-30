<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import FulfilmentActions from '@/vendor/components/FulfilmentActions.vue';
import StoreProgress, { type Progress } from '@/shared/ui/StoreProgress.vue';
import VendorLayout from '@/vendor/layouts/VendorLayout.vue';

type Status = 'awaiting_fulfilment' | 'pending_payment' | 'processing' | 'shipped' | 'delivered' | 'cancelled';
type Queue = 'requested' | 'approved';
interface Order extends Progress {
    token?: string | null;
    canCancel?: boolean;
    reference: string;
    status: Status;
    placed: string;
    address: string | null;
    lines: { sku: string; title: string; price: number; qty: number }[];
    goods: number;
    shipping: number;
    total: number;
}

const props = defineProps<{
    dashboard: boolean;
    shop: string;
    lowStockCount?: number;
    canAdjustStock?: boolean;
    canViewProducts: boolean;
    orders: Order[];
    counts: Partial<Record<Status, number>>;
    returnCounts?: Partial<Record<Queue, number>>;
    filters: { returns?: Queue; status?: Status; from?: string; to?: string };
    previous: string | null;
    next: string | null;
}>();
const { t, locale, formatMoney, formatNumber } = useI18n();
const statuses: Status[] = ['awaiting_fulfilment', 'processing', 'shipped', 'delivered', 'pending_payment', 'cancelled'];
const labels = {
    processing: () => t('fulfil.processing'),
    delivered: () => t('delivery.delivered'),
    shipped: () => t('fulfil.shipped'),
    awaiting_fulfilment: () => t('seller.ready'),
    pending_payment: () => t('seller.pending'),
    cancelled: () => t('seller.cancelled'),
};
const money = (amount: number) => formatMoney({ amount, currency: 'MYR' });
const placed = (iso: string) => new Date(iso).toLocaleString(locale.value, {
    dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Kuala_Lumpur',
});
const queues = computed(() => (['requested', 'approved'] as const).filter(key => props.returnCounts?.[key] !== undefined));
const form = useForm({ returns: props.filters.returns ?? '', status: props.filters.status ?? '', from: props.filters.from ?? '', to: props.filters.to ?? '' });
function filter() {
    form.get(sessionPath(locale.value, 'vendor/orders'), { preserveState: 'errors' });
}
</script>

<template>
    <Head :title="t(dashboard ? 'vendor.nav.dashboard' : 'vendor.nav.orders')" />
    <VendorLayout :current="dashboard ? 'dashboard' : 'orders'" :stock="canAdjustStock" :products="canViewProducts">
        <div class="mx-auto max-w-6xl space-y-7">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    <p class="mb-2 break-words text-sm font-semibold text-accent" dir="auto">{{ shop }}</p>
                    <h1 class="font-[family-name:var(--nx-font-display)] text-4xl sm:text-5xl">{{ t(dashboard ? 'vendor.nav.dashboard' : 'vendor.nav.orders') }}</h1>
                </div>
                <span class="text-sm text-fg-muted">{{ t('seller.time') }}</span>
            </header>
            <Link v-if="dashboard && canAdjustStock && lowStockCount != null"
                :href="sessionPath(locale, 'vendor/stock') + '?availability=low'"
                class="flex items-center justify-between gap-3 rounded-xl border border-border-subtle bg-surface p-4 hover:border-accent">
                <span class="font-medium">{{ t('vendor.alerts.dashboard') }}</span>
                <strong class="text-2xl tabular-nums">{{ formatNumber(lowStockCount) }}</strong>
            </Link>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
                <Link v-for="status in statuses" :key="status" :href="sessionPath(locale, 'vendor/orders') + '?status=' + status"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border p-5 sm:flex-col sm:items-start"
                    :class="(dashboard && status === 'awaiting_fulfilment') || filters.status === status
                        ? 'border-accent bg-accent text-on-accent' : 'border-border-subtle bg-surface hover:border-accent'">
                    <span class="text-sm font-medium">{{ labels[status]() }}</span>
                    <span class="text-3xl font-semibold tabular-nums">{{ formatNumber(counts[status] ?? 0) }}</span>
                </Link>
            </div>
            <section v-if="queues.length" class="flex flex-wrap items-center gap-3" aria-labelledby="return-orders">
                <h2 id="return-orders" class="me-2 font-semibold">{{ t('returns.orders') }}</h2>
                <Link v-for="queue in queues" :key="queue"
                    :href="sessionPath(locale, 'vendor/orders') + '?returns=' + queue"
                    :aria-current="filters.returns === queue ? 'page' : undefined"
                    class="flex min-h-11 items-center gap-3 rounded-full border px-4 text-sm font-medium"
                    :class="filters.returns === queue ? 'border-accent bg-accent text-on-accent' : 'border-border-subtle bg-surface hover:border-accent'">
                    {{ queue === 'requested' ? t('returns.reviewQueue') : t('returns.receiptQueue') }}
                    <span class="font-semibold tabular-nums">{{ formatNumber(returnCounts?.[queue] ?? 0) }}</span>
                </Link>
            </section>
            <form v-if="!dashboard" class="flex flex-wrap items-end gap-3 rounded-2xl border border-border-subtle bg-surface p-4" @submit.prevent="filter">
                <label v-if="!filters.returns" class="grid grow gap-1 text-sm">{{ t('seller.status') }}
                    <select v-model="form.status" class="min-h-11 rounded-lg border border-border-subtle bg-surface px-3">
                        <option value="">{{ t('seller.all') }}</option>
                        <option v-for="status in statuses" :key="status" :value="status">{{ labels[status]() }}</option>
                    </select>
                </label>
                <label class="grid grow gap-1 text-sm">{{ t('seller.from') }}
                    <input v-model="form.from" type="date" :max="form.to || undefined" class="min-h-11 rounded-lg border border-border-subtle bg-surface px-3" />
                </label>
                <label class="grid grow gap-1 text-sm">{{ t('seller.to') }}
                    <input v-model="form.to" type="date" :min="form.from || undefined" class="min-h-11 rounded-lg border border-border-subtle bg-surface px-3" />
                </label>
                <button class="min-h-11 rounded-full bg-accent px-5 font-semibold text-on-accent" :disabled="form.processing">{{ t('seller.apply') }}</button>
                <Link class="p-3 text-sm underline" :href="sessionPath(locale, 'vendor/orders')">{{ t('seller.reset') }}</Link>
                <p v-if="form.errors.from || form.errors.to || form.errors.status" class="w-full" role="alert">{{ t('seller.invalid') }}</p>
            </form>
            <section class="overflow-hidden rounded-2xl border border-border-subtle bg-surface">
                <div class="flex flex-wrap items-center justify-between gap-3 p-5">
                    <h2 class="text-xl font-semibold">{{ t(dashboard ? 'seller.latest' : 'seller.results') }}</h2>
                    <Link v-if="dashboard" class="font-semibold text-accent underline" :href="sessionPath(locale, 'vendor/orders')">{{ t('seller.view') }}</Link>
                </div>
                <p v-if="!orders.length" class="px-5 py-12 text-center text-fg-muted">{{ t('seller.empty') }}</p>
                <details v-for="order in orders" :open="!!filters.returns" :key="order.reference" class="border-t border-border-subtle">
                    <summary class="cursor-pointer p-5 hover:bg-subtle">
                        <span class="inline-flex w-[92%] flex-wrap items-center justify-between gap-3 align-middle">
                            <span class="grid gap-1">
                                <bdi class="font-mono font-semibold">#{{ order.reference }}</bdi>
                                <time class="text-sm text-fg-muted" :datetime="order.placed">{{ placed(order.placed) }}</time>
                            </span>
                            <span class="rounded-full bg-subtle px-3 py-1 text-sm font-semibold">{{ labels[order.status]() }}</span>
                            <bdi class="font-semibold">{{ money(order.total) }}</bdi>
                        </span>
                    </summary>
                    <div class="grid gap-5 bg-subtle p-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
                        <div class="min-w-0 space-y-4">
                            <div v-for="line in order.lines" :key="line.sku" class="flex flex-wrap justify-between gap-2">
                                <div class="min-w-0 break-words">
                                    <p dir="auto" class="font-semibold">{{ line.title }}</p>
                                    <bdi class="text-sm text-fg-muted">{{ line.sku }}</bdi>
                                </div>
                                <bdi>{{ formatNumber(line.qty) }} × {{ money(line.price) }}</bdi>
                            </div>
                            <div v-if="order.address">
                                <h3 class="font-semibold">{{ t('storefront.basket.address') }}</h3>
                                <p dir="auto" class="break-words">{{ order.address }}</p>
                            </div>
                        </div>
                        <div class="space-y-2 rounded-xl bg-surface p-4">
                            <p class="flex justify-between gap-3">{{ t('storefront.basket.items') }} <bdi>{{ money(order.goods) }}</bdi></p>
                            <p class="flex justify-between gap-3">{{ t('storefront.basket.shipping') }} <bdi>{{ money(order.shipping) }}</bdi></p>
                            <p class="flex justify-between gap-3 border-t border-border-subtle pt-2 font-semibold">{{ t('storefront.basket.total') }} <bdi>{{ money(order.total) }}</bdi></p>
                        </div>
                    </div>
                    <div v-if="order.events?.length || order.token || order.delivery" class="space-y-4 px-5 pb-5">
                        <StoreProgress :progress="order" vendor :show-returns="!!filters.returns" />
                        <FulfilmentActions v-if="order.token" :key="order.status" :token="order.token" :processing="order.status === 'processing'" :can-cancel="!!order.canCancel" :total="order.total" />
                    </div>
                </details>
            </section>
            <nav v-if="!dashboard && (previous || next)" class="flex gap-5 underline">
                <Link v-if="previous" :href="previous">{{ t('demo.previous') }}</Link>
                <Link v-if="next" :href="next">{{ t('demo.next') }}</Link>
            </nav>
        </div>
    </VendorLayout>
</template>
