<script setup>
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

const props = defineProps({
    position: { type: Number, required: true },
    width: { type: String, default: "w-full" },
    height: { type: String, default: "h-auto" },
    alt: { type: String, default: "" },
});

const page = usePage();

const ad = computed(() => page.props.ads?.[props.position] ?? null);

// Tailwind JIT — static class map
const widthClass = computed(() => {
    const map = {
        "w-full": "w-full",
        "w-1/2": "w-1/2",
        "w-1/3": "w-1/3",
        "w-2/3": "w-2/3",
        "w-1/4": "w-1/4",
        "w-3/4": "w-3/4",
        "w-auto": "w-auto",
        "w-64": "w-64",
        "w-80": "w-80",
        "w-96": "w-96",
    };
    return map[props.width] || props.width;
});

const heightClass = computed(() => {
    const map = {
        "h-auto": "h-auto",
        "h-10": "h-10",
        "h-16": "h-16",
        "h-20": "h-20",
        "h-24": "h-24",
        "h-32": "h-32",
        "h-40": "h-40",
        "h-48": "h-48",
        "h-56": "h-56",
        "h-64": "h-64",
        "h-72": "h-72",
        "h-80": "h-80",
        "h-96": "h-96",
        "h-full": "h-full",
    };
    return map[props.height] || props.height;
});
</script>

<template>
    <div v-if="ad" :class="[widthClass, heightClass]">
        <a
            v-if="ad.link"
            :href="ad.link"
            target="_blank"
            rel="noopener noreferrer"
            class="block overflow-hidden rounded-xl shadow-md hover:shadow-xl transition-shadow w-full h-full"
        >
            <img
                :src="`/storage/${ad.image}`"
                :alt="ad.title || alt || `Ad ${position}`"
                class="w-full h-full object-cover"
                loading="lazy"
            />
        </a>

        <div
            v-else
            class="block overflow-hidden rounded-xl shadow-md w-full h-full"
        >
            <img
                :src="`/storage/${ad.image}`"
                :alt="ad.title || alt || `Ad ${position}`"
                class="w-full h-full object-cover"
                loading="lazy"
            />
        </div>
    </div>
</template>

<style scoped>
/* <div class="my-6">
            <AdBanner :position="2" />
        </div> */

/* <AdBanner :position="2" width="w-full" height="h-64" />
        <!-- ৩নং ad, sticky -->
        <div class="sticky top-4 mt-4">
            <AdBanner :position="3" width="w-full" height="h-96" />
        </div> */

/* <div>
        <template v-for="(item, i) in newsList" :key="item.id">
            <NewsCard :news="item" />
            <!-- প্রতি ৩টি নিউজের পর ২নং ad -->
            <AdBanner v-if="(i + 1) % 3 === 0" :position="2" class="my-4" />
        </template>
        <!-- পেজের নিচে ৩নং ad -->
        <AdBanner :position="3" class="mt-6" />
    </div> */

/* <aside class="lg:col-span-1 space-y-4">
                <AdBanner :position="2" height="h-64" />
                <AdBanner :position="3" height="h-64" />
            </aside> */
</style>
