<script setup>
import { ref, watch, computed } from "vue";
import { Link, useForm, router } from "@inertiajs/vue3";
import axios from "axios";
import { route } from "ziggy-js";
import SelectInput from "@/Shared/SelectInput.vue";
import PrayerTimes from "../PrayerTimes.vue";

const props = defineProps({
    divisions: { type: Array, default: () => [] },
    sarades: { type: Object, default: () => null },
    bivag: { type: Object, default: () => null },
    allNews: {
        type: Object,
        default: () => ({ data: [], links: [], current_page: 1, last_page: 1 }),
    },
    activeTab: { type: String, default: "sarades" },
});

// ==================== TABS ====================
const activeTab = ref(props.activeTab || "sarades");

const tabs = computed(() => [
    { id: "sarades", name: "সারাদেশ" },
    ...(props.bivag?.subcategories || []).map((s) => ({
        id: String(s.id),
        name: s.name,
    })),
]);

// ==================== NEWS (server-paginated) ====================
const displayNews = computed(() => props.allNews?.data ?? []);

// ==================== TAB SWITCH ====================
function changeTab(tabId) {
    activeTab.value = tabId;
    router.get(
        route("home"),
        { tab: tabId },
        {
            preserveScroll: true,
            preserveState: true,
            only: ["allNews", "activeTab"],
        },
    );
}

watch(
    () => props.activeTab,
    (v) => (activeTab.value = v),
);

// ==================== PAGINATION ====================
function goToPage(url) {
    if (!url) return;
    router.get(url, {}, { preserveScroll: true, preserveState: true });
}

