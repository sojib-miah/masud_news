<script setup>
import { ref, watch } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";

const props = defineProps({
    commissions: { type: Object, required: true },
    totalAll: { type: Number, default: 0 },
    search: { type: String, default: "" },
});

const searchTerm = ref(props.search);
let debounceTimer = null;

watch(searchTerm, (val) => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get(
            route("admin.training-commissions.index"),
            { search: val },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 350);
});
</script>

<template>
    <Head title="All Commissions" />
    <Layout>
        <Breadcrumb />

        <div>
            <!-- Header -->
            <div
                class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6"
            >
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        <i
                            class="fa-solid fa-hand-holding-dollar text-green-600 mr-2"
                        ></i>
                        All Training Commissions
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        সব ইউজারের কমিশন এখানে দেখুন।
                    </p>
                </div>
                <div
                    class="bg-green-50 border border-green-200 rounded-lg px-4 py-2"
                >
                    <p class="text-xs text-green-600 font-semibold">Total</p>
                    <p class="text-xl font-extrabold text-green-700">
                        ৳ {{ totalAll.toFixed(2) }}
                    </p>
                </div>
            </div>

            <!-- Search -->
            <div
                class="bg-white rounded-xl border border-slate-200 shadow-sm p-3 mb-4"
            >
                <div class="relative">
                    <i
                        class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"
                    ></i>
                    <input
                        v-model="searchTerm"
                        type="text"
                        placeholder="Search by referrer/buyer name, email, phone..."
                        class="w-full border border-slate-300 rounded-lg pl-10 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                    />
                </div>
            </div>

            <!-- Table -->
            <div
                class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b">
                            <tr>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    #
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Referrer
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
                                    Commission
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Status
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
                                    colspan="7"
                                    class="text-center py-10 text-slate-400"
                                >
                                    কোনো কমিশন পাওয়া যায়নি।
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
                                        {{ item.referrer?.name || "—" }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ item.referrer?.email || "" }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800">
                                        {{ item.buyer?.name || "—" }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ item.buyer?.email || "" }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    ৳
                                    {{
                                        Number(item.purchase_amount).toFixed(2)
                                    }}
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
                                <td class="px-4 py-3 text-right">
                                    <Link
                                        v-if="item.referrer"
                                        :href="
                                            route(
                                                'admin.training-commissions.user',
                                                item.referrer.id,
                                            )
                                        "
                                        class="inline-flex items-center gap-1 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition"
                                    >
                                        <i class="fa-solid fa-user"></i>
                                        View User
                                    </Link>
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
    </Layout>
</template>
