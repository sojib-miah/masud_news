<script setup>
import { Head } from "@inertiajs/vue3";
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import { route } from "ziggy-js";
import axios from "axios";
import { ref, watch, onMounted, computed } from "vue";

/* ==================== STATE ==================== */
const rows = ref([]);
const loading = ref(false);
const search = ref("");
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
let debounceTimer = null;

const modal = ref({
    show: false,
    mode: "create",
    id: null,
    name: "",
    description: "",
    price: "",
    discount_price: "",
    status: 1,
    items: [],
    newFiles: [],
    newPreviews: [],
    existingImages: [],
    removedImageIds: [],
    errors: {},
    processing: false,
    serverMessage: "",
});

const confirmDelete = ref({ show: false, id: null, label: "" });

/* ==================== FETCH ==================== */
async function fetchRows(page = 1) {
    loading.value = true;
    try {
        const { data } = await axios.get(route("admin.packages.list"), {
            params: { search: search.value, page },
        });
        rows.value = data.data;
        pagination.value = {
            current_page: data.current_page,
            last_page: data.last_page,
            total: data.total,
        };
    } catch (e) {
        console.error("Load failed:", e);
    } finally {
        loading.value = false;
    }
}

watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => fetchRows(1), 350);
});

onMounted(() => fetchRows(1));

/* ==================== MODAL ==================== */
function resetModal() {
    modal.value.newPreviews.forEach((u) => URL.revokeObjectURL(u));
    modal.value = {
        show: false,
        mode: "create",
        id: null,
        name: "",
        description: "",
        price: "",
        discount_price: "",
        status: 1,
        items: [],
        newFiles: [],
        newPreviews: [],
        existingImages: [],
        removedImageIds: [],
        errors: {},
        processing: false,
        serverMessage: "",
    };
}

function openCreate() {
    resetModal();
    modal.value.show = true;
    modal.value.items = [{ name: "", unit: "kg", quantity: 1 }];
}

function openEdit(pkg) {
    resetModal();
    modal.value.show = true;
    modal.value.mode = "edit";
    modal.value.id = pkg.id;
    modal.value.name = pkg.name || "";
    modal.value.description = pkg.description || "";
    modal.value.price = pkg.price ?? "";
    modal.value.discount_price = pkg.discount_price ?? "";
    modal.value.status = pkg.status ? 1 : 0;
    modal.value.items = (pkg.items || []).map((it) => ({
        name: it.name,
        unit: it.unit || "kg",
        quantity: it.quantity,
    }));
    if (!modal.value.items.length) {
        modal.value.items = [{ name: "", unit: "kg", quantity: 1 }];
    }
    modal.value.existingImages = (pkg.images || []).map((img) => ({
        id: img.id,
        url: img.url,
    }));
}

function closeModal() {
    if (modal.value.processing) return;
    resetModal();
}

/* ==================== IMAGES ==================== */
function onFilesChange(e) {
    const files = Array.from(e.target.files || []);
    files.forEach((file) => {
        modal.value.newFiles.push(file);
        modal.value.newPreviews.push(URL.createObjectURL(file));
    });
    e.target.value = "";
}

function removeNewImage(i) {
    URL.revokeObjectURL(modal.value.newPreviews[i]);
    modal.value.newFiles.splice(i, 1);
    modal.value.newPreviews.splice(i, 1);
}

function removeExistingImage(img) {
    modal.value.removedImageIds.push(img.id);
    modal.value.existingImages = modal.value.existingImages.filter(
        (i) => i.id !== img.id,
    );
}

/* ==================== ITEMS ==================== */
function addItem() {
    modal.value.items.push({ name: "", unit: "kg", quantity: 1 });
}
function removeItem(i) {
    if (modal.value.items.length <= 1) return;
    modal.value.items.splice(i, 1);
}

const totalQty = computed(() =>
    modal.value.items.reduce((s, it) => s + (parseInt(it.quantity) || 0), 0),
);

