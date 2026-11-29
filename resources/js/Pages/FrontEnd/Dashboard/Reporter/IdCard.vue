<script setup>
import { Head } from "@inertiajs/vue3";
import Layout from "@/Components/FrontEnd/Reporter/Layout.vue";
import TextInput from "@/Shared/TextInput.vue";
import { ref, nextTick } from "vue";
import axios from "axios";
import { route } from "ziggy-js";

const pin = ref("");
const error = ref("");
const loading = ref(false);
const verified = ref(false);
const card = ref(null);
const company = ref(null);
const qr = ref("");

const cardRef = ref(null); // wrapper for print + PDF

async function submitPin() {
    error.value = "";
    if (!/^\d{4}$/.test(pin.value.trim())) {
        error.value = "৪ ডিজিটের পিন দিন।";
        return;
    }

    loading.value = true;
    try {
        const { data } = await axios.post(route("reporter.verifyPin"), {
            pin: pin.value.trim(),
        });
        card.value = data.card;
        company.value = data.company;
        qr.value = data.qr;
        verified.value = true;
    } catch (e) {
        verified.value = false;
        error.value = e.response?.data?.message || "পিন যাচাই ব্যর্থ হয়েছে।";
    } finally {
        loading.value = false;
    }
}

function resetPin() {
    pin.value = "";
    error.value = "";
    verified.value = false;
    card.value = null;
    company.value = null;
    qr.value = "";
}

function printCard() {
    window.print();
}

async function downloadPdf() {
    if (!cardRef.value) return;

    await nextTick();

    // ডাইনামিক ইম্পোর্ট
    const html2canvas = (await import("html2canvas-pro")).default;
    const { jsPDF } = await import("jspdf");

    try {
        // কার্ড এলিমেন্টটি ক্যাপচার করুন (স্কেল 3 দিলে কোয়ালিটি ভালো হবে)
        const canvas = await html2canvas(cardRef.value, {
            scale: 3,
            useCORS: true,
            backgroundColor: "#ffffff",
        });

        const imgData = canvas.toDataURL("image/jpeg", 0.98);

        // A4 সাইজের PDF তৈরি করুন (mm এককে)
        const pdf = new jsPDF({
            unit: "mm",
            format: "a4",
            orientation: "portrait",
        });

        // পেজের মার্জিন (mm)
        const margin = 10;
        const pageWidth = pdf.internal.pageSize.getWidth(); // 210mm
        const pageHeight = pdf.internal.pageSize.getHeight(); // 297mm

        // ছবির প্রস্থ পেজের প্রস্থ অনুযায়ী ঠিক করুন
        const imgWidth = pageWidth - margin * 2;
        const imgHeight = (canvas.height * imgWidth) / canvas.width;

        // ছবিটি পেজে যোগ করুন
        pdf.addImage(imgData, "JPEG", margin, margin, imgWidth, imgHeight);

        // PDF সেভ করুন
        pdf.save(`ID-Card-${card.value?.id_no || "reporter"}.pdf`);
    } catch (e) {
        console.error("PDF generate failed:", e);
    }
}
</script>

