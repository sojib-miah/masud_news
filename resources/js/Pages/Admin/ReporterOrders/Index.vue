<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import { route } from "ziggy-js";
import { ref, watch, computed } from "vue";

const props = defineProps({
    orders: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: "", status: "all" }) },
});

const search = ref(props.filters.search || "");
const activeStatus = ref(props.filters.status || "all");
let debounceTimer = null;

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

watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => applyFilters(), 350);
});

function applyFilters(page = 1) {
    router.get(
        route("admin.reporter-orders.index"),
        { search: search.value, status: activeStatus.value, page },
        { preserveScroll: true, preserveState: true, replace: true },
    );
}

function filterBy(status) {
    activeStatus.value = status;
    applyFilters(1);
}

function clearFilters() {
    search.value = "";
    activeStatus.value = "all";
    applyFilters(1);
}

/* ==================== HELPERS ==================== */
function formatPrice(v) {
    if (v === null || v === undefined || v === "") return "৳0";
    return "৳" + Number(v).toLocaleString();
}

function formatDate(d) {
    if (!d) return "—";
    return new Date(d).toLocaleDateString("bn-BD", {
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
    <Head title="Reporter Orders" />
    <Layout>
        <Breadcrumb />
        <div>
            <!-- HEADER -->
            <div
                class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3"
            >
                <div>
                    <h1
                        class="text-2xl sm:text-3xl font-bold text-slate-800 flex items-center gap-3"
                    >
                        <span
                            class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-green-100 text-green-600"
                        >
                            <i class="fa-solid fa-receipt"></i>
                        </span>
                        Reporter Orders
                    </h1>
                    <p class="text-slate-500 text-sm mt-1">
                        রিপোর্টারদের প্যাকেজ অর্ডার ম্যানেজ করুন।
                    </p>
                </div>
            </div>

            <!-- TOOLBAR -->
            <div
                class="bg-white rounded-xl shadow-sm border border-slate-200 p-3 sm:p-4 mb-4"
            >
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-1">
                        <i
                            class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"
                        ></i>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Order number, name, phone, email..."
                            class="w-full border border-slate-300 rounded-lg pl-10 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                        />
                    </div>

                    <button
                        v-if="search || activeStatus !== 'all'"
                        @click="clearFilters"
                        class="px-4 py-2.5 border border-slate-300 rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-50 flex items-center justify-center gap-2"
                    >
                        <i class="fa-solid fa-xmark"></i>
                        Clear
                    </button>
                </div>

                <!-- Status filter chips -->
                <div class="flex gap-1 mt-3 overflow-x-auto">
                    <button
                        v-for="s in statuses"
                        :key="s.value"
                        @click="filterBy(s.value)"
                        class="px-4 py-2 rounded-lg text-sm font-semibold transition flex items-center gap-2 whitespace-nowrap"
                        :class="
                            activeStatus === s.value
                                ? 'bg-green-600 text-white shadow'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                        "
                    >
                        <i :class="s.icon"></i>
                        {{ s.label }}
                    </button>
                </div>
            </div>

            <!-- TABLE -->
            <div
                class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Order #
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Customer
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Items
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Total
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Status
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Date
                                </th>
                                <th
                                    class="text-right px-4 py-3 font-semibold text-slate-600 w-24"
                                >
                                    Action
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="emptyState">
                                <td
                                    colspan="7"
                                    class="text-center py-10 text-slate-500"
                                >
                                    <div
                                        class="w-16 h-16 mx-auto rounded-full bg-slate-100 flex items-center justify-center mb-3"
                                    >
                                        <i
                                            class="fa-solid fa-receipt text-2xl text-slate-400"
                                        ></i>
                                    </div>
                                    কোনো অর্ডার পাওয়া যায়নি।
                                </td>
                            </tr>
                            <tr
                                v-else
                                v-for="order in props.orders.data"
                                :key="order.id"
                                class="border-b last:border-0 hover:bg-slate-50 transition"
                            >
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-800">
                                        #{{ order.order_number }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">
                                        {{ order.name || "—" }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ order.phone || "—" }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ order.items_count }} item(s)
                                </td>
                                <td class="px-4 py-3 font-bold text-green-600">
                                    {{ formatPrice(order.total) }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-full border"
                                        :class="statusBadgeClass(order.status)"
                                    >
                                        <i
                                            :class="statusIcon(order.status)"
                                        ></i>
                                        {{ order.status_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    {{ formatDate(order.created_at) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <Link
                                        :href="
                                            route(
                                                'admin.reporter-orders.show',
                                                order.id,
                                            )
                                        "
                                        class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-800 text-xs font-semibold"
                                    >
                                        <i class="fa-solid fa-eye"></i> View
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PAGINATION -->
            <div
                v-if="props.orders.last_page > 1"
                class="flex justify-between items-center mt-4 text-sm text-slate-600"
            >
                <span>মোট {{ props.orders.total }} টি অর্ডার</span>
                <div class="flex gap-2">
                    <button
                        :disabled="props.orders.current_page <= 1"
                        @click="applyFilters(props.orders.current_page - 1)"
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
                            props.orders.current_page >= props.orders.last_page
                        "
                        @click="applyFilters(props.orders.current_page + 1)"
                        class="px-3 py-1.5 border border-slate-300 rounded-lg disabled:opacity-50 hover:bg-slate-100"
                    >
                        Next
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </button>
                </div>
            </div>
        </div>
    </Layout>
</template>
