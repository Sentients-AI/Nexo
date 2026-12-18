<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';

const props = defineProps<{ uploadHref: string; images: string[]; title: string }>();
const { t } = useI18n();
const picker = ref<HTMLInputElement>();
const upload = useForm<{ image: File | null }>({ image: null });
const deletion = useForm({});
const busy = computed(() => upload.processing || deletion.processing);
const confirm = ref('');
const notice = ref('');

function choose(event: Event) {
    notice.value = '';
    upload.clearErrors();
    upload.image = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (upload.image && upload.image.size > 2 * 1024 * 1024) {
        upload.setError('image', 'invalid');
    }
}

function submit() {
    if (!upload.image || upload.errors.image || busy.value) return;
    notice.value = '';
    upload.post(props.uploadHref, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            upload.reset();
            if (picker.value) picker.value.value = '';
            notice.value = 'vendor.photos.saved';
        },
    });
}

function remove(url: string) {
    if (busy.value || confirm.value !== url) return;
    notice.value = '';
    deletion.delete(url, {
        preserveScroll: true,
        onSuccess: () => {
            confirm.value = '';
            if (upload.errors.image === 'limit') upload.clearErrors();
            notice.value = 'vendor.photos.deleted';
        },
    });
}
</script>

<template>
    <section aria-labelledby="photos-title" class="mt-6 rounded-lg border border-border-subtle bg-surface p-5 sm:p-6">
        <div class="flex items-center justify-between gap-4">
            <h2 id="photos-title" class="text-xl font-semibold">{{ t('vendor.photos.title') }}</h2>
            <bdi dir="ltr" class="text-sm text-fg-muted">{{ images.length }} / 6</bdi>
        </div>
        <p id="photos-help" class="mt-2 text-sm text-fg-muted">{{ t('vendor.photos.help') }}</p>
        <ul v-if="images.length" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="(url, index) in images" :key="url" class="min-w-0">
                <div class="relative">
                    <img :src="url" :alt="title + ' ' + (index + 1)" class="aspect-square w-full rounded-lg bg-subtle object-contain" />
                    <span v-if="index === 0" class="absolute start-2 top-2 rounded-full bg-accent px-3 py-1 text-xs font-semibold text-on-accent">{{ t('vendor.photos.cover') }}</span>
                </div>
                <div v-if="confirm === url" class="mt-2 flex flex-wrap gap-2">
                    <p class="w-full text-sm">{{ t('vendor.photos.confirm') }}</p>
                    <AppButton variant="danger" :loading="deletion.processing" :disabled="upload.processing" @click="remove(url)">{{ t('vendor.photos.remove') }}</AppButton>
                    <AppButton variant="ghost" :disabled="busy" @click="confirm = ''">{{ t('vendor.photos.cancel') }}</AppButton>
                </div>
                <AppButton v-else variant="ghost" :disabled="busy" @click="confirm = url">{{ t('vendor.photos.remove') }}</AppButton>
            </li>
        </ul>
        <p v-if="notice" role="status" class="mt-3 text-sm">{{ t(notice) }}</p>
        <p v-if="images.length >= 6" class="mt-4 text-sm">{{ t('vendor.photos.limit') }}</p>
        <form v-else class="mt-5 grid gap-3 rounded-lg bg-subtle p-4" enctype="multipart/form-data" method="post" @submit.prevent="submit">
            <label for="vendor-image" class="font-semibold">{{ t('vendor.photos.add') }}</label>
            <input id="vendor-image" ref="picker" name="image" type="file" accept="image/jpeg,image/png,image/webp" required
                aria-describedby="photos-help" :aria-invalid="!!upload.errors.image" :disabled="busy" @change="choose"
                class="w-full min-w-0 text-sm file:me-3 file:cursor-pointer file:rounded-md file:border file:border-border file:bg-surface file:px-3 file:py-2" />
            <progress v-if="upload.progress" :aria-label="t('vendor.photos.upload')" :value="upload.progress.percentage" max="100" class="w-full" />
            <p v-if="upload.errors.image" role="alert" class="text-sm text-danger">{{ t(upload.errors.image === 'failed' ? 'vendor.photos.failed' : upload.errors.image === 'limit' ? 'vendor.photos.limit' : 'vendor.photos.invalid') }}</p>
            <AppButton type="submit" class="sm:justify-self-start" :disabled="!upload.image || busy || !!upload.errors.image" :loading="upload.processing">{{ t('vendor.photos.upload') }}</AppButton>
        </form>
    </section>
</template>
