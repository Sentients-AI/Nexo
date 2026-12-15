<script setup lang="ts">
// Inertia refreshes the links on each visit. Account pages can provide links
// with a validated shopping destination separately from the hreflang URLs.
// Hidden on pages without localized links.
//
// Plain links rather than a <select>: they work without JavaScript, are
// crawlable, and each carries its own lang and hreflang.
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { LOCALE_NAMES, LOCALES, useI18n, type Locale } from '@/i18n';

const page = usePage<{ languageLinks?: Partial<Record<Locale, string>> | null }>();
const { t, locale } = useI18n();

const links = computed(() =>
    LOCALES.flatMap((code) => {
        const href = (page.props.languageLinks ?? page.props.alternates)?.[code];

        return href ? [{ code, href, name: LOCALE_NAMES[code], current: code === locale.value }] : [];
    }),
);
</script>

<template>
    <nav v-if="links.length > 1" :aria-label="t('ui.layout.language')">
        <ul class="flex flex-wrap items-center gap-1 text-sm">
            <li v-for="link in links" :key="link.code">
                <Link
                    :href="link.href"
                    :lang="link.code"
                    :hreflang="link.code"
                    :aria-current="link.current ? 'page' : undefined"
                    class="inline-flex h-9 items-center rounded-md px-2.5 text-fg-muted transition-colors hover:bg-muted hover:text-fg aria-[current]:font-medium aria-[current]:text-fg"
                >
                    {{ link.name }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
