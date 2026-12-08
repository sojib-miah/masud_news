<script setup>
import { Link } from "@inertiajs/vue3";
import { route } from "ziggy-js";

const props = defineProps({
    sompadokiyos: {
        type: Array,
        default: () => [],
    },
    dhormos: {
        type: Array,
        default: () => [],
    },
});

// ---------- Safe helpers ----------
function imgUrl(path) {
    if (!path || !String(path).trim()) return "/images/default.jpg";
    const p = String(path).trim();
    if (/^https?:\/\//i.test(p)) return p;
    if (p.startsWith("/")) return p;
    return `/storage/${p}`;
}

function stripHtml(html) {
    if (!html) return "";
    return String(html).replace(/<[^>]*>/g, "");
}

function descCut(html, len = 150) {
    const text = stripHtml(html).trim();
    return text.length > len ? text.slice(0, len) + " ..." : text;
}

function truncate(text, words = 10) {
    if (!text) return "";
    const parts = text.split(" ");
    return parts.length > words
        ? parts.slice(0, words).join(" ") + "..."
        : text;
}

// Build sub-category or category URL safely
function navLink(item) {
    if (item?.category?.slug && item?.slug) {
        // For SubCategory (sompadokiyos)
        return route("all.news", {
            category: item.category.slug,
            subcategory: item.slug,
        });
    }
    if (item?.slug) {
        // For Category (dhormos)
        return route("all.news", { category: item.slug });
    }
    return "#";
}
</script>

<template>
    <section class="py-6 sm:py-8 bg-slate-50 font-robo">
        <div class="container mx-auto px-3 sm:px-4 lg:px-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 lg:gap-6">
                <!-- ==========================================
                     LEFT SIDE: DHORMOS (ধর্ম)
                     ========================================== -->
                <article
                    v-for="category in dhormos"
                    :key="'dhormo-' + category.id"
                    class="relative flex flex-col h-full bg-white rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05),0_8px_24px_rgba(0,0,0,0.06)] overflow-hidden hover:shadow-[0_4px_12px_rgba(0,0,0,0.06),0_16px_36px_rgba(0,147,12,0.1)] hover:-translate-y-0.5 transition-all duration-300"
                >
                    <!-- Subtle Left Accent Bar -->
                    <div
                        class="absolute left-0 top-0 bottom-0 w-1 bg-gradient-to-b from-green-600 to-green-400 opacity-85"
                    ></div>

                    <!-- Header -->
                    <header
                        class="flex items-center gap-2.5 p-3 sm:p-4 bg-white border-b-2 border-green-600"
                    >
                        <div
                            class="inline-flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-gradient-to-br from-green-600 to-green-500 text-white text-sm shadow-md shrink-0"
                        >
                            <i class="fa-solid fa-mosque"></i>
                        </div>
                        <Link
                            :href="navLink(category)"
                            class="flex-1 min-w-0 text-slate-900 font-bold text-base sm:text-lg truncate hover:text-green-600 transition-colors"
                        >
                            {{ category.name }}
                        </Link>
                        <Link
                            :href="navLink(category)"
                            class="inline-flex items-center gap-1 text-green-700 bg-green-50 border border-green-200 text-xs font-semibold px-2.5 py-1 rounded-full hover:bg-green-100 hover:gap-1.5 transition-all shrink-0"
                        >
                            সব দেখুন
                            <i
                                class="fa-solid fa-arrow-right text-[0.7rem]"
                            ></i>
                        </Link>
                    </header>

                    <!-- Body -->
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 flex-1"
                    >
                        <!-- Featured (First News) -->
                        <div
                            v-if="category.news && category.news.length > 0"
                            class="flex flex-col"
                        >
                            <Link
                                :href="
                                    route('news.details', category.news[0].slug)
                                "
                                class="relative block w-full aspect-[16/10] rounded-lg overflow-hidden bg-slate-200 group isolate"
                            >
                                <img
                                    class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    :src="imgUrl(category.news[0].image)"
                                    :alt="category.news[0].title"
                                    loading="lazy"
                                    @error="
                                        (e) =>
                                            (e.target.src =
                                                '/images/default.jpg')
                                    "
                                />
                                <span
                                    class="absolute inset-0 bg-gradient-to-t from-black/35 to-transparent opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"
                                ></span>
                                <span
                                    class="absolute top-2.5 left-2.5 inline-flex items-center gap-1.5 px-2.5 py-1 bg-green-600/90 backdrop-blur-sm text-white text-[0.7rem] font-bold rounded-full shadow-lg"
                                >
                                    <i
                                        class="fa-solid fa-quote-left text-[0.6rem]"
                                    ></i>
                                    {{ category.name }}
                                </span>
                            </Link>

                            <div class="flex flex-col gap-1.5 pt-2.5">
                                <Link
                                    :href="
                                        route(
                                            'news.details',
                                            category.news[0].slug,
                                        )
                                    "
                                    class="text-slate-900 font-bold text-sm sm:text-base leading-snug line-clamp-2 hover:text-green-600 transition-colors"
                                >
                                    {{ truncate(category.news[0].title, 12) }}
                                </Link>
                                <p
                                    class="text-slate-600 text-[0.83rem] leading-relaxed line-clamp-3 italic m-0"
                                >
                                    {{
                                        descCut(
                                            category.news[0].description,
                                            130,
                                        )
                                    }}
                                </p>
                                <Link
                                    :href="
                                        route(
                                            'news.details',
                                            category.news[0].slug,
                                        )
                                    "
                                    class="inline-flex items-center gap-1 text-green-600 text-xs font-semibold hover:gap-2 transition-all mt-1"
                                >
                                    আরও পড়ুন
                                    <i
                                        class="fa-solid fa-angle-right text-[0.7rem]"
                                    ></i>
                                </Link>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div
                            v-else
                            class="flex flex-col items-center justify-center gap-2 py-8 px-3 border border-dashed border-slate-200 rounded-lg bg-slate-50 min-h-[180px]"
                        >
                            <i
                                class="fa-regular fa-file-lines text-3xl text-slate-400 opacity-60"
                            ></i>
                            <p class="text-sm text-slate-500 m-0">
                                কোনো সংবাদ নেই
                            </p>
                        </div>

                        <!-- List (Remaining News) -->
                        <div class="flex flex-col gap-1">
                            <Link
                                v-for="post in category.news?.slice(1, 5) ?? []"
                                :key="post.id"
                                :href="route('news.details', post.slug)"
                                class="flex items-start gap-2.5 py-2 border-b border-dashed border-slate-200 last:border-0 rounded hover:bg-green-50 transition-colors group"
                            >
                                <div
                                    class="shrink-0 w-[72px] h-[54px] sm:w-[82px] sm:h-[60px] rounded-md overflow-hidden bg-slate-200"
                                >
                                    <img
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                        :src="imgUrl(post.image)"
                                        :alt="post.title"
                                        loading="lazy"
                                        @error="
                                            (e) =>
                                                (e.target.src =
                                                    '/images/default.jpg')
                                        "
                                    />
                                </div>
                                <p
                                    class="flex-1 text-[0.83rem] sm:text-[0.86rem] font-medium text-slate-800 leading-snug line-clamp-3 m-0 transition-colors group-hover:text-green-700 pt-0.5"
                                >
                                    {{ truncate(post.title, 9) }}
                                </p>
                            </Link>

                            <!-- Empty list state -->
                            <div
                                v-if="(category.news?.length ?? 0) <= 1"
                                class="flex flex-col items-center justify-center gap-1.5 py-5 px-2 border border-dashed border-slate-200 rounded-lg bg-slate-50"
                            >
                                <i
                                    class="fa-regular fa-file-lines text-2xl text-slate-400 opacity-60"
                                ></i>
                                <p class="text-xs text-slate-500 m-0">
                                    আরও সংবাদ নেই
                                </p>
                            </div>

                            <!-- Footer link -->
                            <div class="flex justify-end mt-auto pt-2">
                                <Link
                                    :href="navLink(category)"
                                    class="inline-flex items-center gap-1 text-green-600 text-[0.8rem] font-semibold hover:text-green-700 hover:gap-1.5 transition-all whitespace-nowrap"
                                >
                                    আরো {{ category.name }}
                                    <i
                                        class="fa-solid fa-angles-right text-[0.65rem]"
                                    ></i>
                                </Link>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- ==========================================
                     RIGHT SIDE: SOMPADOKIYOS (সম্পাদকীয়)
                     ========================================== -->
                <article
                    v-for="category in sompadokiyos"
                    :key="'sompadokiyo-' + category.id"
                    class="relative flex flex-col h-full bg-white rounded-xl shadow-[0_1px_3px_rgba(0,0,0,0.05),0_8px_24px_rgba(0,0,0,0.06)] overflow-hidden hover:shadow-[0_4px_12px_rgba(0,0,0,0.06),0_16px_36px_rgba(0,147,12,0.1)] hover:-translate-y-0.5 transition-all duration-300"
                >
                    <!-- Subtle Left Accent Bar -->
                    <div
                        class="absolute left-0 top-0 bottom-0 w-1 bg-gradient-to-b from-green-600 to-green-400 opacity-85"
                    ></div>

                    <!-- Header -->
                    <header
                        class="flex items-center gap-2.5 p-3 sm:p-4 bg-white border-b-2 border-green-600"
                    >
                        <div
                            class="inline-flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-gradient-to-br from-green-600 to-green-500 text-white text-sm shadow-md shrink-0"
                        >
                            <i class="fa-solid fa-feather-pointed"></i>
                        </div>
                        <Link
                            :href="navLink(category)"
                            class="flex-1 min-w-0 text-slate-900 font-bold text-base sm:text-lg truncate hover:text-green-600 transition-colors"
                        >
                            {{ category.name }}
                        </Link>
                        <Link
                            :href="navLink(category)"
                            class="inline-flex items-center gap-1 text-green-700 bg-green-50 border border-green-200 text-xs font-semibold px-2.5 py-1 rounded-full hover:bg-green-100 hover:gap-1.5 transition-all shrink-0"
                        >
                            সব দেখুন
                            <i
                                class="fa-solid fa-arrow-right text-[0.7rem]"
                            ></i>
                        </Link>
                    </header>

                    <!-- Body -->
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 flex-1"
                    >
                        <!-- Featured (First News) -->
                        <div
                            v-if="category.news && category.news.length > 0"
                            class="flex flex-col"
                        >
                            <Link
                                :href="
                                    route('news.details', category.news[0].slug)
                                "
                                class="relative block w-full aspect-[16/10] rounded-lg overflow-hidden bg-slate-200 group isolate"
                            >
                                <img
                                    class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    :src="imgUrl(category.news[0].image)"
                                    :alt="category.news[0].title"
                                    loading="lazy"
                                    @error="
                                        (e) =>
                                            (e.target.src =
                                                '/images/default.jpg')
                                    "
                                />
                                <span
                                    class="absolute inset-0 bg-gradient-to-t from-black/35 to-transparent opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"
                                ></span>
                                <span
                                    class="absolute top-2.5 left-2.5 inline-flex items-center gap-1.5 px-2.5 py-1 bg-green-600/90 backdrop-blur-sm text-white text-[0.7rem] font-bold rounded-full shadow-lg"
                                >
                                    <i
                                        class="fa-solid fa-quote-left text-[0.6rem]"
                                    ></i>
                                    {{ category.name }}
                                </span>
                            </Link>

                            <div class="flex flex-col gap-1.5 pt-2.5">
                                <Link
                                    :href="
                                        route(
                                            'news.details',
                                            category.news[0].slug,
                                        )
                                    "
                                    class="text-slate-900 font-bold text-sm sm:text-base leading-snug line-clamp-2 hover:text-green-600 transition-colors"
                                >
                                    {{ truncate(category.news[0].title, 12) }}
                                </Link>
                                <p
                                    class="text-slate-600 text-[0.83rem] leading-relaxed line-clamp-3 italic m-0"
                                >
                                    {{
                                        descCut(
                                            category.news[0].description,
                                            130,
                                        )
                                    }}
                                </p>
                                <Link
                                    :href="
                                        route(
                                            'news.details',
                                            category.news[0].slug,
                                        )
                                    "
                                    class="inline-flex items-center gap-1 text-green-600 text-xs font-semibold hover:gap-2 transition-all mt-1"
                                >
                                    আরও পড়ুন
                                    <i
                                        class="fa-solid fa-angle-right text-[0.7rem]"
                                    ></i>
                                </Link>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div
                            v-else
                            class="flex flex-col items-center justify-center gap-2 py-8 px-3 border border-dashed border-slate-200 rounded-lg bg-slate-50 min-h-[180px]"
                        >
                            <i
                                class="fa-regular fa-file-lines text-3xl text-slate-400 opacity-60"
                            ></i>
                            <p class="text-sm text-slate-500 m-0">
                                কোনো সংবাদ নেই
                            </p>
                        </div>

                        <!-- List (Remaining News) -->
                        <div class="flex flex-col gap-1">
                            <Link
                                v-for="post in category.news?.slice(1, 5) ?? []"
                                :key="post.id"
                                :href="route('news.details', post.slug)"
                                class="flex items-start gap-2.5 py-2 border-b border-dashed border-slate-200 last:border-0 rounded hover:bg-green-50 transition-colors group"
                            >
                                <div
                                    class="shrink-0 w-[72px] h-[54px] sm:w-[82px] sm:h-[60px] rounded-md overflow-hidden bg-slate-200"
                                >
                                    <img
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                        :src="imgUrl(post.image)"
                                        :alt="post.title"
                                        loading="lazy"
                                        @error="
                                            (e) =>
                                                (e.target.src =
                                                    '/images/default.jpg')
                                        "
                                    />
                                </div>
                                <p
                                    class="flex-1 text-[0.83rem] sm:text-[0.86rem] font-medium text-slate-800 leading-snug line-clamp-3 m-0 transition-colors group-hover:text-green-700 pt-0.5"
                                >
                                    {{ truncate(post.title, 9) }}
                                </p>
                            </Link>

                            <!-- Empty list state -->
                            <div
                                v-if="(category.news?.length ?? 0) <= 1"
                                class="flex flex-col items-center justify-center gap-1.5 py-5 px-2 border border-dashed border-slate-200 rounded-lg bg-slate-50"
                            >
                                <i
                                    class="fa-regular fa-file-lines text-2xl text-slate-400 opacity-60"
                                ></i>
                                <p class="text-xs text-slate-500 m-0">
                                    আরও সংবাদ নেই
                                </p>
                            </div>

                            <!-- Footer link -->
                            <div class="flex justify-end mt-auto pt-2">
                                <Link
                                    :href="navLink(category)"
                                    class="inline-flex items-center gap-1 text-green-600 text-[0.8rem] font-semibold hover:text-green-700 hover:gap-1.5 transition-all whitespace-nowrap"
                                >
                                    আরো {{ category.name }}
                                    <i
                                        class="fa-solid fa-angles-right text-[0.65rem]"
                                    ></i>
                                </Link>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>
