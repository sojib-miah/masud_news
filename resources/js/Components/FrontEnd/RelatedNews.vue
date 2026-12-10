<script setup>
import { computed } from "vue";
import { Link, router } from "@inertiajs/vue3";

const props = defineProps({
    // ⬇️ changed from Array → Object (paginator)
    relatedNews: {
        type: Object,
        default: () => ({
            data: [],
            links: [],
            current_page: 1,
            last_page: 1,
            prev_page_url: null,
            next_page_url: null,
        }),
    },
});

const items = computed(() => props.relatedNews?.data ?? []);

function truncate(text, words = 9) {
    if (!text) return "";
    const parts = text.split(" ");
    return parts.length > words
        ? parts.slice(0, words).join(" ") + "..."
        : text;
}

function imgUrl(path, fallback = "/images/default.jpg") {
    if (!path || !String(path).trim()) return fallback;
    const p = String(path).trim();
    if (/^https?:\/\//i.test(p)) return p;
    if (p.startsWith("/")) return p;
    return `/storage/${p}`;
}

function goToPage(url) {
    if (!url) return;
    router.get(
        url,
        {},
        {
            preserveScroll: true,
            preserveState: true,
            only: ["relatedNews"],
        },
    );
}
</script>

<template>
    <div v-if="items.length" class="pt-5 mt-5 border-t border-slate-200">
        <h2
            class="flex items-center gap-2 text-lg font-bold text-slate-900 mb-4"
        >
            <i class="fa-solid fa-newspaper text-green-600 text-base"></i>
            এ বিভাগের আরো সংবাদ
        </h2>

        <div
            class="grid grid-cols-1 min-[480px]:grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4"
        >
            <Link
                v-for="related in items"
                :key="related.id"
                :href="route('news.details', related.slug)"
                class="block rounded-xl overflow-hidden bg-slate-50 border border-slate-200 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 group"
            >
                <div
                    class="relative w-full aspect-[16/10] overflow-hidden bg-slate-200"
                >
                    <img
                        :src="imgUrl(related.image)"
                        :alt="related.title"
                        loading="lazy"
                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                        @error="(e) => (e.target.src = '/images/default.jpg')"
                    />
                    <span
                        class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-black/40 pointer-events-none"
                    ></span>
                </div>
                <p
                    class="px-3 pt-2.5 pb-3 m-0 text-[0.83rem] leading-snug font-semibold text-slate-800 line-clamp-2 group-hover:text-green-600 transition-colors"
                >
                    {{ truncate(related.title, 6) }}
                </p>
            </Link>
        </div>

        <nav
            v-if="relatedNews?.last_page > 1"
            class="mt-6 flex flex-wrap items-center justify-center gap-1.5"
            aria-label="Related news pagination"
        >
            <button
                v-if="relatedNews.prev_page_url"
                type="button"
                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-100"
                @click="goToPage(relatedNews.prev_page_url)"
            >
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>
            <span
                v-else
                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-sm"
            >
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </span>

            <button
                v-for="(link, i) in relatedNews.links"
                :key="i"
                v-show="i !== 0 && i !== relatedNews.links.length - 1"
                type="button"
                :disabled="!link.url"
                class="px-3 py-1.5 min-w-[36px] rounded-lg border text-sm font-semibold transition"
                :class="{
                    'bg-gradient-to-r from-green-600 to-green-700 text-white border-transparent shadow':
                        link.active,
                    'bg-white text-slate-700 border-slate-300 hover:bg-slate-100':
                        !link.active && link.url,
                    'bg-slate-50 text-slate-400 border-slate-200 cursor-not-allowed':
                        !link.url && !link.active,
                }"
                @click="link.url && goToPage(link.url)"
                v-html="link.label"
            ></button>

            <button
                v-if="relatedNews.next_page_url"
                type="button"
                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-100"
                @click="goToPage(relatedNews.next_page_url)"
            >
                <i class="fa-solid fa-chevron-right text-xs"></i>
            </button>
            <span
                v-else
                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-sm"
            >
                <i class="fa-solid fa-chevron-right text-xs"></i>
            </span>
        </nav>
    </div>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
