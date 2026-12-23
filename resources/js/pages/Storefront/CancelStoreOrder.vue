<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import { submitDemo } from './demo';

const props = defineProps<{ token: string; shop: string; total: number }>();
const { t, locale, formatMoney } = useI18n();
const confirming = ref(false);
const reason = ref('');
const busy = ref(false);
const failed = ref(false);

async function cancel() {
    if (!confirming.value || !reason.value.trim() || busy.value) return;
    busy.value = true;
    try {
        await submitDemo(sessionPath(locale.value, 'orders') + '/cancel-store', {
            token: props.token, reason: reason.value.trim(),
        });
        router.reload();
    } catch {
        failed.value = true;
        busy.value = false;
    }
}
</script>

<template>
    <button v-if="!confirming" type="button" class="min-h-11 text-sm font-semibold underline" @click="confirming = true">
        {{ t('fulfil.cancel') }} · <bdi>{{ shop }}</bdi>
    </button>
    <form v-else class="space-y-3 rounded-xl border border-border-subtle bg-subtle p-4 text-sm" @submit.prevent="cancel">
        <p class="font-semibold">{{ t('fulfil.cancel') }} · <bdi>{{ shop }}</bdi></p>
        <p>{{ t('fulfil.buyerScope') }}</p>
        <p>{{ t('fulfil.refund') }} <bdi class="font-semibold">{{ formatMoney({ amount: total, currency: 'MYR' }) }}</bdi></p>
        <label class="grid gap-2">{{ t('fulfil.buyerReason') }}
            <textarea v-model="reason" dir="auto" required maxlength="500" :disabled="busy" class="rounded-lg border border-border-subtle bg-surface p-3" />
        </label>
        <a v-if="failed" role="alert" href="" class="block underline">{{ t('fulfil.error') }}</a>
        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" :disabled="busy || failed || !reason.trim()" class="min-h-11 rounded-full bg-accent px-5 py-2 font-semibold text-on-accent disabled:opacity-50">{{ t('fulfil.confirm') }}</button>
            <button type="button" class="min-h-11 underline" :disabled="busy" @click="confirming = false; reason = ''; failed = false">{{ t('fulfil.keep') }}</button>
        </div>
    </form>
</template>