<template>
    <Layout>
        <Head title="Reporter ID Card" />

        <div class="print:bg-white">
            <!-- <div
                class="max-w-6xl mx-auto py-6 px-3 print:max-w-none print:py-0 print:px-0 print:mx-0"
            > -->
            <!-- HEADER (hidden on print) -->
            <div
                class="bg-gradient-to-r from-green-600 to-green-700 rounded-2xl shadow-xl mb-6 print:hidden"
            >
                <div class="px-5 sm:px-8 py-5 flex items-center gap-3">
                    <div
                        class="w-12 h-12 rounded-xl bg-white/20 flex items-center justify-center text-white text-xl"
                    >
                        <i class="fa-solid fa-id-card"></i>
                    </div>
                    <div>
                        <h1 class="text-white text-lg sm:text-2xl font-bold">
                            Reporter ID Card
                        </h1>
                        <p class="text-green-100 text-xs sm:text-sm mt-0.5">
                            ফোন নম্বরের শেষ ৪ ডিজিট দিয়ে আইডি কার্ড দেখুন
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start print:block"
            >
                <!-- LEFT: PIN FORM (hidden on print) -->
                <div
                    class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 print:hidden"
                >
                    <div class="flex items-center gap-2 mb-4">
                        <i class="fa-solid fa-lock text-green-600"></i>
                        <h2 class="text-lg font-bold text-slate-800">
                            Enter PIN Code
                        </h2>
                    </div>
                    <p class="text-sm text-slate-500 mb-4">
                        আপনার রেজিস্টার্ড
                        <strong>ফোন নম্বরের শেষ ৪ ডিজিট</strong> দিন।
                    </p>

                    <form @submit.prevent="submitPin" class="space-y-4">
                        <TextInput
                            v-model="pin"
                            type="text"
                            inputmode="numeric"
                            maxlength="4"
                            placeholder="••••"
                            :error="error"
                        />

                        <div class="flex gap-2">
                            <button
                                type="submit"
                                :disabled="loading"
                                class="flex-1 bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white font-semibold py-2.5 rounded-lg shadow transition flex items-center justify-center gap-2 disabled:opacity-60"
                            >
                                <i
                                    v-if="loading"
                                    class="fa-solid fa-spinner fa-spin"
                                ></i>
                                <i v-else class="fa-solid fa-unlock"></i>
                                {{ loading ? "Checking..." : "Submit" }}
                            </button>
                            <button
                                v-if="verified"
                                type="button"
                                @click="resetPin"
                                class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold py-2.5 px-4 rounded-lg"
                            >
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                        </div>
                    </form>

                    <div
                        v-if="verified"
                        class="mt-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-3 py-2 flex items-center gap-2"
                    >
                        <i class="fa-solid fa-circle-check"></i>
                        পিন যাচাই সফল।
                    </div>
                    <div
                        v-else
                        class="mt-4 text-xs text-slate-400 flex items-start gap-2"
                    >
                        <i class="fa-solid fa-circle-info mt-0.5"></i>
                        <span
                            >উদাহরণ: ফোন <code>01711253194</code> হলে পিন
                            <strong>3194</strong>।</span
                        >
                    </div>

                    <!-- ACTION BUTTONS -->
                    <div v-if="verified" class="mt-4 flex gap-2">
                        <button
                            @click="printCard"
                            class="flex-1 inline-flex items-center justify-center gap-2 bg-white border-2 border-green-600 text-green-700 hover:bg-green-50 font-semibold py-2.5 rounded-lg"
                        >
                            <i class="fa-solid fa-print"></i> Print
                        </button>
                        <button
                            @click="downloadPdf"
                            class="flex-1 inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 rounded-lg"
                        >
                            <i class="fa-solid fa-file-pdf"></i> PDF
                        </button>
                    </div>
                </div>

                <!-- RIGHT: CARD (print target) -->
                <div
                    class="transition-all duration-500 print:block print:opacity-100"
                    :class="
                        verified
                            ? 'opacity-100 translate-y-0'
                            : 'opacity-0 translate-y-4 pointer-events-none lg:opacity-100 lg:translate-y-0 lg:pointer-events-auto lg:blur-md lg:select-none print:opacity-100 print:blur-none print:translate-y-0'
                    "
                >
                    <!-- Locked placeholder -->
                    <div
                        v-if="!verified"
                        class="hidden lg:flex bg-white rounded-2xl border-2 border-dashed border-slate-300 p-10 flex-col items-center justify-center text-center min-h-[300px] print:hidden"
                    >
                        <i
                            class="fa-solid fa-id-card text-5xl text-slate-300 mb-3"
                        ></i>
                        <p class="text-slate-500 font-semibold">
                            ID card is locked
                        </p>
                    </div>

                    <!-- ============ CARD WRAPPER (for print + PDF) ============ -->
                    <div
                        v-if="verified && card"
                        ref="cardRef"
                        class="card-sheet"
                    >
                        <!-- FRONT -->
                        <div class="id-card">
                            <div class="id-card-strip"></div>

                            <div class="id-card-header">
                                <img
                                    :src="
                                        company?.logo || '/images/default.jpg'
                                    "
                                    alt="Logo"
                                    class="id-card-logo"
                                />
                                <div class="id-card-tagline">
                                    <p class="en">
                                        সত্যের সন্ধানে, প্রতিদিনের সংবাদ
                                    </p>
                                    <p class="sub">Reporter ID Card</p>
                                </div>
                            </div>

                            <div class="id-card-divider"></div>

                            <div class="id-card-body">
                                <div class="id-card-photo">
                                    <img :src="card.photo" alt="Photo" />
                                </div>

                                <div class="id-card-info">
                                    <h3 class="id-card-name">
                                        {{ card.name }}
                                    </h3>
                                    <p class="id-card-designation pt-1">
                                        {{ card.designation }}
                                    </p>

                                    <div class="id-card-rows">
                                        <p>
                                            <span class="lbl">ID NO :</span>
                                            {{ card.id_no }}
                                        </p>
                                        <p>
                                            <span class="lbl">Cell:</span>
                                            {{ card.phone }}
                                        </p>
                                        <p>
                                            <span class="lbl"
                                                >Blood Group:</span
                                            >
                                            {{ card.blood_group }}
                                        </p>
                                    </div>
                                </div>

                                <div class="id-card-qr">
                                    <img :src="qr" alt="QR" />
                                </div>
                            </div>
                        </div>

                        <!-- BACK -->
                        <div class="id-card id-card-back">
                            <div class="id-card-strip"></div>
                            <div class="id-card-back-inner">
                                <div class="back-top">
                                    <div class="back-qr">
                                        <img :src="qr" alt="QR" />
                                    </div>
                                    <p class="back-verify">
                                        কার্ডটি যাচাই করতে স্থান করুন
                                    </p>
                                </div>

                                <p class="back-disclaimer">
                                    This trainee journalist identification card
                                    is valid solely for the purpose of news
                                    gathering. It may not be used for any other
                                    purpose. If found, please return it to the
                                    office address.
                                </p>

                                <p class="back-found-label">
                                    if found please return to:
                                </p>

                                <div class="back-company">
                                    <img
                                        :src="
                                            company?.logo ||
                                            '/images/default.jpg'
                                        "
                                        class="back-company-logo"
                                        alt="Logo"
                                    />
                                    <div class="back-company-text">
                                        <p class="line">
                                            {{ company?.copy }}
                                        </p>
                                        <p class="line small">
                                            {{ company?.address }}
                                        </p>
                                        <p class="line small">
                                            E-mail: {{ company?.email }}
                                        </p>
                                        <p class="line small">
                                            WEB: {{ company?.web }}
                                        </p>
                                        <p class="line small">
                                            Cell: {{ company?.phone }}
                                        </p>
                                    </div>
                                </div>

                                <div class="back-signatures">
                                    <div class="sig-block">
                                        <div class="sig-line"></div>
                                        <p class="sig-label">
                                            Editor &amp; Publisher
                                        </p>
                                        <p class="sig-name">
                                            Brigadier General M. Abdul Sohban
                                            Chewdhury, PSC, LSC (Retd.)
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- </div> -->
        </div>
    </Layout>
