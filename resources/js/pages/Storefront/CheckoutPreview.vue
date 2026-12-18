<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import { useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import ProductPhotos from '@/storefront/components/ProductPhotos.vue';
import CheckoutLayout from '@/storefront/layouts/CheckoutLayout.vue';

defineOptions({ layout: CheckoutLayout });

const props = defineProps<{
    prices: [number, number];
    quotes: Record<string, { subtotal: number; delivery: number; total: number }>;
}>();
const { t, formatMoney, formatNumber } = useI18n();
const steps = ['cart', 'delivery', 'review'] as const;
type Step = typeof steps[number] | 'done';
const step = ref<Step>('cart');
const heading = ref<HTMLElement>();
const address = ref<'home' | 'office'>('home');
const service = ref('standard');
const locations = { home: '12 Example Lane, 01000 Kangar', office: '8 Sample Road, 50000 Kuala Lumpur' };
const lines = ref([
    { id: '01MA018ZP9A8H5Y7JC7XQWNE0J', shop: 'Paper Moon', key: 'book', count: 1, price: props.prices[0] },
    { id: '01MA01909VRWDE2Z3XDBWWSCN1', shop: 'Clay Garden', key: 'mug', count: 1, price: props.prices[1] },
]);
const active = computed(() => lines.value.filter(line => line.count > 0));
const quote = computed(() => props.quotes[lines.value.map(line => line.count).join('-') + '-' + service.value]);
const money = (amount: number) => formatMoney({ amount, currency: 'MYR' });
const labels = computed<Record<string, string>>(() => ({
    cart: t('storefront.basket.cart'),
    delivery: t('storefront.basket.delivery'),
    review: t('storefront.basket.review'),
    notice: t('storefront.basket.notice'),
    book: t('storefront.basket.book'),
    mug: t('storefront.basket.mug'),
    quantity: t('storefront.basket.quantity'),
    remove: t('storefront.basket.remove'),
    empty: t('storefront.basket.empty'),
    restore: t('storefront.basket.restore'),
    summary: t('storefront.basket.summary'),
    items: t('storefront.basket.items'),
    shipping: t('storefront.basket.shipping'),
    total: t('storefront.basket.total'),
    next: t('storefront.basket.next'),
    address: t('storefront.basket.address'),
    method: t('storefront.basket.method'),
    standard: t('storefront.basket.standard'),
    express: t('storefront.basket.express'),
    check: t('storefront.basket.check'),
    back: t('storefront.basket.back'),
    edit: t('storefront.basket.edit'),
    payment: t('storefront.basket.payment'),
    card: t('storefront.basket.card'),
    finish: t('storefront.basket.finish'),
    done: t('storefront.basket.done'),
    restart: t('storefront.basket.restart'),
    home: t('storefront.basket.home'),
    office: t('storefront.basket.office'),
}));
const label = (key: string) => labels.value[key] ?? key;

async function go(to: Step) {
    step.value = to;
    await nextTick();
    heading.value?.focus();
}

function reset() {
    lines.value.forEach(line => line.count = 1);
    address.value = 'home';
    service.value = 'standard';
    void go('cart');
}
</script>

<template>
    <Head :title="label(step)" />
    <p class="mb-6 rounded-lg bg-surface px-4 py-3 text-sm font-medium text-accent">{{ label('notice') }}</p>
    <ol v-if="step !== 'done'" class="mb-6 flex flex-wrap gap-4 text-sm sm:gap-8">
        <li v-for="(key, i) in steps" :key="key" :aria-current="step === key ? 'step' : undefined"
            class="flex items-center gap-2 text-fg-muted aria-current:font-semibold aria-current:text-accent">
            <span class="grid size-7 place-items-center rounded-full border" :class="{ 'bg-accent text-on-accent': step === key }">{{ formatNumber(i + 1) }}</span>
            {{ label(key) }}
        </li>
    </ol>
    <h1 ref="heading" tabindex="-1" class="mb-6 font-[family-name:var(--nx-font-display)] text-4xl focus:outline-none sm:text-5xl">{{ label(step) }}</h1>
    <div v-if="step === 'done' || !active.length" class="rounded-lg bg-surface p-10 text-center">
        <p class="mb-5">{{ label(step === 'done' ? 'notice' : 'empty') }}</p>
        <AppButton @click="reset">{{ label(step === 'done' ? 'restart' : 'restore') }}</AppButton>
    </div>
    <div v-else-if="quote" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="grid gap-5">
            <template v-if="step === 'delivery'">
                <fieldset v-for="group in ['address', 'method']" :key="group" class="rounded-lg bg-surface p-5">
                    <legend class="sr-only">{{ label(group) }}</legend>
                    <h2 class="mb-4 text-xl font-semibold">{{ label(group) }}</h2>
                    <template v-if="group === 'address'">
                        <label v-for="(location, key) in locations" :key="key" class="choice border border-border has-checked:border-accent">
                            <input v-model="address" type="radio" name="address" :value="key" />
                            <span>{{ label(key) }} <bdi class="block text-sm text-fg-muted">{{ location }}</bdi></span>
                        </label>
                    </template>
                    <template v-else>
                        <label v-for="option in ['standard', 'express']" :key="option" class="choice border border-border has-checked:border-accent">
                            <input v-model="service" type="radio" name="service" :value="option" />
                            {{ label(option) }}
                        </label>
                    </template>
                </fieldset>
            </template>
            <template v-else>
                <article v-for="line in active" :key="line.id" class="rounded-lg bg-surface p-5">
                    <h2 class="mb-4 border-b border-border-subtle pb-3 font-semibold" dir="auto">{{ line.shop }}</h2>
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="w-24 overflow-hidden rounded-lg sm:w-32"><ProductPhotos :public-id="line.id" :title="label(line.key)" /></div>
                        <div class="grid flex-1 gap-2">
                            <h3 class="text-lg font-semibold">{{ label(line.key) }}</h3>
                            <bdi dir="ltr">{{ money(line.price) }}</bdi>
                            <div class="flex flex-wrap items-center gap-3 text-sm">
                                <label class="flex items-center gap-2">{{ label('quantity') }}
                                    <select v-if="step === 'cart'" v-model.number="line.count" class="min-h-11 rounded-md border border-border px-3">
                                        <option v-for="n in 5" :key="n" :value="n">{{ formatNumber(n) }}</option>
                                    </select>
                                    <span v-else>{{ formatNumber(line.count) }}</span>
                                </label>
                                <button v-if="step === 'cart'" type="button" class="min-h-11 text-accent underline" @click="line.count = 0">{{ label('remove') }}</button>
                            </div>
                        </div>
                    </div>
                </article>
                <section v-if="step === 'review'" class="space-y-2 rounded-lg bg-surface p-5">
                    <h2 class="font-semibold">{{ label('delivery') }}</h2>
                    <bdi>{{ locations[address] }}</bdi>
                    <p>{{ label(service) }}</p>
                    <h2 class="pt-3 font-semibold">{{ label('payment') }}</h2>
                    <p>{{ label('card') }}</p>
                </section>
            </template>
        </div>
        <aside class="grid gap-5 rounded-lg bg-surface p-6 lg:sticky lg:top-6">
            <h2 class="text-xl font-semibold">{{ label('summary') }}</h2>
            <dl aria-live="polite" class="grid gap-3">
                <div class="flex justify-between"><dt>{{ label('items') }}</dt><dd dir="ltr">{{ money(quote.subtotal) }}</dd></div>
                <div class="flex justify-between"><dt>{{ label('shipping') }}</dt><dd dir="ltr">{{ money(quote.delivery) }}</dd></div>
                <div class="flex justify-between border-t border-border-subtle pt-4 text-xl font-semibold"><dt>{{ label('total') }}</dt><dd dir="ltr">{{ money(quote.total) }}</dd></div>
            </dl>
            <AppButton v-if="step === 'cart'" @click="go('delivery')">{{ label('next') }}</AppButton>
            <AppButton v-else-if="step === 'delivery'" @click="go('review')">{{ label('check') }}</AppButton>
            <AppButton v-else @click="go('done')">{{ label('finish') }}</AppButton>
            <button v-if="step === 'review'" class="text-accent underline" @click="go('delivery')">{{ label('edit') }}</button>
            <button v-if="step !== 'cart'" class="text-accent underline" @click="go('cart')">{{ label('back') }}</button>
        </aside>
    </div>
</template>

<style scoped>
.choice {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem;
    margin-top: 0.75rem;
    border-radius: 0.75rem;
    cursor: pointer;
}
</style>
