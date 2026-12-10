<script setup>
import { computed, ref, watch } from "vue";
import LastPopular from "../LastPopular.vue";

const props = defineProps({
    video: { type: Array, default: () => [] },
    videos: { type: Array, default: () => [] },
});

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
                <LastPopular />
            </div>
        </div>
    </section>
</template>

<style scoped>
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
