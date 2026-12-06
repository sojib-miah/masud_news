<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import Layout from "@/Components/FrontEnd/Reporter/Layout.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import { route } from "ziggy-js";
import axios from "axios";
import { ref, computed } from "vue";

const props = defineProps({
    carts: { type: Array, default: () => [] },
});

const items = ref(props.carts.map((c) => ({ ...c })));
const updating = ref(null);

const subtotal = computed(() =>
    items.value.reduce((s, c) => {
        const price = c.package?.discount_price ?? c.package?.price ?? 0;
        return s + price * c.quantity;
    }, 0),
);

const itemCount = computed(() =>
    items.value.reduce((s, c) => s + c.quantity, 0),
);

async function updateQty(cart, qty) {
    qty = Math.max(1, Math.min(99, parseInt(qty) || 1));
    const oldQty = cart.quantity;
    cart.quantity = qty;

    updating.value = cart.id;
    try {
        await axios.patch(route("reporter.cart.update", cart.id), {
            quantity: qty,
        });

        // Recompute from local state and notify layout
        emitCartUpdate();
    } catch {
        cart.quantity = oldQty;
        alert("Quantity update failed.");
    } finally {
        updating.value = null;
    }
}

async function removeItem(cart) {
    if (!confirm("Remove this item from cart?")) return;

    try {
        await axios.delete(route("reporter.cart.remove", cart.id));

        // Remove locally FIRST, then emit the new total
        items.value = items.value.filter((i) => i.id !== cart.id);
        emitCartUpdate();
    } catch {
        alert("Remove failed.");
    }
}

function emitCartUpdate() {
    const total = items.value.reduce((s, c) => s + Number(c.quantity || 0), 0);
    window.dispatchEvent(
        new CustomEvent("cart-updated", { detail: { count: total } }),
    );
}

function formatPrice(v) {
    if (v === null || v === undefined) return "—";
    return "৳" + Number(v).toLocaleString();
}

function imageOf(cart) {
    const img = cart.package?.images?.[0];
    if (!img) return null;
    return `/storage/${img.image}`;
}

function goCheckout() {
    router.visit(route("reporter.checkout"));
}
</script>

