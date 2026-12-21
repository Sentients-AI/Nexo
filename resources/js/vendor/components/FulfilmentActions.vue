<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';

const props = defineProps<{ token: string; processing: boolean; canCancel: boolean; total: number }>();
const { locale, t, formatMoney } = useI18n();
const carrier = ref('');
const tracking = ref('');
const reason = ref('');
const cancelling = ref(false);
const busy = ref(false);
const failed = ref(false);

async function submit() {
    if (busy.value || (cancelling.value && !props.canCancel)) return;
    const token = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='));
    busy.value = true;
    try {
        const action = cancelling.value ? { status: 'cancelled', reason: reason.value }
            : props.processing ? { status: 'shipped', carrier: carrier.value, tracking: tracking.value }
                : { status: 'processing' };
        const response = await fetch(sessionPath(locale.value, 'vendor/orders'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(token?.slice('XSRF-TOKEN='.length) ?? ''),
            },
            body: JSON.stringify({ token: props.token, ...action }),
        });
        if (!response.ok || !(await response.json()).updated) throw new Error('Update failed');
        router.reload();
    } catch {
        failed.value = true;
        busy.value = false;
    }
}
</script>

<template>
    <form class="grid gap-4 border-t border-border-subtle pt-4" @submit.prevent="submit">
        <p class="text-sm text-fg-muted">{{ t('demo.notice') }}</p>
        <template v-if="cancelling">
            <label class="grid gap-2">{{ t('fulfil.reason') }}
                <textarea v-model.trim="reason" required maxlength="500" class="rounded-lg border border-border-subtle bg-surface p-3" />
            </label>
            <p>{{ t('fulfil.refund') }} <bdi>{{ formatMoney({ amount: total, currency: 'MYR' }) }}</bdi></p>
        </template>
        <div v-else-if="processing" class="grid gap-3 sm:grid-cols-2">
            <label class="grid min-w-0 gap-2">{{ t('fulfil.carrier') }}
                <input v-model.trim="carrier" required maxlength="80" class="min-w-0 rounded-lg border border-border-subtle bg-surface p-3" />
            </label>
            <label class="grid min-w-0 gap-2">{{ t('fulfil.tracking') }}
                <input v-model.trim="tracking" required maxlength="100" dir="ltr" class="min-w-0 rounded-lg border border-border-subtle bg-surface p-3" />
            </label>
        </div>
        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="rounded-full bg-accent px-5 py-3 font-semibold text-on-accent disabled:opacity-50"
                :disabled="busy || (cancelling ? !reason : processing && (!carrier || !tracking))">
                {{ t(cancelling ? 'fulfil.confirm' : processing ? 'fulfil.ship' : 'fulfil.start') }}
            </button>
            <button v-if="canCancel" type="button" class="underline" :disabled="busy" @click="cancelling = !cancelling">
                {{ t(cancelling ? 'fulfil.keep' : 'fulfil.cancel') }}
            </button>
        </div>
        <a v-if="failed" role="alert" href="" class="underline">{{ t('fulfil.error') }}</a>
    </form>
</template>
