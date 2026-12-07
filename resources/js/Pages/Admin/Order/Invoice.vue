<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { route } from "ziggy-js";

const props = defineProps({
    order: { type: Object, required: true },
});

function printInvoice() {
    window.print();
}

function formatMoney(n) {
    return Number(n || 0).toLocaleString("en-US");
}

function formatDate(d) {
    return new Date(d).toLocaleDateString("bn-BD", {
        day: "2-digit",
        month: "long",
        year: "numeric",
    });
}
</script>

<template>
    <Head :title="`Invoice #${props.order.id}`" />

    <!-- প্রিন্ট করার সময় এই বাটনগুলো হাইড হয়ে যাবে -->
    <div
        class="print:hidden bg-slate-800 text-white p-4 flex justify-between items-center sticky top-0 z-50 shadow-md"
    >
        <div class="flex items-center gap-2">
            <Link
                :href="route('orders.index')"
                class="hover:bg-slate-700 px-3 py-1.5 rounded-lg text-sm font-semibold transition"
            >
                <i class="fa-solid fa-arrow-left"></i> Back
            </Link>
        </div>
        <div class="flex gap-3">
            <a
                :href="route('admin.orders.invoice.download', props.order.id)"
                class="bg-green-600 hover:bg-green-700 px-4 py-1.5 rounded-lg text-sm font-bold flex items-center gap-2 transition"
            >
                <i class="fa-solid fa-download"></i> Download PDF
            </a>
            <button
                @click="printInvoice"
                class="bg-blue-600 hover:bg-blue-700 px-4 py-1.5 rounded-lg text-sm font-bold flex items-center gap-2 transition"
            >
                <i class="fa-solid fa-print"></i> Print
            </button>
        </div>
    </div>

    <!-- ইনভয়েস এর মূল ডিজাইন (A4 সাইজ) -->
    <div
        class="min-h-screen bg-slate-100 py-8 print:py-0 print:bg-white flex justify-center"
    >
        <div
            class="bg-white w-full max-w-[800px] shadow-lg print:shadow-none p-8 sm:p-12 rounded-xl print:rounded-none"
        >
            <!-- Header -->
            <div
                class="flex justify-between items-start border-b-4 border-emerald-600 pb-6 mb-8"
            >
                <div>
                    <h1
                        class="text-3xl font-extrabold text-slate-800 tracking-tight"
                    >
                        Bangladesh News Today
                    </h1>
                    <p class="text-slate-500 text-sm mt-1">
                        Pathock Product Invoice
                    </p>
                </div>
                <div class="text-right">
                    <h2 class="text-2xl font-bold text-emerald-600 uppercase">
                        Invoice
                    </h2>
                    <p class="text-slate-600 font-semibold mt-1">
                        #{{ props.order.id }}
                    </p>
                    <p class="text-slate-500 text-sm">
                        {{ formatDate(props.order.created_at) }}
                    </p>
                </div>
            </div>

            <!-- Customer & Delivery Info -->
            <div class="grid grid-cols-2 gap-8 mb-8 text-sm">
                <div>
                    <h3
                        class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2"
                    >
                        Billed To
                    </h3>
                    <p class="font-bold text-slate-800 text-base">
                        {{ props.order.name || "Guest" }}
                    </p>
                    <p class="text-slate-600 mt-1">
                        <i class="fa-solid fa-phone w-4"></i>
                        {{ props.order.phone || "—" }}
                    </p>
                    <p class="text-slate-600 mt-1">
                        <i class="fa-solid fa-envelope w-4"></i>
                        {{ props.order.email || "—" }}
                    </p>
                </div>
                <div>
                    <h3
                        class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2"
                    >
                        Delivery Info
                    </h3>
                    <p class="text-slate-800 font-semibold capitalize">
                        {{ props.order.delivery_type.replace("_", " ") }}
                    </p>
                    <p v-if="props.order.shop" class="text-slate-600 mt-1">
                        <i class="fa-solid fa-store w-4"></i>
                        {{ props.order.shop.name }}
                    </p>
                    <p class="text-slate-600 mt-1">
                        <i class="fa-solid fa-credit-card w-4"></i>
                        {{ props.order.payment_method?.toUpperCase() }}
                    </p>
                </div>
            </div>

            <!-- Items Table -->
            <table class="w-full mb-8 text-sm text-left">
                <thead>
                    <tr class="bg-slate-100 text-slate-600">
                        <th class="py-3 px-4 font-bold rounded-l-lg">
                            Product
                        </th>
                        <th class="py-3 px-4 font-bold text-center">Qty</th>
                        <th class="py-3 px-4 font-bold text-right">Price</th>
                        <th class="py-3 px-4 font-bold text-right rounded-r-lg">
                            Total
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="item in props.order.items"
                        :key="item.id"
                        class="border-b border-slate-100 last:border-0"
                    >
                        <td class="py-4 px-4">
                            <p class="font-bold text-slate-800">
                                {{ item.product?.name || "Product" }}
                            </p>
                        </td>
                        <td
                            class="py-4 px-4 text-center font-semibold text-slate-700"
                        >
                            {{ item.quantity }}
                        </td>
                        <td class="py-4 px-4 text-right text-slate-600">
                            ৳{{ formatMoney(item.price) }}
                        </td>
                        <td
                            class="py-4 px-4 text-right font-bold text-slate-800"
                        >
                            ৳{{ formatMoney(item.price * item.quantity) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Summary -->
            <div class="flex justify-end mb-8">
                <div class="w-full max-w-xs">
                    <div
                        class="flex justify-between py-2 text-sm text-slate-600"
                    >
                        <span>Subtotal</span>
                        <span class="font-semibold text-slate-800"
                            >৳{{ formatMoney(props.order.subtotal) }}</span
                        >
                    </div>
                    <div
                        class="flex justify-between py-2 text-sm text-slate-600 border-b border-slate-200"
                    >
                        <span>Delivery Charge</span>
                        <span class="font-semibold text-slate-800"
                            >৳{{
                                formatMoney(props.order.delivery_charge)
                            }}</span
                        >
                    </div>
                    <div
                        class="flex justify-between py-3 text-lg font-extrabold text-emerald-600"
                    >
                        <span>Total</span>
                        <span>৳{{ formatMoney(props.order.total) }}</span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div
                class="text-center text-xs text-slate-400 border-t border-slate-200 pt-6 mt-8"
            >
                <p>
                    This is a computer-generated invoice. No signature required.
                </p>
                <p class="mt-1">
                    Thank you for shopping with Bangladesh News Today!
                </p>
            </div>
        </div>
    </div>
</template>

<style>
@media print {
    @page {
        margin: 15mm;
    }
    body {
        background: white !important;
        -webkit-print-color-adjust: exact;
    }
    .print\:hidden {
        display: none !important;
    }
}
</style>