<template>
    <Head title="My Cart" />
    <Layout>
        <FlashMessage
            v-if="$page.props.flash?.status"
            :message="$page.props.flash.status"
            type="success"
        />
        <FlashMessage
            v-if="$page.props.flash?.error"
            :message="$page.props.flash.error"
            type="error"
        />

        <div>
            <!-- Header -->
            <div class="mb-6">
                <h1
                    class="text-2xl sm:text-3xl font-bold text-slate-800 flex items-center gap-3"
                >
                    <span
                        class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-green-100 text-green-600"
                    >
                        <i class="fa-solid fa-cart-shopping"></i>
                    </span>
                    আমার কার্ট
                </h1>
                <p class="text-slate-500 text-sm mt-1">
                    {{ itemCount }} টি আইটেম · মোট {{ formatPrice(subtotal) }}
                </p>
            </div>

            <!-- Empty state -->
            <div
                v-if="items.length === 0"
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
                    আপনার কার্টে কোনো প্যাকেজ নেই।
                </p>
                <Link
                    :href="route('dashboard.reporter')"
                    class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold px-6 py-3 rounded-xl"
                >
                    <i class="fa-solid fa-arrow-left"></i>
                    প্যাকেজ দেখুন
                </Link>
            </div>

            <!-- Cart layout -->
            <div v-else class="flex flex-col lg:flex-row gap-6">
                <!-- Items list -->
                <div class="w-full lg:w-2/3 space-y-3">
                    <div
                        v-for="cart in items"
                        :key="cart.id"
                        class="bg-white rounded-2xl border border-slate-200 p-4 flex gap-4 hover:shadow-md transition"
                    >
                        <!-- Image -->
                        <div
                            class="w-24 h-24 rounded-xl overflow-hidden bg-slate-100 flex-shrink-0"
                        >
                            <img
                                v-if="imageOf(cart)"
                                :src="imageOf(cart)"
                                class="w-full h-full object-cover"
                            />
                            <div
                                v-else
                                class="w-full h-full flex items-center justify-center text-slate-300"
                            >
                                <i class="fa-solid fa-image text-2xl"></i>
                            </div>
                        </div>

                        <!-- Info -->
                        <div class="flex-grow min-w-0">
                            <Link
                                :href="
                                    route('package.details', cart.package.slug)
                                "
                                class="font-bold text-slate-800 hover:text-green-600 line-clamp-1"
                            >
                                {{ cart.package.name }}
                            </Link>
                            <p class="text-xs text-slate-500 mt-1">
                                {{
                                    formatPrice(
                                        cart.package.discount_price ??
                                            cart.package.price,
                                    )
                                }}
                                / unit
                            </p>

                            <!-- Qty control -->
                            <div class="flex items-center gap-2 mt-3">
                                <button
                                    @click="updateQty(cart, cart.quantity - 1)"
                                    :disabled="
                                        cart.quantity <= 1 ||
                                        updating === cart.id
                                    "
                                    class="w-8 h-8 rounded-lg border border-slate-300 hover:bg-slate-50 flex items-center justify-center disabled:opacity-40"
                                >
                                    <i class="fa-solid fa-minus text-xs"></i>
                                </button>
                                <input
                                    :value="cart.quantity"
                                    @change="
                                        updateQty(cart, $event.target.value)
                                    "
                                    type="number"
                                    min="1"
                                    max="99"
                                    class="w-14 text-center border border-slate-300 rounded-lg py-1 text-sm focus:outline-none focus:ring-2 focus:ring-green-500"
                                />
                                <button
                                    @click="updateQty(cart, cart.quantity + 1)"
                                    :disabled="
                                        cart.quantity >= 99 ||
                                        updating === cart.id
                                    "
                                    class="w-8 h-8 rounded-lg border border-slate-300 hover:bg-slate-50 flex items-center justify-center disabled:opacity-40"
                                >
                                    <i class="fa-solid fa-plus text-xs"></i>
                                </button>

                                <button
                                    @click="removeItem(cart)"
                                    class="ml-auto text-red-600 hover:text-red-800 text-sm font-semibold flex items-center gap-1"
                                >
                                    <i class="fa-solid fa-trash text-xs"></i>
                                    Remove
                                </button>
                            </div>
                        </div>

                        <!-- Line total -->
                        <div class="text-right flex-shrink-0">
                            <p class="text-lg font-bold text-green-600">
                                {{
                                    formatPrice(
                                        (cart.package.discount_price ??
                                            cart.package.price) * cart.quantity,
                                    )
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Summary -->
                <div class="w-full lg:w-1/3">
                    <div
                        class="bg-white rounded-2xl border border-slate-200 p-6 sticky top-24"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-4 border-b border-slate-100"
                        >
                            অর্ডার সামারি
                        </h2>

                        <div class="space-y-2 mb-4 text-sm">
                            <div class="flex justify-between text-slate-600">
                                <span>সাবটোটাল</span>
                                <span class="font-semibold text-slate-800">{{
                                    formatPrice(subtotal)
                                }}</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>আইটেম সংখ্যা</span>
                                <span class="font-semibold text-slate-800">{{
                                    itemCount
                                }}</span>
                            </div>
                        </div>

                        <div
                            class="border-t border-slate-200 pt-4 mb-6 flex justify-between items-center"
                        >
                            <span class="font-bold text-slate-800"
                                >সর্বমোট</span
                            >
                            <span class="font-bold text-2xl text-green-600">{{
                                formatPrice(subtotal)
                            }}</span>
                        </div>

                        <button
                            @click="goCheckout"
                            class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 rounded-xl shadow-lg transition flex items-center justify-center gap-2"
                        >
                            <i class="fa-solid fa-arrow-right-to-bracket"></i>
                            চেকআউট করুন
                        </button>

                        <Link
                            :href="route('dashboard.reporter')"
                            class="mt-3 w-full flex items-center justify-center gap-2 text-slate-600 hover:text-green-600 text-sm font-semibold py-2"
                        >
                            <i class="fa-solid fa-arrow-left text-xs"></i>
                            আরও প্যাকেজ দেখুন
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </Layout>
</template>
