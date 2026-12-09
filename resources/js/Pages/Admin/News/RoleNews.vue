<script setup>
import { Head, router } from "@inertiajs/vue3";
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import { ref, watch } from "vue";

const props = defineProps({
    news: Object,
    roles: Array,
    users: Array,
    filters: Object,
});

const startDate = ref(props.filters.start_date || "");
const endDate = ref(props.filters.end_date || "");
const selectedRole = ref(props.filters.role || "");
const selectedUser = ref(props.filters.user_id || "");

function applyFilters() {
    router.get(
        route("admin.roleNews.index"),
        {
            start_date: startDate.value,
            end_date: endDate.value,
            role: selectedRole.value,
            user_id: selectedUser.value,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters() {
    startDate.value = "";
    endDate.value = "";
    selectedRole.value = "";
    selectedUser.value = "";
    router.get(
        route("admin.roleNews.index"),
        {},
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="All News - Admin" />
    <Layout>
        <Breadcrumb />
        <div>
            <h1 class="text-2xl font-bold text-slate-800 mb-6">
                সব নিউজ (অ্যাডমিন)
            </h1>

            <!-- ফিল্টার সেকশন -->
            <div
                class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 mb-6"
            >
                <div
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4"
                >
                    <!-- Start Date -->
                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 mb-1"
                            >শুরুর তারিখ</label
                        >
                        <input
                            v-model="startDate"
                            type="date"
                            class="w-full border rounded-lg p-2 text-sm"
                        />
                    </div>
                    <!-- End Date -->
                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 mb-1"
                            >শেষ তারিখ</label
                        >
                        <input
                            v-model="endDate"
                            type="date"
                            class="w-full border rounded-lg p-2 text-sm"
                        />
                    </div>
                    <!-- Role Filter -->
                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 mb-1"
                            >রোল অনুযায়ী</label
                        >
                        <select
                            v-model="selectedRole"
                            class="w-full border rounded-lg p-2 text-sm"
                        >
                            <option value="">-- সব রোল --</option>
                            <option
                                v-for="role in roles"
                                :key="role.id"
                                :value="role.name"
                            >
                                {{ role.name }}
                            </option>
                        </select>
                    </div>
                    <!-- User Filter (Optional) -->
                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 mb-1"
                            >ইউজার অনুযায়ী</label
                        >
                        <select
                            v-model="selectedUser"
                            class="w-full border rounded-lg p-2 text-sm"
                        >
                            <option value="">-- সব ইউজার --</option>
                            <option
                                v-for="user in users"
                                :key="user.id"
                                :value="user.id"
                            >
                                {{ user.name }}
                            </option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-2 mt-4">
                    <button
                        @click="applyFilters"
                        class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-green-700"
                    >
                        ফিল্টার করুন
                    </button>
                    <button
                        @click="resetFilters"
                        class="bg-slate-200 text-slate-700 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-slate-300"
                    >
                        রিসেট
                    </button>
                </div>
            </div>

            <!-- নিউজ টেবিল -->
            <div
                class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden"
            >
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b">
                        <tr>
                            <th class="text-left p-3">ID</th>
                            <th class="text-left p-3">শিরোনাম</th>
                            <th class="text-left p-3">লেখক</th>
                            <th class="text-left p-3">রোল</th>
                            <th class="text-left p-3">ভিউ</th>
                            <th class="text-left p-3">তারিখ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in news.data"
                            :key="item.id"
                            class="border-b hover:bg-slate-50"
                        >
                            <td class="p-3">{{ item.id }}</td>
                            <td class="p-3">{{ item.title }}</td>
                            <td class="p-3">{{ item.user?.name ?? "N/A" }}</td>
                            <td class="p-3">
                                <span
                                    class="px-2 py-0.5 rounded text-xs bg-green-100 text-green-700"
                                    v-for="role in item.user?.roles || []"
                                    :key="role.id"
                                >
                                    {{ role.name }}
                                </span>
                            </td>
                            <td class="p-3">{{ item.total_view }}</td>
                            <td class="p-3">
                                {{
                                    new Date(
                                        item.created_at,
                                    ).toLocaleDateString()
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- পেজিনেশন (সরল) -->
            <div class="mt-4 flex justify-between items-center">
                <span class="text-sm text-slate-500"
                    >মোট: {{ news.total }}</span
                >
                <div class="flex gap-2">
                    <button
                        v-if="news.prev_page_url"
                        @click="router.visit(news.prev_page_url)"
                        class="px-3 py-1 border rounded"
                    >
                        Prev
                    </button>
                    <button
                        v-if="news.next_page_url"
                        @click="router.visit(news.next_page_url)"
                        class="px-3 py-1 border rounded"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </Layout>
</template>