/* ==================== SUBMIT ==================== */
async function submit() {
    modal.value.errors = {};
    modal.value.serverMessage = "";
    modal.value.processing = true;

    try {
        const fd = new FormData();
        fd.append("name", modal.value.name);
        fd.append("description", modal.value.description || "");
        fd.append("price", modal.value.price);
        fd.append("discount_price", modal.value.discount_price || "");
        fd.append("status", modal.value.status ? 1 : 0);

        modal.value.newFiles.forEach((f) => fd.append("images[]", f));
        modal.value.removedImageIds.forEach((id) =>
            fd.append("removed_image_ids[]", id),
        );

        modal.value.items.forEach((it, i) => {
            fd.append(`items[${i}][name]`, it.name);
            fd.append(`items[${i}][unit]`, it.unit || "");
            fd.append(`items[${i}][quantity]`, it.quantity);
        });

        let url;
        if (modal.value.mode === "edit") {
            fd.append("_method", "PUT");
            url = route("admin.packages.update", modal.value.id);
        } else {
            url = route("admin.packages.store");
        }

        const { data } = await axios.post(url, fd);

        modal.value.serverMessage = data.message || "Saved!";
        await fetchRows(pagination.value.current_page);

        setTimeout(() => resetModal(), 600);
    } catch (e) {
        if (e.response?.status === 422) {
            const errs = e.response.data.errors || {};
            Object.keys(errs).forEach(
                (k) => (modal.value.errors[k] = errs[k][0]),
            );
        } else {
            modal.value.serverMessage =
                e.response?.data?.message || "Something went wrong.";
        }
    } finally {
        modal.value.processing = false;
    }
}

/* ==================== TOGGLE / DELETE ==================== */
async function toggleStatus(pkg) {
    const prev = pkg.status;
    pkg.status = !pkg.status;
    try {
        await axios.patch(route("admin.packages.toggle", pkg.id));
    } catch {
        pkg.status = prev;
        alert("Status update failed.");
    }
}

function askDelete(pkg) {
    confirmDelete.value = { show: true, id: pkg.id, label: pkg.name };
}

async function doDelete() {
    try {
        await axios.delete(
            route("admin.packages.destroy", confirmDelete.value.id),
        );
        confirmDelete.value.show = false;
        await fetchRows(pagination.value.current_page);
    } catch (e) {
        alert(e.response?.data?.message || "Delete failed.");
        confirmDelete.value.show = false;
    }
}

function formatPrice(v) {
    if (v === null || v === undefined || v === "") return "—";
    return "৳" + Number(v).toLocaleString();
}
</script>

