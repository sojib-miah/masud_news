<script setup>
import { Head } from "@inertiajs/vue3";
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import { route } from "ziggy-js";
import axios from "axios";
import { ref, watch, onMounted } from "vue";

/* ============================================================
 * STATE
 * ============================================================ */
const rows = ref([]);
const loading = ref(false);
const search = ref("");
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
let debounceTimer = null;

/* modal state (create + edit) */
const modal = ref({
    show: false,
    mode: "create", // 'create' | 'edit'
    id: null,
    title: "",
    link: "",
    status: "active",
    position: "",
    imageFile: null,
    existingImage: "",
    errors: {},
    processing: false,
    serverMessage: "",
});

/* delete confirm */
const confirmDelete = ref({ show: false, id: null, label: "" });

/* image preview URL */
const previewUrl = ref("");

/* ============================================================
 * FETCH LIST
 * ============================================================ */
async function fetchRows(page = 1) {
    loading.value = true;
    try {
        const { data } = await axios.get(route("admin.ads.list"), {
            params: { search: search.value, page },
        });
        rows.value = data.data;
        pagination.value = {
            current_page: data.current_page,
            last_page: data.last_page,
            total: data.total,
        };
    } catch (e) {
        console.error("Failed to load ads:", e);
    } finally {
        loading.value = false;
    }
}

/* debounced search */
watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => fetchRows(1), 350);
});

onMounted(() => fetchRows(1));

/* ============================================================
 * OPEN CREATE / EDIT
 * ============================================================ */
function openCreate() {
    previewUrl.value = "";
    modal.value = {
        show: true,
        mode: "create",
        id: null,
        title: "",
        link: "",
        status: "active",
        position: "",
        imageFile: null,
        existingImage: "",
        errors: {},
        processing: false,
        serverMessage: "",
    };
}

function openEdit(ad) {
    previewUrl.value = ad.image_url || "";
    modal.value = {
        show: true,
        mode: "edit",
        id: ad.id,
        title: ad.title || "",
        link: ad.link || "",
        status: ad.status || "inactive",
        position: ad.position || "",
        imageFile: null,
        existingImage: ad.image_url || "",
        errors: {},
        processing: false,
        serverMessage: "",
    };
}

function closeModal() {
    if (modal.value.processing) return;
    modal.value.show = false;
    previewUrl.value = "";
}

/* ============================================================
 * IMAGE HANDLER
 * ============================================================ */
function onFileChange(e) {
    const file = e.target.files?.[0];
    if (!file) return;

    modal.value.imageFile = file;
    previewUrl.value = URL.createObjectURL(file);
}

/* ============================================================
 * SUBMIT (create / update)
 * ============================================================ */
