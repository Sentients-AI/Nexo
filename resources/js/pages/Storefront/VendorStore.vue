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
        <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl" dir="auto">{{ name }}</h1>
        <div v-if="slug" class="mt-4 flex flex-wrap items-center gap-4">
            <template v-if="page.props.signedIn">
                <form @submit.prevent="submitFollow">
                    <AppButton type="submit" variant="secondary" :loading="follow.processing">
                        {{ page.props.storeFollowToken ? t('following.unfollow') : t('following.follow') }}
                    </AppButton>
                </form>
                <Link :href="sessionPath(locale, 'following')" class="inline-flex min-h-11 items-center font-medium underline">
                    {{ t('following.title') }}
                </Link>
            </template>
            <Link v-else :href="sessionPath(locale, 'login') + '?store=' + encodeURIComponent(slug)" class="inline-flex min-h-11 items-center font-medium underline">
                {{ t('following.signIn') }}
            </Link>
        </div>
        <StorefrontProductGrid :products="products" :first-href="firstHref" :next-href="nextHref" :empty-message="t('storefront.store.empty')" />
    </section>
</template>
