<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { sessionPath, useI18n } from '@/i18n';

export interface ReturnLine {
    title: string;
    sku: string;
    remaining: number;
    token: string | null;
    history: {
        status: 'requested' | 'approved' | 'rejected' | 'closed';
        qty: number;
        reason: string;
        rejection: string | null;
        received: number;
        resellable: number;
        amount: number;
        token: string | null;
    }[];
}
const props = defineProps<{ line: ReturnLine; vendor?: boolean }>();
const { t, locale, formatMoney } = useI18n();
const busy = ref(false);
const failed = ref(false);
const statuses = {
    requested: () => t('returns.requested'),
    approved: () => t('returns.approved'),
    rejected: () => t('returns.rejected'),
    closed: () => t('returns.closed'),
};

async function submit(event: SubmitEvent, token: string) {
    if (busy.value) return;
    const form = event.currentTarget as HTMLFormElement;
    const data = Object.fromEntries(new FormData(form));
    const status = (event.submitter as HTMLButtonElement | null)?.value;
    if (props.vendor && !status) return;
    busy.value = true;
    failed.value = false;
    try {
        const csrf = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='));
        const response = await fetch(sessionPath(locale.value, props.vendor ? 'vendor/orders' : 'orders') + '/returns', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(csrf?.slice(11) ?? ''),
            },
            body: JSON.stringify({ ...data, token, status }),
        });
        if (!response.ok || !(await response.json()).updated) throw new Error();
        router.reload({ onFinish: () => { busy.value = false; } });
    } catch {
        failed.value = true;
        busy.value = false;
    }
}
</script>

<template>
    <section v-if="line.token || line.history.length" class="space-y-3 rounded-xl border border-border-subtle p-4 text-sm">
        <h5 class="font-semibold"><bdi>{{ line.title }}</bdi> · <bdi>{{ line.sku }}</bdi></h5>
        <div v-for="(item, index) in line.history" :key="index" class="space-y-2 border-s-2 border-accent ps-3">
            <p class="font-semibold">{{ statuses[item.status]() }} · {{ item.qty }}</p>
            <p dir="auto" class="break-words">{{ item.reason }}</p>
            <p v-if="item.rejection" dir="auto" class="break-words">{{ item.rejection }}</p>
            <p v-if="item.status === 'closed'">{{ t('returns.received') }} {{ item.received }} · {{ t('returns.resellable') }} {{ item.resellable }} · <bdi>{{ formatMoney({ amount: item.amount, currency: 'MYR' }) }}</bdi></p>
            <template v-if="item.token && vendor">
                <form v-if="item.status === 'requested'" class="flex flex-wrap items-center gap-3" @submit.prevent="submit($event, item.token)">
                    <button type="submit" value="approved" formnovalidate :disabled="busy" class="rounded-full bg-accent px-4 py-2 text-on-accent">{{ t('returns.approve') }}</button>
                    <label>{{ t('returns.explain') }} <input required name="reason" maxlength="500" class="rounded-lg border p-2"></label>
                    <button type="submit" value="rejected" :disabled="busy" class="underline">{{ t('returns.reject') }}</button>
                </form>
                <form v-else-if="item.status === 'approved'" class="flex flex-wrap items-center gap-3" @submit.prevent="submit($event, item.token)">
                    <label>{{ t('returns.received') }} <input required type="number" min="1" :max="item.qty" name="received" class="w-16 rounded-lg border p-2"></label>
                    <label>{{ t('returns.resellable') }} <input required type="number" min="0" :max="item.qty" name="resellable" class="w-16 rounded-lg border p-2"></label>
                    <button type="submit" value="closed" :disabled="busy" class="rounded-full bg-accent px-4 py-2 text-on-accent">{{ t('returns.receive') }}</button>
                </form>
            </template>
        </div>
        <form v-if="line.token && !vendor" class="flex flex-wrap items-center gap-3" @submit.prevent="submit($event, line.token)">
            <label>{{ t('returns.qty') }} <input type="number" name="qty" required min="1" :max="line.remaining" value="1" class="w-16 rounded-lg border p-2"> / {{ line.remaining }}</label>
            <label class="grow">{{ t('returns.reason') }} <input name="reason" required maxlength="500" class="w-full rounded-lg border p-2"></label>
            <button type="submit" :disabled="busy" class="rounded-full bg-accent px-4 py-2 text-on-accent">{{ t('returns.request') }}</button>
        </form>
        <a v-if="failed" role="alert" href="" class="underline">{{ t('returns.error') }}</a>
    </section>
</template>
