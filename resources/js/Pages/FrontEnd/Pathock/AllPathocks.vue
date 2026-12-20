<script setup>
import { Head, router } from "@inertiajs/vue3";
import Layout from "@/Components/Layout.vue";
import AdBanner from "@/Components/Ad/AdBanner.vue";
import { ref, watch } from "vue";
import { route } from "ziggy-js";

const props = defineProps({
    pathocks: { type: Object, required: true },
    search: { type: String, default: "" },
});

const search = ref(props.search || "");
let debounceTimer = null;

watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get(
            route("pathock.all"), // Adjust route name if needed
            { search: search.value },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 350);
});

function formatLocation(profile) {
    if (!profile) return "—";

    const parts = [
        profile.union?.bn_name || profile.union?.name,
        profile.upazilla?.bn_name || profile.upazilla?.name,
        profile.district?.bn_name || profile.district?.name,
        profile.division?.bn_name || profile.division?.name,
        profile.cityCorporation?.bn_name || profile.cityCorporation?.name,
        profile.ward?.bn_name || profile.ward?.name,
        profile.pourashava?.bn_name || profile.pourashava?.name,
        profile.pourashavaWard?.bn_name || profile.pourashavaWard?.name,
    ].filter(Boolean);

    return parts.length ? parts.join(", ") : "—";
}

function formatMoney(amount) {
    if (!amount) return "৳ 0.00";
    return new Intl.NumberFormat("en-BD", {
        style: "currency",
        currency: "BDT",
        minimumFractionDigits: 2,
    })
        .format(amount)
        .replace("BDT", "৳");
}

function userImage(user) {
    return user.image ? `/storage/${user.image}` : "/images/default.jpg";
}

function onImgError(e) {
    e.target.src = "/images/default.jpg";
}
</script>

<template>
    <Head title="All Pathocks" />
    <Layout>
        <div class="bg-slate-200 py-5">
            <div class="container mx-auto px-3 sm:px-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <AdBanner :position="2" width="w-full" height="h-40" />
                    <AdBanner :position="3" width="w-full" height="h-40" />
                </div>
            </div>
        </div>

        <div class="py-6 sm:py-8 font-robo bg-slate-50">
            <div class="container mx-auto px-3 sm:px-4 lg:px-6">
                <!-- Header -->
                <div
                    class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8"
                >
                    <div>
                        <h1
                            class="text-2xl sm:text-3xl font-bold text-slate-800 flex items-center gap-2"
                        >
                            <i class="fa-solid fa-users text-green-600"></i>
                            সকল পাঠক
                        </h1>
                        <p class="text-sm text-slate-500 mt-1">
                            সেরা আয়কারী এবং সকল নিবন্ধিত পাঠকবৃন্দ।
                        </p>
                    </div>
                </div>

                <!-- Search Bar -->
                <div
                    class="bg-white rounded-xl shadow-sm border border-slate-200 p-3 sm:p-4 mb-6"
                >
                    <div class="relative">
                        <i
                            class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"
                        ></i>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="নাম দিয়ে খুঁজুন..."
                            class="w-full border border-slate-300 rounded-lg pl-10 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                        />
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-if="pathocks.data.length === 0"
                    class="bg-white rounded-xl border border-slate-200 p-10 text-center"
                >
                    <i
                        class="fa-solid fa-user-slash text-4xl text-slate-300 mb-3"
                    ></i>
                    <p class="text-slate-500 font-semibold">
                        কোনো পাঠক পাওয়া যায়নি
                    </p>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ search ? `"${search}"` : "কোনো ডেটা নেই।" }}
                    </p>
                </div>

                <!-- Grid List -->
                <div
                    v-else
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5"
                >
                    <div
                        v-for="user in pathocks.data"
                        :key="user.id"
                        class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-lg transition duration-300 flex flex-col group"
                    >
                        <!-- Top Banner -->
                        <div
                            class="h-16 bg-gradient-to-r from-green-600 to-green-700 relative"
                        >
                            <!-- Avatar -->
                            <div
                                class="absolute -bottom-8 left-1/2 -translate-x-1/2 w-20 h-20 rounded-full border-4 border-white shadow-md overflow-hidden bg-slate-100"
                            >
                                <img
                                    :src="userImage(user)"
                                    :alt="user.name"
                                    class="w-full h-full object-cover group-hover:scale-110 transition duration-300"
                                    @error="onImgError"
                                />
                            </div>
                        </div>

                        <!-- Body -->
                        <div
                            class="pt-10 pb-4 px-4 flex-1 flex flex-col items-center text-center"
                        >
                            <h3
                                class="text-base font-bold text-slate-800 truncate w-full"
                                :title="user.name"
                            >
                                {{ user.name }}
                            </h3>
                            <!-- <p class="text-xs text-slate-500 mb-3">
                                {{ user.phone }}
                            </p> -->

                            <!-- Location -->
                            <div
                                class="flex items-start justify-center gap-1.5 text-xs text-slate-600 mb-4 w-full px-2"
                            >
                                <i
                                    class="fa-solid fa-location-dot text-green-600 mt-0.5 flex-shrink-0"
                                ></i>
                                <span class="line-clamp-2 text-center">
                                    {{ formatLocation(user.pathock_profile) }}
                                </span>
                            </div>

                            <!-- Earnings Badge (UPDATED: now uses user.total_earning) -->
                            <div
                                class="mt-auto w-full bg-green-50 rounded-lg py-2 px-3 border border-green-100"
                            >
                                <p
                                    class="text-[10px] font-semibold text-green-700 uppercase tracking-wide"
                                >
                                    Total Earnings
                                </p>
                                <p class="text-lg font-bold text-green-700">
                                    {{ formatMoney(user.total_earning) }}
                                </p>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div
                            class="bg-slate-50 px-4 py-2.5 border-t border-slate-100 text-center"
                        >
                            <p class="text-[11px] text-slate-400 font-medium">
                                <i class="fa-regular fa-calendar mr-1"></i>
                                Joined
                                {{
                                    new Date(
                                        user.created_at,
                                    ).toLocaleDateString("en-GB", {
                                        month: "short",
                                        year: "numeric",
                                    })
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div
                    v-if="pathocks.last_page > 1"
                    class="flex flex-col sm:flex-row justify-between items-center mt-8 gap-4"
                >
                    <span class="text-sm text-slate-500">
                        Showing {{ pathocks.from }} to {{ pathocks.to }} of
                        {{ pathocks.total }} entries
                    </span>

                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="(link, index) in pathocks.links"
                            :key="index"
                            @click="
                                link.url &&
                                router.get(
                                    link.url,
                                    {},
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                    },
                                )
                            "
                            :disabled="!link.url"
                            class="px-3 py-1.5 rounded-lg border text-sm font-medium transition"
                            :class="[
                                link.active
                                    ? 'bg-green-600 border-green-600 text-white shadow-sm'
                                    : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50',
                                !link.url
                                    ? 'opacity-50 cursor-not-allowed'
                                    : '',
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>
    </Layout>
</template>