<template>
    <Head title="Packages Management" />
    <Layout>
        <Breadcrumb />
        <div class="font-robo">
            <div>
                <!-- HEADER -->
                <div class="mb-6">
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">
                        <i class="fa-solid fa-box-open text-green-600 mr-2"></i>
                        Product Packages
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        আটা, ময়দা, ডাল, চাল ইত্যাদি একসাথে একটি প্যাকেজ হিসেবে
                        তৈরি করুন।
                    </p>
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
                            placeholder="Search packages..."
                            class="w-full border border-slate-300 rounded-lg pl-10 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                        />
                    </div>
                    <button
                        @click="openCreate"
                        class="inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold text-sm px-4 py-2.5 rounded-lg shadow transition"
                    >
                        <i class="fa-solid fa-plus"></i> Add Package
                    </button>
                </div>

                <!-- TABLE -->
                <div
                    class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden"
                >
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead
                                class="bg-slate-50 border-b border-slate-200"
                            >
                                <tr>
                                    <th
                                        class="text-left px-4 py-3 font-semibold text-slate-600"
                                    >
                                        Image
                                    </th>
                                    <th
                                        class="text-left px-4 py-3 font-semibold text-slate-600"
                                    >
                                        Name
                                    </th>
                                    <th
                                        class="text-left px-4 py-3 font-semibold text-slate-600"
                                    >
                                        Price
                                    </th>
                                    <th
                                        class="text-left px-4 py-3 font-semibold text-slate-600"
                                    >
                                        Discount
                                    </th>
                                    <th
                                        class="text-left px-4 py-3 font-semibold text-slate-600"
                                    >
                                        Items
                                    </th>
                                    <th
                                        class="text-left px-4 py-3 font-semibold text-slate-600"
                                    >
                                        Status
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
                                        colspan="7"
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
                                        colspan="7"
                                        class="text-center py-10 text-slate-500"
                                    >
                                        কোনো প্যাকেজ পাওয়া যায়নি।
                                    </td>
                                </tr>
                                <tr
                                    v-else
                                    v-for="pkg in rows"
                                    :key="pkg.id"
                                    class="border-b last:border-0 hover:bg-slate-50 transition"
                                >
                                    <td class="px-4 py-3">
                                        <img
                                            v-if="pkg.cover_image"
                                            :src="pkg.cover_image"
                                            class="w-14 h-14 object-cover rounded-lg border border-slate-200"
                                        />
                                        <div
                                            v-else
                                            class="w-14 h-14 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400"
                                        >
                                            <i class="fa-solid fa-image"></i>
                                        </div>
                                    </td>
                                    <td
                                        class="px-4 py-3 font-medium text-slate-800"
                                    >
                                        {{ pkg.name }}
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ formatPrice(pkg.price) }}
                                    </td>
                                    <td
                                        class="px-4 py-3 text-green-600 font-semibold"
                                    >
                                        {{ formatPrice(pkg.discount_price) }}
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ (pkg.items || []).length }} items
                                    </td>
                                    <td class="px-4 py-3">
                                        <button
                                            @click="toggleStatus(pkg)"
                                            class="inline-flex items-center gap-2 text-xs font-semibold px-2.5 py-1 rounded-full transition"
                                            :class="
                                                pkg.status
                                                    ? 'bg-green-100 text-green-700 hover:bg-green-200'
                                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                            "
                                        >
                                            <span
                                                class="w-2 h-2 rounded-full"
                                                :class="
                                                    pkg.status
                                                        ? 'bg-green-600'
                                                        : 'bg-slate-400'
                                                "
                                            ></span>
                                            {{
                                                pkg.status
                                                    ? "Active"
                                                    : "Inactive"
                                            }}
                                        </button>
                                    </td>
                                    <td
                                        class="px-4 py-3 text-right whitespace-nowrap"
                                    >
                                        <button
                                            @click="openEdit(pkg)"
                                            class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-800 text-xs font-semibold mr-3"
                                        >
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <button
                                            @click="askDelete(pkg)"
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
                        <span class="px-3 py-1.5"
                            >{{ pagination.current_page }} /
                            {{ pagination.last_page }}</span
                        >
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
                        class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col"
                    >
                        <div
                            class="h-1.5 w-full bg-gradient-to-r from-green-500 to-green-700 flex-shrink-0"
                        ></div>

                        <div class="p-6 overflow-y-auto">
                            <div class="flex justify-between items-start mb-4">
                                <h3 class="text-lg font-bold text-slate-800">
                                    <i
                                        class="fa-solid fa-box-open text-green-600 mr-2"
                                    ></i>
                                    {{
                                        modal.mode === "create"
                                            ? "Add Package"
                                            : "Edit Package"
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
                                <!-- Name + Prices -->
                                <div
                                    class="grid grid-cols-1 sm:grid-cols-2 gap-3"
                                >
                                    <div class="sm:col-span-2">
                                        <label
                                            class="block text-sm font-semibold text-slate-700 mb-1"
                                        >
                                            Package Name
                                            <span class="text-red-500">*</span>
                                        </label>
                                        <input
                                            v-model="modal.name"
                                            type="text"
                                            placeholder="e.g. Ramadan Combo Pack"
                                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                        />
                                        <p
                                            v-if="modal.errors.name"
                                            class="text-red-500 text-xs mt-1"
                                        >
                                            {{ modal.errors.name }}
                                        </p>
                                    </div>

                                    <div>
                                        <label
                                            class="block text-sm font-semibold text-slate-700 mb-1"
                                            >Price
                                            <span class="text-red-500"
                                                >*</span
                                            ></label
                                        >
                                        <input
                                            v-model="modal.price"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            placeholder="0.00"
                                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                        />
                                        <p
                                            v-if="modal.errors.price"
                                            class="text-red-500 text-xs mt-1"
                                        >
                                            {{ modal.errors.price }}
                                        </p>
                                    </div>

                                    <div>
                                        <label
                                            class="block text-sm font-semibold text-slate-700 mb-1"
                                            >Discount Price</label
                                        >
                                        <input
                                            v-model="modal.discount_price"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            placeholder="Optional"
                                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                        />
                                        <p
                                            v-if="modal.errors.discount_price"
                                            class="text-red-500 text-xs mt-1"
                                        >
                                            {{ modal.errors.discount_price }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Description -->
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                        >Description</label
                                    >
                                    <textarea
                                        v-model="modal.description"
                                        rows="3"
                                        placeholder="Short description..."
                                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                    ></textarea>
                                </div>

                                <!-- Images -->
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-2"
                                    >
                                        Images
                                        <span
                                            v-if="modal.mode === 'create'"
                                            class="text-red-500"
                                            >*</span
                                        >
                                    </label>

                                    <div class="flex flex-wrap gap-3 mb-2">
                                        <div
                                            v-for="img in modal.existingImages"
                                            :key="'e' + img.id"
                                            class="relative group w-20 h-20 rounded-lg overflow-hidden border border-slate-300"
                                        >
                                            <img
                                                :src="img.url"
                                                class="w-full h-full object-cover"
                                            />
                                            <button
                                                type="button"
                                                @click="
                                                    removeExistingImage(img)
                                                "
                                                class="absolute top-0.5 right-0.5 bg-red-600 text-white rounded-full w-5 h-5 text-xs flex items-center justify-center opacity-0 group-hover:opacity-100 transition"
                                            >
                                                <i
                                                    class="fa-solid fa-xmark"
                                                ></i>
                                            </button>
                                        </div>

                                        <div
                                            v-for="(u, i) in modal.newPreviews"
                                            :key="'n' + i"
                                            class="relative group w-20 h-20 rounded-lg overflow-hidden border border-slate-300"
                                        >
                                            <img
                                                :src="u"
                                                class="w-full h-full object-cover"
                                            />
                                            <button
                                                type="button"
                                                @click="removeNewImage(i)"
                                                class="absolute top-0.5 right-0.5 bg-red-600 text-white rounded-full w-5 h-5 text-xs flex items-center justify-center opacity-0 group-hover:opacity-100 transition"
                                            >
                                                <i
                                                    class="fa-solid fa-xmark"
                                                ></i>
                                            </button>
                                        </div>

                                        <label
                                            class="w-20 h-20 rounded-lg border-2 border-dashed border-slate-300 bg-slate-50 flex flex-col items-center justify-center cursor-pointer hover:border-green-500 hover:bg-green-50 transition"
                                        >
                                            <i
                                                class="fa-solid fa-plus text-slate-400"
                                            ></i>
                                            <span
                                                class="text-[10px] text-slate-500 mt-1"
                                                >Add</span
                                            >
                                            <input
                                                type="file"
                                                accept="image/*"
                                                multiple
                                                class="hidden"
                                                @change="onFilesChange"
                                            />
                                        </label>
                                    </div>
                                    <p class="text-xs text-slate-500">
                                        Multiple images supported. Max 2MB each.
                                    </p>
                                    <p
                                        v-if="modal.errors.images"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ modal.errors.images }}
                                    </p>
                                </div>

                                <!-- Items -->
                                <div>
                                    <div
                                        class="flex justify-between items-center mb-2"
                                    >
                                        <label
                                            class="block text-sm font-semibold text-slate-700"
                                        >
                                            Package Items
                                            <span class="text-red-500">*</span>
                                            <span
                                                class="text-xs font-normal text-slate-500"
                                                >({{ modal.items.length }} items
                                                · {{ totalQty }} qty)</span
                                            >
                                        </label>
                                        <button
                                            type="button"
                                            @click="addItem"
                                            class="inline-flex items-center gap-1 text-green-600 hover:text-green-800 text-xs font-semibold"
                                        >
                                            <i class="fa-solid fa-plus"></i> Add
                                            Item
                                        </button>
                                    </div>

                                    <div class="space-y-2">
                                        <div
                                            v-for="(it, i) in modal.items"
                                            :key="i"
                                            class="flex gap-2 items-start bg-slate-50 p-2 rounded-lg border border-slate-200"
                                        >
                                            <div class="flex-1">
                                                <input
                                                    v-model="it.name"
                                                    type="text"
                                                    placeholder="Item name (e.g. আটা)"
                                                    class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                                />
                                            </div>
                                            <div class="w-20">
                                                <select
                                                    v-model="it.unit"
                                                    class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                                >
                                                    <option value="kg">
                                                        kg
                                                    </option>
                                                    <option value="gm">
                                                        gm
                                                    </option>
                                                    <option value="liter">
                                                        liter
                                                    </option>
                                                    <option value="ml">
                                                        ml
                                                    </option>
                                                    <option value="piece">
                                                        piece
                                                    </option>
                                                    <option value="packet">
                                                        packet
                                                    </option>
                                                </select>
                                            </div>
                                            <div class="w-20">
                                                <input
                                                    v-model.number="it.quantity"
                                                    type="number"
                                                    min="1"
                                                    class="w-full border border-slate-300 rounded-lg px-2 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                                />
                                            </div>
                                            <button
                                                type="button"
                                                @click="removeItem(i)"
                                                :disabled="
                                                    modal.items.length <= 1
                                                "
                                                class="w-9 h-9 flex items-center justify-center text-red-600 hover:text-red-800 hover:bg-red-50 rounded disabled:opacity-30"
                                            >
                                                <i
                                                    class="fa-solid fa-trash text-xs"
                                                ></i>
                                            </button>
                                        </div>
                                    </div>
                                    <p
                                        v-if="modal.errors.items"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ modal.errors.items }}
                                    </p>
                                </div>

                                <!-- Status -->
                                <div>
                                    <label
                                        class="block text-sm font-semibold text-slate-700 mb-1"
                                        >Status</label
                                    >
                                    <div class="flex gap-3">
                                        <label
                                            class="flex-1 cursor-pointer px-4 py-2.5 rounded-lg border text-sm font-semibold text-center transition"
                                            :class="
                                                modal.status === 1
                                                    ? 'bg-green-50 border-green-500 text-green-700'
                                                    : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50'
                                            "
                                        >
                                            <input
                                                type="radio"
                                                :value="1"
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
                                                modal.status === 0
                                                    ? 'bg-red-50 border-red-500 text-red-700'
                                                    : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50'
                                            "
                                        >
                                            <input
                                                type="radio"
                                                :value="0"
                                                v-model="modal.status"
                                                class="hidden"
                                            />
                                            <i
                                                class="fa-solid fa-circle-xmark mr-1"
                                            ></i>
                                            Inactive
                                        </label>
                                    </div>
                                </div>

                                <p
                                    v-if="modal.serverMessage"
                                    class="text-xs mt-2 text-slate-600"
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
                                Delete Package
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
