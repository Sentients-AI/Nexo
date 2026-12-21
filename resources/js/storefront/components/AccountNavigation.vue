<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { sessionPath, useI18n } from '@/i18n';

const page = usePage();
const links = [
    { page: 'orders', icon: 'M3 6l9-4 9 4v12l-9 4-9-4Z M3 6l9 4 9-4M12 10v12M8 4l9 4', label: 'demo.orders' },
    { page: 'profile', icon: 'M4 21v-2a8 6 0 0 1 16 0v2 M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z', label: 'account.profile' },
    { page: 'addresses', icon: 'M12 22S4 15 4 10a8 8 0 1 1 16 0c0 5-8 12-8 12Z M15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z', label: 'addresses.title' },
    { page: 'wishlist', icon: 'M12 21 3 12C-2 5 7 0 12 6c5-6 14-1 9 6Z', label: 'wishlist.title' },
    { page: 'following', icon: 'M4 11v10h16V11M2 9l3-6h14l3 6a3 3 0 0 1-5 2 3 3 0 0 1-5 0 3 3 0 0 1-5 0 3 3 0 0 1-5-2ZM10 21v-6h4v6', label: 'following.title' },
] as const;

defineProps<{ current: typeof links[number]['page'] }>();

const { locale, t } = useI18n();
</script>

<template>
    <nav :aria-label="t('account.navigation')">
        <p class="mb-4 hidden px-3 font-semibold lg:block">{{ t('account.navigation') }}</p>
        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-1">
            <li v-for="link in links.filter(item => item.page !== 'orders' || page?.props?.canViewOrders || current === 'orders')" :key="link.page">
                <Link
                    :href="sessionPath(locale, link.page)"
                    :aria-current="current === link.page ? 'page' : undefined"
                    class="flex h-full min-h-12 items-center gap-2 rounded-lg bg-subtle px-3 py-2 text-sm font-medium hover:underline aria-[current=page]:bg-accent aria-[current=page]:text-on-accent lg:gap-3 lg:px-4"
                >
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path :d="link.icon" />
                    </svg>
                    <span class="min-w-0 break-words">{{ t(link.label) }}</span>
                </Link>
            </li>
        </ul>
    </nav>
</template>
