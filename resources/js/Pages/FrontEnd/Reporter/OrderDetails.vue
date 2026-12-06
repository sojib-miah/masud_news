<script setup>
import { Head, Link } from "@inertiajs/vue3";
import Layout from "@/Components/FrontEnd/Reporter/Layout.vue";
import { route } from "ziggy-js";

const props = defineProps({
    order: { type: Object, required: true },
});

function formatPrice(v) {
    if (v === null || v === undefined || v === "") return "৳0";
    return "৳" + Number(v).toLocaleString();
}

function formatDate(d) {
    if (!d) return "—";
    return new Date(d).toLocaleDateString("bn-BD", {
        day: "2-digit",
        month: "long",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
}

function itemImage(item) {
    const img = item.package?.images?.[0];
    if (img) return `/storage/${img.image}`;
    return "/images/default.jpg";
}

const statusBadgeClass = (status) => {
    switch (status) {
        case "processing":
            return "bg-amber-100 text-amber-700 border-amber-200";
        case "delivered":
            return "bg-green-100 text-green-700 border-green-200";
        case "canceled":
            return "bg-red-100 text-red-700 border-red-200";
        default:
            return "bg-slate-100 text-slate-700 border-slate-200";
    }
};

const statusIcon = (status) => {
    switch (status) {
        case "processing":
            return "fa-solid fa-clock";
        case "delivered":
            return "fa-solid fa-circle-check";
        case "canceled":
            return "fa-solid fa-circle-xmark";
        default:
            return "fa-solid fa-circle-info";
    }
};
</script>

<template>
    <Head :title="`Order #${props.order.order_number}`" />
    <Layout>
        <div>
            <!-- Breadcrumb -->
            <div class="text-sm text-slate-500 mb-4 flex items-center gap-2">
                <Link
                    :href="route('reporter.orders.index')"
                    class="hover:text-green-600"
                >
                    <i class="fa-solid fa-arrow-left mr-1"></i> Order History
                </Link>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                <span class="text-slate-700 font-semibold"
                    >#{{ props.order.order_number }}</span
                >
            </div>

            <!-- Header -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 mb-6">
                <div class="flex flex-wrap items-center justify-around gap-4">
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1"
                        >
                            Order Number
                        </p>
                        <h1 class="text-2xl font-bold text-slate-800">
                            #{{ props.order.order_number }}
                        </h1>
                        <p class="text-sm text-slate-500 mt-1">
                            {{ formatDate(props.order.created_at) }}
                        </p>
                    </div>

                    <div>
                        <span
                            class="inline-flex items-center gap-2 text-sm font-bold px-4 py-2 rounded-full border"
                            :class="statusBadgeClass(props.order.status)"
                        >
                            <i :class="statusIcon(props.order.status)"></i>
                            {{ props.order.status_label }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2 ml-auto">
                        <a
                            :href="
                                route('reporter.orders.invoice', props.order.id)
                            "
                            target="_blank"
                            class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm px-4 py-2 rounded-lg transition"
                        >
                            <i class="fa-solid fa-print"></i>
                            Print / View
                        </a>
                        <a
                            :href="
                                route(
                                    'reporter.orders.invoice.download',
                                    props.order.id,
                                )
                            "
                            class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold text-sm px-4 py-2 rounded-lg transition"
                        >
                            <i class="fa-solid fa-download"></i>
                            Download PDF
                        </a>
                    </div>
                </div>
            </div>

            <!-- Main grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Items -->
                <div class="lg:col-span-2 space-y-4">
                    <div
                        class="bg-white rounded-2xl border border-slate-200 p-5"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2"
                        >
                            <i class="fa-solid fa-box-open text-green-600"></i>
                            অর্ডারকৃত প্যাকেজ ({{ props.order.items.length }})
                        </h2>

                        <div class="space-y-3">
                            <div
                                v-for="item in props.order.items"
                                :key="item.id"
                                class="flex gap-3 items-center p-3 rounded-xl hover:bg-slate-50 transition"
                            >
                                <div
                                    class="w-16 h-16 rounded-lg overflow-hidden bg-slate-100 flex-shrink-0 border border-slate-200"
                                >
                                    <img
                                        :src="itemImage(item)"
                                        :alt="item.package_name"
                                        class="w-full h-full object-cover"
                                        @error="
                                            (e) =>
                                                (e.target.src =
                                                    '/images/default.jpg')
                                        "
                                    />
                                </div>
                                <div class="flex-grow min-w-0">
                                    <Link
                                        v-if="item.package"
                                        :href="
                                            route(
                                                'package.details',
                                                item.package.slug,
                                            )
                                        "
                                        class="font-semibold text-slate-800 hover:text-green-600 line-clamp-1"
                                    >
                                        {{ item.package_name }}
                                    </Link>
                                    <p
                                        v-else
                                        class="font-semibold text-slate-800 line-clamp-1"
                                    >
                                        {{ item.package_name }}
                                    </p>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        {{ formatPrice(item.price) }} ×
                                        {{ item.quantity }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-slate-800">
                                        {{ formatPrice(item.line_total) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Delivery info -->
                    <div
                        class="bg-white rounded-2xl border border-slate-200 p-5"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2"
                        >
                            <i
                                class="fa-solid fa-truck-fast text-green-600"
                            ></i>
                            ডেলিভারি তথ্য
                        </h2>

                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm"
                        >
                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    ডেলিভারি মাধ্যম
                                </p>
                                <p
                                    class="font-medium text-slate-800 capitalize mt-0.5"
                                >
                                    {{
                                        props.order.delivery_type.replace(
                                            "_",
                                            " ",
                                        )
                                    }}
                                </p>
                            </div>

                            <div v-if="props.order.shop">
                                <p class="text-xs text-slate-500 font-semibold">
                                    পিকআপ দোকান
                                </p>
                                <p class="font-medium text-slate-800 mt-0.5">
                                    {{ props.order.shop.name }} —
                                    {{ props.order.shop.location }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    পেমেন্ট মাধ্যম
                                </p>
                                <p
                                    class="font-medium text-slate-800 capitalize mt-0.5"
                                >
                                    {{ props.order.payment_method }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    গ্রাহকের নাম
                                </p>
                                <p class="font-medium text-slate-800 mt-0.5">
                                    {{ props.order.name || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    ফোন
                                </p>
                                <p class="font-medium text-slate-800 mt-0.5">
                                    {{ props.order.phone || "—" }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    ইমেইল
                                </p>
                                <p class="font-medium text-slate-800 mt-0.5">
                                    {{ props.order.email || "—" }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Summary -->
                <div class="lg:col-span-1">
                    <div
                        class="bg-white rounded-2xl border border-slate-200 p-5 sticky top-24"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-3 border-b border-slate-100"
                        >
                            পেমেন্ট সারসংক্ষেপ
                        </h2>

                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between text-slate-600">
                                <span>সাবটোটাল</span>
                                <span class="font-semibold text-slate-800">{{
                                    formatPrice(props.order.subtotal)
                                }}</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>ডেলিভারি চার্জ</span>
                                <span class="font-semibold text-slate-800">{{
                                    formatPrice(props.order.delivery_charge)
                                }}</span>
                            </div>

                            <div
                                v-if="Number(props.order.balance_used) > 0"
                                class="flex justify-between text-green-600"
                            >
                                <span>ব্যালেন্স ছাড়</span>
                                <span class="font-semibold"
                                    >−
                                    {{
                                        formatPrice(
                                            Math.floor(
                                                props.order.balance_used,
                                            ),
                                        )
                                    }}</span
                                >
                            </div>
                            <div
                                v-if="Number(props.order.stock_money_used) > 0"
                                class="flex justify-between text-green-600"
                            >
                                <span>স্টক মানি ছাড়</span>
                                <span class="font-semibold"
                                    >−
                                    {{
                                        formatPrice(
                                            Math.floor(
                                                props.order.stock_money_used,
                                            ),
                                        )
                                    }}</span
                                >
                            </div>
                        </div>

                        <div
                            class="border-t border-slate-200 mt-4 pt-4 flex justify-between items-center"
                        >
                            <span class="font-bold text-slate-800"
                                >সর্বমোট প্রদেয়</span
                            >
                            <span class="font-bold text-xl text-green-600">{{
                                formatPrice(props.order.total)
                            }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Layout>
</template>
