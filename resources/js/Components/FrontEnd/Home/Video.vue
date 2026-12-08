<script setup>
import { usePage, Link } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { route } from "ziggy-js";

const props = defineProps({
    video: { type: Array, default: () => [] }, // Featured Video
    videos: { type: Array, default: () => [] }, // Latest 10 Videos
});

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

// ── Featured Video ──
const currentVideo = computed(() => props.video?.[0] ?? null);

function extractYoutubeId(url) {
    if (!url) return null;
    const regExp =
        /(?:youtube\.com\/(?:watch\?v=|embed\/|v\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/;
    const match = String(url).match(regExp);
    return match ? match[1] : null;
}

const videoEmbedUrl = computed(() => {
    const id = extractYoutubeId(currentVideo.value?.link);
    return id ? `https://www.youtube.com/embed/${id}` : null;
});

// High quality thumbnail for featured video
const youtubeThumbnail = computed(() => {
    const id = extractYoutubeId(currentVideo.value?.link);
    return id
        ? `https://i.ytimg.com/vi/${id}/hqdefault.jpg`
        : "/images/default.jpg";
});

const isVideoLoaded = ref(false);
watch(currentVideo, () => (isVideoLoaded.value = false));

// ── Latest Videos List (Middle Section) ──
const latestVideoList = computed(() => {
    return props.videos?.slice(0, 10) ?? [];
});

function getVideoThumb(link) {
    const id = extractYoutubeId(link);
    return id
        ? `https://i.ytimg.com/vi/${id}/mqdefault.jpg`
        : "/images/default.jpg";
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
    <section
        class="py-5 sm:py-7 lg:py-8 bg-gradient-to-b from-slate-50 to-slate-100 font-robo"
    >
        <div class="container mx-auto px-3 sm:px-4 lg:px-6">
            <!-- 3 Column Grid -->
            <div
                class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 lg:gap-6"
            >
                <!-- ============================================================
                     1. LEFT: FEATURED VIDEO (Full Height & Width)
                     ============================================================ -->
                <div class="lg:col-span-4 flex">
                    <article
                        class="relative w-full flex flex-col bg-white rounded-2xl shadow-[0_1px_3px_rgba(15,23,42,0.05),0_8px_24px_rgba(15,23,42,0.06)] overflow-hidden group"
                    >
                        <!-- Video Area (Takes full remaining height if text is absolute) -->
                        <div
                            class="relative w-full h-[250px] sm:h-[300px] lg:h-full min-h-[350px] bg-black"
                        >
                            <iframe
                                v-if="videoEmbedUrl && isVideoLoaded"
                                class="absolute inset-0 w-full h-full border-0 z-20"
                                :src="`${videoEmbedUrl}?autoplay=1&rel=0`"
                                :title="currentVideo?.title || 'ভিডিও সংবাদ'"
                                allow="
                                    accelerometer;
                                    autoplay;
                                    clipboard-write;
                                    encrypted-media;
                                    gyroscope;
                                    picture-in-picture;
                                    web-share;
                                "
                                allowfullscreen
                                loading="lazy"
                            ></iframe>

                            <button
                                v-else-if="videoEmbedUrl"
                                type="button"
                                class="absolute inset-0 w-full h-full p-0 border-0 bg-black cursor-pointer overflow-hidden z-10"
                                aria-label="ভিডিও চালু করুন"
                                @click="isVideoLoaded = true"
                            >
                                <img
                                    :src="youtubeThumbnail"
                                    alt=""
                                    class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105"
                                    loading="lazy"
                                    @error="onImgError"
                                />

                                <!-- Gradient Overlay (Darkens bottom for text readability) -->
                                <span
                                    class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/30 to-black/10 pointer-events-none"
                                ></span>

                                <!-- Centered Play Button -->
                                <span
                                    class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-rose-600/90 backdrop-blur-sm text-white flex items-center justify-center text-2xl shadow-[0_0_30px_rgba(225,29,72,0.8)] group-hover:scale-110 transition-transform duration-300"
                                >
                                    <i class="fa-solid fa-play pl-1.5"></i>
                                </span>
                            </button>

                            <div
                                v-else
                                class="absolute inset-0 flex flex-col items-center justify-center bg-slate-900 text-slate-400 gap-2 z-10"
                            >
                                <i
                                    class="fa-solid fa-clapperboard text-4xl"
                                ></i>
                                <p class="text-sm">কোনো ভিডিও নেই</p>
                            </div>

                            <!-- Badge (Top Left) -->
                            <div
                                class="absolute top-4 left-4 z-20 inline-flex items-center gap-1.5 px-3 py-1.5 bg-black/60 backdrop-blur-md text-white text-[0.7rem] sm:text-xs font-bold tracking-wider rounded-full shadow-lg border border-white/10"
                            >
                                <span class="relative flex h-2 w-2">
                                    <span
                                        class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"
                                    ></span>
                                    <span
                                        class="relative inline-flex rounded-full h-2 w-2 bg-red-500"
                                    ></span>
                                </span>
                                ফিচার্ড ভিডিও
                            </div>

                            <!-- Title (Absolute Bottom Left) -->
                            <div
                                v-if="currentVideo?.title"
                                class="absolute bottom-0 left-0 w-full p-4 sm:p-5 z-20 pointer-events-none"
                            >
                                <h3
                                    class="text-white font-bold text-base sm:text-lg leading-snug drop-shadow-md line-clamp-2"
                                >
                                    {{ currentVideo.title }}
                                </h3>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- ============================================================
                     2. MIDDLE: LATEST 10 VIDEOS
                     ============================================================ -->
                <div class="lg:col-span-4 flex">
                    <div
                        class="w-full flex flex-col bg-white rounded-2xl shadow-[0_1px_3px_rgba(15,23,42,0.05),0_8px_24px_rgba(15,23,42,0.06)] overflow-hidden"
                    >
                        <div class="p-4 bg-slate-50 border-b border-slate-200">
                            <h3
                                class="text-base sm:text-lg font-bold text-slate-800 flex items-center m-0"
                            >
                                <i
                                    class="fa-solid fa-video text-green-600 mr-2"
                                ></i>
                                সর্বশেষ ভিডিও
                            </h3>
                        </div>

                        <div
                            class="flex-1 overflow-y-auto p-2 custom-scroll max-h-[420px] sm:max-h-[380px] lg:max-h-[430px]"
                        >
                            <a
                                v-for="vid in latestVideoList"
                                :key="vid.id"
                                :href="vid.link"
                                target="_blank"
                                rel="noopener"
                                class="flex items-center gap-3 p-2 rounded-xl no-underline border-b border-dashed border-slate-200 last:border-0 hover:bg-green-50 transition-colors group"
                            >
                                <!-- Thumbnail Box with Play Button -->
                                <div
                                    class="relative w-[110px] h-[70px] sm:w-[130px] sm:h-[80px] shrink-0 bg-slate-200 rounded-lg overflow-hidden"
                                >
                                    <img
                                        :src="getVideoThumb(vid.link)"
                                        alt="thumb"
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                        @error="onImgError"
                                    />

                                    <!-- Play Button Perfectly Centered -->
                                    <div
                                        class="absolute inset-0 bg-black/10 group-hover:bg-black/20 transition-colors flex items-center justify-center pointer-events-none"
                                    >
                                        <div
                                            class="w-8 h-8 sm:w-9 sm:h-9 bg-rose-600 rounded-full flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-300"
                                        >
                                            <i
                                                class="fa-solid fa-play text-white text-[11px] sm:text-[13px] ml-0.5"
                                            ></i>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <p
                                        class="text-[0.85rem] sm:text-[0.9rem] font-bold text-slate-800 mb-1 leading-snug line-clamp-2 group-hover:text-green-700 transition-colors"
                                    >
                                        {{ vid.title || "ভিডিও শিরোনাম নেই" }}
                                    </p>
                                    <span
                                        class="text-[0.7rem] text-slate-500 flex items-center font-medium"
                                    >
                                        <i
                                            class="fa-solid fa-circle-play text-green-500 mr-1.5"
                                        ></i>
                                        ভিডিও নিউজ
                                    </span>
                                </div>
                            </a>

                            <!-- Empty State -->
                            <div
                                v-if="latestVideoList.length === 0"
                                class="flex flex-col items-center justify-center py-12 text-slate-400 gap-3"
                            >
                                <i
                                    class="fa-solid fa-video-slash text-4xl opacity-50"
                                ></i>
                                <p class="text-sm m-0">
                                    কোনো ভিডিও পাওয়া যায়নি।
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================================================
                     3. RIGHT: NEWS SIDEBAR
                     ============================================================ -->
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
                                        v-for="(item, i) in filteredNews.slice(
                                            0,
                                            10,
                                        )"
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
                                                'bg-slate-200 text-slate-600':
                                                    i > 2,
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
                                        <p class="text-sm m-0">
                                            কোনো সংবাদ পাওয়া যায়নি।
                                        </p>
                                    </div>
                                </div>
                            </transition>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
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
