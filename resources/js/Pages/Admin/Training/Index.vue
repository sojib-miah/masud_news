<script setup>
import { router } from "@inertiajs/vue3";
import Layout from "@/Shared/Layout.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import Pagination from "@/Shared/Pagination.vue";
import { route } from "ziggy-js";

defineProps({
    requests: Object,
});

const approve = (id) => {
    if (confirm("Approve this Training request?")) {
        router.post(route("admin.training.approve", id));
    }
};

const reject = (id) => {
    const note = prompt("Enter rejection reason (optional):");

    if (note !== null) {
        router.post(route("admin.training.reject", id), {
            admin_note: note,
        });
    }
};
</script>

<template>
    <Layout>
        <Head title="Training Requests" />

        <FlashMessage
            v-if="$page.props.flash?.status"
            :message="$page.props.flash.status"
            type="success"
        />

        <Breadcrumb />
        <div class="space-y-4">
            <h1 class="text-2xl font-bold">Training Requests</h1>

            <div class="bg-white rounded-xl shadow">
                <table class="min-w-full table-auto border border-gray-400">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-2 text-left">User</th>
                            <th class="px-4 py-2 text-left">Phone</th>
                            <th class="px-4 py-2 text-left">Amount</th>
                            <th class="px-4 py-2 text-left">Payment</th>
                            <th class="px-4 py-2 text-left">Transaction ID</th>
                            <th class="px-4 py-2 text-left">Screenshot</th>
                            <th class="px-4 py-2 text-left">Status</th>
                            <th class="px-4 py-2 text-left">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in requests.data"
                            :key="item.id"
                            class="border-t"
                        >
                            <td class="p-3">
                                {{ item.user?.name }}
                                <br />
                                <br />
                                {{ item.user?.email }}
                            </td>

                            <td class="p-3">{{ item.user?.phone }}</td>
                            <td class="p-3">৳{{ item.amount }}</td>
                            <td class="p-3">{{ item.payment_method }}</td>
                            <td class="p-3">
                                {{ item.transaction_id || "-" }}
                            </td>

                            <td class="p-3">
                                <a
                                    v-if="item.payment_screenshot"
                                    :href="
                                        route(
                                            'admin.training.screenshot',
                                            item.id,
                                        )
                                    "
                                    target="_blank"
                                    class="text-blue-600 underline"
                                >
                                    View
                                </a>
                                <span v-else>-</span>
                            </td>

                            <td class="p-3">{{ item.status }}</td>

                            <td class="p-3">
                                <div
                                    v-if="item.status === 'pending'"
                                    class="flex gap-2"
                                >
                                    <button
                                        @click="approve(item.id)"
                                        class="bg-green-600 text-white px-3 py-2 rounded"
                                    >
                                        Approve
                                    </button>

                                    <button
                                        @click="reject(item.id)"
                                        class="bg-red-600 text-white px-3 py-2 rounded"
                                    >
                                        Reject
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <Pagination :links="requests.links" class="pb-2" />
            </div>
        </div>
    </Layout>
</template>
