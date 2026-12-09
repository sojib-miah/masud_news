<script setup>
import { Head, Link } from "@inertiajs/vue3";
import {
    ref,
    computed,
    nextTick,
    watch,
    onMounted,
    onBeforeUnmount,
} from "vue";
import { route } from "ziggy-js";

const props = defineProps({
    news: { type: Object, required: true },
    site: { type: Object, required: true },
    ad: { type: Object, default: () => ({}) },
});

// --- State ---
const fontSize = ref(32);
const lineHeight = ref(1.4);
const displayFontSize = ref(32);
const downloading = ref(false);

// --- Refs ---
const cardRef = ref(null);
const titleAreaRef = ref(null);
const titleTextRef = ref(null);
let titleResizeObserver = null;

// --- Computed ---
const titleStyle = computed(() => ({
    fontSize: `${displayFontSize.value}px`,
    lineHeight: lineHeight.value,
}));

const watermarks = Array.from({ length: 20 }, (_, i) => i);

const banglaDate = computed(() => {
    if (!props.news.created_at) return "";
    try {
        const date = new Date(props.news.created_at);
        if (Number.isNaN(date.getTime())) return "";
        return new Intl.DateTimeFormat("bn-BD", {
            day: "2-digit",
            month: "long",
            year: "numeric",
        }).format(date);
    } catch {
        return "";
    }
});

const logoUrl = computed(() => props.site.logo_url || null);

const watermarkStyle = computed(() => {
    if (!logoUrl.value) return {};
    return { backgroundImage: `url("${logoUrl.value}")` };
});

// --- Title Fit Logic ---
async function fitTitle() {
    await nextTick();
    const title = titleTextRef.value;
    const area = titleAreaRef.value;
    if (!title || !area) return;

    let currentSize = fontSize.value;
    title.style.fontSize = `${currentSize}px`;
    title.style.lineHeight = lineHeight.value;

    const availableHeight = Math.max(20, area.clientHeight - 20);

    while (title.scrollHeight > availableHeight && currentSize > 14) {
        currentSize -= 1;
        title.style.fontSize = `${currentSize}px`;
        await nextTick();
    }
    displayFontSize.value = currentSize;
}

watch([fontSize, lineHeight, () => props.news.title], fitTitle);

onMounted(async () => {
    await fitTitle();
    if (window.ResizeObserver && titleAreaRef.value) {
        titleResizeObserver = new ResizeObserver(() => fitTitle());
        titleResizeObserver.observe(titleAreaRef.value);
    }
    window.addEventListener("resize", fitTitle);
});

onBeforeUnmount(() => {
    titleResizeObserver?.disconnect();
    window.removeEventListener("resize", fitTitle);
});

// --- Download Logic ---
async function waitForImages(element) {
    const images = [...element.querySelectorAll("img")];
    await Promise.all(
        images.map((img) => {
            if (img.complete && img.naturalWidth > 0) return Promise.resolve();
            return new Promise((resolve) => {
                img.onload = resolve;
                img.onerror = resolve;
            });
        }),
    );
    if (document.fonts?.ready) await document.fonts.ready;
}

async function downloadPhotocard() {
    if (!cardRef.value) return;
    downloading.value = true;
    try {
        await fitTitle();
        await waitForImages(cardRef.value);

        const html2canvas = (await import("html2canvas-pro")).default;

        const canvas = await html2canvas(cardRef.value, {
            scale: 3,
            useCORS: true,
            allowTaint: false,
            backgroundColor: "#f7f3e8",
            logging: false,
            imageTimeout: 15000,
        });

        const link = document.createElement("a");
        link.download = `photocard-${props.news.slug || props.news.id}.png`;
        link.href = canvas.toDataURL("image/png", 1);
        link.click();
    } catch (error) {
        console.error("Photocard download failed:", error);
        alert("ডাউনলোড ব্যর্থ হয়েছে। আবার চেষ্টা করুন।");
    } finally {
        downloading.value = false;
    }
}
</script>

