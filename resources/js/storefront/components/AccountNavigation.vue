<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';

const links = [
    { page: 'profile', label: 'account.profile' },
    { page: 'addresses', label: 'addresses.title' },
    { page: 'wishlist', label: 'wishlist.title' },
    { page: 'following', label: 'following.title' },
] as const;

defineProps<{ current: typeof links[number]['page'] }>();

const { locale, t } = useI18n();
</script>

<template>
    <nav :aria-label="t('account.navigation')">
        <ul class="flex flex-wrap gap-2">
            <li v-for="link in links" :key="link.page">
                <Link
                    :href="sessionPath(locale, link.page)"
                    :aria-current="current === link.page ? 'page' : undefined"
                    class="inline-flex min-h-11 items-center rounded-md border border-border-subtle px-3 text-sm font-medium hover:bg-muted aria-[current=page]:bg-muted aria-[current=page]:font-semibold"
                >
                    {{ t(link.label) }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
