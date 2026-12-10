<script setup>
import { Head, router } from "@inertiajs/vue3";
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import { route } from "ziggy-js";
import { ref, watch, computed } from "vue";

const props = defineProps({
    news: { type: Object, required: true },
    roles: { type: Array, default: () => [] },
    users: { type: Array, default: () => [] },
    filters: {
        type: Object,
        default: () => ({ from: "", to: "", role: "", user_id: "" }),
    },
});

const from = ref(props.filters.from || "");
const to = ref(props.filters.to || "");
const role = ref(props.filters.role || "");
const userId = ref(props.filters.user_id || "");

const rows = computed(() => props.news?.data ?? []);

function applyFilters() {
    router.get(
        route("admin.publishedNews.index"),
        {
            from: from.value || undefined,
            to: to.value || undefined,
            role: role.value || undefined,
            user_id: userId.value || undefined,
        },
        {
            preserveScroll: true,
            preserveState: true,
            only: ["news", "filters"],
            replace: true,
        },
    );
}

let timer = null;
watch([from, to, role, userId], () => {
    clearTimeout(timer);
    timer = setTimeout(applyFilters, 400);
});

function resetFilters() {
    from.value = "";
    to.value = "";
    role.value = "";
    userId.value = "";
    applyFilters();
}

function goToPage(url) {
    if (!url) return;
    router.get(
        url,
        {},
        {
            preserveScroll: true,
            preserveState: true,
            only: ["news"],
        },
    );
}

