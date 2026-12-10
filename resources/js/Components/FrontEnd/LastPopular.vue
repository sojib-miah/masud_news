<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";

const page = usePage();

// ── Data sources for News ──
const latestNews = computed(() => page.props.sidebarLatest ?? []);
const popularNews = computed(() => page.props.sidebarPopular ?? []);

const activeFilter = ref("latest");
const filteredNews = computed(() =>
    activeFilter.value === "latest" ? latestNews.value : popularNews.value,
);
function setFilter(filter) {
    activeFilter.value = filter;
}

// ── Helpers ──
function imgUrl(path) {
    if (!path || !String(path).trim()) return "/images/default.jpg";
    const p = String(path).trim();
    if (/^https?:\/\//i.test(p)) return p;
    if (p.startsWith("/")) return p;
    return `/storage/${p}`;
}

function truncate(text, words = 9) {
    if (!text) return "";
    const parts = String(text).split(/\s+/);
    return parts.length > words ? parts.slice(0, words).join(" ") + "…" : text;
}

function onImgError(e) {
    e.target.src = "/images/default.jpg";
}
</script>

<template>
    <aside class="lg:col-span-4 flex">
        <div
            class="w-full flex flex-col bg-white rounded-2xl shadow-[0_1px_3px_rgba(15,23,42,0.05),0_8px_24px_rgba(15,23,42,0.06)] overflow-hidden"
        >
            <!-- Tabs -->
            <div
                class="flex gap-1.5 p-2 bg-slate-50 border-b border-slate-200"
                role="tablist"
            >
                <button
                    class="flex-1 flex items-center justify-center gap-1.5 py-2.5 rounded-lg text-[0.82rem] sm:text-sm font-semibold transition-all duration-200"
                    :class="
                        activeFilter === 'latest'
                            ? 'bg-gradient-to-r from-green-600 to-green-500 text-white shadow-md'
                            : 'text-slate-500 hover:text-slate-900 hover:bg-slate-200'
                    "
                    @click="setFilter('latest')"
                >
                    <i class="fa-regular fa-clock"></i>
                    <span>সর্বশেষ</span>
                </button>
                <button
                    class="flex-1 flex items-center justify-center gap-1.5 py-2.5 rounded-lg text-[0.82rem] sm:text-sm font-semibold transition-all duration-200"
                    :class="
                        activeFilter === 'popular'
                            ? 'bg-gradient-to-r from-green-600 to-green-500 text-white shadow-md'
                            : 'text-slate-500 hover:text-slate-900 hover:bg-slate-200'
                    "
                    @click="setFilter('popular')"
                >
                    <i class="fa-solid fa-fire"></i>
                    <span>জনপ্রিয়</span>
                </button>
            </div>

            <!-- News List -->
            <div
                class="flex-1 overflow-y-auto p-2 custom-scroll max-h-[420px] sm:max-h-[380px] lg:max-h-[430px]"
            >
                <transition name="fade-list" mode="out-in">
                    <div :key="activeFilter">
                        <Link
                            v-for="(item, i) in filteredNews.slice(0, 10)"
                            :key="item.id"
                            :href="route('news.details', item.slug)"
                            class="flex items-center gap-3 p-2 rounded-xl no-underline border-b border-dashed border-slate-200 last:border-0 hover:bg-green-50 transition-colors group"
                        >
                            <!-- Rank -->
                            <span
                                class="shrink-0 w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold"
                                :class="{
                                    'bg-gradient-to-br from-amber-400 to-amber-600 text-white shadow-[0_2px_6px_rgba(245,158,11,0.35)]':
                                        i === 0,
                                    'bg-gradient-to-br from-slate-300 to-slate-400 text-white':
                                        i === 1,
                                    'bg-gradient-to-br from-amber-600 to-amber-800 text-white':
                                        i === 2,
                                    'bg-slate-200 text-slate-600': i > 2,
                                }"
                            >
                                {{ i + 1 }}
                            </span>

                            <!-- Thumbnail -->
                            <div
                                class="shrink-0 w-[70px] h-[50px] sm:w-[80px] sm:h-[55px] rounded-md overflow-hidden bg-slate-200"
                            >
                                <img
                                    class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                    :src="imgUrl(item.image)"
                                    :alt="item.title"
                                    loading="lazy"
                                    @error="onImgError"
                                />
                            </div>

                            <!-- Title -->
                            <p
                                class="flex-1 text-[0.84rem] sm:text-[0.88rem] font-medium text-slate-800 leading-snug line-clamp-2 m-0 group-hover:text-green-700 transition-colors"
                            >
                                {{ truncate(item.title, 9) }}
                            </p>
                        </Link>

                        <div
                            v-if="filteredNews.length === 0"
                            class="flex flex-col items-center justify-center py-12 text-slate-400 gap-3"
                        >
                            <i
                                class="fa-regular fa-newspaper text-4xl opacity-50"
                            ></i>
                            <p class="text-sm m-0">কোনো সংবাদ পাওয়া যায়নি।</p>
                        </div>
                    </div>
                </transition>
            </div>
        </div>
    </aside>
</template>

<style scoped>
aside {
    background-color: transparent !important;
}
/* Custom Scrollbar */
.custom-scroll::-webkit-scrollbar {
    width: 6px;
}
.custom-scroll::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scroll::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.custom-scroll::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.custom-scroll {
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 transparent;
}

/* List Transition */
.fade-list-enter-active,
.fade-list-leave-active {
    transition:
        opacity 0.25s ease,
        transform 0.25s ease;
}
.fade-list-enter-from {
    opacity: 0;
    transform: translateY(6px);
}
.fade-list-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}
</style>
