<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from '@/i18n';
import ProductArt from './ProductArt.vue';
import { productPhotos } from './productPhotos';

const props = defineProps<{ publicId: string | undefined; title: string; gallery?: boolean }>();
const { t } = useI18n();
const selected = ref(0);
const failed = ref<string[]>([]);
const page = usePage<{ productImages?: Record<string, string[]> }>();
const originals = computed(() => page?.props?.productImages?.[props.publicId ?? ''] ?? productPhotos(props.publicId));
const images = computed(() => originals.value.filter((url) => !failed.value.includes(url)));

watch([() => props.publicId, () => page?.props?.productImages?.[props.publicId ?? '']], () => {
    selected.value = 0;
    failed.value = [];
});

function unavailable(url: string) {
    failed.value.push(url);
    selected.value = 0;
}
</script>

<template>
    <ProductArt v-if="!images.length" :title="title" class="aspect-square" :class="{ 'rounded-lg': gallery }" />
    <div v-else class="min-w-0">
        <img
            :src="images[selected]"
            :alt="gallery ? title + ' — ' + t(images[selected] === originals[0] ? 'storefront.product.overview' : 'storefront.product.detail') : ''"
            :loading="gallery ? 'eager' : 'lazy'"
            width="621" height="621"
            class="aspect-square w-full bg-subtle object-contain"
            :class="{ 'rounded-lg': gallery }"
            @error="unavailable(images[selected]!)"
        />
        <div v-if="gallery && images.length > 1" class="mt-4 flex flex-wrap gap-3" role="group" :aria-label="t('storefront.product.photos')">
            <button
                v-for="(url, index) in images" :key="url" type="button"
                :aria-pressed="selected === index"
                :aria-label="t(url === originals[0] ? 'storefront.product.overview' : 'storefront.product.detail') + ' ' + (index + 1)"
                class="size-16 rounded-lg border-2 border-transparent p-0.5 hover:border-border aria-pressed:border-accent sm:size-20"
                @click="selected = index"
            >
                <img :src="url" alt="" class="size-full rounded-md object-cover" @error="unavailable(url)" />
            </button>
        </div>
    </div>
</template>