<template>
    <Head :title="`Photocard — ${news.title}`" />

    <div
        class="min-h-screen bg-[#0f2b25] p-3 sm:p-6 flex flex-col items-center text-white font-['Hind_Siliguri','Noto_Sans_Bengali',sans-serif]"
    >
        <!-- ==================== PAGE HEADER ==================== -->
        <div
            class="w-full max-w-[800px] bg-[#174638] border border-white/10 rounded-lg p-3 sm:p-4 mb-4 sm:mb-6 flex justify-between items-center shadow-lg"
        >
            <div>
                <h1 class="text-xs sm:text-base font-extrabold m-0">
                    Automatic
                    <span class="text-[#f5ca4b]">Photocard</span> System
                    <small
                        class="text-[#b5d4c9] text-[9px] sm:text-[10px] font-normal ml-1"
                        >V 3.0</small
                    >
                </h1>
                <p class="text-[9px] sm:text-[10px] text-[#c4ded4] mt-1 m-0">
                    Bangladesh News Today — News Graphic Generator
                </p>
            </div>
            <div class="text-[#f5ca4b] text-xl sm:text-2xl">
                <i class="fa-solid fa-circle-info"></i>
            </div>
        </div>

        <!-- ==================== PHOTOCARD PREVIEW ==================== -->
        <div class="w-full flex justify-center mb-4 sm:mb-6">
            <div
                ref="cardRef"
                class="relative w-full max-w-[800px] aspect-square overflow-hidden grid grid-rows-[14%_50%_minmax(0,1fr)_10%_10%] bg-[#f7f3e8] text-[#111] rounded-sm shadow-[0_10px_35px_rgba(0,0,0,0.35)]"
            >
                <!-- Paper Texture -->
                <div
                    class="absolute inset-0 -z-30 bg-[#f7f3e8]"
                    style="
                        background-image:
                            radial-gradient(
                                rgba(117, 91, 42, 0.1) 0.6px,
                                transparent 0.6px
                            ),
                            radial-gradient(
                                rgba(117, 91, 42, 0.07) 0.5px,
                                transparent 0.5px
                            );
                        background-size:
                            7px 7px,
                            11px 11px;
                    "
                ></div>

                <!-- Outer Green Border -->
                <div
                    class="absolute inset-0 z-10 border-[4px] sm:border-[6px] border-[#087348] pointer-events-none"
                ></div>

                <!-- Watermark Grid (Background) -->
                <div
                    class="absolute inset-0 z-0 grid grid-cols-4 grid-rows-5 items-center justify-items-center overflow-hidden pointer-events-none opacity-[0.075]"
                >
                    <div
                        v-for="item in watermarks"
                        :key="item"
                        class="w-[85%] h-[48%] bg-center bg-no-repeat bg-contain transform -rotate-8"
                        :style="watermarkStyle"
                    ></div>
                </div>

                <!-- ==================== HEADER ==================== -->
                <div
                    class="relative z-20 flex items-center justify-between px-[5%] pt-[2%] pb-[1%] min-h-0"
                >
                    <!-- Logo -->
                    <div
                        class="w-auto h-auto flex items-center justify-start max-w-[50%]"
                    >
                        <img
                            v-if="logoUrl"
                            :src="logoUrl"
                            :alt="site.name"
                            class="w-full h-full rounded-lg object-contain object-left max-h-[50px] sm:max-h-[80px] block"
                            crossorigin="anonymous"
                            @error="
                                (e) => (e.target.src = '/images/default.jpg')
                            "
                        />
                        <div
                            v-else
                            class="flex items-center gap-2 text-[#087348] font-black text-sm sm:text-lg"
                        >
                            <i class="fa-solid fa-newspaper"></i>
                            <span>{{ site.name }}</span>
                        </div>
                    </div>
                    <!-- Date (Top Right) -->
                    <div
                        class="flex flex-col items-end justify-center text-white text-right mt-4 sm:mt-7 mr-4 sm:mr-10"
                    >
                        <span class="text-[clamp(8px,1.5vw,14px)] font-bold">{{
                            banglaDate
                        }}</span>
                    </div>
                </div>

                <!-- Red Ribbon -->
                <div
                    class="absolute z-10 top-[6%] sm:top-[7%] right-[3%] sm:right-[4%] w-[32%] sm:w-[30%] h-[5%] sm:h-[6%] bg-red-800 opacity-90"
                    style="
                        clip-path: polygon(12% 0, 100% 0, 88% 100%, 0 100%);
                        border-radius: 0 0 30px 0;
                    "
                ></div>

                <!-- ==================== IMAGE AREA ==================== -->
                <div class="relative z-10 min-h-0 px-[4%] sm:px-[5%]">
                    <div
                        class="relative w-full h-full overflow-hidden border-[3px] sm:border-[5px] border-[#b18a0b] bg-[#dceef5]"
                        style="border-radius: 0% 20% 0% 20%"
                    >
                        <img
                            :src="news.image"
                            :alt="news.title"
                            class="absolute inset-0 w-full h-full object-contain block"
                            crossorigin="anonymous"
                            @error="
                                (e) => (e.target.src = '/images/default.jpg')
                            "
                        />

                        <!-- Landscape SVG Overlay -->
                        <div
                            class="absolute z-20 right-0 bottom-0 left-0 h-[24%] pointer-events-none"
                        >
                            <img
                                v-if="logoUrl"
                                :src="logoUrl"
                                class="absolute right-[0%] bottom-[3%] w-[23%] h-[45%] rounded-full object-contain opacity-90"
                                alt=""
                                crossorigin="anonymous"
                                @error="
                                    (e) =>
                                        (e.target.src = '/images/default.jpg')
                                "
                            />
                        </div>
                    </div>
                </div>

                <!-- ==================== TITLE ==================== -->
                <div
                    class="relative z-20 min-h-0 flex flex-col items-center justify-center px-[4%] sm:px-[6%] py-[1%] text-center overflow-hidden"
                    ref="titleAreaRef"
                >
                    <h2
                        ref="titleTextRef"
                        class="block w-full max-h-full m-0 text-[#153d2d] font-black text-center break-words"
                        :style="titleStyle"
                    >
                        {{ news.title }}
                    </h2>
                </div>

                <!-- Social / Ad Bar -->
                <div
                    class="w-full px-[4%] sm:px-[5%] flex items-center justify-between font-bold text-[#222] py-1 z-20 relative gap-1"
                    style="margin-top: -55px"
                >
                    <a
                        href="https://www.youtube.com/@bangladeshnews.today24"
                        target="_blank"
                        class="flex items-center gap-1 text-[8px] sm:text-xs md:text-sm font-bold text-[#cc0000] no-underline hover:underline truncate"
                    >
                        <i
                            class="fa-brands fa-youtube text-[#cc0000] text-xs sm:text-sm"
                        ></i>
                        <span class="truncate">@bangladeshnews.today24</span>
                    </a>
                    <a
                        href="https://bangladeshnews.today/"
                        target="_blank"
                        class="flex items-center gap-1 text-[8px] sm:text-xs md:text-sm font-bold text-[#087348] no-underline hover:underline truncate"
                    >
                        <i
                            class="fa-solid fa-globe text-[#087348] text-xs sm:text-sm"
                        ></i>
                        <span class="truncate">bangladeshnews.today</span>
                    </a>
                    <div
                        class="flex items-center gap-1 text-[8px] sm:text-xs md:text-sm font-bold text-[#087348] truncate"
                    >
                        <i
                            class="fa-solid fa-comment text-[#f5ca4b] text-xs sm:text-sm"
                        ></i>
                        <span class="truncate">বিস্তারিত কমেন্টে</span>
                    </div>
                </div>

                <!-- ==================== AD BANNER ==================== -->
                <div
                    style="margin-top: -50px"
                    class="w-full px-[4%] sm:px-[5%] flex items-center justify-center"
                    v-if="ad?.image"
                >
                    <a
                        :href="ad.url"
                        target="_blank"
                        class="block w-full h-full"
                    >
                        <img
                            :src="ad.image"
                            :alt="ad.url || 'Advertisement'"
                            class="w-full h-full object-contain mt-0 sm:mt-2"
                            loading="lazy"
                            @error="
                                (e) => (e.target.src = '/images/default.jpg')
                            "
                        />
                    </a>
                </div>

                <!-- ==================== FOOTER BANNER (New Red Bar) ==================== -->
                <div
                    v-else
                    class="w-full bg-[#cc0000] flex items-center justify-between px-2 sm:px-4 z-20 relative h-full"
                    style="margin-top: -50px"
                >
                    <div
                        class="text-white font-bold text-[9px] sm:text-sm md:text-base tracking-wide uppercase leading-tight"
                    >
                        আপনার প্রতিষ্ঠানের বিজ্ঞাপন
                    </div>
                    <div
                        class="flex items-center gap-1 text-white text-[9px] sm:text-sm md:text-base font-bold leading-tight"
                    >
                        <i class="fa-brands fa-whatsapp text-xs sm:text-lg"></i>
                        <span>01320991356</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== CONTROLS ==================== -->
        <div
            class="w-full max-w-[800px] bg-[#174638] border border-white/10 rounded-lg p-3 sm:p-5 mb-4 sm:mb-6"
        >
            <div
                class="flex items-center gap-2 sm:gap-2.5 mb-3 sm:mb-5 text-[#f5ca4b]"
            >
                <i class="fa-solid fa-sliders text-sm sm:text-base"></i>
                <h2 class="text-white text-xs sm:text-[15px] font-bold m-0">
                    Photocard Customization
                </h2>
            </div>

            <!-- Font Size Slider -->
            <div class="mb-3 sm:mb-4">
                <div
                    class="flex items-center justify-between mb-1 sm:mb-2 text-[#d7e2ec] text-[10px] sm:text-[13px]"
                >
                    <label>Adjust News Title Font Size</label>
                    <strong class="text-[#f5ca4b]">
                        {{ fontSize }} px
                        <small
                            v-if="displayFontSize < fontSize"
                            class="text-[#a9c94d] text-[8px] sm:text-[11px]"
                            >(Fitted: {{ displayFontSize }}px)</small
                        >
                    </strong>
                </div>
                <input
                    type="range"
                    min="20"
                    max="48"
                    step="1"
                    v-model.number="fontSize"
                    class="w-full h-1.5 rounded bg-[#0f2b25] appearance-none outline-none cursor-pointer accent-[#e9bd38]"
                />
            </div>

            <!-- Line Height Slider -->
            <div class="mb-3 sm:mb-4">
                <div
                    class="flex items-center justify-between mb-1 sm:mb-2 text-[#d7e2ec] text-[10px] sm:text-[13px]"
                >
                    <label>Adjust Title Line Height</label>
                    <strong class="text-[#f5ca4b]">{{
                        lineHeight.toFixed(2)
                    }}</strong>
                </div>
                <input
                    type="range"
                    min="1.1"
                    max="2"
                    step="0.05"
                    v-model.number="lineHeight"
                    class="w-full h-1.5 rounded bg-[#0f2b25] appearance-none outline-none cursor-pointer accent-[#e9bd38]"
                />
            </div>

            <!-- Buttons -->
            <div class="flex flex-col sm:flex-row gap-2 sm:gap-3 mt-4 sm:mt-6">
                <Link
                    :href="route('news.details', news.slug)"
                    class="flex-1 flex items-center justify-center gap-2 h-[40px] sm:h-[45px] bg-[#64748b] text-white text-xs sm:text-sm font-bold rounded-md transition hover:brightness-110 no-underline"
                >
                    <i class="fa-solid fa-arrow-left"></i> Back Post
                </Link>
                <button
                    @click="downloadPhotocard"
                    :disabled="downloading"
                    class="flex-1 flex items-center justify-center gap-2 h-[40px] sm:h-[45px] bg-[#f5ca4b] text-[#123c2c] text-xs sm:text-sm font-bold rounded-md transition hover:brightness-110 disabled:opacity-60 disabled:cursor-not-allowed"
                >
                    <i
                        :class="
                            downloading
                                ? 'fa-solid fa-spinner fa-spin'
                                : 'fa-solid fa-download'
                        "
                    ></i>
                    {{ downloading ? "Downloading..." : "Download PNG" }}
                </button>
            </div>
        </div>

        <!-- ==================== PAGE FOOTER ==================== -->
        <p
            class="text-[#d7e2ec] text-[10px] sm:text-[13px] text-center m-0 px-4"
        >
            © {{ new Date().getFullYear() }}
            <Link
                :href="route('home')"
                class="text-[#f5ca4b] font-bold no-underline hover:underline"
                >Bangladesh News Today</Link
            >
            (All Rights Reserved).
        </p>
    </div>
</template>
