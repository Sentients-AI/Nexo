<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { sessionPath, useI18n } from '@/i18n';

import ReturnLineForm, { type ReturnLine } from './ReturnLineForm.vue';

export interface Progress {
    returnLines?: ReturnLine[];
    returnDeadline?: string;
    status?: string;
    deliveryToken?: string;
    delivery?: { actor: 'buyer' | 'vendor' | 'system'; time: string };
    refund?: number | null;
    autoConfirmAt?: string | null;
    events?: {
        time: string;
        status: 'processing' | 'shipped' | 'cancelled';
        carrier: string | null;
        tracking: string | null;
        reason: string | null;
    }[];
}
const props = defineProps<{ progress: Progress; vendor?: boolean; showReturns?: boolean }>();
const { t, formatMoney, formatDateTime, locale } = useI18n();
const verifying = ref(false);
const busy = ref(false);
const failed = ref(false);
const actors = {
    buyer: () => t('delivery.buyer'),
    vendor: () => t('delivery.vendor'),
    system: () => t('delivery.system'),
};

async function confirmDelivery() {
    if (busy.value || !props.progress.deliveryToken || !verifying.value) return;
    busy.value = true;
    const token = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='));
    try {
        const path = props.vendor ? sessionPath(locale.value, 'vendor/orders') : sessionPath(locale.value, 'orders') + '/delivery';
        const response = await fetch(path, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(token?.slice('XSRF-TOKEN='.length) ?? ''),
            },
            body: JSON.stringify({ token: props.progress.deliveryToken, status: 'delivered' }),
        });
        if (!response.ok || !(await response.json()).updated) throw new Error('Delivery confirmation failed');
        router.reload();
    } catch {
        failed.value = true;
        busy.value = false;
    }
}

const labels = {
    processing: () => t('fulfil.processing'),
    shipped: () => t('fulfil.shipped'),
    cancelled: () => t('seller.cancelled'),
};
</script>

<template>
    <p v-if="progress.status === 'awaiting_fulfilment'" class="text-sm font-semibold text-accent">{{ t('seller.ready') }}</p>
    <section v-if="progress.events?.length" class="space-y-3 rounded-xl border border-border-subtle p-4 text-sm">
        <h4 class="font-semibold">{{ t('fulfil.timeline') }}</h4>
        <ol class="ms-1">
            <li v-for="event in progress.events" :key="event.status"
                class="relative border-s-2 border-border-subtle ps-5 pb-4 break-words last:border-transparent last:pb-0">
                <span aria-hidden="true" class="absolute -start-[7px] top-1 size-3 rounded-full bg-accent"></span>
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <p class="font-semibold">{{ labels[event.status]() }}</p>
                    <time class="text-fg-muted tabular-nums" :datetime="event.time">{{ formatDateTime(event.time) }}</time>
                </div>
                <p v-if="event.tracking" class="mt-1"><bdi>{{ event.carrier }}</bdi> · {{ t('fulfil.tracking') }} <bdi class="font-mono">{{ event.tracking }}</bdi></p>
                <p v-if="event.reason" class="mt-1" dir="auto">{{ event.reason }}</p>
            </li>
        </ol>
        <p v-if="progress.status === 'shipped' && progress.autoConfirmAt && !progress.delivery" class="border-t border-border-subtle pt-3 text-fg-muted">
            {{ t('fulfil.autoAfter') }} <time class="font-medium" :datetime="progress.autoConfirmAt">{{ formatDateTime(progress.autoConfirmAt) }}</time>
        </p>
    </section>
    <p v-if="progress.refund" class="font-semibold text-accent">{{ t('fulfil.refunded') }} <bdi>{{ formatMoney({ amount: progress.refund, currency: 'MYR' }) }}</bdi></p>
    <section v-if="progress.delivery" role="status" class="rounded-xl bg-accent/10 p-4 text-sm">
        <p class="font-semibold">{{ t('delivery.delivered') }}</p>
        <p>{{ actors[progress.delivery.actor]() }} · <time :datetime="progress.delivery.time">{{ formatDateTime(progress.delivery.time) }}</time></p>
    </section>
    <div v-else-if="progress.deliveryToken" class="space-y-3 rounded-xl border border-border-subtle p-4">
        <p v-if="!progress.autoConfirmAt" class="text-sm text-fg-muted">{{ t('delivery.automatic') }}</p>
        <a v-if="failed" href="" role="alert" class="underline">{{ t('delivery.error') }}</a>
        <button v-else-if="!verifying" type="button" class="rounded-full bg-accent px-5 py-3 font-semibold text-on-accent" @click="verifying = true">{{ t('delivery.confirm') }}</button>
        <div v-else class="flex flex-wrap items-center gap-4">
            <p class="font-semibold">{{ t('delivery.question') }}</p>
            <button type="button" :disabled="busy" class="rounded-full bg-accent px-5 py-3 font-semibold text-on-accent" @click="confirmDelivery">{{ t('delivery.yes') }}</button>
            <button type="button" :disabled="busy" class="underline" @click="verifying = false">{{ t('delivery.back') }}</button>
        </div>
    </div>
    <details :open="showReturns" v-if="progress.returnLines?.some(line => line.token || line.history.length)" class="space-y-3">
        <summary class="cursor-pointer font-semibold text-accent">{{ t('returns.title') }}</summary>
        <p v-if="!vendor && progress.returnDeadline" class="text-sm">{{ t('returns.until') }} <time :datetime="progress.returnDeadline">{{ formatDateTime(progress.returnDeadline) }}</time></p>
        <ReturnLineForm v-for="line in progress.returnLines" :key="line.sku" :line="line" :vendor="!!vendor" />
    </details>
</template>
