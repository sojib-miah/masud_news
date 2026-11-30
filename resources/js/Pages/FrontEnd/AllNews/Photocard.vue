<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { ref, computed, nextTick } from "vue";
import { route } from "ziggy-js";

const props = defineProps({
    news: { type: Object, required: true },
    site: { type: Object, required: true },
    ad: { type: Object, default: () => ({}) },
});

/* ---------------- Sliders ---------------- */
const fontSize = ref(20); // px
const lineHeight = ref(1.5); // multiplier

const titleStyle = computed(() => ({
    fontSize: `${fontSize.value}px`,
    lineHeight: lineHeight.value,
}));

/* ---------------- Date formatter ---------------- */
const banglaDate = computed(() => {
    try {
        const d = new Date(props.news.created_at);
        return new Intl.DateTimeFormat("bn-BD", {
            day: "2-digit",
            month: "long",
            year: "numeric",
        }).format(d);
    } catch {
        return "";
    }
});

/* ---------------- Download ---------------- */
const cardRef = ref(null);
const downloading = ref(false);

async function downloadPhotocard() {
    if (!cardRef.value) return;
    downloading.value = true;
    await nextTick();

    try {
        const html2canvas = (await import("html2canvas-pro")).default;
        const canvas = await html2canvas(cardRef.value, {
            scale: 3,
            useCORS: true,
            backgroundColor: "#ffffff",
        });

        const link = document.createElement("a");
        link.download = `photocard-${props.news.slug}.png`;
        link.href = canvas.toDataURL("image/png");
        link.click();
    } catch (e) {
        console.error("Download failed:", e);
        alert("ডাউনলোড ব্যর্থ হয়েছে। আবার চেষ্টা করুন।");
    } finally {
        downloading.value = false;
    }
}
</script>

<template>
    <Head :title="`Photocard — ${news.title}`" />

    <div class="photocard-page">
        <!-- ================= TOP HEADER BAR ================= -->
        <div class="page-header">
            <h1>
                Automatic <span class="accent">Photocard</span> System
                <small>[V 2.1]</small>
            </h1>
            <a href="#" class="info-btn" title="Photo Card">
                <i class="fa-solid fa-circle-info"></i>
            </a>
        </div>

        <!-- ================= PHOTOCARD ================= -->
        <div class="preview-wrap">
            <div class="photocard" ref="cardRef">
                <!-- HEADER ROW -->
                <div class="pc-header">
                    <span class="pc-category">{{ news.category }}</span>
                    <span class="pc-sep">|</span>
                    <span class="pc-date">{{ banglaDate }}</span>
                    <img :src="site.logo" :alt="site.name" class="pc-logo" />
                </div>

                <!-- MAIN IMAGE -->
                <div class="pc-image-wrap">
                    <img :src="news.image" :alt="news.title" class="pc-image" />
                </div>

                <!-- TITLE -->
                <h2 class="pc-title" :style="titleStyle">
                    {{ news.title }}
                </h2>

                <!-- TINY CREDIT -->
                <p class="pc-credit">*বিস্তারিত কমেন্টে*</p>

                <!-- SITE STRIP -->
                <div class="pc-site-strip">
                    {{ site.name.toUpperCase() }}.TODAY
                </div>

                <!-- AD STRIP -->
                <div class="pc-ad-strip">
                    <span class="ad-icon"><i class="fa-solid fa-paw"></i></span>
                    <span class="ad-text">{{ ad.text }}</span>
                    <span class="ad-phone">{{ ad.phone }}</span>
                </div>
            </div>
        </div>

        <!-- ================= CONTROLS ================= -->
        <div class="controls">
            <div class="slider-block">
                <label>Adjust Font Size</label>
                <input
                    type="range"
                    min="18"
                    max="48"
                    step="1"
                    v-model.number="fontSize"
                />
            </div>

            <div class="slider-block">
                <label>Adjust Line Height</label>
                <input
                    type="range"
                    min="1.1"
                    max="2.0"
                    step="0.05"
                    v-model.number="lineHeight"
                />
            </div>

            <div class="btn-row">
                <Link :href="route('news.details', news.slug)" class="btn-back">
                    Back Post
                </Link>

                <button
                    class="btn-download"
                    :disabled="downloading"
                    @click="downloadPhotocard"
                >
                    <i
                        v-if="downloading"
                        class="fa-solid fa-spinner fa-spin mr-2"
                    ></i>
                    {{ downloading ? "Downloading..." : "Download" }}
                </button>
            </div>
        </div>

        <!-- ================= FOOTER ================= -->
        <p class="page-footer">
            © {{ new Date().getFullYear() }}
            <Link :href="route('home')" class="accent"
                >Bangladesh News Today</Link
            >
            (All Rights Reserved).
        </p>
    </div>
</template>

<style scoped>
/* =================================================================
   PAGE SHELL — dark blue theme like the screenshot
   ================================================================= */
.photocard-page {
    min-height: 100vh;
    background: #0f2b46;
    padding: 24px 16px 40px;
    font-family: "Hind Siliguri", "Noto Sans Bengali", system-ui, sans-serif;
    color: #fff;
    display: flex;
    flex-direction: column;
    align-items: center;
}

