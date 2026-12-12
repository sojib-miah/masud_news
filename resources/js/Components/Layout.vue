<script setup>
import { ref, onMounted, onUnmounted } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import TopHeader from "./FrontEnd/Header/TopHeader.vue";
import MiddleHeader from "./FrontEnd/Header/MiddleHeader.vue";
import Header from "./FrontEnd/Header/Header.vue";
import Footer from "./FrontEnd/Footer/Footer.vue";
import Marquee from "@/Components/FrontEnd/Header/Marquee.vue";

const page = usePage();

const header = page.props.header;
const headers = page.props.headers;
const footer = page.props.footer;

// Back to Top
const showButton = ref(false);

// Bottom Alerts
const showAlert = ref(true); // News alert
const showCourseAlert = ref(true); // Course alert

const handleScroll = () => {
    showButton.value = window.scrollY > 200;
};

const scrollToTop = () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
};

const closeAlert = () => {
    showAlert.value = false;
};

const closeCourseAlert = () => {
    showCourseAlert.value = false;
};

onMounted(() => {
    window.addEventListener("scroll", handleScroll);
});

onUnmounted(() => {
    window.removeEventListener("scroll", handleScroll);
});
</script>

<template>
    <div
        class="font-robo antialiased text-slate-800 bg-slate-50 min-h-screen flex flex-col"
    >
        <!-- Header -->
        <TopHeader :header="header" />
        <MiddleHeader :headers="headers" />

        <div class="sticky top-0 left-0 w-full z-[29]">
            <Header />
        </div>

        <Marquee />

        <!-- Main Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- ==================== BOTTOM-LEFT ALERTS STACK ==================== -->
        <!-- Added pointer-events-none to wrapper so it doesn't block background clicks -->
        <div
            class="fixed bottom-[22px] left-[22px] max-w-[calc(100vw-100px)] flex flex-col gap-3 z-[9998] pointer-events-none"
        >
            <!-- NEWS ALERT (Top) -->
            <Transition
                enter-active-class="transition-all duration-400 ease-out"
                enter-from-class="opacity-0 -translate-x-10"
                enter-to-class="opacity-100 translate-x-0"
                leave-active-class="transition-all duration-300 ease-in"
                leave-from-class="opacity-100 translate-x-0"
                leave-to-class="opacity-0 -translate-x-10"
            >
                <div
                    v-if="showAlert"
                    class="pointer-events-auto flex items-center gap-3 p-4 bg-white border border-green-100 border-l-4 border-l-green-500 rounded-[14px] shadow-[0_5px_25px_rgba(0,0,0,0.12)] animate-[alertFloat_3s_ease-in-out_infinite]"
                >
                    <div
                        class="w-[42px] h-[42px] min-w-[42px] flex items-center justify-center bg-green-100 text-green-700 rounded-full text-[19px]"
                    >
                        <i class="fa-solid fa-newspaper"></i>
                    </div>

                    <div class="flex-1">
                        <h4
                            class="m-0 mb-1 text-green-800 text-[18px] font-extrabold"
                        >
                            খবর পড়ুন
                        </h4>
                        <p
                            class="m-0 pt-1 text-slate-600 text-[14px] font-semibold leading-relaxed"
                        >
                            মাসে ২০ হাজারের অধিক আয় করুন
                        </p>
                    </div>

                    <button
                        @click="closeAlert"
                        aria-label="Close alert"
                        class="w-[25px] h-[25px] min-w-[25px] flex items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-red-100 hover:text-red-600 transition-colors"
                    >
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
            </Transition>

            <!-- 🔵 COURSE ALERT (Bottom) -->
            <Transition
                enter-active-class="transition-all duration-400 ease-out"
                enter-from-class="opacity-0 -translate-x-10"
                enter-to-class="opacity-100 translate-x-0"
                leave-active-class="transition-all duration-300 ease-in"
                leave-from-class="opacity-100 translate-x-0"
                leave-to-class="opacity-0 -translate-x-10"
            >
                <div
                    v-if="showCourseAlert"
                    class="pointer-events-auto flex items-start gap-3 p-3.5 pl-4 bg-white border border-blue-100 border-l-4 border-l-blue-600 rounded-[14px] shadow-[0_5px_25px_rgba(0,0,0,0.12)] animate-[alertFloat_3s_ease-in-out_infinite_0.4s]"
                >
                    <div
                        class="w-[42px] h-[42px] min-w-[42px] flex items-center justify-center bg-blue-100 text-blue-600 rounded-full text-[19px]"
                    >
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>

                    <div class="flex-1">
                        <h4
                            class="m-0 mb-0.5 text-blue-700 text-[16px] font-extrabold"
                        >
                            কোর্স করুন
                        </h4>
                        <p
                            class="m-0 my-2 text-slate-600 text-[12px] font-semibold leading-snug"
                        >
                            ভিডিও কোর্স কিনে দক্ষতা বাড়ান
                        </p>
                        <!-- :href="$page.props.auth.user ? route('courses.index') : route('user.login')"  -->
                        <Link
                            :href="route('training.index')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-gradient-to-br from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white text-[11px] font-bold rounded-lg shadow-[0_3px_10px_rgba(37,99,235,0.25)] hover:shadow-[0_5px_14px_rgba(37,99,235,0.35)] transition-all hover:-translate-y-[1px]"
                        >
                            <i class="fa-solid fa-play text-[10px]"></i>
                            কোর্স দেখুন
                        </Link>
                    </div>

                    <button
                        @click="closeCourseAlert"
                        aria-label="Close course alert"
                        class="w-[25px] h-[25px] min-w-[25px] flex items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-red-100 hover:text-red-600 transition-colors"
                    >
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
            </Transition>
        </div>

        <!-- Back To Top Button -->
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0 translate-y-4"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-300 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-4"
        >
            <button
                v-if="showButton"
                @click="scrollToTop"
                aria-label="Back to top"
                class="fixed bottom-[25px] right-[25px] w-[48px] h-[48px] flex items-center justify-center bg-gradient-to-br from-green-500 to-green-700 hover:from-green-700 hover:to-green-800 hover:-translate-y-1 active:scale-90 text-white rounded-full text-xl shadow-[0_5px_18px_rgba(22,163,74,0.35)] hover:shadow-[0_8px_22px_rgba(22,163,74,0.45)] transition-all z-[9999]"
            >
                <i class="fa-solid fa-angle-up"></i>
            </button>
        </Transition>

        <!-- Footer -->
        <Footer :footer="footer" />
    </div>
