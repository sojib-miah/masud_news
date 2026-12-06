<script setup>
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import Layout from "@/Shared/Layout.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import { route } from "ziggy-js";
import { ref, computed } from "vue";

const props = defineProps({
    order: { type: Object, required: true },
});

const page = usePage();
const statusForm = ref({ processing: false, error: "", success: "" });

/* ==================== HELPERS ==================== */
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
    return img ? `/storage/${img.image}` : "/images/default.jpg";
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

/* ==================== STATUS UPDATE ==================== */
const availableStatuses = [
    {
        value: "processing",
        label: "প্রসেসিং",
        icon: "fa-solid fa-clock",
        color: "amber",
    },
    {
        value: "delivered",
        label: "ডেলিভার হয়েছে",
        icon: "fa-solid fa-circle-check",
        color: "green",
    },
    {
        value: "canceled",
        label: "বাতিল",
        icon: "fa-solid fa-circle-xmark",
        color: "red",
    },
];

const confirmDialog = ref({
    show: false,
    newStatus: null,
});

function askChange(status) {
    if (props.order.status === status) return;
    confirmDialog.value = { show: true, newStatus: status };
}

function confirmChange() {
    const newStatus = confirmDialog.value.newStatus;
    confirmDialog.value.show = false;

    statusForm.value.processing = true;
    statusForm.value.error = "";
    statusForm.value.success = "";

    router.patch(
        route("admin.reporter-orders.updateStatus", props.order.id),
        { status: newStatus },
        {
            preserveScroll: true,
            onSuccess: () => {
                statusForm.value.success = "স্ট্যাটাস আপডেট হয়েছে।";
                setTimeout(() => (statusForm.value.success = ""), 2500);
            },
            onError: (errs) => {
                statusForm.value.error =
                    errs.status || "স্ট্যাটাস আপডেট ব্যর্থ হয়েছে।";
            },
            onFinish: () => {
                statusForm.value.processing = false;
            },
        },
    );
}

const statusLabel = (s) => {
    const found = availableStatuses.find((x) => x.value === s);
    return found ? found.label : s;
};
</script>

