<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import Layout from "@/Components/FrontEnd/Reporter/Layout.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import { route } from "ziggy-js";
import { ref, computed } from "vue";

const props = defineProps({
    orders: { type: Object, required: true },
    filters: { type: Object, default: () => ({ status: "all" }) },
});

const activeStatus = ref(props.filters.status || "all");

const statuses = [
    { value: "all", label: "সব অর্ডার", icon: "fa-solid fa-list" },
    { value: "processing", label: "প্রসেসিং", icon: "fa-solid fa-clock" },
    {
        value: "delivered",
        label: "ডেলিভার হয়েছে",
        icon: "fa-solid fa-circle-check",
    },
    { value: "canceled", label: "বাতিল", icon: "fa-solid fa-circle-xmark" },
];

function filterBy(status) {
    activeStatus.value = status;
    router.get(
        route("reporter.orders.index"),
        { status },
        { preserveScroll: true, preserveState: true, replace: true },
    );
}

function formatPrice(v) {
    if (v === null || v === undefined || v === "") return "৳0";
    return "৳" + Number(v).toLocaleString();
}

function formatDate(d) {
    if (!d) return "—";
    const date = new Date(d);
    return date.toLocaleDateString("bn-BD", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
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

const emptyState = computed(() => props.orders.data.length === 0);
</script>

<template>
    <Head title="Order History" />
    <Layout>
        <FlashMessage
            v-if="$page.props.flash?.status"
            :message="$page.props.flash.status"
            type="success"
        />

        <div>
            <!-- HEADER -->
            <div class="mb-6">
                <h1
                    class="text-2xl sm:text-3xl font-bold text-slate-800 flex items-center gap-3"
                >
                    <span
                        class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-green-100 text-green-600"
                    >
                        <i class="fa-solid fa-receipt"></i>
                    </span>
                    আমার অর্ডার হিস্ট্রি
                </h1>
                <p class="text-slate-500 text-sm mt-1">
                    আপনার সব প্যাকেজ অর্ডার এখানে দেখুন।
                </p>
            </div>

            <!-- FILTERS -->
            <div
                class="bg-white rounded-2xl border border-slate-200 p-2 mb-6 overflow-x-auto"
            >
                <div class="flex gap-1 min-w-max">
                    <button
                        v-for="s in statuses"
                        :key="s.value"
                        @click="filterBy(s.value)"
                        class="px-4 py-2 rounded-xl text-sm font-semibold transition flex items-center gap-2 whitespace-nowrap"
                        :class="
                            activeStatus === s.value
                                ? 'bg-green-600 text-white shadow'
                                : 'text-slate-600 hover:bg-slate-100'
                        "
                    >
                        <i :class="s.icon"></i>
                        {{ s.label }}
                    </button>
                </div>
            </div>

            <!-- EMPTY -->
            <div
                v-if="emptyState"
                class="bg-white rounded-2xl border border-slate-200 p-12 text-center"
            >
                <div
                    class="w-20 h-20 mx-auto rounded-full bg-slate-100 flex items-center justify-center mb-4"
                >
                    <i class="fa-solid fa-receipt text-3xl text-slate-400"></i>
                </div>
                <h2 class="text-xl font-bold text-slate-800 mb-2">
                    কোনো অর্ডার নেই
                </h2>
                <p class="text-slate-500 mb-6">এখনো কোনো অর্ডার করা হয়নি।</p>
                <Link
                    :href="route('dashboard.reporter')"
                    class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold px-6 py-3 rounded-xl"
                >
                    <i class="fa-solid fa-box-open"></i>
                    প্যাকেজ দেখুন
                </Link>
            </div>

            <!-- LIST -->
            <div v-else class="space-y-4">
                <div
                    v-for="order in props.orders.data"
                    :key="order.id"
                    class="bg-white rounded-2xl border border-slate-200 overflow-hidden hover:shadow-md transition"
                >
                    <!-- Order header -->
                    <div
                        class="p-5 border-b border-slate-100 flex flex-wrap items-center gap-4"
                    >
                        <div class="flex-1 min-w-[180px]">
                            <p
                                class="text-xs text-slate-500 font-semibold uppercase tracking-wide"
                            >
                                Order Number
                            </p>
                            <p class="font-bold text-slate-800 text-lg">
                                #{{ order.order_number }}
                            </p>
                        </div>

                        <div class="flex-1 min-w-[180px]">
                            <p
                                class="text-xs text-slate-500 font-semibold uppercase tracking-wide"
                            >
                                Date
                            </p>
                            <p class="text-sm font-medium text-slate-700">
                                {{ formatDate(order.created_at) }}
                            </p>
                        </div>

                        <div class="flex-1 min-w-[120px]">
                            <p
                                class="text-xs text-slate-500 font-semibold uppercase tracking-wide"
                            >
                                Items
                            </p>
                            <p class="text-sm font-medium text-slate-700">
                                {{ order.items_count }} item(s)
                            </p>
                        </div>

                        <div class="flex-1 min-w-[120px]">
                            <p
                                class="text-xs text-slate-500 font-semibold uppercase tracking-wide"
                            >
                                Total
                            </p>
                            <p class="font-bold text-green-600 text-lg">
                                {{ formatPrice(order.total) }}
                            </p>
                        </div>

                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full border"
                            :class="statusBadgeClass(order.status)"
                        >
                            <i :class="statusIcon(order.status)"></i>
                            {{ order.status_label }}
                        </span>
                    </div>

                    <!-- Order footer -->
                    <div
                        class="px-5 py-3 flex items-center justify-between bg-slate-50"
                    >
                        <div
                            class="flex items-center gap-2 text-xs text-slate-500"
                        >
                            <i class="fa-solid fa-truck"></i>
                            <span class="font-semibold">Delivery:</span>
                            <span class="capitalize">{{
                                order.delivery_type.replace("_", " ")
                            }}</span>
                            <span class="text-slate-300">·</span>
                            <i class="fa-solid fa-credit-card"></i>
                            <span class="capitalize">{{
                                order.payment_method
                            }}</span>
                        </div>

                        <Link
                            :href="route('reporter.orders.show', order.id)"
                            class="inline-flex items-center gap-2 text-sm font-bold text-green-600 hover:text-green-700"
                        >
                            বিস্তারিত দেখুন
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </Link>
                    </div>
                </div>

                <!-- PAGINATION -->
                <div
                    v-if="props.orders.last_page > 1"
                    class="flex justify-between items-center pt-4 text-sm text-slate-600"
                >
                    <span>মোট {{ props.orders.total }} টি অর্ডার</span>
                    <div class="flex gap-2">
                        <button
                            :disabled="props.orders.current_page <= 1"
                            @click="
                                router.get(
                                    route('reporter.orders.index'),
                                    {
                                        status: activeStatus,
                                        page: props.orders.current_page - 1,
                                    },
                                    { preserveScroll: true },
                                )
                            "
                            class="px-3 py-1.5 border border-slate-300 rounded-lg disabled:opacity-50 hover:bg-slate-100"
                        >
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                            Prev
                        </button>
                        <span class="px-3 py-1.5">
                            {{ props.orders.current_page }} /
                            {{ props.orders.last_page }}
                        </span>
                        <button
                            :disabled="
                                props.orders.current_page >=
                                props.orders.last_page
                            "
                            @click="
                                router.get(
                                    route('reporter.orders.index'),
                                    {
                                        status: activeStatus,
                                        page: props.orders.current_page + 1,
                                    },
                                    { preserveScroll: true },
                                )
                            "
                            class="px-3 py-1.5 border border-slate-300 rounded-lg disabled:opacity-50 hover:bg-slate-100"
                        >
                            Next
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Layout>
</template>