// ==================== IMAGE HELPERS ====================
function imgUrl(path, fallback = "/images/default.jpg") {
    if (!path || !String(path).trim()) return fallback;
    const p = String(path).trim();
    if (/^https?:\/\//i.test(p)) return p;
    if (p.startsWith("/")) return p;
    return `/storage/${p}`;
}

function truncate(text, words = 10) {
    if (!text) return "";
    const parts = text.split(" ");
    return parts.length > words
        ? parts.slice(0, words).join(" ") + "..."
        : text;
}

// ==================== LOCATION FILTER ====================
const form = useForm({
    division: "",
    district: "",
    upazila: "",
});

const districts = ref([]);
const upazilas = ref([]);

watch(
    () => form.division,
    async (divisionId) => {
        form.district = "";
        form.upazila = "";
        upazilas.value = [];
        if (divisionId) {
            try {
                const res = await axios.get(`/districts/${divisionId}`);
                districts.value = res.data;
            } catch (e) {
                console.error(e);
            }
        } else {
            districts.value = [];
        }
    },
);

watch(
    () => form.district,
    async (districtId) => {
        form.upazila = "";
        if (districtId) {
            try {
                const res = await axios.get(`/upazilas/${districtId}`);
                upazilas.value = res.data;
            } catch (e) {
                console.error(e);
            }
        } else {
            upazilas.value = [];
        }
    },
);
</script>

<template>
    <section
        class="py-6 sm:py-8 bg-slate-50 font-['Hind_Siliguri','Roboto',sans-serif]"
    >
        <div class="mx-auto max-w-7xl px-3 sm:px-4 lg:px-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 lg:gap-6">
                <!-- ==================================================
                     LEFT: NEWS + TABS (2/3 on desktop)
                =================================================== -->
                <div class="lg:col-span-2">
                    <!-- Tabs -->
                    <div class="bg-white rounded-2xl shadow-sm p-2 mb-4">
                        <div class="flex gap-1.5 overflow-x-auto no-scrollbar">
                            <button
                                v-for="tab in tabs"
                                :key="tab.id"
                                type="button"
                                class="flex-shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900"
                                :class="{
                                    'bg-gradient-to-r from-[#112e64] to-[#3e6bb9] text-white shadow-md hover:from-[#112e64] hover:to-[#3e6bb9]':
                                        activeTab === tab.id,
                                }"
                                @click="changeTab(tab.id)"
                            >
                                {{ tab.name }}
                            </button>
                        </div>
                    </div>

                    <!-- News grid (6 cards per page) -->
                    <div
                        v-if="displayNews.length"
                        class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-3.5"
                    >
                        <Link
                            v-for="item in displayNews"
                            :key="item.id"
                            :href="route('news.details', item.slug)"
                            class="block bg-white rounded-xl overflow-hidden shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 group"
                        >
                            <div
                                class="w-full aspect-[16/10] overflow-hidden bg-slate-200"
                            >
                                <img
                                    :src="imgUrl(item.image)"
                                    :alt="item.title"
                                    loading="lazy"
                                    class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    @error="
                                        (e) =>
                                            (e.target.src =
                                                '/images/default.jpg')
                                    "
                                />
                            </div>
                            <h3
                                class="px-2.5 sm:px-3 py-2.5 text-[0.82rem] sm:text-sm leading-7 font-semibold text-slate-800 line-clamp-2 group-hover:text-[#112e64] transition-colors"
                            >
                                {{ truncate(item.title, 5) }}
                            </h3>
                        </Link>
                    </div>

                    <!-- Empty state -->
                    <div
                        v-else
                        class="flex flex-col items-center justify-center gap-2 py-10 px-4 bg-white rounded-2xl border border-dashed border-slate-200 text-slate-400"
                    >
                        <i
                            class="fa-regular fa-newspaper text-3xl opacity-50"
                        ></i>
                        <p class="text-sm">কোনো সংবাদ পাওয়া যায়নি</p>
                    </div>

                    <!-- ==================== PAGINATION ==================== -->
                    <nav
                        v-if="allNews?.last_page > 1"
                        class="mt-6 flex flex-wrap items-center justify-center gap-1.5"
                        aria-label="Pagination"
                    >
                        <!-- Prev -->
                        <button
                            v-if="allNews.prev_page_url"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-100"
                            @click="goToPage(allNews.prev_page_url)"
                        >
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                        <span
                            v-else
                            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-sm"
                        >
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </span>

                        <!-- Page numbers -->
                        <button
                            v-for="(link, i) in allNews.links"
                            :key="i"
                            v-show="i !== 0 && i !== allNews.links.length - 1"
                            :disabled="!link.url"
                            class="px-3 py-1.5 min-w-[36px] rounded-lg border text-sm font-semibold transition"
                            :class="{
                                'bg-gradient-to-r from-[#112e64] to-[#3e6bb9] text-white border-transparent shadow':
                                    link.active,
                                'bg-white text-slate-700 border-slate-300 hover:bg-slate-100':
                                    !link.active && link.url,
                                'bg-slate-50 text-slate-400 border-slate-200 cursor-not-allowed':
                                    !link.url && !link.active,
                            }"
                            @click="link.url && goToPage(link.url)"
                            v-html="link.label"
                        ></button>

                        <!-- Next -->
                        <button
                            v-if="allNews.next_page_url"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-100"
                            @click="goToPage(allNews.next_page_url)"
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

                <!-- ==================================================
                     RIGHT: FILTER + PRAYER (1/3 on desktop)
                =================================================== -->
                <aside class="lg:col-span-1 space-y-4">
                    <!-- Filter card -->
                    <div class="bg-white rounded-2xl overflow-hidden shadow-sm">
                        <div
                            class="flex items-center justify-center gap-2 px-4 py-3 bg-gradient-to-r from-[#112e64] to-[#3e6bb9] text-white font-bold text-sm"
                        >
                            <i
                                class="fa-solid fa-location-dot text-xs opacity-90"
                            ></i>
                            এক ক্লিকে বিভাগের খবর
                        </div>

                        <div class="p-3.5 flex flex-col gap-3">
                            <div
                                class="grid grid-cols-2 gap-2.5 max-[400px]:grid-cols-1"
                            >
                                <SelectInput
                                    class="text-slate-800"
                                    v-model="form.division"
                                    :options="
                                        divisions.map((d) => ({
                                            label: d.bn_name,
                                            value: d.id,
                                        }))
                                    "
                                    placeholder="বিভাগ"
                                />
                                <SelectInput
                                    class="text-slate-800"
                                    v-model="form.district"
                                    :options="
                                        districts.map((d) => ({
                                            label: d.bn_name,
                                            value: d.id,
                                        }))
                                    "
                                    placeholder="জেলা"
                                />
                                <SelectInput
                                    class="text-slate-800 col-span-2 max-[400px]:col-span-1"
                                    v-model="form.upazila"
                                    :options="
                                        upazilas.map((u) => ({
                                            label: u.bn_name,
                                            value: u.id,
                                        }))
                                    "
                                    placeholder="উপজেলা"
                                />
                            </div>

                            <button
                                type="button"
                                class="flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-gradient-to-r from-[#00930c] to-[#00b515] text-white font-bold text-sm shadow-md hover:shadow-lg hover:-translate-y-0.5 active:translate-y-0 transition"
                            >
                                <i
                                    class="fa-solid fa-magnifying-glass text-xs"
                                ></i>
                                অনুসন্ধান করুন
                            </button>
                        </div>
                    </div>

                    <!-- Prayer times -->
                    <PrayerTimes />
                </aside>
            </div>
        </div>
    </section>
</template>

<style scoped>
aside {
    background-color: transparent !important;
}
.no-scrollbar {
    scrollbar-width: none;
    -ms-overflow-style: none;
}
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
</style>