function imgUrl(path, fallback = "/images/default.jpg") {
    if (!path || !String(path).trim()) return fallback;
    const p = String(path).trim();
    if (/^https?:\/\//i.test(p)) return p;
    if (p.startsWith("/")) return p;
    return `/storage/${p}`;
}

function fmtDateTime(d) {
    if (!d) return "—";
    return new Date(d).toLocaleString("en-GB", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
}
</script>

<template>
    <Head title="Published News" />
    <Layout>
        <Breadcrumb />
        <div class="max-w-7xl mx-auto">
            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">
                    <i class="fa-solid fa-check-circle text-green-600 mr-2"></i>
                    Published News
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Publish হয়েছে এমন সব নিউজ — তারিখ, রোল ও ইউজার দিয়ে
                    ফিল্টার করুন।
                </p>
            </div>

            <!-- Filters -->
            <div
                class="bg-white rounded-xl shadow-sm border border-slate-200 p-3 sm:p-4 mb-4"
            >
                <div
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3"
                >
                    <div>
                        <label
                            class="block text-xs font-semibold text-slate-600 mb-1"
                            >From (Published)</label
                        >
                        <input
                            v-model="from"
                            type="date"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                        />
                    </div>
                    <div>
                        <label
                            class="block text-xs font-semibold text-slate-600 mb-1"
                            >To (Published)</label
                        >
                        <input
                            v-model="to"
                            type="date"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                        />
                    </div>
                    <div>
                        <label
                            class="block text-xs font-semibold text-slate-600 mb-1"
                            >Role</label
                        >
                        <select
                            v-model="role"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                        >
                            <option value="">— All Roles —</option>
                            <option
                                v-for="r in roles"
                                :key="r.id"
                                :value="r.name"
                            >
                                {{ r.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label
                            class="block text-xs font-semibold text-slate-600 mb-1"
                            >User (with role)</label
                        >
                        <select
                            v-model="userId"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                        >
                            <option value="">— All Users with Roles —</option>
                            <option
                                v-for="u in users"
                                :key="u.id"
                                :value="u.id"
                            >
                                {{ u.name }} ({{ u.roles }})
                            </option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end mt-3">
                    <button
                        type="button"
                        @click="resetFilters"
                        class="inline-flex items-center gap-2 text-slate-600 hover:text-slate-900 text-sm font-semibold px-3 py-1.5 rounded-lg hover:bg-slate-100 transition"
                    >
                        <i class="fa-solid fa-rotate-left text-xs"></i> Reset
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div
                class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600 w-12"
                                >
                                    #
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600 w-20"
                                >
                                    Image
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Title
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Category
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Division
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Published By
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Role
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600 whitespace-nowrap"
                                >
                                    Published At
                                </th>
                                <th
                                    class="text-right px-4 py-3 font-semibold text-slate-600"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!rows.length">
                                <td
                                    colspan="9"
                                    class="text-center py-10 text-slate-500"
                                >
                                    <i
                                        class="fa-regular fa-newspaper text-2xl block mb-2 opacity-50"
                                    ></i>
                                    কোনো পাবলিশড নিউজ পাওয়া যায়নি।
                                </td>
                            </tr>
                            <tr
                                v-else
                                v-for="(item, i) in rows"
                                :key="item.id"
                                class="border-b last:border-0 hover:bg-slate-50 transition"
                            >
                                <td class="px-4 py-3 text-slate-500">
                                    {{
                                        (news.current_page - 1) *
                                            news.per_page +
                                        i +
                                        1
                                    }}
                                </td>
                                <td class="px-4 py-3">
                                    <img
                                        :src="imgUrl(item.image)"
                                        class="w-12 h-12 object-cover rounded-md border border-slate-200"
                                        @error="
                                            (e) =>
                                                (e.target.src =
                                                    '/images/default.jpg')
                                        "
                                    />
                                </td>
                                <td class="px-4 py-3">
                                    <a
                                        :href="route('news.details', item.slug)"
                                        target="_blank"
                                        class="text-slate-800 font-semibold hover:text-green-600 line-clamp-2"
                                    >
                                        {{ item.title }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{
                                        item.categories?.length
                                            ? item.categories
                                                  .map((c) => c.name)
                                                  .join(", ")
                                            : "—"
                                    }}
                                    <span
                                        v-if="item.subcategory?.name"
                                        class="text-xs text-slate-400 block"
                                    >
                                        {{
                                            item.subcategories?.length
                                                ? item.subcategories
                                                      .map((s) => s.name)
                                                      .join(", ")
                                                : "—"
                                        }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ item.division_name || "—" }}
                                </td>
                                <!-- Publisher now shows -->
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800">
                                        {{ item.publisher?.name || "—" }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ item.publisher?.email || "" }}
                                    </div>
                                </td>
                                <!-- Roles now show -->
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <span
                                            v-for="r in item.publisher?.roles ||
                                            []"
                                            :key="r.id"
                                            class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold bg-green-100 text-green-700 capitalize"
                                        >
                                            {{ r.name }}
                                        </span>
                                        <span
                                            v-if="
                                                !item.publisher?.roles?.length
                                            "
                                            class="text-slate-400 text-xs"
                                        >
                                            no role
                                        </span>
                                    </div>
                                </td>
                                <!--Published at -->
                                <td
                                    class="px-4 py-3 text-slate-600 whitespace-nowrap"
                                >
                                    {{ fmtDateTime(item.published_at) }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right whitespace-nowrap"
                                >
                                    <a
                                        :href="route('news.details', item.slug)"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-800 text-xs font-semibold"
                                    >
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <nav
                v-if="news.last_page > 1"
                class="mt-4 flex flex-wrap items-center justify-center gap-1.5"
            >
                <button
                    v-if="news.prev_page_url"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-100"
                    @click="goToPage(news.prev_page_url)"
                >
                    <i class="fa-solid fa-chevron-left text-xs"></i>
                </button>
                <span
                    v-else
                    class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-sm"
                >
                    <i class="fa-solid fa-chevron-left text-xs"></i>
                </span>

                <button
                    v-for="(link, i) in news.links"
                    :key="i"
                    v-show="i !== 0 && i !== news.links.length - 1"
                    :disabled="!link.url"
                    class="px-3 py-1.5 min-w-[36px] rounded-lg border text-sm font-semibold transition"
                    :class="{
                        'bg-gradient-to-r from-green-600 to-green-700 text-white border-transparent shadow':
                            link.active,
                        'bg-white text-slate-700 border-slate-300 hover:bg-slate-100':
                            !link.active && link.url,
                        'bg-slate-50 text-slate-400 border-slate-200 cursor-not-allowed':
                            !link.url && !link.active,
                    }"
                    @click="link.url && goToPage(link.url)"
                    v-html="link.label"
                ></button>

                <button
                    v-if="news.next_page_url"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-100"
                    @click="goToPage(news.next_page_url)"
                >
                    <i class="fa-solid fa-chevron-right text-xs"></i>
                </button>
                <span
                    v-else
                    class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-sm"
                >
                    <i class="fa-solid fa-chevron-right text-xs"></i>
                </span>
            </nav>

            <p class="text-center text-xs text-slate-500 mt-3">
                মোট {{ news.total }} টি পাবলিশড নিউজ
            </p>
        </div>
    </Layout>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
