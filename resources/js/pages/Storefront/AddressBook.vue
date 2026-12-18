<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import { sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import FormField from '@/shared/ui/FormField.vue';
import SelectInput from '@/shared/ui/SelectInput.vue';
import TextInput from '@/shared/ui/TextInput.vue';
import CustomerPage from '@/storefront/components/CustomerPage.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';

defineOptions({ layout: StorefrontLayout });

type AddressFields = {
    recipient_name: string;
    phone: string;
    line1: string;
    line2: string;
    city: string;
    postcode: string;
    state: string;
    is_default: boolean;
};

type SavedAddress = Omit<AddressFields, 'line2'> & {
    id: string;
    line2: string | null;
    zone_code: 'peninsular' | 'east_malaysia';
};

const props = defineProps<{
    addresses: SavedAddress[];
    states: string[];
    status: 'saved' | 'deleted' | null;
}>();
const { locale, t } = useI18n();
const path = computed(() => sessionPath(locale.value, 'addresses'));
const stateOptions = computed(() => props.states.map((value) => ({ value, label: t(`addresses.states.${value}`) })));

const emptyAddress: AddressFields = {
    recipient_name: '', phone: '', line1: '', line2: '', city: '', postcode: '', state: '', is_default: false,
};
const fields: {
    key: Exclude<keyof AddressFields, 'state' | 'is_default'>;
    label: string;
    autocomplete: string;
    max: number;
}[] = [
    { key: 'recipient_name', label: 'addresses.recipient', autocomplete: 'name', max: 255 },
    { key: 'phone', label: 'addresses.phone', autocomplete: 'tel', max: 32 },
    { key: 'line1', label: 'addresses.line1', autocomplete: 'address-line1', max: 255 },
    { key: 'line2', label: 'addresses.line2', autocomplete: 'address-line2', max: 255 },
    { key: 'city', label: 'addresses.city', autocomplete: 'address-level2', max: 255 },
    { key: 'postcode', label: 'addresses.postcode', autocomplete: 'postal-code', max: 5 },
];
const form = useForm<AddressFields>({ ...emptyAddress });
const removal = useForm({});
const busy = computed(() => form.processing || removal.processing);
const editing = ref(false);
const editId = ref<string | null>(null);
const confirmId = ref<string | null>(null);
const editorHeading = ref<HTMLElement | null>(null);

async function openEditor(address?: SavedAddress) {
    confirmId.value = null;
    form.clearErrors();
    Object.assign(form, emptyAddress);
    if (address) {
        Object.assign(form, {
            recipient_name: address.recipient_name,
            phone: address.phone,
            line1: address.line1,
            line2: address.line2 ?? '',
            city: address.city,
            postcode: address.postcode,
            state: address.state,
            is_default: address.is_default,
        });
    }
    editId.value = address?.id ?? null;
    editing.value = true;
    await nextTick();
    editorHeading.value?.focus();
}

function closeEditor() {
    editing.value = false;
    editId.value = null;
}

function saveAddress() {
    const options = { preserveScroll: true, onSuccess: closeEditor };
    if (editId.value === null) {
        form.post(path.value, options);
    } else {
        form.patch(path.value + '/' + editId.value, options);
    }
}

async function requestDelete(id: string) {
    confirmId.value = id;
    await nextTick();
    document.getElementById('address-delete-prompt-' + id)?.focus();
}

async function cancelDelete(id: string) {
    confirmId.value = null;
    await nextTick();
    document.getElementById('address-delete-button-' + id)?.focus();
}

function deleteAddress(id: string) {
    removal.delete(path.value + '/' + id, {
        preserveScroll: true,
        onSuccess: () => {
            confirmId.value = null;
            if (editId.value === id) closeEditor();
        },
    });
}
</script>

<template>
    <Head :title="t('addresses.title')" />
    <CustomerPage current="addresses" :title="t('addresses.title')">
        <template #actions>
            <AppButton :disabled="busy" @click="openEditor()">{{ t('addresses.add') }}</AppButton>
        </template>

        <p v-if="status" role="status">{{ status === 'saved' ? t('addresses.saved') : t('addresses.deleted') }}</p>

        <div class="grid items-start gap-6" :class="{ 'xl:grid-cols-2': editing && addresses.length > 0 }">
            <div v-if="editing" class="w-full max-w-2xl min-w-0 rounded-lg border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 ref="editorHeading" tabindex="-1" class="mb-4 text-xl font-semibold">
                    {{ editId === null ? t('addresses.add') : t('addresses.edit') }}
                </h2>
                <form class="grid gap-4" @submit.prevent="saveAddress">
                    <FormField
                        v-for="field in fields"
                        :key="field.key"
                        :label="t(field.label)"
                        :error="form.errors[field.key] ? t('addresses.invalid') : ''"
                        :hint="field.key === 'postcode' ? t('addresses.postcodeHint') : ''"
                        :required="field.key !== 'line2'"
                    >
                        <TextInput
                            v-model="form[field.key]"
                            :name="field.key"
                            :type="field.key === 'phone' ? 'tel' : 'text'"
                            :autocomplete="field.autocomplete"
                            :maxlength="field.max"
                            :pattern="field.key === 'postcode' ? '[0-9]{5}' : undefined"
                            :inputmode="field.key === 'postcode' ? 'numeric' : undefined"
                            :dir="field.key === 'postcode' ? 'ltr' : undefined"
                            :disabled="busy"
                        />
                    </FormField>
                    <FormField :label="t('addresses.state')" :error="form.errors.state ? t('addresses.invalid') : ''" required>
                        <SelectInput v-model="form.state" :options="stateOptions" :placeholder="t('addresses.chooseState')" :disabled="busy" />
                    </FormField>
                    <label class="flex items-center gap-3 py-1">
                        <input v-model="form.is_default" name="is_default" type="checkbox" class="size-5" :disabled="busy" />
                        {{ t('addresses.makeDefault') }}
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <AppButton type="submit" :loading="form.processing" :disabled="removal.processing">{{ t('addresses.save') }}</AppButton>
                        <AppButton variant="ghost" :disabled="busy" @click="closeEditor">{{ t('addresses.cancel') }}</AppButton>
                    </div>
                </form>
            </div>

            <p v-if="addresses.length === 0 && !editing" class="min-w-0 rounded-lg border border-border-subtle bg-surface p-5 sm:p-6 text-sm text-fg-muted">
                {{ t('addresses.empty') }}
            </p>
            <ul v-else-if="addresses.length" class="grid gap-4" :class="{ 'md:grid-cols-2': !editing }">
                <li v-for="address in addresses" :key="address.id" class="min-w-0 rounded-lg border border-border-subtle bg-surface p-5 sm:p-6">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-lg font-semibold break-words"><bdi>{{ address.recipient_name }}</bdi></h2>
                        <span v-if="address.is_default" class="rounded-full bg-accent px-3 py-1 text-xs font-semibold text-on-accent">{{ t('addresses.default') }}</span>
                    </div>
                    <div class="mt-3 space-y-1 border-b border-border-subtle pb-4 text-sm break-words">
                        <p><bdi>{{ address.line1 }}</bdi></p>
                        <p v-if="address.line2"><bdi>{{ address.line2 }}</bdi></p>
                        <p><bdi dir="ltr">{{ address.postcode }}</bdi> <bdi>{{ address.city }}</bdi></p>
                        <p>{{ t(`addresses.states.${address.state}`) }}</p>
                        <p><bdi dir="ltr">{{ address.phone }}</bdi></p>
                        <p>{{ t(`addresses.zones.${address.zone_code}`) }}</p>
                    </div>
                    <div v-if="confirmId === address.id" class="mt-4 space-y-2 break-words">
                        <p :id="'address-delete-prompt-' + address.id" tabindex="-1">{{ t('addresses.confirmDelete', { name: address.recipient_name }) }}</p>
                        <div class="flex flex-wrap gap-2">
                            <AppButton variant="danger" :loading="removal.processing" :disabled="form.processing" @click="deleteAddress(address.id)">
                                {{ t('addresses.delete') }}
                            </AppButton>
                            <AppButton variant="ghost" :disabled="busy" @click="cancelDelete(address.id)">{{ t('addresses.cancel') }}</AppButton>
                        </div>
                    </div>
                    <div v-else class="mt-4 flex flex-wrap gap-2">
                        <AppButton variant="secondary" :disabled="busy" @click="openEditor(address)">{{ t('addresses.edit') }}</AppButton>
                        <AppButton :id="'address-delete-button-' + address.id" variant="ghost" :disabled="busy" @click="requestDelete(address.id)">{{ t('addresses.delete') }}</AppButton>
                    </div>
                </li>
            </ul>
        </div>
    </CustomerPage>
</template>
