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
import NexoWordmark from '../components/NexoWordmark.vue';
import CartIndicator from '../components/CartIndicator.vue';

const { locale, t } = useI18n();
const page = usePage<{ stores?: unknown[] }>();
const categoriesHref = computed(() => sessionPath(locale.value, 'categories'));
const isCategoryIndex = computed(() => page.url.split(/[?#]/, 1)[0] === categoriesHref.value);
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <SkipLink />

        <header class="border-b border-border-subtle bg-surface">
            <div class="mx-auto flex min-h-20 max-w-content items-center justify-between gap-6 px-4 sm:px-gutter py-3">
                <nav class="flex items-center gap-8">
                    <Link :href="homePath(locale)" class="inline-flex items-center"><NexoWordmark /></Link>
                    <div class="hidden sm:flex items-center gap-6">
                        <Link
                            :href="categoriesHref"
                            :aria-current="isCategoryIndex ? 'page' : undefined"
                            class="inline-flex items-center text-sm font-medium hover:text-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[--nx-color-focus-ring] focus-visible:ring-offset-1 aria-[current=page]:font-semibold aria-[current=page]:text-accent"
                        >
                            {{ t('storefront.categories.title') }}
                        </Link>
                        <a v-if="page.component === 'Storefront/Home' && page.props.stores?.length" href="#stores" class="inline-flex items-center text-sm font-medium hover:text-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[--nx-color-focus-ring] focus-visible:ring-offset-1">
                            {{ t('storefront.home.stores') }}
                        </a>
                    </div>
                </nav>

                <div class="flex items-center gap-4">
                    <Link
                        v-if="page.props.signedIn"
                        :href="sessionPath(locale, 'logout')"
                        method="post"
                        as="button"
                        class="text-sm font-medium text-fg-muted hover:text-fg"
                    >{{ t('storefront.session.signOut') }}</Link>
                    <Link
                        v-else-if="page.component !== 'Storefront/SignIn'"
                        :href="sessionPath(locale, 'login')"
                        class="inline-flex items-center justify-center rounded-md bg-accent px-4 py-2 text-sm font-semibold text-on-accent hover:bg-accent-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[--nx-color-focus-ring] focus-visible:ring-offset-1"
                    >{{ t('storefront.session.signIn') }}</Link>
                    <Link v-if="page.props.signedIn" class="text-sm font-medium text-fg hover:text-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[--nx-color-focus-ring] focus-visible:ring-offset-1" :href="sessionPath(locale, 'profile')">
                        {{ t('account.profile') }}
                    </Link>
                    <LocaleSwitcher compact />
                    <CartIndicator :count="page.props.cart?.count ?? 0" />
                </div>
            </div>
        </header>

        <main id="main" tabindex="-1" class="flex flex-1 flex-col focus:outline-none">
            <slot />
        </main>

        <ToastRegion />
    </div>
</template>
