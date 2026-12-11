<script setup>
import Layout from "@/Components/Layout.vue";
import { Head, Link } from "@inertiajs/vue3";
import { route } from "ziggy-js";

defineProps({
    courses: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Courses" />
    <Layout>
        <div class="py-6 sm:py-8">
            <div class="container mx-auto px-3 sm:px-4 lg:px-6 font-robo">
                <div class="mb-6">
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">
                        <i
                            class="fa-solid fa-graduation-cap text-green-600 mr-2"
                        ></i>
                        কোর্স সমূহ
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        প্রথম কয়েকটি ভিডিও ফ্রি। সম্পূর্ণ কোর্স দেখতে কিনুন।
                    </p>
                </div>

                <div
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5"
                >
                    <div
                        v-for="c in courses"
                        :key="c.id"
                        class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden hover:shadow-lg transition group"
                    >
                        <div
                            class="relative aspect-video bg-gradient-to-br from-green-500 to-green-700"
                        >
                            <img
                                v-if="c.thumbnail"
                                :src="c.thumbnail"
                                :alt="c.title"
                                class="w-full h-full object-cover"
                            />
                            <div
                                v-else
                                class="w-full h-full flex items-center justify-center text-white/80"
                            >
                                <i class="fa-solid fa-play-circle text-6xl"></i>
                            </div>

                            <span
                                v-if="c.has_access"
                                class="absolute top-2 left-2 bg-green-600 text-white text-xs font-bold px-2 py-1 rounded"
                            >
                                <i class="fa-solid fa-check mr-1"></i> PURCHASED
                            </span>
                            <span
                                v-else-if="c.pending"
                                class="absolute top-2 left-2 bg-amber-500 text-white text-xs font-bold px-2 py-1 rounded"
                            >
                                <i class="fa-solid fa-clock mr-1"></i> PENDING
                            </span>
                        </div>

                        <div class="p-5">
                            <h3
                                class="font-bold text-lg text-slate-800 line-clamp-2 mb-2"
                            >
                                {{ c.title }}
                            </h3>
                            <p class="text-xs text-slate-500 line-clamp-2 mb-3">
                                {{ c.description }}
                            </p>

                            <div
                                class="flex items-center justify-between text-sm mb-4"
                            >
                                <span class="text-slate-600">
                                    <i
                                        class="fa-solid fa-video mr-1 text-green-600"
                                    ></i>
                                    {{ c.videos_count }} videos
                                </span>
                                <span class="font-bold text-green-700">
                                    {{ c.price > 0 ? `৳ ${c.price}` : "FREE" }}
                                </span>
                            </div>

                            <Link
                                :href="route('courses.show', c.slug)"
                                class="w-full inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold text-sm py-2.5 rounded-lg transition"
                            >
                                <i class="fa-solid fa-play"></i>
                                {{
                                    c.has_access
                                        ? "View Course"
                                        : "View Details"
                                }}
                            </Link>
                        </div>
                    </div>
                </div>

                <div
                    v-if="!courses.length"
                    class="text-center py-20 text-slate-400"
                >
                    <i class="fa-solid fa-graduation-cap text-5xl mb-3"></i>
                    <p>কোনো কোর্স পাওয়া যায়নি।</p>
                </div>
            </div>
        </div>
    </Layout>
</template>
