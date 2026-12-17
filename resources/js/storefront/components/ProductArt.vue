<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ title: string }>();

// Decorative prints for listings without media. Keep the same print on detail and grid views.
const seed = computed(() => Array.from(props.title).reduce(
    (hash, letter) => (Math.imul(hash, 31) + letter.codePointAt(0)!) >>> 0, 0,
));
const colours = ['#fde19b', '#d7e3ff', '#f8d6ce', '#d9ead6'];
</script>

<template>
    <div aria-hidden="true" class="overflow-hidden text-accent" :style="{ backgroundColor: colours[seed % colours.length] }">
        <svg class="size-full" viewBox="0 0 360 220" preserveAspectRatio="xMidYMid slice" fill="none" stroke="currentColor">
            <g :transform="`rotate(${seed % 90} 180 110)`">
                <ellipse v-for="i in 18" :key="i" cx="180" cy="110" rx="166" :ry="20 + seed % 57"
                    :transform="`rotate(${i * (3 + seed % 9)} 180 110)`" stroke-width="1.5" />
            </g>
            <circle cx="180" cy="110" r="10" fill="currentColor" />
        </svg>
    </div>
</template>
