<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';
import StockThreshold from '@/vendor/components/StockThreshold.vue';
import VendorLayout from '@/vendor/layouts/VendorLayout.vue';

interface Balance { on_hand: number; reserved: number }
interface Item extends Balance { threshold?: number | null; low?: number; variant: string; sku: string; version: number }
interface Movement { created_at: string; kind: string; delta: number; held: number; reason: string | null }
const props = defineProps<{
    shop: string; products: boolean; requestId: string; page: number; more: boolean;
    sku?: string; availability?: string; listPage?: number; movement?: string;
    items?: Item[]; item?: Item; history?: Movement[]; opening?: Balance;
}>();
const { locale, t } = useI18n();
const url = computed(() => sessionPath(locale.value, 'vendor/stock'));
const kinds = ['receive', 'damage', 'correction', 'count'] as const;
const movements = [...kinds, 'reserve', 'consume', 'release', 'restock', 'returned'] as const;
const kind = ref<typeof kinds[number]>('receive');
const quantity = ref('');
const reason = ref('');
const busy = ref(false);
const error = ref<'' | 'floor' | 'stale' | 'failed' | 'invalid'>('');
const current = ref<Balance>();
function link(page: number, variant?: string, movement = props.movement) {
    const params = new URLSearchParams({ page: String(page) });
    if (props.sku) params.set('sku', props.sku);
    if (props.availability) params.set('availability', props.availability);
    if (variant) {
        params.set('variant', variant);
        if (movement) params.set('movement', movement);
        params.set('listPage', String(props.item ? props.listPage ?? 1 : props.page));
    }
    return url.value + '?' + params.toString();
}
const signed = (n: number) => n > 0 ? '+' + n : String(n);