async function submit() {
    modal.value.errors = {};
    modal.value.serverMessage = "";
    modal.value.processing = true;

    try {
        const formData = new FormData();
        if (modal.value.title) formData.append("title", modal.value.title);
        if (modal.value.link) formData.append("link", modal.value.link);
        formData.append("status", modal.value.status);
        formData.append("position", modal.value.position);
        if (modal.value.imageFile) {
            formData.append("image", modal.value.imageFile);
        }

        let url;
        if (modal.value.mode === "edit") {
            formData.append("_method", "PUT");
            url = route("admin.ads.update", modal.value.id);
        } else {
            url = route("admin.ads.store");
        }

        // CRITICAL: DO NOT set Content-Type manually.
        // Let the browser set it so the multipart boundary is correct.
        const { data } = await axios.post(url, formData);

        modal.value.serverMessage = data.message || "Saved!";
        await fetchRows(pagination.value.current_page);

        setTimeout(() => {
            modal.value.show = false;
            previewUrl.value = "";
        }, 500);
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

/* ============================================================
 * TOGGLE STATUS
 * ============================================================ */
async function toggleStatus(ad) {
    // optimistic
    const previous = ad.status;
    ad.status = ad.status === "active" ? "inactive" : "active";
    try {
        await axios.patch(route("admin.ads.toggle", ad.id));
    } catch (e) {
        ad.status = previous; // revert
        alert("Status update failed.");
    }
}

/* ============================================================
 * DELETE
 * ============================================================ */
function askDelete(ad) {
    confirmDelete.value = {
        show: true,
        id: ad.id,
        label: ad.title || `Ad #${ad.id}`,
    };
}

async function doDelete() {
    try {
        await axios.delete(route("admin.ads.destroy", confirmDelete.value.id));
        confirmDelete.value.show = false;
        await fetchRows(pagination.value.current_page);
    } catch (e) {
        alert(e.response?.data?.message || "Delete failed.");
        confirmDelete.value.show = false;
    }
}
</script>

<template>
    <Head title="Ads Management" />
    <Layout>
        <Breadcrumb />
        <div>
            <!-- HEADER -->
            <div
                class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6"
            >
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">
                        <i
                            class="fa-solid fa-rectangle-ad text-green-600 mr-2"
                        ></i>
                        Ads Management
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        বিজ্ঞাপন যোগ করুন, আপডেট করুন এবং ম্যানেজ করুন।
                    </p>
                </div>
            </div>

            <!-- TOOLBAR -->
            <div
                class="bg-white rounded-xl shadow-sm border border-slate-200 p-3 sm:p-4 mb-4 flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between"
            >
                <div class="relative flex-1">
                    <i
                        class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"
                    ></i>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search title, link, status..."
                        class="w-full border border-slate-300 rounded-lg pl-10 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                    />
                </div>

                <button
                    @click="openCreate"
                    class="inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold text-sm px-4 py-2.5 rounded-lg shadow transition"
                >
                    <i class="fa-solid fa-plus"></i>
                    Add Ad
                </button>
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
                                    Link
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Status
                                </th>
                                <th
                                    class="text-left px-4 py-3 font-semibold text-slate-600"
                                >
                                    Position
                                </th>
                                <th
                                    class="text-right px-4 py-3 font-semibold text-slate-600 w-40"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td
                                    colspan="6"
                                    class="text-center py-10 text-slate-500"
                                >
                                    <i
                                        class="fa-solid fa-spinner fa-spin mr-2"
                                    ></i>
                                    Loading...
                                </td>
                            </tr>
                            <tr v-else-if="rows.length === 0">
                                <td
                                    colspan="6"
                                    class="text-center py-10 text-slate-500"
                                >
                                    কোনো বিজ্ঞাপন পাওয়া যায়নি।
                                </td>
                            </tr>
                            <tr
                                v-else
                                v-for="ad in rows"
                                :key="ad.id"
                                class="border-b last:border-0 hover:bg-slate-50 transition"
                            >
                                <td class="px-4 py-3">
                                    <img
                                        v-if="ad.image_url"
                                        :src="ad.image_url"
                                        :alt="ad.title || 'Ad'"
                                        class="w-16 h-16 object-cover rounded-lg border border-slate-200"
                                    />
                                    <div
                                        v-else
                                        class="w-16 h-16 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400"
                                    >
                                        <i class="fa-solid fa-image"></i>
                                    </div>
                                </td>
                                <td
                                    class="px-4 py-3 font-medium text-slate-800"
                                >
                                    {{ ad.title || "—" }}
                                </td>
                                <td
                                    class="px-4 py-3 text-slate-600 max-w-xs truncate"
                                >
                                    <a
                                        v-if="ad.link"
                                        :href="ad.link"
                                        target="_blank"
                                        class="text-blue-600 hover:underline"
                                    >
                                        {{ ad.link }}
                                    </a>
                                    <span v-else>—</span>
                                </td>
                                <td class="px-4 py-3">
                                    <button
                                        @click="toggleStatus(ad)"
                                        class="inline-flex items-center gap-2 text-xs font-semibold px-2.5 py-1 rounded-full transition"
                                        :class="
                                            ad.status === 'active'
                                                ? 'bg-green-100 text-green-700 hover:bg-green-200'
                                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                        "
                                        title="Click to toggle"
                                    >
                                        <span
                                            class="w-2 h-2 rounded-full"
                                            :class="
                                                ad.status === 'active'
                                                    ? 'bg-green-600'
                                                    : 'bg-slate-400'
                                            "
                                        ></span>
                                        {{ ad.status }}
                                    </button>
                                </td>
                                <td
                                    class="px-4 py-3 font-medium text-slate-800"
                                >
                                    {{ ad.position }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right whitespace-nowrap"
                                >
                                    <button
                                        @click="openEdit(ad)"
                                        class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-800 text-xs font-semibold mr-3"
                                    >
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <button
                                        @click="askDelete(ad)"
                                        class="inline-flex items-center gap-1 text-red-600 hover:text-red-800 text-xs font-semibold"
                                    >
                                        <i class="fa-solid fa-trash"></i>
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PAGINATION -->
            <div
                v-if="pagination.last_page > 1"
                class="flex justify-between items-center mt-4 text-sm text-slate-600"
            >
                <span>Total {{ pagination.total }}</span>
                <div class="flex gap-2">
                    <button
                        :disabled="pagination.current_page <= 1"
                        @click="fetchRows(pagination.current_page - 1)"
                        class="px-3 py-1.5 border border-slate-300 rounded-lg disabled:opacity-50 hover:bg-slate-100"
                    >
                        Prev
                    </button>
                    <span class="px-3 py-1.5">
                        {{ pagination.current_page }} /
                        {{ pagination.last_page }}
                    </span>
                    <button
                        :disabled="
                            pagination.current_page >= pagination.last_page
                        "
                        @click="fetchRows(pagination.current_page + 1)"
                        class="px-3 py-1.5 border border-slate-300 rounded-lg disabled:opacity-50 hover:bg-slate-100"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>

        <!-- ==================== FORM MODAL ==================== -->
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
                    v-if="modal.show"
                    class="fixed inset-0 z-[100] flex items-center justify-center p-4"
                >
                    <div
                        class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                        @click="closeModal"
                    ></div>

                    <div
                        class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl overflow-hidden max-h-[90vh] flex flex-col"
                    >
                        <div
                            class="h-1.5 w-full bg-gradient-to-r from-green-500 to-green-700 flex-shrink-0"
                        ></div>

                        <div class="p-6 overflow-y-auto">
                            <div class="flex justify-between items-start mb-4">
                                <h3 class="text-lg font-bold text-slate-800">
                                    <i
                                        class="fa-solid fa-rectangle-ad text-green-600 mr-2"
                                    ></i>
                                    {{
                                        modal.mode === "create"
                                            ? "Add Ad"
                                            : "Edit Ad"
                                    }}
                                </h3>
                                <button
                                    @click="closeModal"
                                    class="text-slate-400 hover:text-slate-600"
                                >
                                    <i class="fa-solid fa-xmark text-xl"></i>
                                </button>
                            </div>

                            <div class="space-y-4">
                                <!-- Title -->
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                        >Title</label
                                    >
                                    <input
                                        v-model="modal.title"
                                        type="text"
                                        placeholder="Ad title (optional)"
                                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                    />
                                    <p
                                        v-if="modal.errors.title"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ modal.errors.title }}
                                    </p>
                                </div>

                                <!-- Image upload -->
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                    >
                                        Image
                                        <span
                                            v-if="modal.mode === 'create'"
                                            class="text-red-500"
                                            >*</span
                                        >
                                    </label>

                                    <div class="flex items-start gap-4">
                                        <!-- preview -->
                                        <div
                                            class="w-24 h-24 rounded-lg border-2 border-dashed border-slate-300 bg-slate-50 flex items-center justify-center overflow-hidden flex-shrink-0"
                                        >
                                            <img
                                                v-if="previewUrl"
                                                :src="previewUrl"
                                                class="w-full h-full object-cover"
                                                alt="preview"
                                            />
                                            <i
                                                v-else
                                                class="fa-solid fa-image text-slate-300 text-2xl"
                                            ></i>
                                        </div>

                                        <!-- input -->
                                        <div class="flex-1">
                                            <input
                                                type="file"
                                                accept="image/*"
                                                @change="onFileChange"
                                                class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-green-600 file:text-white file:font-semibold file:cursor-pointer hover:file:bg-green-700 border-2 border-green-600 rounded-lg"
                                            />
                                            <p
                                                class="text-xs text-slate-500 mt-1"
                                            >
                                                Max 2MB · JPG, PNG, WEBP, GIF
                                            </p>
                                            <p
                                                v-if="modal.errors.image"
                                                class="text-red-500 text-xs mt-1"
                                            >
                                                {{ modal.errors.image }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Link -->
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                        >Link</label
                                    >
                                    <input
                                        v-model="modal.link"
                                        type="url"
                                        placeholder="https://example.com"
                                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                    />
                                    <p
                                        v-if="modal.errors.link"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ modal.errors.link }}
                                    </p>
                                </div>

                                <!-- position  -->
                                <div>
                                    <label>Position</label>
                                    <select
                                        v-model.number="modal.position"
                                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 mt-2"
                                    >
                                        <option value="">
                                            Select Position
                                        </option>
                                        <option :value="1">Position 1</option>
                                        <option :value="2">Position 2</option>
                                        <option :value="3">Position 3</option>
                                        <option :value="4">Position 4</option>
                                        <option :value="5">Position 5</option>
                                        <option :value="6">Position 6</option>
                                        <option :value="7">Position 7</option>
                                        <option :value="8">Position 8</option>
                                        <option :value="9">Position 9</option>
                                        <option :value="10">Position 10</option>
                                    </select>
                                    <p
                                        v-if="modal.errors.position"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ modal.errors.position }}
                                    </p>
                                </div>

                                <!-- Status -->
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                    >
                                        Status
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <div class="flex gap-3">
                                        <label
                                            class="flex-1 cursor-pointer px-4 py-2.5 rounded-lg border text-sm font-semibold text-center transition"
                                            :class="
                                                modal.status === 'active'
                                                    ? 'bg-green-50 border-green-500 text-green-700'
                                                    : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50'
                                            "
                                        >
                                            <input
                                                type="radio"
                                                value="active"
                                                v-model="modal.status"
                                                class="hidden"
                                            />
                                            <i
                                                class="fa-solid fa-circle-check mr-1"
                                            ></i>
                                            Active
                                        </label>

                                        <label
                                            class="flex-1 cursor-pointer px-4 py-2.5 rounded-lg border text-sm font-semibold text-center transition"
                                            :class="
                                                modal.status === 'inactive'
                                                    ? 'bg-red-50 border-red-500 text-red-700'
                                                    : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50'
                                            "
                                        >
                                            <input
                                                type="radio"
                                                value="inactive"
                                                v-model="modal.status"
                                                class="hidden"
                                            />
                                            <i
                                                class="fa-solid fa-circle-xmark mr-1"
                                            ></i>
                                            Inactive
                                        </label>
                                    </div>
                                    <p
                                        v-if="modal.errors.status"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ modal.errors.status }}
                                    </p>
                                </div>

                                <p
                                    v-if="modal.serverMessage"
                                    class="text-xs mt-2 text-red-600"
                                >
                                    {{ modal.serverMessage }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex gap-3 px-6 pb-6 pt-2 border-t border-slate-100"
                        >
                            <button
                                @click="closeModal"
                                :disabled="modal.processing"
                                class="flex-1 px-4 py-2.5 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                            >
                                Cancel
                            </button>
                            <button
                                @click="submit"
                                :disabled="modal.processing"
                                class="flex-1 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold disabled:opacity-50 flex items-center justify-center gap-2"
                            >
                                <i
                                    v-if="modal.processing"
                                    class="fa-solid fa-spinner fa-spin"
                                ></i>
                                {{ modal.processing ? "Saving..." : "Save" }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ==================== DELETE CONFIRM ==================== -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
            >
                <div
                    v-if="confirmDelete.show"
                    class="fixed inset-0 z-[101] flex items-center justify-center p-4"
                >
                    <div
                        class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                        @click="confirmDelete.show = false"
                    ></div>

                    <div
                        class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl overflow-hidden"
                    >
                        <div class="p-6 text-center">
                            <div
                                class="mx-auto w-14 h-14 rounded-full bg-red-100 text-red-600 flex items-center justify-center mb-4"
                            >
                                <i
                                    class="fa-solid fa-triangle-exclamation text-2xl"
                                ></i>
                            </div>
                            <h3 class="text-lg font-bold text-slate-800 mb-1">
                                Delete Ad
                            </h3>
                            <p class="text-sm text-slate-600">
                                আপনি কি
                                <strong>{{ confirmDelete.label }}</strong> ডিলিট
                                করতে চান?
                            </p>
                            <p class="text-xs text-red-500 mt-1">
                                এই কাজটি ফিরিয়ে আনা যাবে না।
                            </p>

                            <div class="flex gap-3 mt-6">
                                <button
                                    @click="confirmDelete.show = false"
                                    class="flex-1 px-4 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    Cancel
                                </button>
                                <button
                                    @click="doDelete"
                                    class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold"
                                >
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </Layout>
</template>
