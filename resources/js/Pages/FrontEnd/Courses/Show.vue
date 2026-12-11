<script setup>
import Layout from "@/Components/Layout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import { ref } from "vue";

const props = defineProps({
    course: { type: Object, required: true },
    videos: { type: Array, default: () => [] },
    hasAccess: { type: Boolean, default: false },
    pendingPurchase: { type: Object, default: null },
});

const showPurchaseModal = ref(false);

const form = useForm({
    payment_method: "bkash",
    transaction_id: "",
    payment_proof: null,
});

function submitPurchase() {
    form.post(route("courses.purchase", props.course.id), {
        preserveScroll: true,
        onSuccess: () => {
            showPurchaseModal.value = false;
        },
    });
}
</script>

<template>
    <Head :title="course.title" />
    <Layout>
        <div class="py-6 sm:py-8">
            <div class="container mx-auto px-3 sm:px-4 lg:px-6 font-robo">
                <Link
                    :href="route('courses.index')"
                    class="inline-flex items-center gap-2 text-sm text-slate-600 hover:text-green-600 mb-4"
                >
                    <i class="fa-solid fa-arrow-left"></i> All Courses
                </Link>

                <!-- Course header -->
                <div
                    class="bg-gradient-to-r from-green-600 to-green-700 rounded-2xl p-6 sm:p-8 mb-6 text-white"
                >
                    <h1 class="text-2xl sm:text-3xl font-bold mb-2">
                        {{ course.title }}
                    </h1>
                    <p class="text-green-100 text-sm mb-4">
                        {{ course.description }}
                    </p>

                    <div class="flex items-center gap-4 flex-wrap text-sm">
                        <span
                            ><i class="fa-solid fa-video mr-1"></i>
                            {{ videos.length }} videos</span
                        >
                        <span
                            ><i class="fa-solid fa-tag mr-1"></i> ৳
                            {{ course.price }}</span
                        >
                        <span
                            v-if="videos.filter((v) => v.is_free).length > 0"
                            class="bg-white/20 px-2 py-1 rounded"
                        >
                            <i class="fa-solid fa-gift mr-1"></i>
                            {{ videos.filter((v) => v.is_free).length }} টি ফ্রি
                            ভিডিও
                        </span>
                    </div>
                </div>

                <!-- Access banner -->
                <div
                    v-if="hasAccess"
                    class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6 flex items-center gap-3"
                >
                    <i
                        class="fa-solid fa-circle-check text-2xl text-green-600"
                    ></i>
                    <div>
                        <p class="font-bold text-green-800">
                            আপনার সম্পূর্ণ অ্যাক্সেস আছে
                        </p>
                        <p class="text-xs text-green-700 mt-2">
                            সব ভিডিও দেখতে পারবেন।
                        </p>
                    </div>
                </div>

                <div
                    v-else-if="pendingPurchase"
                    class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6 flex items-center gap-3"
                >
                    <i class="fa-solid fa-clock text-2xl text-amber-600"></i>
                    <div>
                        <p class="font-bold text-amber-800">পেমেন্ট পেন্ডিং</p>
                        <p class="text-xs text-amber-700 mt-2">
                            অ্যাডমিন অনুমোদনের জন্য অপেক্ষা করুন।
                        </p>
                    </div>
                </div>

                <div
                    v-else
                    class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6 flex items-center gap-3 flex-wrap"
                >
                    <i class="fa-solid fa-lock text-2xl text-blue-600"></i>
                    <div class="flex-1">
                        <p class="font-bold text-blue-800">
                            কিছু ভিডিও ফ্রি, বাকিগুলো লকড (Please Contact :
                            01320991356)
                        </p>
                        <p class="text-xs text-blue-700 mt-2">
                            সব ভিডিও দেখতে কোর্সটি কিনুন।
                        </p>
                    </div>
                    <button
                        @click="showPurchaseModal = true"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2 rounded-lg text-sm"
                    >
                        <i class="fa-solid fa-shopping-cart mr-1"></i>
                        ৳ {{ course.price }} — কিনুন
                    </button>
                </div>

                <!-- ==================== VIDEOS GRID (3 per row) ==================== -->
                <div
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5"
                >
                    <div
                        v-for="v in videos"
                        :key="v.id"
                        class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden hover:shadow-lg transition group"
                    >
                        <!-- Thumbnail -->
                        <div class="relative aspect-video bg-slate-100">
                            <img
                                v-if="v.thumbnail"
                                :src="v.thumbnail"
                                :alt="v.title"
                                class="w-full h-full object-cover"
                            />
                            <div
                                v-else
                                class="w-full h-full flex items-center justify-center text-slate-400"
                            >
                                <i class="fa-solid fa-video text-4xl"></i>
                            </div>

                            <!-- Badge -->
                            <span
                                v-if="v.is_free"
                                class="absolute top-2 left-2 bg-green-600 text-white text-[10px] font-bold px-2 py-0.5 rounded"
                            >
                                FREE
                            </span>
                            <span
                                v-else-if="!v.can_watch"
                                class="absolute top-2 left-2 bg-red-600 text-white text-[10px] font-bold px-2 py-0.5 rounded"
                            >
                                <i class="fa-solid fa-lock mr-1"></i>LOCKED
                            </span>

                            <!-- Video number -->
                            <span
                                class="absolute top-2 right-2 bg-black/60 text-white text-[10px] font-bold px-2 py-0.5 rounded"
                            >
                                Video {{ v.position }}
                            </span>

                            <!-- Locked overlay -->
                            <div
                                v-if="!v.can_watch"
                                class="absolute inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center"
                            >
                                <i
                                    class="fa-solid fa-lock text-white text-4xl"
                                ></i>
                            </div>

                            <!-- Play button overlay (only if can watch) -->
                            <div
                                v-else
                                class="absolute inset-0 bg-black/0 group-hover:bg-black/30 transition flex items-center justify-center"
                            >
                                <div
                                    class="w-12 h-12 rounded-full bg-green-600 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition"
                                >
                                    <i class="fa-solid fa-play"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Info -->
                        <div class="p-4">
                            <h3
                                class="font-bold text-slate-800 line-clamp-2 mb-1"
                            >
                                {{ v.title }}
                            </h3>
                            <p class="text-xs text-slate-500 line-clamp-2 mb-3">
                                {{ v.description }}
                            </p>

                            <div
                                class="flex items-center justify-between text-xs text-slate-500 mb-3"
                            >
                                <span v-if="v.duration">
                                    <i class="fa-regular fa-clock mr-1"></i
                                    >{{ v.duration }}
                                </span>
                                <span v-else class="italic text-slate-400"
                                    >No duration</span
                                >
                            </div>

                            <Link
                                v-if="v.can_watch"
                                :href="
                                    route('courses.watch', {
                                        courseSlug: course.slug,
                                        video: v.id,
                                    })
                                "
                                class="w-full inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold text-sm py-2 rounded-lg transition"
                            >
                                <i class="fa-solid fa-play"></i> Watch Now
                            </Link>
                            <button
                                v-else
                                disabled
                                class="w-full inline-flex items-center justify-center gap-2 bg-slate-200 text-slate-500 font-semibold text-sm py-2 rounded-lg cursor-not-allowed"
                            >
                                <i class="fa-solid fa-lock"></i> Locked
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="!videos.length"
                    class="text-center py-16 text-slate-400"
                >
                    <i class="fa-solid fa-video-slash text-5xl mb-3"></i>
                    <p>এই কোর্সে এখনো কোনো ভিডিও যোগ করা হয়নি।</p>
                </div>
            </div>
        </div>

        <!-- Purchase modal (unchanged) -->
        <Teleport to="body">
            <div
                v-if="showPurchaseModal"
                class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
                @click.self="showPurchaseModal = false"
            >
                <div
                    class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden"
                >
                    <div
                        class="bg-gradient-to-r from-green-600 to-green-700 px-6 py-4"
                    >
                        <h3 class="text-white font-bold text-lg">
                            কোর্স কিনুন
                        </h3>
                        <p class="text-blue-100 text-xs">
                            ৳ {{ course.price }} — {{ course.title }}
                        </p>
                    </div>

                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-sm font-semibold mb-1"
                                >পেমেন্ট মেথড</label
                            >
                            <select
                                v-model="form.payment_method"
                                class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"
                            >
                                <option value="bkash">বিকাশ</option>
                                <option value="nagad">নগদ</option>
                                <option value="rocket">রকেট</option>
                                <option value="bank">ব্যাংক</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-1"
                                >Transaction ID</label
                            >
                            <input
                                v-model="form.transaction_id"
                                type="text"
                                placeholder="TRX123456"
                                class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none"
                            />
                            <p
                                v-if="form.errors.transaction_id"
                                class="text-red-500 text-xs mt-1"
                            >
                                {{ form.errors.transaction_id }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-1"
                                >পেমেন্ট প্রুফ (ঐচ্ছিক)</label
                            >
                            <input
                                type="file"
                                accept="image/*"
                                @change="
                                    form.payment_proof = $event.target.files[0]
                                "
                                class="w-full text-sm border border-slate-300 rounded-lg px-3 py-2"
                            />
                        </div>

                        <p
                            v-if="form.errors.purchase"
                            class="text-red-500 text-xs"
                        >
                            {{ form.errors.purchase }}
                        </p>

                        <div class="flex gap-3 pt-2">
                            <button
                                @click="showPurchaseModal = false"
                                class="flex-1 px-4 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                বাতিল
                            </button>
                            <button
                                @click="submitPurchase"
                                :disabled="form.processing"
                                class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold disabled:opacity-50"
                            >
                                <i
                                    v-if="form.processing"
                                    class="fa-solid fa-spinner fa-spin mr-1"
                                ></i>
                                জমা দিন
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </Layout>
</template>
