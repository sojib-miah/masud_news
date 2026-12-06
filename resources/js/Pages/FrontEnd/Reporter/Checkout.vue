<script setup>
import { Head, useForm, usePage, Link } from "@inertiajs/vue3";
import Layout from "@/Components/FrontEnd/Reporter/Layout.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import { ref, watch, nextTick, computed } from "vue";
import { route } from "ziggy-js";

const props = defineProps({
    carts: { type: Array, default: () => [] },
    shops: { type: Array, default: () => [] },
    totalBalance: { type: Number, default: 0 },
    stockMoney: { type: Number, default: 0 },
});

const page = usePage();

const form = useForm({
    name: page.props.auth.user?.name || "",
    email: page.props.auth.user?.email || "",
    phone: page.props.auth.user?.phone || "",
    delivery_type: "inside_dhaka",
    shop_id: "",
    payment_method: "",
    use_balance: false,
    use_stock_money: false,
});

/* ============================================================
 * SAFE PRICE HELPER — works with package OR product fields
 * ============================================================ */
function unitPrice(cart) {
    if (cart.package) {
        return Number(cart.package.discount_price ?? cart.package.price ?? 0);
    }
    if (cart.product) {
        return Number(cart.product.discount_price ?? cart.product.price ?? 0);
    }
    return 0;
}

function lineTotal(cart) {
    return unitPrice(cart) * Number(cart.quantity || 0);
}

function itemName(cart) {
    return cart.package?.name ?? cart.product?.name ?? "—";
}

function itemImage(cart) {
    // packages: images[0].image  →  /storage/...
    if (cart.package?.images?.length) {
        return `/storage/${cart.package.images[0].image}`;
    }
    if (cart.package?.cover_image) {
        return cart.package.cover_image; // already a full URL
    }
    if (cart.product?.image) {
        return `/storage/${cart.product.image}`;
    }
    return "/images/default.jpg";
}

/* ============================================================
 * CALCULATIONS
 * ============================================================ */
const subtotal = computed(() =>
    props.carts.reduce((sum, c) => sum + lineTotal(c), 0),
);

const deliveryCharge = computed(() =>
    form.delivery_type === "outside_dhaka" ? 100 : 0,
);

const balanceUsed = computed(() => {
    if (!form.use_balance) return 0;
    const baseTotal = subtotal.value + deliveryCharge.value;
    const max = baseTotal * 0.2;
    return Math.min(Number(props.totalBalance || 0), max);
});

const stockMoneyUsed = computed(() => {
    if (!form.use_stock_money) return 0;
    const baseTotal = subtotal.value + deliveryCharge.value - balanceUsed.value;
    return Math.min(Number(props.stockMoney || 0), baseTotal);
});

const total = computed(() => {
    let t = subtotal.value + deliveryCharge.value;
    t -= balanceUsed.value;
    t -= stockMoneyUsed.value;
    return Math.max(t, 0);
});

/* ============================================================
 * SUBMIT
 * ============================================================ */
function submit() {
    form.post(route("reporter.checkout.store"), {
        preserveScroll: true,
    });
}

/* ============================================================
 * FOCUS ON ERROR
 * ============================================================ */
const paymentMethodSelect = ref(null);

watch(
    () => form.errors.payment_method,
    async (error) => {
        if (error) {
            await nextTick();
            paymentMethodSelect.value?.focus();
        }
    },
);

/* ============================================================
 * FORMAT
 * ============================================================ */
function formatPrice(v) {
    if (v === null || v === undefined || v === "") return "—";
    return "৳" + Number(v).toLocaleString();
}
</script>

