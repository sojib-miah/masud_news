<script setup>
import Layout from "@/Shared/Layout.vue";
import { Head } from "@inertiajs/vue3";
import Breadcrumb from "@/Shared/Breadcrumb.vue";

const props = defineProps({
    transfers: { type: Object, required: true },
});
</script>

<template>
    <Head title="Balance Transfers" />
    <Layout>
        <Breadcrumb />

        <div class="py-2 font-robo">
            <h1 class="text-2xl font-bold text-slate-800 mb-6">
                <i
                    class="fa-solid fa-money-bill-transfer text-green-600 mr-2"
                ></i>
                Balance Transfer Log
            </h1>

            <div
                class="bg-white rounded-xl border border-slate-200 overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">
                                    #
                                </th>
                                <th class="px-4 py-3 text-left font-semibold">
                                    Sender
                                </th>
                                <th class="px-4 py-3 text-left font-semibold">
                                    Receiver
                                </th>
                                <th class="px-4 py-3 text-right font-semibold">
                                    Amount
                                </th>
                                <th class="px-4 py-3 text-left font-semibold">
                                    Date
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(t, i) in props.transfers.data"
                                :key="t.id"
                                class="border-b hover:bg-slate-50"
                            >
                                <td class="px-4 py-3 text-slate-500">
                                    {{
                                        (props.transfers.current_page - 1) *
                                            props.transfers.per_page +
                                        i +
                                        1
                                    }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">
                                        {{ t.sender?.name }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ t.sender?.phone }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">
                                        {{ t.receiver?.name }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ t.receiver?.phone }}
                                    </p>
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-bold text-green-700"
                                >
                                    ৳
                                    {{
                                        Number(t.amount).toLocaleString("en-BD")
                                    }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">
                                    {{
                                        new Date(t.created_at).toLocaleString(
                                            "en-BD",
                                        )
                                    }}
                                </td>
                            </tr>
                            <tr v-if="!props.transfers.data.length">
                                <td
                                    colspan="5"
                                    class="text-center py-10 text-slate-400"
                                >
                                    No transfers yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </Layout>
</template>
