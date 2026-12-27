<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { sessionPath, useI18n } from '@/i18n';
import VendorLayout from '@/vendor/layouts/VendorLayout.vue';

const zones = ['peninsular', 'east_malaysia'] as const;
type Zone = typeof zones[number];
const props = defineProps<{ name: string; token: string; values: Record<Zone | 'threshold', number | null> }>();
const { locale, t } = useI18n();
const amount = (value: number | null) => value === null ? '' : (value / 100).toFixed(2);
const enabled = reactive({ peninsular: props.values.peninsular !== null, east_malaysia: props.values.east_malaysia !== null });
const fees = reactive({ peninsular: amount(props.values.peninsular), east_malaysia: amount(props.values.east_malaysia) });
const threshold = ref(amount(props.values.threshold));
const available = computed(() => enabled.peninsular || enabled.east_malaysia);
const revision = ref(props.token);
const busy = ref(false);
const outcome = ref<'' | 'saved' | 'stale' | 'invalid' | 'failed'>('');

async function save() {
    if (busy.value) return;
    busy.value = true;
    outcome.value = '';
    try {
        const cookie = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='));
        const response = await fetch(sessionPath(locale.value, 'vendor/shipping'), {
            method: 'POST',
            headers: {
                Accept: 'application/json', 'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(cookie?.slice('XSRF-TOKEN='.length) ?? ''),
            },
            body: JSON.stringify({
                token: revision.value,
                peninsular: enabled.peninsular ? fees.peninsular : null,
                east_malaysia: enabled.east_malaysia ? fees.east_malaysia : null,
                threshold: available.value && threshold.value ? threshold.value : null,
            }),
        });
        if (!response.ok) {
            outcome.value = response.status === 409 ? 'stale' : response.status === 422 ? 'invalid' : 'failed';
            return;
        }
        const result = await response.json();
        if (!result.token) throw new Error();
        revision.value = result.token;
        if (!available.value) threshold.value = '';
        outcome.value = 'saved';
    } catch {
        outcome.value = 'failed';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <Head :title="t('vendor.shipping.title')" />
    <VendorLayout current="settings" products>
        <form class="grid max-w-2xl gap-5" @submit.prevent="save" @input="outcome = ''">
            <header>
                <p class="text-sm text-fg-muted">{{ name }}</p>
                <h1 class="text-2xl font-semibold">{{ t('vendor.shipping.title') }}</h1>
                <p class="mt-2 text-sm">{{ t('vendor.shipping.help') }}</p>
            </header>
            <fieldset :disabled="busy" class="grid gap-4">
                <div v-for="zone in zones" :key="zone" class="grid gap-3 rounded-xl border border-border-subtle bg-surface p-4">
                    <label class="flex items-center gap-3 font-medium">
                        <input v-model="enabled[zone]" type="checkbox" class="size-5" />
                        {{ t(`vendor.shipping.${zone}`) }}
                    </label>
                    <label v-if="enabled[zone]" class="flex flex-wrap items-center justify-between gap-2">
                        {{ t('vendor.shipping.fee') }} (RM)
                        <input v-model="fees[zone]" :name="zone" dir="ltr" inputmode="decimal" required
                            pattern="[0-9]{1,8}([.][0-9]{1,2})?" class="w-40 rounded-md border p-2" />
                    </label>
                </div>
                <label v-if="available" class="grid gap-2">
                    {{ t('vendor.shipping.threshold') }} (RM)
                    <input v-model="threshold" name="threshold" dir="ltr" inputmode="decimal"
                        pattern="[0-9]{1,8}([.][0-9]{1,2})?" class="w-40 rounded-md border p-2" />
                    <span class="text-sm text-fg-muted">{{ t('vendor.shipping.optional') }}</span>
                </label>
                <p v-else role="alert" class="rounded-md border p-3 font-medium">{{ t('vendor.shipping.warning') }}</p>
                <button class="w-fit rounded-md bg-fg px-5 py-3 font-medium text-surface disabled:opacity-50">
                    {{ t('vendor.shipping.save') }}
                </button>
            </fieldset>
            <p role="status" aria-live="polite">{{ outcome ? t(`vendor.shipping.${outcome}`) : '' }}</p>
        </form>
    </VendorLayout>
</template>