/* HEADER BAR */
.page-header {
    width: 100%;
    max-width: 620px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #14385a;
    padding: 14px 18px;
    border-radius: 6px;
    margin-bottom: 16px;
}
.page-header h1 {
    font-size: 15px;
    font-weight: 700;
    margin: 0;
}
.page-header h1 .accent {
    color: #4fc3f7;
}
.page-header h1 small {
    font-size: 11px;
    color: #9fb3c8;
    font-weight: 400;
    margin-left: 4px;
}
.info-btn {
    color: #4fc3f7;
    font-size: 18px;
    text-decoration: none;
}

/* =================================================================
   PHOTOCARD — the actual download target
   ================================================================= */
.preview-wrap {
    display: flex;
    justify-content: center;
    margin-bottom: 18px;
}

.photocard {
    width: 100%;
    max-width: 420px;
    background: #ffffff;
    color: #111;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.35);
    font-family:
        "Hind Siliguri", "Noto Sans Bengali", "SolaimanLipi", sans-serif;
}

/* HEADER ROW */
.pc-header {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 10px 14px 6px;
    border-bottom: 1px solid #eee;
    font-size: 13px;
    color: #333;
}
.pc-category {
    font-weight: 700;
}
.pc-sep {
    color: #999;
}
.pc-date {
    color: #444;
    font-weight: 500;
}
.pc-logo {
    margin-left: auto;
    height: 28px;
    width: auto;
    object-fit: contain;
}

/* MAIN IMAGE */
.pc-image-wrap {
    padding: 10px 14px 0;
}
.pc-image {
    width: 100%;
    aspect-ratio: 16 / 10;
    object-fit: cover;
    border-radius: 4px;
    display: block;
}

/* TITLE */
.pc-title {
    padding: 14px 18px 8px;
    text-align: center;
    font-weight: 700;
    color: #0f0f0f;
    margin: 0;
    word-break: break-word;
}

/* CREDIT */
.pc-credit {
    text-align: center;
    font-size: 11px;
    color: #666;
    margin: 0 0 10px;
}

/* SITE STRIP */
.pc-site-strip {
    background: #2196f3;
    color: #fff;
    text-align: center;
    padding: 6px 0;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.5px;
}

/* AD STRIP */
.pc-ad-strip {
    background: #f48b28;
    display: flex;
    align-items: center;
    padding: 6px 10px;
    gap: 8px;
    color: #fff;
    font-weight: 700;
    font-size: 15px;
    border-top: 2px solid #e27217;
}
.ad-icon {
    background: #fff;
    color: #f48b28;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 12px;
}
.ad-text {
    flex: 1;
    white-space: nowrap;
    text-overflow: ellipsis;
}
.ad-phone {
    font-size: 11px;
    background: #d86f17;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: 700;
}

/* =================================================================
   CONTROLS
   ================================================================= */
.controls {
    width: 100%;
    max-width: 620px;
    background: #14385a;
    padding: 18px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.slider-block {
    margin-bottom: 16px;
}
.slider-block label {
    display: block;
    font-size: 14px;
    color: #d7e2ec;
    margin-bottom: 8px;
}
.slider-block input[type="range"] {
    width: 100%;
    -webkit-appearance: none;
    appearance: none;
    height: 6px;
    background: #0f2b46;
    border-radius: 4px;
    outline: none;
}
.slider-block input[type="range"]::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 18px;
    height: 18px;
    background: #2196f3;
    border-radius: 50%;
    cursor: pointer;
    border: 2px solid #fff;
}
.slider-block input[type="range"]::-moz-range-thumb {
    width: 18px;
    height: 18px;
    background: #2196f3;
    border-radius: 50%;
    cursor: pointer;
    border: 2px solid #fff;
}

.btn-row {
    display: flex;
    gap: 12px;
    margin-top: 8px;
}
.btn-back,
.btn-download {
    flex: 1;
    padding: 12px;
    text-align: center;
    border-radius: 4px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    border: none;
    text-decoration: none;
    transition: filter 0.15s;
}
.btn-back {
    background: #8a8a8a;
    color: #fff;
}
.btn-download {
    background: #00e0ff;
    color: #0f2b46;
    font-weight: 700;
}
.btn-back:hover {
    filter: brightness(0.9);
}
.btn-download:hover {
    filter: brightness(1.1);
}
.btn-download:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

/* FOOTER */
.page-footer {
    font-size: 13px;
    color: #d7e2ec;
    text-align: center;
    margin: 0;
}
.page-footer .accent {
    color: #f5b041;
    font-weight: 700;
    text-decoration: none;
}

/* =================================================================
   MOBILE
   ================================================================= */
@media (max-width: 480px) {
    .pc-title {
        padding: 12px 14px 6px;
    }
    .pc-header {
        font-size: 12px;
    }
    .pc-logo {
        height: 22px;
    }
    .pc-ad-strip {
        font-size: 13px;
    }
}
</style>
