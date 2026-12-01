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

const fontSize = ref(30);
const lineHeight = ref(1.35);
const displayFontSize = ref(30);

const cardRef = ref(null);
const titleAreaRef = ref(null);
const titleTextRef = ref(null);
const downloading = ref(false);

let titleResizeObserver = null;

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

    return {
        backgroundImage: `url("${logoUrl.value}")`,
    };
});

async function fitTitle() {
    await nextTick();

    const title = titleTextRef.value;
    const area = titleAreaRef.value;

    if (!title || !area) return;

    let currentSize = fontSize.value;

    title.style.fontSize = `${currentSize}px`;
    title.style.lineHeight = lineHeight.value;

    const availableHeight = Math.max(20, area.clientHeight - 24);

    while (title.scrollHeight > availableHeight && currentSize > 12) {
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
        titleResizeObserver = new ResizeObserver(() => {
            fitTitle();
        });

        titleResizeObserver.observe(titleAreaRef.value);
    }

    window.addEventListener("resize", fitTitle);
});

onBeforeUnmount(() => {
    titleResizeObserver?.disconnect();
    window.removeEventListener("resize", fitTitle);
});

async function waitForImages(element) {
    const images = [...element.querySelectorAll("img")];

    await Promise.all(
        images.map((img) => {
            if (img.complete && img.naturalWidth > 0) {
                return Promise.resolve();
            }

            return new Promise((resolve) => {
                img.onload = resolve;
                img.onerror = resolve;
            });
        }),
    );

    if (document.fonts?.ready) {
        await document.fonts.ready;
    }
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

    <div class="photocard-page">
        <div class="page-header">
            <div>
                <h1>
                    Automatic
                    <span class="accent">Photocard</span>
                    System
                    <small>V 3.0</small>
                </h1>

                <p>Bangladesh News Today — News Graphic Generator</p>
            </div>

            <div class="header-icon">
                <i class="fa-solid fa-circle-info"></i>
            </div>
        </div>

        <div class="preview-wrap">
            <div class="photocard" ref="cardRef">
                <div class="paper-texture"></div>

                <div class="outer-border"></div>

                <div class="watermark-layer" aria-hidden="true">
                    <div
                        v-for="item in watermarks"
                        :key="item"
                        class="watermark-item"
                        :style="watermarkStyle"
                    ></div>
                </div>

                <div class="pc-header">
                    <div class="pc-brand">
                        <img
                            v-if="logoUrl"
                            :src="logoUrl"
                            :alt="site.name"
                            class="pc-logo"
                            crossorigin="anonymous"
                            @error="
                                (e) => (e.target.src = '/images/default.jpg')
                            "
                            loading="lazy"
                        />

                        <div v-else class="pc-fallback-logo">
                            <i class="fa-solid fa-newspaper"></i>
                            <span>{{ site.name }}</span>
                        </div>
                    </div>

                    <div class="pc-header-meta">
                        <span class="pc-category">
                            {{ news.category }}
                        </span>

                        <span class="pc-date">
                            {{ banglaDate }}
                        </span>
                    </div>
                </div>

                <div class="header-ribbon"></div>

                <div class="pc-image-area">
                    <div class="pc-image-frame">
                        <img
                            :src="news.image"
                            :alt="news.title"
                            class="pc-image"
                            crossorigin="anonymous"
                            @error="
                                (e) => (e.target.src = '/images/default.jpg')
                            "
                            loading="lazy"
                        />

                        <div class="image-watermark-layer" aria-hidden="true">
                            <div
                                v-for="item in 12"
                                :key="item"
                                class="image-watermark"
                                :style="watermarkStyle"
                            ></div>
                        </div>

                        <div class="image-bottom-landscape">
                            <svg
                                viewBox="0 0 1000 180"
                                preserveAspectRatio="none"
                                xmlns="http://www.w3.org/2000/svg"
                            >
                                <path
                                    d="M0 50 C120 5 180 150 320 115 C470 65 540 95 680 135 C820 175 900 55 1000 65 L1000 180 L0 180 Z"
                                    fill="#8aa900"
                                />

                                <path
                                    d="M0 95 C150 20 260 95 390 105 C550 125 600 160 750 140 C850 125 920 90 1000 100 L1000 180 L0 180 Z"
                                    fill="#a9c94d"
                                    opacity=".9"
                                />
                            </svg>

                            <img
                                v-if="logoUrl"
                                :src="logoUrl"
                                class="landscape-logo"
                                alt=""
                                crossorigin="anonymous"
                                @error="
                                    (e) =>
                                        (e.target.src = '/images/default.jpg')
                                "
                                loading="lazy"
                            />
                        </div>
                    </div>
                </div>

                <div class="pc-title-area" ref="titleAreaRef">
                    <h2 ref="titleTextRef" class="pc-title" :style="titleStyle">
                        {{ news.title }}
                    </h2>

                    <div class="title-decoration">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>

                <div class="pc-social-strip">
                    <div class="social-item youtube-item">
                        <i class="fa-brands fa-youtube"></i>
                        <span>{{
                            site.youtube || "@bangladeshnews.today24"
                        }}</span>
                    </div>

                    <div class="social-item website-item">
                        <i class="fa-solid fa-globe"></i>
                        <span>{{ site.url || "bangladeshnews.today" }}</span>
                    </div>

                    <div class="social-item comment-item">
                        <i class="fa-regular fa-comment-dots"></i>
                        <span>
                            {{ site.comment_text || "বিস্তারিত কমেন্টে" }}
                        </span>
                    </div>
                </div>

                <div class="pc-ad-strip">
                    <div class="ad-message">
                        {{ ad.text || "আপনার প্রতিষ্ঠানের বিজ্ঞাপন দিন" }}
                    </div>

                    <div class="ad-contact">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span>{{ ad.phone || "01320991356" }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="controls">
            <div class="controls-heading">
                <i class="fa-solid fa-sliders"></i>
                <h2>Photocard Customization</h2>
            </div>

            <div class="slider-block">
                <div class="slider-label">
                    <label>Adjust News Title Font Size</label>
                    <strong>
                        {{ fontSize }} px
                        <small v-if="displayFontSize < fontSize">
                            (Fitted: {{ displayFontSize }}px)
                        </small>
                    </strong>
                </div>

                <input
                    type="range"
                    min="20"
                    max="48"
                    step="1"
                    v-model.number="fontSize"
                />
            </div>

            <div class="slider-block">
                <div class="slider-label">
                    <label>Adjust Title Line Height</label>
                    <strong>{{ lineHeight.toFixed(2) }}</strong>
                </div>

                <input
                    type="range"
                    min="1.1"
                    max="2"
                    step="0.05"
                    v-model.number="lineHeight"
                />
            </div>

            <div class="btn-row">
                <Link :href="route('news.details', news.slug)" class="btn-back">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back Post
                </Link>

                <button
                    class="btn-download"
                    :disabled="downloading"
                    @click="downloadPhotocard"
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

        <p class="page-footer">
            © {{ new Date().getFullYear() }}

            <Link :href="route('home')" class="accent">
                Bangladesh News Today
            </Link>

            (All Rights Reserved).
        </p>
    </div>
</template>

<style scoped>
.photocard-page {
    min-height: 100vh;
    padding: 25px 15px 40px;
    display: flex;
    flex-direction: column;
    align-items: center;
    background: #0f2b25;
    color: white;
    font-family:
        "Hind Siliguri", "Noto Sans Bengali", "SolaimanLipi", sans-serif;
}

.page-header {
    width: 100%;
    max-width: 750px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 15px 18px;
    margin-bottom: 20px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    background: #174638;
}

.page-header h1 {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
}

.page-header .accent,
.page-footer .accent {
    color: #f5ca4b;
}

.page-header small {
    margin-left: 5px;
    color: #b5d4c9;
    font-size: 11px;
    font-weight: 400;
}

.page-header p {
    margin-top: 4px;
    color: #c4ded4;
    font-size: 11px;
}

.header-icon {
    color: #f5ca4b;
    font-size: 22px;
}

.preview-wrap {
    width: 100%;
    display: flex;
    justify-content: center;
    margin-bottom: 22px;
}

.photocard {
    position: relative;
    isolation: isolate;
    width: 100%;
    max-width: 750px;
    aspect-ratio: 1 / 1;
    overflow: hidden;
    display: grid;
    grid-template-rows: 15% 52% minmax(0, 1fr) 8% 10%;
    background: #f7f3e8;
    color: #111;
    border-radius: 2px;
    box-shadow: 0 10px 35px rgba(0, 0, 0, 0.35);
    font-family:
        "Hind Siliguri", "Noto Sans Bengali", "SolaimanLipi", sans-serif;
}

.paper-texture {
    position: absolute;
    z-index: -3;
    inset: 0;
    background-color: #f7f3e8;
    background-image:
        radial-gradient(rgba(117, 91, 42, 0.1) 0.6px, transparent 0.6px),
        radial-gradient(rgba(117, 91, 42, 0.07) 0.5px, transparent 0.5px);
    background-size:
        7px 7px,
        11px 11px;
}

.outer-border {
    position: absolute;
    z-index: 5;
    inset: 0;
    border: 5px solid #087348;
    pointer-events: none;
}

.watermark-layer {
    position: absolute;
    z-index: 3;
    inset: 0;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    grid-template-rows: repeat(5, 1fr);
    align-items: center;
    justify-items: center;
    overflow: hidden;
    pointer-events: none;
}

.watermark-item {
    width: 85%;
    height: 48%;
    background-position: center;
    background-repeat: no-repeat;
    background-size: contain;
    opacity: 0.075;
    transform: rotate(-8deg);
}

.pc-header {
    position: relative;
    z-index: 4;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 4% 6% 2%;
}

.pc-brand {
    width: 48%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: flex-start;
}

.pc-logo {
    display: block;
    width: 100%;
    height: 100%;
    max-height: 80px;
    object-fit: contain;
    object-position: left center;
}

.pc-fallback-logo {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #087348;
    font-size: 18px;
    font-weight: 900;
}

.pc-header-meta {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: center;
    gap: 5px;
    max-width: 48%;
    text-align: right;
    color: #174638;
}

.pc-category {
    display: inline-block;
    border-radius: 3px;
    background: #087348;
    padding: 5px 10px;
    color: white;
    font-size: clamp(11px, 2vw, 17px);
    font-weight: 800;
}

.pc-date {
    color: #334155;
    font-size: clamp(10px, 1.6vw, 14px);
    font-weight: 700;
}

.header-ribbon {
    position: absolute;
    z-index: 2;
    top: 8%;
    right: 4%;
    width: 30%;
    height: 6%;
    border-radius: 0 0 30px 0;
    background: linear-gradient(110deg, #a71926, #e33b31);
    clip-path: polygon(12% 0, 100% 0, 88% 100%, 0 100%);
    opacity: 0.9;
}

.pc-image-area {
    position: relative;
    z-index: 2;
    min-height: 0;
    padding: 0 5%;
}

.pc-image-frame {
    position: relative;
    width: 100%;
    height: 100%;
    overflow: hidden;
    border: 5px solid #b18a0b;
    border-radius: 4% 13% 9% 13%;
    background: #dceef5;
}

.pc-image {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.image-watermark-layer {
    position: absolute;
    z-index: 2;
    inset: 0;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    grid-template-rows: repeat(4, 1fr);
    align-items: center;
    justify-items: center;
    pointer-events: none;
}

.image-watermark {
    width: 82%;
    height: 48%;
    background-position: center;
    background-repeat: no-repeat;
    background-size: contain;
    opacity: 0.14;
    transform: rotate(-10deg);
}

.image-bottom-landscape {
    position: absolute;
    z-index: 3;
    right: 0;
    bottom: 0;
    left: 0;
    height: 24%;
    pointer-events: none;
}

.image-bottom-landscape svg {
    display: block;
    width: 100%;
    height: 100%;
}

.landscape-logo {
    position: absolute;
    right: 2%;
    bottom: 3%;
    width: 23%;
    height: 45%;
    object-fit: contain;
    opacity: 0.9;
}

.pc-title-area {
    position: relative;
    z-index: 4;
    min-height: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2% 6%;
    text-align: center;
    overflow: hidden;
}

.pc-title {
    display: block;
    width: 100%;
    max-height: 100%;
    margin: 0;
    color: #153d2d;
    font-weight: 900;
    text-align: center;
    overflow-wrap: anywhere;
    word-break: normal;
    white-space: normal;
}

.title-decoration {
    display: flex;
    flex-shrink: 0;
    gap: 5px;
    margin-top: 5px;
}

.title-decoration span {
    width: 22px;
    height: 3px;
    border-radius: 5px;
    background: #b18a0b;
}

.title-decoration span:nth-child(2) {
    width: 38px;
    background: #087348;
}

.pc-social-strip {
    position: relative;
    z-index: 4;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: space-around;
    gap: 5px;
    padding: 0 3%;
    border-top: 2px solid #087348;
    border-bottom: 2px solid #087348;
    background: #ffdf51;
    color: #111;
}

.social-item {
    display: flex;
    min-width: 0;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-size: clamp(9px, 1.6vw, 15px);
    font-weight: 700;
    white-space: nowrap;
}

.social-item i {
    flex-shrink: 0;
    font-size: clamp(14px, 2.2vw, 23px);
}

.youtube-item i {
    color: #e62117;
}

.website-item i,
.comment-item i {
    color: #174638;
}

.social-item span {
    text-overflow: ellipsis;
}

.pc-ad-strip {
    position: relative;
    z-index: 4;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 1% 4%;
    background: #f7f3e8;
    border-top: 4px solid #087348;
}

.ad-message {
    flex: 1;
    min-width: 0;
    color: #bc2016;
    font-size: clamp(13px, 2.5vw, 25px);
    font-weight: 900;
    text-align: center;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.ad-contact {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    gap: 6px;
    color: #172554;
    font-family: Arial, sans-serif;
    font-size: clamp(11px, 2.2vw, 22px);
}

.ad-contact i {
    color: #25d366;
    font-size: clamp(18px, 3vw, 30px);
}

.controls {
    width: 100%;
    max-width: 750px;
    padding: 20px;
    margin-bottom: 20px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    background: #174638;
}

.controls-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    color: #f5ca4b;
}

.controls-heading h2 {
    color: white;
    font-size: 15px;
    font-weight: 700;
}

.slider-block {
    margin-bottom: 18px;
}

.slider-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 9px;
    color: #d7e2ec;
    font-size: 13px;
}

.slider-label strong {
    color: #f5ca4b;
}

.slider-label small {
    color: #a9c94d;
    font-size: 11px;
}

.slider-block input[type="range"] {
    width: 100%;
    height: 6px;
    border-radius: 5px;
    background: #0f2b25;
    outline: none;
    appearance: none;
    -webkit-appearance: none;
}

.slider-block input[type="range"]::-webkit-slider-thumb {
    width: 18px;
    height: 18px;
    border: 2px solid white;
    border-radius: 50%;
    background: #e9bd38;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
}

.slider-block input[type="range"]::-moz-range-thumb {
    width: 18px;
    height: 18px;
    border: 2px solid white;
    border-radius: 50%;
    background: #e9bd38;
    cursor: pointer;
}

.btn-row {
    display: flex;
    gap: 12px;
    margin-top: 22px;
}

.btn-back,
.btn-download {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 45px;
    padding: 10px;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 700;
    text-align: center;
    text-decoration: none;
    cursor: pointer;
    transition: 0.2s;
}

.btn-back {
    color: white;
    background: #64748b;
}

.btn-download {
    color: #123c2c;
    background: #f5ca4b;
}

.btn-download:hover {
    filter: brightness(1.08);
}

.btn-download:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.page-footer {
    margin: 0;
    color: #d7e2ec;
    font-size: 13px;
    text-align: center;
}

.page-footer .accent {
    font-weight: 700;
    text-decoration: none;
}

@media (max-width: 480px) {
    .photocard-page {
        padding: 15px 8px 30px;
    }

    .page-header {
        padding: 12px;
    }

    .page-header h1 {
        font-size: 13px;
    }

    .page-header p {
        font-size: 9px;
    }

    .pc-header {
        gap: 5px;
    }

    .pc-logo {
        max-height: 55px;
    }

    .pc-category {
        padding: 3px 6px;
    }

    .pc-social-strip {
        gap: 3px;
        padding: 0 2%;
    }

    .social-item {
        gap: 3px;
        font-size: 8px;
    }

    .social-item i {
        font-size: 12px;
    }

    .ad-message {
        font-size: 11px;
    }

    .ad-contact {
        font-size: 10px;
    }

    .controls {
        padding: 15px;
    }
}
</style>
