<script setup>
import { ref, computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import axios from "axios";

const props = defineProps({
    user: { type: Object, required: true },
    commissions: { type: Object, required: true },
    totalCommission: { type: Number, default: 0 },
    totalCredited: { type: Number, default: 0 },
    totalReversed: { type: Number, default: 0 },
});

// Edit modal state
const modal = ref({
    show: false,
    id: null,
    buyerName: "",
    buyerEmail: "",
    purchaseAmount: 0,
    commissionRate: 0,
    commissionAmount: 0,
    status: "credited",
    processing: false,
    errors: {},
    serverMessage: "",
});

function openEdit(item) {
    modal.value = {
        show: true,
        id: item.id,
        buyerName: item.buyer?.name || "—",
        buyerEmail: item.buyer?.email || "—",
        purchaseAmount: Number(item.purchase_amount),
        commissionRate: Number(item.commission_rate),
        commissionAmount: Number(item.commission_amount),
        status: item.status,
        processing: false,
        errors: {},
        serverMessage: "",
    };
}

function closeModal() {
    if (modal.value.processing) return;
    modal.value.show = false;
}

async function submitEdit() {
    modal.value.errors = {};
    modal.value.serverMessage = "";
    modal.value.processing = true;

    try {
        const { data } = await axios.patch(
            route("admin.training-commissions.update", modal.value.id),
            {
                commission_amount: modal.value.commissionAmount,
                status: modal.value.status,
            },
        );

        modal.value.serverMessage = data.message || "Updated!";

        // Reload page data
        setTimeout(() => {
            window.location.reload();
        }, 700);
    } catch (e) {
        if (e.response?.status === 422) {
            const errs = e.response.data.errors || {};
            Object.keys(errs).forEach((k) => {
                modal.value.errors[k] = errs[k][0];
            });
        } else {
            modal.value.serverMessage =
                e.response?.data?.message || "Something went wrong.";
        }
    } finally {
        modal.value.processing = false;
    }
}

// Helper
function formatDate(d) {
    return new Date(d).toLocaleString("en-BD", {
        year: "numeric",
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
}
</script>

<template>
    <Head :title="`Commissions — ${user.name}`" />
    <Layout>
        <Breadcrumb />

        <div>
            <!-- Back link -->
            <Link
                :href="route('admin.training-commissions.index')"
                class="inline-flex items-center gap-2 text-sm text-slate-600 hover:text-green-600 mb-4"
            >
                <i class="fa-solid fa-arrow-left"></i>
                সব কমিশন
            </Link>

            <!-- User header -->
            <div
                class="bg-gradient-to-r from-green-600 to-green-700 rounded-2xl p-5 sm:p-6 text-white mb-6"
            >
                <div class="flex items-center gap-4">
                    <div
                        class="w-16 h-16 rounded-full bg-white/20 flex items-center justify-center text-2xl font-bold backdrop-blur"
                    >
                        {{ user.name?.charAt(0)?.toUpperCase() || "U" }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <h1 class="text-xl sm:text-2xl font-bold">
                            {{ user.name }}
                        </h1>
                        <p class="text-green-100 text-sm mt-0.5">
                            {{ user.email }}
                        </p>
                        <p
                            v-if="user.phone"
                            class="text-green-100 text-xs mt-0.5"
                        >
                            <i class="fa-solid fa-phone mr-1"></i
                            >{{ user.phone }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Stats cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div
                    class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5"
                >
                    <p
                        class="text-xs font-bold uppercase text-slate-500 tracking-wider"
                    >
                        মোট কমিশন
                    </p>
                    <p class="text-3xl font-extrabold text-green-700 mt-1">
                        ৳ {{ totalCommission.toFixed(2) }}
                    </p>
                    <p class="text-xs text-slate-400 mt-1">
                        সব credited commission-এর sum
                    </p>
                </div>

                <div
                    class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5"
                >
                    <p
                        class="text-xs font-bold uppercase text-slate-500 tracking-wider"
                    >
                        Credited
                    </p>
                    <p class="text-3xl font-extrabold text-slate-800 mt-1">
                        {{ totalCredited }}
                    </p>
                    <p class="text-xs text-slate-400 mt-1">টি কমিশন</p>
                </div>

                <div
                    class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5"
                >
                    <p
                        class="text-xs font-bold uppercase text-slate-500 tracking-wider"
                    >
                        Reversed
                    </p>
                    <p class="text-3xl font-extrabold text-red-600 mt-1">
                        {{ totalReversed }}
                    </p>
                    <p class="text-xs text-slate-400 mt-1">টি reversal</p>
                </div>
            </div>

            <!-- Commission table -->
            <div
                class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    #
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Buyer
                                </th>
                                <th
                                    class="text-right px-4 py-3 font-semibold text-slate-600"
                                >
                                    Purchase
                                </th>
                                <th
                                    class="text-right px-4 py-3 font-semibold text-slate-600"
                                >
                                    Rate
                                </th>
                                <th
                                    class="text-right px-4 py-3 font-semibold text-slate-600"
                                >
                                    Commission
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
                                    class="text-right px-4 py-3 font-semibold text-slate-600"
                                >
                                    Action
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!commissions.data.length">
                                <td
                                    colspan="8"
                                    class="text-center py-10 text-slate-400"
                                >
                                    এই ইউজারের কোনো কমিশন নেই।
                                </td>
                            </tr>

                            <tr
                                v-for="(item, i) in commissions.data"
                                :key="item.id"
                                class="border-b last:border-0 hover:bg-slate-50 transition"
                            >
                                <td class="px-4 py-3 text-slate-500">
                                    {{
                                        (commissions.current_page - 1) *
                                            commissions.per_page +
                                        i +
                                        1
                                    }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800">
                                        {{ item.buyer?.name || "—" }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ item.buyer?.email || "" }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-medium">
                                    ৳
                                    {{
                                        Number(item.purchase_amount).toFixed(2)
                                    }}
                                </td>
                                <td class="px-4 py-3 text-right text-slate-600">
                                    {{
                                        Number(item.commission_rate).toFixed(2)
                                    }}%
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-bold text-green-700"
                                >
                                    ৳
                                    {{
                                        Number(item.commission_amount).toFixed(
                                            2,
                                        )
                                    }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full"
                                        :class="
                                            item.status === 'credited'
                                                ? 'bg-green-100 text-green-700'
                                                : 'bg-red-100 text-red-700'
                                        "
                                    >
                                        {{ item.status }}
                                    </span>
                                </td>
                                <td
                                    class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap"
                                >
                                    {{ formatDate(item.created_at) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        @click="openEdit(item)"
                                        class="inline-flex items-center gap-1 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition"
                                    >
                                        <i class="fa-solid fa-pen"></i>
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="commissions.last_page > 1"
                    class="flex flex-wrap items-center justify-center gap-1.5 px-4 py-4 border-t border-slate-100"
                >
                    <template v-for="(link, i) in commissions.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="min-w-[36px] h-9 flex items-center justify-center rounded-lg px-3 text-xs font-bold transition"
                            :class="
                                link.active
                                    ? 'bg-green-600 text-white shadow'
                                    : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'
                            "
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="min-w-[36px] h-9 flex items-center justify-center rounded-lg px-3 text-xs font-bold text-slate-300 bg-white border border-slate-100"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- ==================== EDIT MODAL ==================== -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
            >
                <div
                    v-if="modal.show"
                    class="fixed inset-0 z-[100] flex items-center justify-center p-4"
                >
                    <div
                        class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                        @click="closeModal"
                    ></div>

                    <div
                        class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden"
                    >
                        <div
                            class="h-1.5 w-full bg-gradient-to-r from-blue-500 to-blue-700"
                        ></div>

                        <div class="p-6">
                            <div class="flex justify-between items-start mb-5">
                                <div>
                                    <h3
                                        class="text-lg font-bold text-slate-800"
                                    >
                                        Edit Commission
                                    </h3>
                                    <p class="text-xs text-slate-500 mt-1">
                                        {{ modal.buyerName }}
                                        · {{ modal.buyerEmail }}
                                    </p>
                                </div>
                                <button
                                    @click="closeModal"
                                    class="text-slate-400 hover:text-slate-600"
                                >
                                    <i class="fa-solid fa-xmark text-xl"></i>
                                </button>
                            </div>

                            <div class="space-y-4">
                                <!-- Purchase details (read-only) -->
                                <div
                                    class="bg-slate-50 rounded-lg p-3 text-sm space-y-1"
                                >
                                    <div class="flex justify-between">
                                        <span class="text-slate-500"
                                            >Purchase Amount:</span
                                        >
                                        <span class="font-semibold">
                                            ৳
                                            {{
                                                modal.purchaseAmount.toFixed(2)
                                            }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-slate-500"
                                            >Commission Rate:</span
                                        >
                                        <span class="font-semibold">
                                            {{
                                                modal.commissionRate.toFixed(2)
                                            }}%
                                        </span>
                                    </div>
                                </div>

                                <!-- Commission amount -->
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                    >
                                        New Commission Amount (৳)
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model.number="modal.commissionAmount"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-full border border-slate-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                    />
                                    <p
                                        v-if="modal.errors.commission_amount"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ modal.errors.commission_amount }}
                                    </p>
                                </div>

                                <!-- Status -->
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                    >
                                        Status
                                    </label>
                                    <div class="flex gap-2">
                                        <label
                                            class="flex-1 cursor-pointer px-4 py-2.5 rounded-lg border text-sm font-semibold text-center transition"
                                            :class="
                                                modal.status === 'credited'
                                                    ? 'bg-green-50 border-green-500 text-green-700'
                                                    : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50'
                                            "
                                        >
                                            <input
                                                type="radio"
                                                value="credited"
                                                v-model="modal.status"
                                                class="hidden"
                                            />
                                            <i
                                                class="fa-solid fa-circle-check mr-1"
                                            ></i>
                                            Credited
                                        </label>
                                        <label
                                            class="flex-1 cursor-pointer px-4 py-2.5 rounded-lg border text-sm font-semibold text-center transition"
                                            :class="
                                                modal.status === 'reversed'
                                                    ? 'bg-red-50 border-red-500 text-red-700'
                                                    : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50'
                                            "
                                        >
                                            <input
                                                type="radio"
                                                value="reversed"
                                                v-model="modal.status"
                                                class="hidden"
                                            />
                                            <i
                                                class="fa-solid fa-circle-xmark mr-1"
                                            ></i>
                                            Reversed
                                        </label>
                                    </div>
                                </div>

                                <p
                                    v-if="modal.serverMessage"
                                    class="text-xs text-red-600"
                                >
                                    {{ modal.serverMessage }}
                                </p>
                            </div>

                            <div class="flex gap-3 mt-6">
                                <button
                                    @click="closeModal"
                                    :disabled="modal.processing"
                                    class="flex-1 px-4 py-2.5 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                                >
                                    Cancel
                                </button>
                                <button
                                    @click="submitEdit"
                                    :disabled="modal.processing"
                                    class="flex-1 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold disabled:opacity-50 flex items-center justify-center gap-2"
                                >
                                    <i
                                        v-if="modal.processing"
                                        class="fa-solid fa-spinner fa-spin"
                                    ></i>
                                    {{
                                        modal.processing ? "Saving..." : "Save"
                                    }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </Layout>
</template>
