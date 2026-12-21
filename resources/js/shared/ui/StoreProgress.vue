<script setup lang="ts">
import { useI18n } from '@/i18n';

export interface Progress {
    status?: string;
    refund?: number | null;
    events?: {
        status: 'processing' | 'shipped' | 'cancelled';
        carrier: string | null;
        tracking: string | null;
        reason: string | null;
    }[];
}
defineProps<{ progress: Progress }>();
const { t, formatMoney } = useI18n();
const labels = {
    processing: () => t('fulfil.processing'),
    shipped: () => t('fulfil.shipped'),
    cancelled: () => t('seller.cancelled'),
};
</script>

<template>
    <p v-if="progress.status === 'awaiting_fulfilment'" class="text-sm font-semibold text-accent">{{ t('seller.ready') }}</p>
    <ol v-if="progress.events?.length" class="space-y-2 border-s-2 border-accent ps-4 text-sm">
        <li v-for="event in progress.events" :key="event.status" class="space-y-1 break-words">
            <p class="font-semibold">{{ labels[event.status]() }}</p>
            <p v-if="event.tracking"><bdi>{{ event.carrier }}</bdi> · {{ t('fulfil.tracking') }} <bdi class="font-mono">{{ event.tracking }}</bdi></p>
            <p v-if="event.reason" dir="auto">{{ event.reason }}</p>
        </li>
    </ol>
    <p v-if="progress.refund" class="font-semibold text-accent">{{ t('fulfil.refunded') }} <bdi>{{ formatMoney({ amount: progress.refund, currency: 'MYR' }) }}</bdi></p>
</template>