</template>

<style scoped>
/* ============ CARD SHEET (holds front + back) ============ */
.card-sheet {
    display: flex;
    flex-direction: column;
    gap: 14px;
    align-items: center;
    animation: cardIn 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}

@keyframes cardIn {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* ============ CARD BASE ============ */
.id-card {
    width: 85.6mm;
    height: 53.98mm;
    background: #e6e6e6;
    border-radius: 2.5mm;
    overflow: hidden;
    position: relative;
    box-shadow:
        0 8px 24px -8px rgba(0, 0, 0, 0.18),
        0 2px 6px -2px rgba(0, 0, 0, 0.08);
    display: flex;
    flex-direction: column;
    font-family:
        "Hind Siliguri", "Noto Sans Bengali", "SolaimanLipi", system-ui,
        sans-serif;
}

.id-card-strip {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3mm;
    background: #dc2626;
    z-index: 2;
}

.id-card-header {
    display: flex;
    align-items: center;
    gap: 2mm;
    padding: 1.8mm 2.5mm 1.2mm 4.5mm;
}

.id-card-logo {
    height: 7mm;
    width: auto;
    object-fit: contain;
    flex-shrink: 0;
}

.id-card-tagline .en {
    font-size: 2.2mm;
    font-weight: 700;
    color: #15803d;
    line-height: 1.2;
    margin: 0;
}

.id-card-tagline .sub {
    font-size: 1.9mm;
    color: #64748b;
    line-height: 1.2;
    margin: 0.3mm 0 0;
}

.id-card-divider {
    height: 0.2mm;
    background: #e2e8f0;
    margin: 0 2.5mm;
}

.id-card-body {
    flex: 1;
    display: flex;
    gap: 2mm;
    padding: 1.6mm 2.5mm 1.6mm 4.5mm;
    align-items: flex-start;
}

.id-card-photo {
    width: 20mm;
    height: 25mm;
    border: 0.4mm solid #16a34a;
    border-radius: 1.5mm;
    overflow: hidden;
    flex-shrink: 0;
    background: #f1f5f9;
}

.id-card-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.id-card-info {
    flex: 1;
    min-width: 0;
    padding-top: 0.5mm;
}

.id-card-name {
    font-size: 3mm;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.15;
    margin: 0 0 0.4mm;
}

.id-card-designation {
    font-size: 2.2mm;
    font-weight: 600;
    color: #dc2626;
    margin: 0 0 1.8mm;
    line-height: 1.2;
}

.id-card-rows {
    display: flex;
    flex-direction: column;
    gap: 0.6mm;
}

.id-card-rows p {
    font-size: 1.95mm;
    color: #1e293b;
    margin: 0;
    line-height: 1.3;
    font-weight: 500;
}

.id-card-rows .lbl {
    font-weight: 700;
    color: #475569;
}

.id-card-qr {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.id-card-qr img {
    width: 17mm;
    height: 17mm;
    padding: 0.4mm;
    background: #fff;
    border: 0.2mm solid #e2e8f0;
    border-radius: 1mm;
}

/* ============ BACK ============ */
.id-card-back {
    padding: 0;
    flex-direction: column;
}

.id-card-back-inner {
    padding: 2mm 2.5mm 1.6mm 4.5mm;
    display: flex;
    flex-direction: column;
    height: 100%;
    position: relative;
}

.back-top {
    display: flex;
    align-items: center;
    gap: 2mm;
    margin-bottom: 1mm;
}

.back-qr img {
    width: 14mm;
    height: 14mm;
    padding: 0.3mm;
    border: 0.2mm solid #e2e8f0;
    border-radius: 0.8mm;
}

.back-verify {
    font-size: 2mm;
    color: #15803d;
    font-weight: 700;
    margin: 0;
}

.back-disclaimer {
    font-size: 1.7mm;
    color: #64748b;
    line-height: 1.35;
    margin: 0 0 0.8mm;
    text-align: justify;
}

.back-found-label {
    font-size: 1.6mm;
    color: #94a3b8;
    margin: 0 0 0.5mm;
    font-style: italic;
}

.back-company {
    display: flex;
    align-items: center;
    gap: 1.5mm;
    margin-bottom: 1mm;
}

.back-company-logo {
    height: 6mm;
    width: auto;
    object-fit: contain;
}

.back-company-text {
    flex: 1;
    min-width: 0;
}

.back-company-text .line {
    font-size: 2.4mm;
    line-height: 1.6;
    color: #334155;
    margin: 0;
    font-weight: 600;
}

.back-company-text .line.small {
    font-size: 1.7mm;
    color: #64748b;
    font-weight: 400;
}

.back-signatures {
    margin-top: auto;
    display: flex;
    justify-content: flex-end;
}

.sig-block {
    text-align: right;
}

.sig-line {
    width: 22mm;
    height: 0.4mm;
    background: #94a3b8;
    margin: 0 0 0.4mm auto;
}

.sig-label {
    font-size: 1.6mm;
    color: #1e293b;
    font-weight: 700;
    margin: 0;
}

.sig-name {
    font-size: 1.2mm;
    color: #64748b;
    margin: 0.2mm 0 0;
}

/* ============ MOBILE SCALE ============ */
@media (max-width: 640px) {
    .id-card {
        transform: scale(0.92);
        transform-origin: top center;
    }
}

/* ============ PRINT — REAL SIZES, ONE PAGE ============ */
@media print {
    @page {
        size: A4;
        margin: 15mm;
    }

    html,
    body {
        background: #fff !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    /* Hide everything except the card sheet */
    body * {
        visibility: hidden !important;
    }

    .card-sheet,
    .card-sheet * {
        visibility: visible !important;
    }

    .card-sheet {
        position: absolute;
        top: 0;
        left: 0;
        display: flex;
        flex-direction: column;
        gap: 10mm;
        align-items: flex-start;
        padding: 0;
        margin: 0;
    }

    /* Force exact physical card size in print */
    .id-card {
        width: 85.6mm !important;
        height: 53.98mm !important;
        box-shadow: none !important;
        border: 0.2mm solid #cbd5e1;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .print\:hidden {
        display: none !important;
    }
    header {
        display: none !important;
    }
}
</style>
