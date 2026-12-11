<script setup>
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import { Head, router } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import { ref } from "vue";

const props = defineProps({
    purchases: { type: Object, required: true },
});

const rejectModal = ref({ show: false, id: null, note: "" });

function approve(id) {
    if (!confirm("Approve this payment?")) return;
    router.post(route("admin.courses.purchases.approve", id));
}

function openReject(id) {
    rejectModal.value = { show: true, id, note: "" };
}

function submitReject() {
    router.post(
        route("admin.courses.purchases.reject", rejectModal.value.id),
        { admin_note: rejectModal.value.note },
        { onSuccess: () => (rejectModal.value.show = false) },
    );
}
</script>

<template>
    <Head title="Course Purchases" />
    <Layout>
        <Breadcrumb />
        <div class="bg-slate-200 p-5 rounded-lg">
            <h1 class="text-2xl font-bold text-slate-800 mb-6">
                <i class="fa-solid fa-receipt text-green-600 mr-2"></i>
                Course Purchases
            </h1>

            <div
                class="bg-white rounded-xl border border-slate-200 overflow-hidden"
            >
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">
                                User
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Course
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Amount
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Trx ID
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Proof
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Status
                            </th>
                            <th class="px-4 py-3 text-right font-semibold">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="p in purchases.data"
                            :key="p.id"
                            class="border-b hover:bg-slate-50"
                        >
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ p.user?.name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ p.user?.phone }}
                                </p>
                            </td>
                            <td class="px-4 py-3">{{ p.course?.title }}</td>
                            <td class="px-4 py-3 font-semibold">
                                ৳ {{ p.amount }}
                            </td>
                            <td class="px-4 py-3 text-xs">
                                {{ p.transaction_id }}
                            </td>
                            <td class="px-4 py-3">
                                <a
                                    v-if="p.payment_proof"
                                    :href="`/storage/${p.payment_proof}`"
                                    target="_blank"
                                    class="text-blue-600 text-xs underline"
                                >
                                    View
                                </a>
                                <span v-else class="text-slate-400 text-xs"
                                    >—</span
                                >
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="px-2 py-1 rounded text-xs font-semibold"
                                    :class="{
                                        'bg-amber-100 text-amber-700':
                                            p.status === 'pending',
                                        'bg-green-100 text-green-700':
                                            p.status === 'approved',
                                        'bg-red-100 text-red-700':
                                            p.status === 'rejected',
                                    }"
                                >
                                    {{ p.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <template v-if="p.status === 'pending'">
                                    <button
                                        @click="approve(p.id)"
                                        class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-3 py-1.5 rounded mr-2"
                                    >
                                        Approve
                                    </button>
                                    <button
                                        @click="openReject(p.id)"
                                        class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-3 py-1.5 rounded"
                                    >
                                        Reject
                                    </button>
                                </template>
                            </td>
                        </tr>
                        <tr v-if="!purchases.data.length">
                            <td
                                colspan="7"
                                class="text-center py-10 text-slate-400"
                            >
                                No purchases yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Reject modal -->
        <Teleport to="body">
            <div
                v-if="rejectModal.show"
                class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/50"
                @click.self="rejectModal.show = false"
            >
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                    <h3 class="font-bold text-lg mb-3">Reject Payment</h3>
                    <textarea
                        v-model="rejectModal.note"
                        rows="3"
                        placeholder="Reason (optional)"
                        class="w-full border rounded-lg px-3 py-2 text-sm mb-4"
                    ></textarea>
                    <div class="flex gap-3">
                        <button
                            @click="rejectModal.show = false"
                            class="flex-1 px-4 py-2 border rounded-lg text-sm"
                        >
                            Cancel
                        </button>
                        <button
                            @click="submitReject"
                            class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-semibold"
                        >
                            Reject
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </Layout>
</template>
