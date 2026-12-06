<script setup>
import { Head, Link } from "@inertiajs/vue3";
import Layout from "@/Components/FrontEnd/Reporter/Layout.vue";
import { route } from "ziggy-js";
import axios from "axios";
import { ref, computed } from "vue";

const props = defineProps({
    package: { type: Object, required: true },
    related: { type: Array, default: () => [] },
});

const activeImage = ref(0);
const adding = ref(false);
const cartCount = ref(0);

const images = computed(() => {
    const arr = (props.package.images || []).map(
        (img) => `/storage/${img.image}`,
    );
    return arr.length ? arr : [null];
});

const price = computed(
    () => props.package.discount_price ?? props.package.price,
);

const discountPct = computed(() => {
    if (!props.package.discount_price || !props.package.price) return 0;
    return Math.round(
        (1 - props.package.discount_price / props.package.price) * 100,
    );
});

async function addToCart() {
    adding.value = true;
    try {
        const { data } = await axios.post(route("reporter.cart.add"), {
            package_id: props.package.id,
            quantity: 1,
        });
        cartCount.value = data.cart_count;
        window.dispatchEvent(
            new CustomEvent("cart-updated", {
                detail: { count: data.cart_count },
            }),
        );
        alert("কার্টে যোগ হয়েছে!");
    } catch {
        alert("সমস্যা হয়েছে, আবার চেষ্টা করুন।");
    } finally {
        adding.value = false;
    }
}

function formatPrice(v) {
    if (v === null || v === undefined) return "—";
    return "৳" + Number(v).toLocaleString();
}
</script>

<template>
    <Head :title="props.package.name" />
    <Layout>
        <div>
            <!-- Breadcrumb -->
            <div class="text-sm text-slate-500 mb-4">
                <Link
                    :href="route('dashboard.reporter')"
                    class="hover:text-green-600"
                >
                    Dashboard
                </Link>
                <i class="fa-solid fa-chevron-right text-[10px] mx-2"></i>
                <span class="text-slate-700">Package Details</span>
            </div>

            <div class="flex flex-col lg:flex-row gap-8">
                <!-- Gallery -->
                <div class="w-full lg:w-1/2">
                    <div
                        class="bg-white rounded-2xl border border-slate-200 overflow-hidden"
                    >
                        <div class="aspect-square bg-slate-100">
                            <img
                                v-if="images[activeImage]"
                                :src="images[activeImage]"
                                :alt="props.package.name"
                                class="w-full h-full object-cover"
                            />
                            <div
                                v-else
                                class="w-full h-full flex items-center justify-center text-slate-300"
                            >
                                <i class="fa-solid fa-image text-6xl"></i>
                            </div>
                        </div>

                        <!-- Thumbnails -->
                        <div
                            v-if="images.length > 1"
                            class="p-3 flex gap-2 overflow-x-auto"
                        >
                            <button
                                v-for="(img, i) in images"
                                :key="i"
                                @click="activeImage = i"
                                class="flex-shrink-0 w-16 h-16 rounded-lg overflow-hidden border-2 transition"
                                :class="
                                    activeImage === i
                                        ? 'border-green-600'
                                        : 'border-slate-200'
                                "
                            >
                                <img
                                    :src="img"
                                    class="w-full h-full object-cover"
                                />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Info -->
                <div class="w-full lg:w-1/2">
                    <h1
                        class="text-2xl sm:text-3xl font-bold text-slate-800 mb-3"
                    >
                        {{ props.package.name }}
                    </h1>

                    <p
                        v-if="props.package.description"
                        class="text-slate-600 mb-5 leading-relaxed"
                    >
                        {{ props.package.description }}
                    </p>

                    <!-- Price -->
                    <div class="bg-slate-50 rounded-xl p-5 mb-5">
                        <div class="flex items-baseline gap-3">
                            <span class="text-3xl font-bold text-green-600">
                                {{ formatPrice(price) }}
                            </span>
                            <span
                                v-if="
                                    props.package.discount_price &&
                                    props.package.discount_price <
                                        props.package.price
                                "
                                class="text-lg text-slate-400 line-through"
                            >
                                {{ formatPrice(props.package.price) }}
                            </span>
                            <span
                                v-if="discountPct > 0"
                                class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded"
                            >
                                -{{ discountPct }}%
                            </span>
                        </div>
                    </div>

                    <!-- Items -->
                    <div class="mb-6">
                        <h2 class="text-lg font-bold text-slate-800 mb-3">
                            <i
                                class="fa-solid fa-list-check text-green-600 mr-2"
                            ></i>
                            প্যাকেজে যা যা আছে
                        </h2>
                        <div class="space-y-2">
                            <div
                                v-for="item in props.package.items"
                                :key="item.id"
                                class="flex items-center justify-between bg-white border border-slate-200 rounded-lg px-4 py-3"
                            >
                                <div class="flex items-center gap-3">
                                    <span
                                        class="w-7 h-7 rounded-full bg-green-100 text-green-600 text-xs font-bold flex items-center justify-center"
                                    >
                                        <i
                                            class="fa-solid fa-check text-[10px]"
                                        ></i>
                                    </span>
                                    <span
                                        class="font-semibold text-slate-700"
                                        >{{ item.name }}</span
                                    >
                                </div>
                                <span class="text-slate-600 text-sm">
                                    {{ item.quantity }} {{ item.unit || "" }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="flex gap-3">
                        <button
                            @click="addToCart"
                            :disabled="adding"
                            class="flex-1 bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 rounded-xl shadow-lg transition flex items-center justify-center gap-2 disabled:opacity-60"
                        >
                            <i
                                v-if="adding"
                                class="fa-solid fa-spinner fa-spin"
                            ></i>
                            <i v-else class="fa-solid fa-cart-plus"></i>
                            {{ adding ? "যোগ হচ্ছে..." : "Add to Cart" }}
                        </button>
                        <Link
                            :href="route('reporter.cart.index')"
                            class="flex-1 border-2 border-slate-300 hover:border-green-500 hover:text-green-600 text-slate-700 font-bold py-3.5 rounded-xl transition text-center"
                        >
                            <i class="fa-solid fa-cart-shopping mr-2"></i>
                            Go to Cart
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Related packages -->
            <section v-if="props.related.length" class="mt-12">
                <h2 class="text-xl font-bold text-slate-800 mb-4">
                    সম্পর্কিত প্যাকেজ
                </h2>
                <div
                    class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4"
                >
                    <Link
                        v-for="pkg in props.related"
                        :key="pkg.id"
                        :href="route('package.details', pkg.slug)"
                        class="bg-white rounded-xl border border-slate-200 overflow-hidden hover:shadow-lg transition group"
                    >
                        <div class="aspect-square bg-slate-100">
                            <img
                                v-if="pkg.cover_image"
                                :src="pkg.cover_image"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform"
                            />
                            <div
                                v-else
                                class="w-full h-full flex items-center justify-center text-slate-300"
                            >
                                <i class="fa-solid fa-image text-3xl"></i>
                            </div>
                        </div>
                        <div class="p-3">
                            <p
                                class="font-bold text-slate-800 text-sm line-clamp-1"
                            >
                                {{ pkg.name }}
                            </p>
                            <p class="text-green-600 font-bold mt-1">
                                {{
                                    formatPrice(pkg.discount_price ?? pkg.price)
                                }}
                            </p>
                        </div>
                    </Link>
                </div>
            </section>
        </div>
    </Layout>
</template>
