<script setup lang="ts">
// Frame for storefront pages: skip link, header (brand, language switcher,
// cart count) and the toast region. Pages opt in with
// `defineOptions({ layout: StorefrontLayout })`; Inertia keeps the layout
// mounted across visits, so the header and pending toasts survive.
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { homePath, sessionPath, useI18n } from '@/i18n';
import LocaleSwitcher from '@/shared/layout/LocaleSwitcher.vue';
import SkipLink from '@/shared/layout/SkipLink.vue';
import ToastRegion from '@/shared/ui/ToastRegion.vue';
import CartIndicator from '../components/CartIndicator.vue';

const { locale, t } = useI18n();
const page = usePage();
const categoriesHref = computed(() => sessionPath(locale.value, 'categories'));
const isCategoryIndex = computed(() => page.url.split(/[?#]/, 1)[0] === categoriesHref.value);
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <SkipLink />

        <header class="border-b border-border-subtle bg-surface">
            <div class="mx-auto flex min-h-16 max-w-content flex-wrap items-center gap-x-6 gap-y-2 px-gutter py-3">
                <div class="flex items-center gap-4">
                    <Link :href="homePath(locale)" class="text-lg font-semibold tracking-tight text-fg">Nexo</Link>
                    <Link
                        :href="categoriesHref"
                        :aria-current="isCategoryIndex ? 'page' : undefined"
                        class="inline-flex min-h-11 items-center text-sm font-medium hover:underline aria-[current=page]:font-semibold aria-[current=page]:underline"
                    >
                        {{ t('storefront.categories.title') }}
                    </Link>
                </div>

                <div class="ms-auto flex flex-wrap items-center gap-2">
                    <Link
                        v-if="page.props.signedIn"
                        :href="sessionPath(locale, 'logout')"
                        method="post"
                        as="button"
                        class="min-h-11 px-2 text-sm font-medium"
                    >{{ t('storefront.session.signOut') }}</Link>
                    <Link
                        v-else-if="page.component !== 'Storefront/SignIn'"
                        :href="sessionPath(locale, 'login')"
                        class="inline-flex min-h-11 items-center px-2 text-sm font-medium"
                    >{{ t('storefront.session.signIn') }}</Link>
                    <Link v-if="page.props.signedIn" class="px-2 text-sm font-medium underline" :href="sessionPath(locale, 'profile')">
                        {{ t('account.profile') }}
                    </Link>
                    <Link v-if="page.props.needsVerification" class="px-2 text-sm font-medium underline" :href="sessionPath(locale, 'verify-email')">
                        {{ t('account.verify') }}
                    </Link>
                    <LocaleSwitcher />
                    <CartIndicator />
                </div>
            </div>
        </header>

        <main id="main" tabindex="-1" class="flex flex-1 flex-col focus:outline-none">
            <slot />
        </main>

        <ToastRegion />
    </div>
</template>
