<script setup lang="ts">
import { ref } from 'vue';
import { useI18n } from '@/i18n';
import TextInput from '@/shared/ui/TextInput.vue';

defineProps<{ name: string; autocomplete: 'current-password' | 'new-password' }>();
const model = defineModel<string>({ required: true });
const visible = ref(false);
const { t } = useI18n();
</script>

<template>
    <div class="relative">
        <TextInput v-model="model" :name="name" :autocomplete="autocomplete" :type="visible ? 'text' : 'password'" class="pe-12" />
        <button
            type="button"
            class="absolute inset-y-0 end-0 grid w-11 place-items-center rounded-md text-fg-muted hover:text-accent"
            :aria-label="t(visible ? 'account.hidePassword' : 'account.showPassword')"
            @click="visible = !visible"
        >
            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <path d="M2 12Q12 -3 22 12Q12 27 2 12Z" />
                <circle cx="12" cy="12" r="3" />
                <path v-if="visible" d="M3 3L21 21" />
            </svg>
        </button>
    </div>
</template>
