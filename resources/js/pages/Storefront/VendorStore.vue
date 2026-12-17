<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { homePath, sessionPath, useI18n } from '@/i18n';
import AppButton from '@/shared/ui/AppButton.vue';
import StorefrontProductGrid from '@/storefront/components/StorefrontProductGrid.vue';
import StorefrontLayout from '@/storefront/layouts/StorefrontLayout.vue';
import type { Money } from '@/types/money';

defineOptions({ layout: StorefrontLayout });

const props = defineProps<{
    name: string;
    slug?: string;
    products: { title: string; price: Money; href: string }[];
    firstHref: string | null;
    nextHref: string | null;
}>();

const { locale, t } = useI18n();
const page = usePage();
const follow = useForm({ follow: '' });

function submitFollow() {
    const path = sessionPath(locale.value, 'following') + '/stores';
    const token = page.props.storeFollowToken;

    if (token) {
        follow.follow = token;
        follow.delete(path);
    } else if (props.slug) {
        follow.post(path + '/' + encodeURIComponent(props.slug));
    }
}
</script>

<template>
    <Head :title="name" />
    <section class="mx-auto w-full max-w-content px-gutter py-section">
        <Link :href="homePath(locale)" class="text-sm font-medium text-fg-muted underline hover:text-fg">
            {{ t('storefront.home.title') }}
        </Link>
        <div class="mt-5 flex flex-wrap items-center gap-5 rounded-lg bg-subtle p-6 sm:p-9">
            <span aria-hidden="true" class="grid size-16 shrink-0 place-items-center rounded-full bg-accent font-[family-name:var(--nx-font-display)] text-4xl text-on-accent">{{ Array.from(name)[0] }}</span>
            <h1 class="min-w-0 font-[family-name:var(--nx-font-display)] text-4xl leading-tight break-words sm:text-5xl" dir="auto">{{ name }}</h1>
            <div v-if="slug" class="ms-auto flex flex-wrap items-center gap-4">
                <template v-if="page.props.signedIn">
                    <form @submit.prevent="submitFollow">
                        <AppButton type="submit" :loading="follow.processing">
                            {{ page.props.storeFollowToken ? t('following.unfollow') : t('following.follow') }}
                        </AppButton>
                    </form>
                    <Link :href="sessionPath(locale, 'following')" class="inline-flex min-h-11 items-center font-medium underline">
                        {{ t('following.title') }}
                    </Link>
                </template>
                <Link v-else :href="sessionPath(locale, 'login') + '?store=' + encodeURIComponent(slug)" class="inline-flex min-h-12 items-center rounded-full bg-accent px-6 font-semibold text-on-accent hover:bg-accent-hover">
                    {{ t('following.signIn') }}
                </Link>
            </div>
        </div>
        <StorefrontProductGrid :products="products" :first-href="firstHref" :next-href="nextHref" :empty-message="t('storefront.store.empty')" />
    </section>
</template>
