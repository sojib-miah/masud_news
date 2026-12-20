<script setup>
import { Head, Link, usePage } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import Layout from "@/Components/Layout.vue";
import LastPopular from "@/Components/FrontEnd/LastPopular.vue";
import AdBanner from "@/Components/Ad/AdBanner.vue";
import { computed } from "vue";

const props = defineProps({
    reporter: { type: Object, required: true },
    news: { type: Object, required: true },
});

const page = usePage();

// Reporter name
const reporterName = computed(() => props.reporter?.name || "রিপোর্টার");

// Reporter photo
const reporterPhoto = computed(() => {
    const photo = props.reporter?.image;
    return photo ? `/storage/${photo}` : "/images/default.jpg";
});

// Reporter initial (fallback avatar)
const reporterInitial = computed(() => {
    return reporterName.value.charAt(0).toUpperCase();
});

// Location string
const location = computed(() => {
    const rp = props.reporter?.reporter_profile;
    if (!rp) return null;

    // -------- City Corporation path --------
    const hasCityCorp =
        rp.city_corporation ||
        rp.city_corporation_data?.name ||
        rp.ward ||
        rp.ward_data?.name;

    const hasDistrict =
        rp.district ||
        rp.district_data?.name ||
        rp.upazila ||
        rp.upazila_data?.name ||
        rp.union ||
        rp.union_data?.name;

    // If city corporation is set → use city path
    if (hasCityCorp && !hasDistrict) {
        return [
            rp.division_data?.name,
            rp.city_corporation_data?.name,
            rp.ward_data?.name,
        ]
            .filter(Boolean)
            .join(", ");
    }

    // Otherwise → use district path
    return [
        rp.division_data?.name,
        rp.district_data?.name,
        rp.upazila_data?.name,
        rp.union_data?.name,
    ]
        .filter(Boolean)
        .join(", ");
});

// Reporter types
const reporterTypes = computed(
    () => props.reporter?.reporter_profile?.types || [],
);
</script>

