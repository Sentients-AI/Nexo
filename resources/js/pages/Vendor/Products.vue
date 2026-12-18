<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from '@/i18n';
import VendorPhotos from '@/vendor/components/VendorPhotos.vue';
import VendorLayout from '@/vendor/layouts/VendorLayout.vue';

type Status = 'draft' | 'active' | 'inactive';

defineProps<{
    products?: { title: string; href: string; status: Status }[];
    product?: { title: string; description: string; brand: string | null; status: Status };
    uploadHref?: string;
    images?: string[];
    backHref?: string;
    previousHref?: string | null;
    nextHref?: string | null;
}>();

const { t } = useI18n();

function statusLabel(status: Status): string {
    switch (status) {
        case 'draft':
            return t('vendor.products.status.draft');
        case 'active':
            return t('vendor.products.status.active');
        case 'inactive':
            return t('vendor.products.status.inactive');
    }
}
</script>

<template>
    <Head :title="product?.title ?? t('vendor.nav.products')" />
    <VendorLayout current="products">
        <section class="mx-auto max-w-3xl">
            <Link v-if="backHref" :href="backHref" class="text-sm font-medium underline">
                {{ t('vendor.nav.products') }}
            </Link>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight" dir="auto">{{ product?.title ?? t('vendor.nav.products') }}</h1>
            <div v-if="product" class="mt-6 rounded-lg border border-border-subtle bg-surface p-5 sm:p-6">
                <p class="text-sm text-fg-muted">{{ statusLabel(product.status) }}</p>
                <p v-if="product.brand" class="mt-3 font-medium" dir="auto">{{ product.brand }}</p>
                <p v-if="product.description" class="mt-4 whitespace-pre-wrap" dir="auto">{{ product.description }}</p>
            </div>
            <ul v-else-if="products?.length" class="mt-6 overflow-hidden rounded-lg border border-border-subtle bg-surface">
                <li v-for="item in products" :key="item.href" class="border-b border-border-subtle last:border-b-0">
                    <Link :href="item.href" class="flex flex-wrap justify-between gap-3 p-4 hover:bg-muted">
                        <span class="font-medium" dir="auto">{{ item.title }}</span>
                        <span class="text-sm text-fg-muted">{{ statusLabel(item.status) }}</span>
                    </Link>
                </li>
            </ul>
            <p v-else class="mt-6 text-fg-muted">{{ t('vendor.products.empty') }}</p>
            <VendorPhotos v-if="product && uploadHref" :key="uploadHref" :upload-href="uploadHref" :images="images ?? []" :title="product.title" />
            <nav v-if="previousHref || nextHref" :aria-label="t('vendor.products.pagination')" class="mt-6 flex flex-wrap gap-4">
                <Link v-if="previousHref" :href="previousHref" class="underline">{{ t('vendor.products.previous') }}</Link>
                <Link v-if="nextHref" :href="nextHref" class="underline">{{ t('vendor.products.next') }}</Link>
            </nav>
        </section>
    </VendorLayout>
</template>