<template>
    <Head :title="`Order #${props.order.order_number}`" />
    <Layout>
        <FlashMessage
            v-if="$page.props.flash?.status"
            :message="$page.props.flash.status"
            type="success"
        />

        <div>
            <!-- BREADCRUMB -->
            <div class="text-sm text-slate-500 mb-4 flex items-center gap-2">
                <Link
                    :href="route('admin.reporter-orders.index')"
                    class="hover:text-green-600 font-semibold"
                >
                    <i class="fa-solid fa-arrow-left mr-1"></i>
                    Reporter Orders
                </Link>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                <span class="text-slate-700 font-semibold"
                    >#{{ props.order.order_number }}</span
                >
            </div>

            <!-- HEADER CARD -->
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
                            <i class="fa-regular fa-calendar mr-1"></i>
                            {{ formatDate(props.order.created_at) }}
                        </p>
                    </div>

                    <span
                        class="inline-flex items-center gap-2 text-sm font-bold px-4 py-2 rounded-full border"
                        :class="statusBadgeClass(props.order.status)"
                    >
                        <i :class="statusIcon(props.order.status)"></i>
                        {{ props.order.status_label }}
                    </span>

                    <div class="flex items-center gap-2 ml-auto">
                        <a
                            :href="
                                route(
                                    'admin.reporter-orders.invoice',
                                    props.order.id,
                                )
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
                                    'admin.reporter-orders.invoice.download',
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

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- LEFT: Items + delivery + customer -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Items -->
                    <div
                        class="bg-white rounded-2xl border border-slate-200 p-5"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2"
                        >
                            <i class="fa-solid fa-box-open text-green-600"></i>
                            Items ({{ props.order.items.length }})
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
                                    <p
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

                    <!-- Delivery -->
                    <div
                        class="bg-white rounded-2xl border border-slate-200 p-5"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2"
                        >
                            <i
                                class="fa-solid fa-truck-fast text-green-600"
                            ></i>
                            Delivery Info
                        </h2>

                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm"
                        >
                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    Delivery Type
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
                                    Pickup Shop
                                </p>
                                <p class="font-medium text-slate-800 mt-0.5">
                                    {{ props.order.shop.name }} —
                                    {{ props.order.shop.location }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    Payment Method
                                </p>
                                <p
                                    class="font-medium text-slate-800 capitalize mt-0.5"
                                >
                                    {{ props.order.payment_method }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Customer -->
                    <div
                        class="bg-white rounded-2xl border border-slate-200 p-5"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2"
                        >
                            <i class="fa-solid fa-user text-green-600"></i>
                            Customer Info
                        </h2>

                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm"
                        >
                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    Name
                                </p>
                                <p class="font-medium text-slate-800 mt-0.5">
                                    {{ props.order.name || "—" }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    Phone
                                </p>
                                <p class="font-medium text-slate-800 mt-0.5">
                                    {{ props.order.phone || "—" }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    Email
                                </p>
                                <p class="font-medium text-slate-800 mt-0.5">
                                    {{ props.order.email || "—" }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    Reporter Account
                                </p>
                                <p class="font-medium text-slate-800 mt-0.5">
                                    {{ props.order.user?.name || "—" }}
                                    <span class="text-xs text-slate-500">
                                        ({{ props.order.user?.phone || "" }})
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: Payment + Status update -->
                <div class="lg:col-span-1 space-y-6">
                    <!-- Payment Summary -->
                    <div
                        class="bg-white rounded-2xl border border-slate-200 p-5"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2"
                        >
                            <i class="fa-solid fa-wallet text-green-600"></i>
                            Payment Summary
                        </h2>

                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal</span>
                                <span class="font-semibold text-slate-800">{{
                                    formatPrice(props.order.subtotal)
                                }}</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Delivery Charge</span>
                                <span class="font-semibold text-slate-800">{{
                                    formatPrice(props.order.delivery_charge)
                                }}</span>
                            </div>
                            <div
                                v-if="Number(props.order.balance_used) > 0"
                                class="flex justify-between text-green-600"
                            >
                                <span>Balance Used</span>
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
                                <span>Stock Money Used</span>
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
                            <span class="font-bold text-slate-800">Total</span>
                            <span class="font-bold text-xl text-green-600">{{
                                formatPrice(props.order.total)
                            }}</span>
                        </div>
                    </div>

                    <!-- Status Update -->
                    <div
                        class="bg-white rounded-2xl border border-slate-200 p-5"
                    >
                        <h2
                            class="text-lg font-bold text-slate-800 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2"
                        >
                            <i
                                class="fa-solid fa-arrows-rotate text-green-600"
                            ></i>
                            Update Status
                        </h2>

                        <p class="text-xs text-slate-500 mb-3">
                            বর্তমান স্ট্যাটাস:
                            <strong>{{ props.order.status_label }}</strong>
                        </p>

                        <div class="space-y-2">
                            <button
                                v-for="s in availableStatuses"
                                :key="s.value"
                                @click="askChange(s.value)"
                                :disabled="
                                    props.order.status === s.value ||
                                    statusForm.processing
                                "
                                class="w-full flex items-center justify-between px-4 py-3 rounded-xl border transition text-sm font-semibold"
                                :class="
                                    props.order.status === s.value
                                        ? 'bg-green-50 border-green-500 text-green-700 cursor-default'
                                        : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50'
                                "
                            >
                                <span class="flex items-center gap-2">
                                    <i :class="s.icon"></i>
                                    {{ s.label }}
                                </span>
                                <i
                                    v-if="props.order.status === s.value"
                                    class="fa-solid fa-check-circle text-green-600"
                                ></i>
                            </button>
                        </div>

                        <p
                            v-if="statusForm.error"
                            class="text-red-500 text-xs mt-3"
                        >
                            <i class="fa-solid fa-circle-exclamation mr-1"></i>
                            {{ statusForm.error }}
                        </p>
                        <p
                            v-if="statusForm.success"
                            class="text-green-600 text-xs mt-3"
                        >
                            <i class="fa-solid fa-circle-check mr-1"></i>
                            {{ statusForm.success }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== CONFIRM DIALOG ==================== -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="confirmDialog.show"
                    class="fixed inset-0 z-[100] flex items-center justify-center p-4"
                >
                    <div
                        class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                        @click="confirmDialog.show = false"
                    ></div>

                    <div
                        class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl overflow-hidden"
                    >
                        <div class="p-6 text-center">
                            <div
                                class="mx-auto w-14 h-14 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mb-4"
                            >
                                <i
                                    class="fa-solid fa-triangle-exclamation text-2xl"
                                ></i>
                            </div>
                            <h3 class="text-lg font-bold text-slate-800 mb-1">
                                Change Status?
                            </h3>
                            <p class="text-sm text-slate-600">
                                আপনি কি এই অর্ডারের স্ট্যাটাস
                                <strong
                                    >"{{
                                        statusLabel(confirmDialog.newStatus)
                                    }}"</strong
                                >
                                এ পরিবর্তন করতে চান?
                            </p>

                            <div class="flex gap-3 mt-6">
                                <button
                                    @click="confirmDialog.show = false"
                                    class="flex-1 px-4 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    Cancel
                                </button>
                                <button
                                    @click="confirmChange"
                                    :disabled="statusForm.processing"
                                    class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold disabled:opacity-50 flex items-center justify-center gap-2"
                                >
                                    <i
                                        v-if="statusForm.processing"
                                        class="fa-solid fa-spinner fa-spin"
                                    ></i>
                                    Confirm
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </Layout>
</template>