<template>
    <Head :title="`${reporterName} — সংবাদ`" />
    <Layout>
        <div class="bg-slate-200 py-5">
            <div class="container mx-auto px-3 sm:px-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <AdBanner :position="2" width="w-full" height="h-40" />
                    <AdBanner :position="3" width="w-full" height="h-40" />
                </div>
            </div>
        </div>

        <section class="py-6 sm:py-8 bg-slate-100">
            <div class="container mx-auto px-3 sm:px-4 lg:px-6 font-robo">
                <!-- Breadcrumb -->
                <nav
                    class="flex items-center gap-2 px-3 py-2.5 mb-5 rounded-xl bg-gradient-to-r from-slate-200 to-slate-100 border border-slate-300 text-sm"
                >
                    <Link :href="route('home')" class="hover:text-green-600">
                        <i class="fa-solid fa-house"></i> হোম
                    </Link>
                    <i class="fa-solid fa-angle-right text-xs"></i>
                    <span class="text-slate-800 font-semibold">{{
                        reporterName
                    }}</span>
                </nav>
                <!-- ==================== MAIN 3-COLUMN LAYOUT ==================== -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <!-- ========== LEFT SIDEBAR — Reporter Profile (3/12) ========== -->
                    <aside class="lg:col-span-3 order-1 lg:order-1">
                        <div
                            class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden lg:sticky lg:top-24"
                        >
                            <!-- Cover banner -->
                            <div
                                class="h-20 bg-gradient-to-r from-green-500 to-green-700"
                            ></div>

                            <!-- Profile picture + info -->
                            <div class="px-5 pb-5 -mt-10 relative">
                                <!-- Photo -->
                                <div
                                    class="w-24 h-24 rounded-full border-4 border-white bg-slate-100 overflow-hidden shadow-lg mx-auto"
                                >
                                    <img
                                        v-if="reporterPhoto"
                                        :src="reporterPhoto"
                                        :alt="reporterName"
                                        class="w-full h-full object-cover"
                                        @error="
                                            (e) =>
                                                (e.target.src =
                                                    '/images/default.jpg')
                                        "
                                    />
                                    <div
                                        v-else
                                        class="w-full h-full flex items-center justify-center bg-gradient-to-br from-green-500 to-green-700 text-white text-3xl font-bold"
                                    >
                                        {{ reporterInitial }}
                                    </div>
                                </div>

                                <!-- Name -->
                                <div class="text-center mt-4">
                                    <h1
                                        class="text-xl font-bold text-slate-800"
                                    >
                                        {{ reporterName }}
                                    </h1>

                                    <!-- Location -->
                                    <p
                                        class="text-sm text-slate-500 mt-1 flex items-center justify-center gap-1"
                                    >
                                        <i
                                            class="fa-solid fa-location-dot text-green-600 text-xs"
                                        ></i>
                                        <span class="truncate">{{
                                            location
                                        }}</span>
                                    </p>

                                    <!-- Reporter types badges -->
                                    <div
                                        v-if="reporterTypes.length"
                                        class="flex flex-wrap justify-center gap-1.5 mt-3"
                                    >
                                        <span
                                            v-for="t in reporterTypes"
                                            :key="t.id"
                                            class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full bg-green-50 text-green-700 border border-green-200"
                                        >
                                            {{ t.name }}
                                        </span>
                                    </div>

                                    <!-- Stats -->
                                    <div class="grid grid-cols-2 gap-2 mt-4">
                                        <div
                                            class="bg-slate-50 rounded-lg px-2 py-2"
                                        >
                                            <p class="text-xs text-slate-400">
                                                মোট সংবাদ
                                            </p>
                                            <p
                                                class="text-lg font-extrabold text-slate-800"
                                            >
                                                {{ props.news.total }}
                                            </p>
                                        </div>
                                        <div
                                            class="bg-slate-50 rounded-lg px-2 py-2"
                                        >
                                            <p class="text-xs text-slate-400">
                                                যোগদান
                                            </p>
                                            <p
                                                class="text-sm font-bold text-slate-800"
                                            >
                                                {{
                                                    new Date(
                                                        props.reporter
                                                            .created_at,
                                                    ).getFullYear()
                                                }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Contact info (optional) -->
                                    <!-- <div
                                    class="mt-4 text-left space-y-1.5 border-t border-slate-100 pt-3"
                                >
                                    <p
                                        v-if="props.reporter.phone"
                                        class="text-xs text-slate-600 flex items-center gap-2"
                                    >
                                        <i
                                            class="fa-solid fa-phone text-green-600 w-4"
                                        ></i>
                                        {{ props.reporter.phone }}
                                    </p>
                                    <p
                                        v-if="props.reporter.email"
                                        class="text-xs text-slate-600 flex items-center gap-2 truncate"
                                    >
                                        <i
                                            class="fa-solid fa-envelope text-green-600 w-4"
                                        ></i>
                                        {{ props.reporter.email }}
                                    </p>
                                </div> -->
                                </div>
                            </div>
                        </div>
                    </aside>

                    <!-- ========== CENTER — News List (6/12) ========== -->
                    <div class="lg:col-span-6 order-2 lg:order-2">
                        <!-- Heading -->
                        <div class="flex items-center gap-2 mb-4">
                            <span class="w-1 h-6 bg-green-600 rounded"></span>
                            <h2
                                class="text-lg sm:text-xl font-bold text-slate-800"
                            >
                                {{ reporterName }}-এর সংবাদ
                            </h2>
                            <span
                                class="text-xs bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full font-semibold"
                            >
                                {{ props.news.total }} টি
                            </span>
                        </div>

                        <!-- Empty state -->
                        <div
                            v-if="!props.news.data.length"
                            class="bg-white rounded-2xl border border-slate-200 p-10 text-center"
                        >
                            <i
                                class="fa-solid fa-newspaper text-4xl text-slate-300 mb-3"
                            ></i>
                            <p class="text-slate-600 font-semibold">
                                এই রিপোর্টারের কোনো সংবাদ নেই।
                            </p>
                        </div>

                        <!-- News grid -->
                        <div v-else class="space-y-4">
                            <div
                                v-for="item in props.news.data"
                                :key="item.id"
                                class="bg-white rounded-xl border border-slate-200 overflow-hidden hover:shadow-lg transition-shadow"
                            >
                                <Link
                                    :href="route('news.details', item.slug)"
                                    class="flex flex-col sm:flex-row"
                                >
                                    <!-- Thumbnail -->
                                    <div
                                        class="w-full sm:w-48 h-48 sm:h-auto flex-shrink-0 bg-slate-100 overflow-hidden"
                                    >
                                        <img
                                            v-if="item.image"
                                            :src="
                                                item.image
                                                    ? `/storage/${item.image}`
                                                    : '/images/default.jpg'
                                            "
                                            :alt="item.title"
                                            class="w-full h-full object-cover hover:scale-105 transition-transform duration-300"
                                            loading="lazy"
                                            @error="
                                                (e) =>
                                                    (e.target.src =
                                                        '/images/default.jpg')
                                            "
                                        />
                                        <div
                                            v-else
                                            class="w-full h-full flex items-center justify-center text-slate-300"
                                        >
                                            <i
                                                class="fa-solid fa-image text-3xl"
                                            ></i>
                                        </div>
                                    </div>

                                    <!-- Content -->
                                    <div class="flex-1 p-4">
                                        <h3
                                            class="font-bold text-slate-800 line-clamp-2 mb-2 hover:text-green-600 transition-colors leading-6"
                                        >
                                            {{ item.title }}
                                        </h3>

                                        <p
                                            class="text-sm text-slate-600 line-clamp-2 mb-3"
                                            v-html="
                                                item.description
                                                    ?.replace(/<[^>]*>/g, '')
                                                    .slice(0, 160) + '...'
                                            "
                                        ></p>

                                        <div
                                            class="flex items-center justify-between text-xs text-slate-400"
                                        >
                                            <span>
                                                <i
                                                    class="fa-regular fa-clock mr-1"
                                                ></i>
                                                {{
                                                    new Date(
                                                        item.created_at,
                                                    ).toLocaleDateString(
                                                        "bn-BD",
                                                        {
                                                            year: "numeric",
                                                            month: "long",
                                                            day: "numeric",
                                                        },
                                                    )
                                                }}
                                            </span>
                                            <span
                                                v-if="item.category"
                                                class="bg-green-50 text-green-700 px-2 py-0.5 rounded font-semibold"
                                            >
                                                {{ item.category.name }}
                                            </span>
                                        </div>
                                    </div>
                                </Link>
                            </div>
                        </div>

                        <!-- Pagination -->
                        <div
                            v-if="props.news.last_page > 1"
                            class="flex flex-wrap items-center justify-center gap-1.5 mt-6"
                        >
                            <template
                                v-for="(link, i) in props.news.links"
                                :key="i"
                            >
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    preserve-scroll
                                    class="min-w-[36px] h-9 flex items-center justify-center rounded-lg px-3 text-xs font-bold transition"
                                    :class="
                                        link.active
                                            ? 'bg-green-600 text-white shadow'
                                            : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'
                                    "
                                    v-html="link.label"
                                />
                                <span
                                    v-else
                                    class="min-w-[36px] h-9 flex items-center justify-center rounded-lg px-3 text-xs font-bold text-slate-300 bg-white border border-slate-100"
                                    v-html="link.label"
                                />
                            </template>
                        </div>
                    </div>

                    <!-- ========== RIGHT SIDEBAR — LastPopular (3/12) ========== -->
                    <aside class="lg:col-span-3 order-3 lg:order-3">
                        <div class="lg:sticky lg:top-24">
                            <LastPopular />
                        </div>
                    </aside>
                </div>
            </div>
        </section>
    </Layout>
</template>

<style scoped>
aside {
    background-color: transparent !important;
}
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