async function submit() {
    if (busy.value || !props.item) return;
    busy.value = true;
    error.value = '';
    current.value = undefined;
    try {
        const cookie = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='));
        const response = await fetch(url.value, {
            method: 'POST',
            headers: {
                Accept: 'application/json', 'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(cookie?.slice('XSRF-TOKEN='.length) ?? ''),
            },
            body: JSON.stringify({
                requestId: props.requestId, variant: props.item.variant, version: props.item.version,
                kind: kind.value, reason: reason.value, quantity: Number(quantity.value),
            }),
        });
        const data = await response.json();
        if (response.ok && Number.isInteger(data.result)) {
            window.location.replace(link(1, props.item.variant, '') + '#history');
            return;
        }
        if (data.error === 'stale' || data.error === 'floor') {
            current.value = data;
            error.value = data.error;
        } else error.value = response.status === 422 ? 'invalid' : 'failed';
    } catch {
        error.value = 'failed';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <Head :title="t('vendor.nav.stock')" />
    <VendorLayout current="stock" stock :products="products">
        <section class="mx-auto grid max-w-4xl gap-5">
            <header>
                <p class="text-sm text-fg-muted">{{ shop }}</p>
                <h1 class="text-3xl font-semibold">{{ t('vendor.nav.stock') }}</h1>
                <p class="mt-1 text-sm">{{ t('demo.notice') }}</p>
            </header>
            <Link v-if="item" class="underline" :href="link(listPage ?? 1)">{{ t('vendor.inventory.results') }}</Link>
            <form v-else :action="url" method="get" role="search" class="flex flex-wrap items-end gap-3 rounded-xl border border-border-subtle bg-surface p-4">
                <label class="grid min-w-0 grow gap-1">
                    {{ t('vendor.inventory.search') }}
                    <input type="search" name="sku" :value="sku" maxlength="100" class="min-w-0 rounded-md border p-2" />
                </label>
                <label class="grid gap-1">
                    {{ t('vendor.inventory.availability') }}
                    <select name="availability" :value="availability ?? ''" class="rounded-md border p-2">
                        <option value="">{{ t('vendor.inventory.back') }}</option>
                        <option value="low">{{ t('vendor.alerts.low') }}</option>
                        <option value="available">{{ t('vendor.inventory.inStock') }}</option>
                        <option value="reserved">{{ t('vendor.inventory.fullyReserved') }}</option>
                        <option value="empty">{{ t('vendor.inventory.soldOut') }}</option>
                    </select>
                </label>
                <button class="rounded-md bg-fg px-5 py-2 font-medium text-surface">{{ t('vendor.inventory.apply') }}</button>
                <Link v-if="sku || availability" :href="url" class="p-2 underline">{{ t('vendor.inventory.reset') }}</Link>
            </form>
            <p v-if="items?.length === 0" role="status">{{ t(sku || availability ? 'vendor.inventory.noMatches' : 'vendor.inventory.empty') }}</p>
            <article v-for="row in item ? [item] : items" :key="row.variant" class="rounded-xl border border-border-subtle bg-surface p-4">
                <h2 class="mb-3 font-semibold">
                    <bdi v-if="item">{{ row.sku }}</bdi>
                    <Link v-else class="underline" :href="link(1, row.variant)"><bdi>{{ row.sku }}</bdi></Link>
                </h2>
                <p v-if="row.on_hand === row.reserved" class="mb-2 text-sm font-medium">
                    {{ t(row.on_hand ? 'vendor.inventory.fullyReserved' : 'vendor.inventory.soldOut') }}
                </p>
                <dl class="grid grid-cols-3 gap-2">
                    <div v-for="key in (['on_hand', 'reserved', 'available'] as const)" :key="key">
                        <dt class="text-sm text-fg-muted">{{ t(`vendor.inventory.${key}`) }}</dt>
                        <dd class="text-xl font-semibold tabular-nums">{{ key === 'available' ? row.on_hand - row.reserved : row[key] }}</dd>
                    </div>
                </dl>
                <p v-if="row.threshold != null" class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                    <strong v-if="row.low" class="rounded-md bg-fg px-2 py-1 text-surface">{{ t('vendor.alerts.low') }}</strong>
                    {{ t('vendor.alerts.threshold') }} · {{ row.threshold }}
                </p>
            </article>
            <template v-if="item">
                <StockThreshold :key="item.variant" :variant="item.variant" :threshold="item.threshold ?? null" />
                <form class="grid gap-4 rounded-xl border border-border-subtle p-4" @submit.prevent="submit">
                    <fieldset :disabled="busy" class="grid gap-4 md:grid-cols-2">
                        <label class="grid gap-1">{{ t('vendor.inventory.type') }}
                            <select v-model="kind" class="rounded-md border p-2">
                                <option v-for="action in kinds" :key="action" :value="action">{{ t(`vendor.inventory.${action}`) }}</option>
                            </select>
                        </label>
                        <label class="grid gap-1">{{ t(kind === 'count' ? 'vendor.inventory.count' : 'vendor.inventory.units') }}
                            <input v-model="quantity" type="number" step="1" required :min="kind === 'correction' ? -4294967295 : kind === 'count' ? 0 : 1" max="4294967295" class="rounded-md border p-2" />
                        </label>
                        <label class="grid gap-1 md:col-span-2">{{ t('vendor.inventory.reason') }}
                            <input v-model="reason" required maxlength="250" class="rounded-md border p-2" />
                        </label>
                        <button :disabled="error === 'stale'" class="w-fit rounded-md bg-fg px-5 py-3 text-surface disabled:opacity-50">{{ t('vendor.inventory.save') }}</button>
                    </fieldset>
                    <div v-if="error" role="alert">
                        {{ t(`vendor.inventory.${error}`) }}
                        <p v-if="current">{{ t('vendor.inventory.on_hand') }} {{ current.on_hand }} · {{ t('vendor.inventory.reserved') }} {{ current.reserved }}</p>
                        <a class="underline" :href="link(1, item.variant)">{{ t('vendor.inventory.reload') }}</a>
                    </div>
                </form>
                <h2 id="history" class="text-xl font-semibold">{{ t('vendor.inventory.history') }}</h2>
                <form :action="url + '#history'" method="get" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="variant" :value="item.variant" />
                    <input type="hidden" name="listPage" :value="listPage ?? 1" />
                    <input v-if="sku" type="hidden" name="sku" :value="sku" />
                    <input v-if="availability" type="hidden" name="availability" :value="availability" />
                    <label class="grid gap-1">
                        {{ t('vendor.inventory.movementType') }}
                        <select name="movement" :value="movement ?? ''" class="rounded-md border p-2">
                            <option value="">{{ t('vendor.inventory.allMovements') }}</option>
                            <option v-for="action in movements" :key="action" :value="action">{{ t(`vendor.inventory.${action}`) }}</option>
                        </select>
                    </label>
                    <button class="rounded-md bg-fg px-5 py-2 font-medium text-surface">{{ t('vendor.inventory.apply') }}</button>
                    <Link v-if="movement" :href="link(1, item.variant, '') + '#history'" class="p-2 underline">{{ t('vendor.inventory.reset') }}</Link>
                </form>
                <p v-if="opening" class="text-sm">{{ t('vendor.inventory.opening') }} · {{ t('vendor.inventory.on_hand') }} {{ opening.on_hand }} · {{ t('vendor.inventory.reserved') }} {{ opening.reserved }}</p>
                <p v-if="!history?.length">{{ t(movement ? 'vendor.inventory.noMovements' : 'vendor.inventory.none') }}</p>
                <ol class="divide-y divide-border-subtle">
                    <li v-for="(entry, i) in history" :key="i" class="grid gap-1 py-3">
                        <strong>{{ t(`vendor.inventory.${entry.kind.startsWith('return-') ? 'returned' : entry.kind}`) }}</strong>
                        <p>{{ t('vendor.inventory.on_hand') }} <bdi>{{ signed(entry.delta) }}</bdi> · {{ t('vendor.inventory.reserved') }} <bdi>{{ signed(entry.held) }}</bdi></p>
                        <p class="break-words">{{ entry.reason ?? t('vendor.inventory.automatic') }}</p>
                        <time class="text-sm text-fg-muted" dir="ltr">{{ entry.created_at }}</time>
                    </li>
                </ol>
            </template>
            <div class="flex gap-5">
                <Link v-if="page > 1" class="underline" :href="link(page - 1, item?.variant) + (item ? '#history' : '')">{{ t('vendor.products.previous') }}</Link>
                <Link v-if="more" class="underline" :href="link(page + 1, item?.variant) + (item ? '#history' : '')">{{ t('vendor.products.next') }}</Link>
            </div>
        </section>
    </VendorLayout>
</template>
