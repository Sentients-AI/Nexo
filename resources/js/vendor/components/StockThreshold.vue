<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';

const props = defineProps<{ variant: string; threshold: number | null }>();
const { locale, t } = useI18n();
const expected = ref(props.threshold);
const draft = ref(String(props.threshold ?? ''));
const busy = ref(false);
const status = ref<'' | 'saved' | 'conflict' | 'failed'>('');
const current = ref<number | null>(null);

function refresh() { window.location.reload(); }

async function save() {
    if (busy.value || status.value === 'conflict') return;
    busy.value = true;
    status.value = '';
    try {
        const cookie = document.cookie.split('; ').find(part => part.startsWith('XSRF-TOKEN='));
        const response = await fetch(sessionPath(locale.value, 'vendor/stock') + '/threshold', {
            method: 'POST',
            headers: {
                Accept: 'application/json', 'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(cookie?.slice('XSRF-TOKEN='.length) ?? ''),
            },
            body: JSON.stringify({
                variant: props.variant, expected: expected.value,
                threshold: draft.value === '' ? null : Number(draft.value),
            }),
        });
        const result = await response.json();
        if (response.status === 409 && result.conflict) {
            current.value = result.threshold;
            status.value = 'conflict';
        } else if (response.ok && result.conflict === false) {
            expected.value = result.threshold;
            status.value = 'saved';
            router.reload({ only: ['item'] });
        } else status.value = 'failed';
    } catch {
        status.value = 'failed';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <form class="grid gap-3 rounded-xl border border-border-subtle bg-surface p-4" @submit.prevent="save">
        <label class="grid gap-1 font-semibold">
            {{ t('vendor.alerts.threshold') }}
            <span class="text-sm font-normal text-fg-muted">{{ t('vendor.alerts.help') }}</span>
            <input v-model="draft" @input="status = ''" name="threshold" type="text" inputmode="numeric" pattern="[0-9]{1,10}"
                :disabled="busy || status === 'conflict'" class="w-36 rounded-md border p-2" />
        </label>
        <button :disabled="busy || status === 'conflict'" class="w-fit rounded-md bg-fg px-4 py-2 font-medium text-surface disabled:opacity-50">
            {{ t('vendor.alerts.save') }}
        </button>
        <p role="status">
            <template v-if="status === 'conflict'">
                {{ t('vendor.alerts.conflict') }} {{ current ?? t('vendor.alerts.off') }}
                <button type="button" class="underline" @click="refresh()">{{ t('vendor.inventory.reload') }}</button>
            </template>
            <template v-else-if="status">{{ t(`vendor.alerts.${status}`) }}</template>
        </p>
    </form>
</template>