<template>
    <Head title="Checkout" />

    <FlashMessage
        v-if="$page.props.flash?.status"
        :message="$page.props.flash.status"
        type="success"
    />

    <Layout>
        <div class="space-y-6 sm:space-y-8 font-robo">
            <!-- Header -->
            <div class="mb-8">
                <h1
                    class="text-2xl sm:text-3xl font-bold text-slate-800 flex items-center gap-3"
                >
                    <span
                        class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-green-100 text-green-600"
                    >
                        <i class="fa-solid fa-truck-fast"></i>
                    </span>
                    চেকআউট
                </h1>
                <p class="text-slate-500 mt-2 text-sm">
                    অর্ডার সম্পন্ন করতে নিচের তথ্যগুলো পূরণ করুন
                </p>
            </div>

            <!-- Empty cart -->
            <div
                v-if="props.carts.length === 0"
                class="bg-white rounded-2xl border border-slate-200 p-12 text-center"
            >
                <div
                    class="w-20 h-20 mx-auto rounded-full bg-slate-100 flex items-center justify-center mb-4"
                >
                    <i
                        class="fa-solid fa-cart-shopping text-3xl text-slate-400"
                    ></i>
                </div>
                <h2 class="text-xl font-bold text-slate-800 mb-2">
                    কার্ট খালি
                </h2>
                <p class="text-slate-500 mb-6">
                    চেকআউট করতে প্রথমে কার্টে প্যাকেজ যোগ করুন।
                </p>
                <Link
                    :href="route('dashboard.reporter')"
                    class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold px-6 py-3 rounded-xl"
                >
                    <i class="fa-solid fa-arrow-left"></i>
                    প্যাকেজ দেখুন
                </Link>
            </div>

            <!-- Checkout layout -->
            <div v-else class="flex flex-col lg:flex-row gap-8">
                <!-- ==================== LEFT COLUMN: FORM ==================== -->
                <div class="w-full lg:w-2/3 flex flex-col gap-6">
                    <form @submit.prevent="submit" class="flex flex-col gap-6">
                        <!-- 1. CUSTOMER INFO -->
                        <div
                            class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6"
                        >
                            <h2
                                class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2 border-b border-slate-100 pb-3"
                            >
                                <i
                                    class="fa-regular fa-user text-green-600"
                                ></i>
                                গ্রাহকের তথ্য
                            </h2>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="sm:col-span-2">
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                    >
                                        পুরো নাম
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.name"
                                        type="text"
                                        placeholder="আপনার নাম"
                                        class="w-full border border-slate-300 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all outline-none"
                                    />
                                    <div
                                        v-if="form.errors.name"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ form.errors.name }}
                                    </div>
                                </div>

                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                    >
                                        ফোন নম্বর
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.phone"
                                        type="text"
                                        placeholder="01XXXXXXXXX"
                                        class="w-full border border-slate-300 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all outline-none"
                                    />
                                    <div
                                        v-if="form.errors.phone"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ form.errors.phone }}
                                    </div>
                                </div>

                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                    >
                                        ইমেইল
                                        <span
                                            class="text-slate-400 text-xs font-normal"
                                            >(ঐচ্ছিক)</span
                                        >
                                    </label>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        placeholder="example@email.com"
                                        class="w-full border border-slate-300 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all outline-none"
                                    />
                                    <div
                                        v-if="form.errors.email"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ form.errors.email }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. DELIVERY METHOD -->
                        <div
                            class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6"
                        >
                            <h2
                                class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2 border-b border-slate-100 pb-3"
                            >
                                <i
                                    class="fa-solid fa-location-dot text-green-600"
                                ></i>
                                ডেলিভারি মাধ্যম
                            </h2>

                            <div class="flex flex-col gap-3">
                                <label
                                    class="relative flex items-center p-4 border rounded-xl cursor-pointer transition-all"
                                    :class="
                                        form.delivery_type === 'inside_dhaka'
                                            ? 'border-green-500 bg-green-50 ring-1 ring-green-500'
                                            : 'border-slate-200 hover:bg-slate-50'
                                    "
                                >
                                    <input
                                        type="radio"
                                        value="inside_dhaka"
                                        v-model="form.delivery_type"
                                        class="w-4 h-4 text-green-600 focus:ring-green-500 border-slate-300"
                                    />
                                    <div class="ml-3 flex-grow">
                                        <span
                                            class="block text-sm font-bold text-slate-800"
                                        >
                                            ঢাকার ভিতরে
                                        </span>
                                        <span
                                            class="block text-xs text-slate-500 mt-0.5"
                                        >
                                            ডেলিভারি চার্জ: ফ্রি
                                        </span>
                                    </div>
                                </label>

                                <label
                                    class="relative flex items-center p-4 border rounded-xl cursor-pointer transition-all"
                                    :class="
                                        form.delivery_type === 'outside_dhaka'
                                            ? 'border-green-500 bg-green-50 ring-1 ring-green-500'
                                            : 'border-slate-200 hover:bg-slate-50'
                                    "
                                >
                                    <input
                                        type="radio"
                                        value="outside_dhaka"
                                        v-model="form.delivery_type"
                                        class="w-4 h-4 text-green-600 focus:ring-green-500 border-slate-300"
                                    />
                                    <div class="ml-3 flex-grow">
                                        <span
                                            class="block text-sm font-bold text-slate-800"
                                        >
                                            ঢাকার বাহিরে
                                        </span>
                                        <span
                                            class="block text-xs text-slate-500 mt-0.5"
                                        >
                                            ডেলিভারি চার্জ: ৳১০০
                                        </span>
                                    </div>
                                </label>

                                <label
                                    class="relative flex items-center p-4 border rounded-xl cursor-pointer transition-all"
                                    :class="
                                        form.delivery_type === 'shop'
                                            ? 'border-green-500 bg-green-50 ring-1 ring-green-500'
                                            : 'border-slate-200 hover:bg-slate-50'
                                    "
                                >
                                    <input
                                        type="radio"
                                        value="shop"
                                        v-model="form.delivery_type"
                                        class="w-4 h-4 text-green-600 focus:ring-green-500 border-slate-300"
                                    />
                                    <div class="ml-3 flex-grow">
                                        <span
                                            class="block text-sm font-bold text-slate-800"
                                        >
                                            দোকান থেকে সংগ্রহ
                                        </span>
                                        <span
                                            class="block text-xs text-slate-500 mt-0.5"
                                        >
                                            নিজে এসে পণ্য নিয়ে যান (চার্জ ফ্রি)
                                        </span>
                                    </div>
                                </label>
                            </div>
                            <div
                                v-if="form.errors.delivery_type"
                                class="text-red-500 text-xs mt-2"
                            >
                                {{ form.errors.delivery_type }}
                            </div>

                            <div
                                v-if="form.delivery_type === 'shop'"
                                class="mt-4"
                            >
                                <label
                                    class="block text-sm font-semibold text-slate-700 mb-1"
                                >
                                    দোকান নির্বাচন করুন
                                    <span class="text-red-500">*</span>
                                </label>
                                <select
                                    v-model="form.shop_id"
                                    class="w-full border border-slate-300 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none bg-white"
                                >
                                    <option value="">
                                        -- একটি দোকান বেছে নিন --
                                    </option>
                                    <option
                                        v-for="s in shops"
                                        :key="s.id"
                                        :value="s.id"
                                    >
                                        {{ s.name }} - {{ s.location }}
                                    </option>
                                </select>
                                <div
                                    v-if="form.errors.shop_id"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    {{ form.errors.shop_id }}
                                </div>
                            </div>
                        </div>

                        <!-- 3. PAYMENT & WALLET -->
                        <div
                            class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6"
                        >
                            <h2
                                class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2 border-b border-slate-100 pb-3"
                            >
                                <i
                                    class="fa-solid fa-wallet text-green-600"
                                ></i>
                                পেমেন্ট ও ওয়ালেট
                            </h2>

                            <div class="mb-6">
                                <label
                                    class="block text-sm font-semibold text-slate-700 mb-2"
                                >
                                    পেমেন্ট মাধ্যম
                                    <span class="text-red-500">*</span>
                                </label>
                                <select
                                    ref="paymentMethodSelect"
                                    v-model="form.payment_method"
                                    class="w-full border border-slate-300 rounded-lg p-3 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none bg-white font-medium"
                                >
                                    <option value="">
                                        -- পেমেন্ট মাধ্যম নির্বাচন করুন --
                                    </option>
                                    <option value="cod">
                                        ক্যাশ অন ডেলিভারি (COD)
                                    </option>
                                    <option value="bkash">বিকাশ (Bkash)</option>
                                </select>
                                <div
                                    v-if="form.errors.payment_method"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    {{ form.errors.payment_method }}
                                </div>
                            </div>

                            <div
                                class="bg-slate-50 rounded-xl border border-slate-200 p-4 space-y-3"
                            >
                                <label
                                    class="flex items-start gap-3 cursor-pointer"
                                >
                                    <input
                                        type="checkbox"
                                        v-model="form.use_balance"
                                        class="w-4 h-4 mt-1 text-green-600 rounded focus:ring-green-500 border-slate-300"
                                    />
                                    <div>
                                        <span
                                            class="block text-sm font-bold text-slate-800"
                                        >
                                            ব্যালেন্স ব্যবহার করুন
                                        </span>
                                        <span
                                            class="block text-xs text-slate-500 mt-0.5"
                                        >
                                            আপনার ওয়ালেটে আছে:
                                            {{
                                                formatPrice(props.totalBalance)
                                            }}
                                            <br />
                                            <span
                                                class="text-[10px] text-orange-500 font-semibold italic"
                                            >
                                                *সর্বোচ্চ বিলের ২০% পর্যন্ত
                                                ব্যবহার করা যাবে
                                            </span>
                                        </span>
                                    </div>
                                </label>

                                <label
                                    class="items-start gap-3 cursor-pointer hidden"
                                >
                                    <input
                                        type="checkbox"
                                        v-model="form.use_stock_money"
                                        class="w-4 h-4 mt-1 text-green-600 rounded focus:ring-green-500 border-slate-300"
                                    />
                                    <div>
                                        <span
                                            class="block text-sm font-bold text-slate-800"
                                        >
                                            স্টক মানি ব্যবহার করুন
                                        </span>
                                        <span
                                            class="block text-xs text-slate-500 mt-0.5"
                                        >
                                            আপনার স্টক মানি আছে:
                                            {{ formatPrice(props.stockMoney) }}
                                        </span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Submit Button (Mobile Only) -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="lg:hidden w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 rounded-xl shadow-lg transition disabled:opacity-50 flex items-center justify-center gap-2"
                        >
                            <i
                                v-if="form.processing"
                                class="fa-solid fa-spinner fa-spin"
                            ></i>
                            <i v-else class="fa-solid fa-check-circle"></i>
                            {{
                                form.processing
                                    ? "অর্ডার হচ্ছে..."
                                    : "অর্ডার কনফার্ম করুন"
                            }}
                        </button>
                    </form>
                </div>

                <!-- ==================== RIGHT COLUMN: SUMMARY ==================== -->
                <div class="w-full lg:w-1/3">
                    <div
                        class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 sticky top-24"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-4 border-b border-slate-100"
                        >
                            অর্ডার সামারি
                        </h2>

                        <!-- Items List -->
                        <div
                            class="max-h-[30vh] overflow-y-auto custom-scroll mb-4 pr-1 space-y-3"
                        >
                            <div
                                v-for="c in props.carts"
                                :key="c.id"
                                class="flex items-center gap-3"
                            >
                                <div
                                    class="w-12 h-12 rounded-lg bg-slate-100 overflow-hidden flex-shrink-0 border border-slate-200"
                                >
                                    <img
                                        :src="itemImage(c)"
                                        :alt="itemName(c)"
                                        class="w-full h-full object-cover"
                                        @error="
                                            (e) =>
                                                (e.target.src =
                                                    '/images/default.jpg')
                                        "
                                        loading="lazy"
                                    />
                                </div>
                                <div class="flex-grow min-w-0">
                                    <p
                                        class="text-sm font-semibold text-slate-800 line-clamp-1"
                                    >
                                        {{ itemName(c) }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ formatPrice(unitPrice(c)) }} ×
                                        {{ c.quantity }}
                                    </p>
                                </div>
                                <div class="text-sm font-bold text-slate-800">
                                    {{ formatPrice(lineTotal(c)) }}
                                </div>
                            </div>
                        </div>

                        <!-- Calculations -->
                        <div
                            class="space-y-2 mb-4 text-sm border-t border-slate-100 pt-4"
                        >
                            <div class="flex justify-between text-slate-600">
                                <span>সাবটোটাল</span>
                                <span class="font-semibold text-slate-800">
                                    {{ formatPrice(subtotal) }}
                                </span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>ডেলিভারি চার্জ</span>
                                <span class="font-semibold text-slate-800">
                                    {{ formatPrice(deliveryCharge) }}
                                </span>
                            </div>

                            <div
                                v-if="balanceUsed > 0"
                                class="flex justify-between text-green-600"
                            >
                                <span>ব্যালেন্স ছাড়</span>
                                <span class="font-semibold">
                                    − {{ formatPrice(Math.floor(balanceUsed)) }}
                                </span>
                            </div>
                            <div
                                v-if="stockMoneyUsed > 0"
                                class="flex justify-between text-green-600"
                            >
                                <span>স্টক মানি ছাড়</span>
                                <span class="font-semibold">
                                    −
                                    {{
                                        formatPrice(Math.floor(stockMoneyUsed))
                                    }}
                                </span>
                            </div>
                        </div>

                        <div
                            class="border-t border-slate-200 pt-4 mb-6 flex justify-between items-center"
                        >
                            <span class="font-bold text-slate-800"
                                >সর্বমোট প্রদেয়</span
                            >
                            <span class="font-bold text-xl text-green-600">
                                {{ formatPrice(Math.floor(total)) }}
                            </span>
                        </div>

                        <!-- Submit Button (Desktop) -->
                        <button
                            @click="submit"
                            :disabled="form.processing"
                            class="hidden lg:flex w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 rounded-xl shadow-lg transition disabled:opacity-50 items-center justify-center gap-2"
                        >
                            <i
                                v-if="form.processing"
                                class="fa-solid fa-spinner fa-spin"
                            ></i>
                            <i v-else class="fa-solid fa-check-circle"></i>
                            {{
                                form.processing
                                    ? "অর্ডার হচ্ছে..."
                                    : "অর্ডার কনফার্ম করুন"
                            }}
                        </button>

                        <p
                            class="text-center text-xs text-slate-400 mt-4 flex items-center justify-center gap-1"
                        >
                            <i class="fa-solid fa-lock text-[10px]"></i>
                            নিরাপদ এবং সুরক্ষিত পেমেন্ট
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </Layout>
</template>

<style scoped>
.custom-scroll::-webkit-scrollbar {
    width: 4px;
}
.custom-scroll::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scroll::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 999px;
}
</style>