</template>

<style>
/* 
  Only keeping the keyframe animation here since Tailwind arbitrary animation syntax 
  can get messy with infinite states and delays. 
*/
@keyframes alertFloat {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-4px);
    }
}

/* Mobile Responsive Overrides */
@media (max-width: 480px) {
    .fixed.bottom-\[22px\].left-\[22px\] {
        left: 10px !important;
        bottom: 12px !important;
        gap: 8px !important;
        max-width: calc(100vw - 75px) !important;
    }

    /* Scale down News Alert */
    .fixed.bottom-\[22px\].left-\[22px\] > div:first-child > div {
        padding: 9px 10px !important;
        gap: 8px !important;
        border-radius: 11px !important;
    }

    /* Scale down Course Alert */
    .fixed.bottom-\[22px\].left-\[22px\] > div:last-child > div {
        padding: 9px 10px !important;
        gap: 8px !important;
        border-radius: 11px !important;
    }

    /* Adjust Icons */
    .fixed.bottom-\[22px\].left-\[22px\] .w-\[42px\] {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
        font-size: 15px !important;
    }

    /* Adjust Text */
    .fixed.bottom-\[22px\].left-\[22px\] h4 {
        font-size: 15px !important;
    }
    .fixed.bottom-\[22px\].left-\[22px\] p {
        font-size: 11px !important;
        margin-bottom: 6px !important;
    }

    /* Adjust CTA Button */
    .fixed.bottom-\[22px\].left-\[22px\] a {
        font-size: 10px !important;
        padding: 4px 8px !important;
    }

    /* Adjust Close Button */
    .fixed.bottom-\[22px\].left-\[22px\] button {
        width: 21px !important;
        height: 21px !important;
        min-width: 21px !important;
        font-size: 11px !important;
    }

    /* Back to Top */
    .back-to-top {
        width: 42px !important;
        height: 42px !important;
        right: 12px !important;
        bottom: 14px !important;
        font-size: 17px !important;
    }
}
</style>
