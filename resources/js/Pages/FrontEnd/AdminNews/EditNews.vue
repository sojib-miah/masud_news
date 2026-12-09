<script setup>
import { Head, useForm, usePage } from "@inertiajs/vue3";
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import TextInput from "@/Shared/TextInput.vue";
import RichTextEditor from "@/Shared/RichTextEditor.vue";
import FileInput from "@/Shared/FileInput.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import { computed, ref, watch, onMounted } from "vue";
import { route } from "ziggy-js";

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.is_admin || false);

const props = defineProps({
    news: Object,
    categories: Array,
    subcategories: Array,
    selectedCategories: { type: Array, default: () => [] },
    selectedSubcategories: { type: Array, default: () => [] },
});

const languages = [
    { label: "বাংলা", id: "1" },
    { label: "English", id: "2" },
];

const divisions = [
    { name: "ঢাকা" },
    { name: "চট্টগ্রাম" },
    { name: "রাজশাহী" },
    { name: "খুলনা" },
    { name: "বরিশাল" },
    { name: "সিলেট" },
    { name: "রংপুর" },
    { name: "ময়মনসিংহ" },
];

function toDateTimeLocal(value) {
    if (!value) return "";

    if (value instanceof Date) {
        const pad = (n) => String(n).padStart(2, "0");
        return `${value.getFullYear()}-${pad(value.getMonth() + 1)}-${pad(value.getDate())}T${pad(value.getHours())}:${pad(value.getMinutes())}`;
    }

    const str = String(value).trim();

    if (/^\d{4}-\d{2}-\d{2}$/.test(str)) {
        return `${str}T00:00`;
    }

    const m = str.match(/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/);
    if (m) return `${m[1]}T${m[2]}`;

    return "";
}

// ==================== FORM ====================
const form = useForm({
    language: props.news.language,
    title: props.news.title,
    metatag: props.news.metatag,
    tag: props.news.tag,
    description: props.news.description,
    image: null,
    division_name: props.news.division_name,
    imagenote: props.news.imagenote,
    categories: props.selectedCategories ?? [],
    subcategories: props.selectedSubcategories ?? [],
    featured: props.news.featured ? "yes" : "no",
    breaking: props.news.breaking ? "yes" : "no",
    status: Number(props.news.status),
    schedule: toDateTimeLocal(props.news.schedule),
    expire: toDateTimeLocal(props.news.expire),
});

// ==================== TAGS ====================
const tags = ref([]);
const newTag = ref("");

onMounted(() => {
    if (props.news.tag) {
        try {
            tags.value = JSON.parse(props.news.tag);
        } catch {
            tags.value = [];
        }
    }
});

const addTag = () => {
    const v = newTag.value.trim();
    if (v && !tags.value.includes(v)) {
        tags.value.push(v);
    }
    newTag.value = "";
};

const removeTag = (index) => {
    tags.value.splice(index, 1);
};

// ==================== SUBCATEGORY FILTER ====================
const filteredSubcategories = computed(() => {
    if (!form.categories.length) return [];
    const catIds = form.categories.map(Number);
    return (props.subcategories ?? []).filter((sub) =>
        catIds.includes(Number(sub.category_id)),
    );
});

let categoryMounted = false;
onMounted(() => {
    setTimeout(() => (categoryMounted = true), 0);
});

watch(
    () => form.categories,
    () => {
        const catIds = form.categories.map(Number);
        form.subcategories = form.subcategories.filter((sid) => {
            const sub = (props.subcategories ?? []).find(
                (s) => Number(s.id) === Number(sid),
            );
            return sub && catIds.includes(Number(sub.category_id));
        });
    },
    { deep: true },
);

// ==================== IMAGE PREVIEW ====================
// If user selects a new image → show its local preview
// Otherwise → show the existing image
const imagePreview = ref(null);

watch(
    () => form.image,
    (file) => {
        if (file && file instanceof File) {
            imagePreview.value = URL.createObjectURL(file);
        } else {
            if (imagePreview.value && imagePreview.value.startsWith("blob:")) {
                URL.revokeObjectURL(imagePreview.value);
            }
            imagePreview.value = null;
        }
    },
);

const currentImageSrc = computed(() => {
    if (imagePreview.value) return imagePreview.value;
    if (props.news.image) return `/storage/${props.news.image}`;
    return null;
});

const hasNewImage = computed(() => form.image instanceof File);

// ==================== SUBMIT ====================
const submit = () => {
    form.tag = tags.value.join(",");
    form.transform((data) => ({
        ...data,
        _method: "put",
    })).post(route("admin.news.update", props.news.id), {
        forceFormData: true,
        preserveScroll: true,
    });
};

// Toggle helper
function setField(field, value) {
    form[field] = value;
}
</script>

<template>
    <Layout>
        <Head title="Edit News" />
        <Breadcrumb />

        <FlashMessage
            v-if="$page.props.flash?.status"
            :message="$page.props.flash.status"
            type="success"
        />

        <!-- ==================== PAGE HEADER ==================== -->
        <div
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 px-5 py-6 sm:px-8 shadow-xl mb-6"
        >
            <div
                class="absolute -top-16 -right-16 h-48 w-48 rounded-full bg-blue-500/20 blur-3xl"
            ></div>
            <div
                class="absolute -bottom-16 -left-16 h-48 w-48 rounded-full bg-indigo-500/20 blur-3xl"
            ></div>
            <div
                class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
            >
                <div>
                    <p
                        class="text-blue-400 text-xs font-semibold uppercase tracking-wider mb-1"
                    >
                        <i class="fa-solid fa-pen-to-square mr-1"></i> Content
                    </p>
                    <h1
                        class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight"
                    >
                        Edit News
                    </h1>
                    <p class="text-slate-300 text-sm mt-1">
                        Update the article content, media, and settings.
                    </p>
                </div>
                <div
                    class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-white backdrop-blur ring-1 ring-white/20 text-xs font-semibold w-fit"
                >
                    <i class="fa-solid fa-hashtag text-blue-300"></i>
                    ID: {{ props.news?.id }}
                </div>
            </div>
        </div>

        <form @submit.prevent="submit">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <!-- ============================================= -->
                <!-- ================= LEFT COLUMN =============== -->
                <!-- ============================================= -->
                <div class="lg:col-span-2 order-2 lg:order-1 space-y-5">
                    <!-- CONTENT CARD -->
                    <div
                        class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-md overflow-hidden"
                    >
                        <div
                            class="flex justify-between items-center flex-wrap gap-5 border-b border-slate-100 px-5 py-4"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 text-white shadow"
                                >
                                    <i
                                        class="fa-solid fa-file-lines text-sm"
                                    ></i>
                                </span>
                                <div>
                                    <h2
                                        class="text-base sm:text-lg font-bold text-slate-800"
                                    >
                                        Content
                                    </h2>
                                    <p class="text-xs text-slate-500">
                                        Title, language, tags & body
                                    </p>
                                </div>
                            </div>
                            <div>
                                <p>Created by:</p>
                                <p class="py-1 text-green-500">
                                    Name : {{ props.news.user.name }}
                                </p>
                                <p class="text-green-500">
                                    Phone : {{ props.news.user.phone }}
                                </p>
                            </div>
                        </div>
                        <div class="p-5 space-y-4">
                            <!-- Language -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-language text-blue-600 mr-1"
                                    ></i>
                                    Language <span class="text-red-500">*</span>
                                </label>
                                <select
                                    v-model="form.language"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200 bg-white"
                                >
                                    <option value="">Select Language</option>
                                    <option
                                        v-for="lang in languages"
                                        :key="lang.id"
                                        :value="lang.id"
                                    >
                                        {{ lang.label }}
                                    </option>
                                </select>
                                <p
                                    v-if="form.errors.language"
                                    class="text-xs text-red-500 mt-1"
                                >
                                    {{ form.errors.language }}
                                </p>
                            </div>

                            <!-- Title -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-heading text-blue-600 mr-1"
                                    ></i>
                                    Title <span class="text-red-500">*</span>
                                </label>
                                <TextInput
                                    v-model="form.title"
                                    type="text"
                                    placeholder="News Title..."
                                    :error="form.errors.title"
                                    @update:modelValue="
                                        form.clearErrors('title')
                                    "
                                />
                            </div>

                            <!-- Tags -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-tags text-violet-600 mr-1"
                                    ></i>
                                    Tag
                                    <span
                                        class="text-slate-400 text-[10px] font-normal normal-case"
                                        >(Enter চাপুন যোগ করতে)</span
                                    >
                                </label>

                                <div class="relative">
                                    <i
                                        class="fa-solid fa-hashtag absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"
                                    ></i>
                                    <input
                                        v-model="newTag"
                                        type="text"
                                        placeholder="Enter Tag..."
                                        class="w-full rounded-lg border border-slate-300 pl-9 pr-20 py-2.5 text-sm outline-none transition focus:border-violet-500 focus:ring-2 focus:ring-violet-200"
                                        @keydown.enter.prevent="addTag"
                                    />
                                    <button
                                        type="button"
                                        @click="addTag"
                                        class="absolute right-1.5 top-1/2 -translate-y-1/2 inline-flex items-center gap-1 rounded-md bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold px-3 py-1.5 transition"
                                    >
                                        <i
                                            class="fa-solid fa-plus text-[10px]"
                                        ></i>
                                        Add
                                    </button>
                                </div>

                                <div
                                    v-if="tags.length"
                                    class="flex flex-wrap gap-2 mt-3"
                                >
                                    <span
                                        v-for="(tag, index) in tags"
                                        :key="index"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700 ring-1 ring-violet-200"
                                    >
                                        <i
                                            class="fa-solid fa-hashtag text-[10px] opacity-70"
                                        ></i>
                                        {{ tag }}
                                        <button
                                            type="button"
                                            class="ml-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-violet-200 text-violet-700 hover:bg-red-500 hover:text-white transition"
                                            @click="removeTag(index)"
                                            title="Remove tag"
                                        >
                                            <i
                                                class="fa-solid fa-xmark text-[8px]"
                                            ></i>
                                        </button>
                                    </span>
                                </div>
                                <p
                                    v-else
                                    class="mt-2 text-xs text-slate-400 italic"
                                >
                                    No tags added yet
                                </p>
                            </div>

                            <!-- Description -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-align-left text-blue-600 mr-1"
                                    ></i>
                                    Description
                                    <span class="text-red-500">*</span>
                                </label>
                                <RichTextEditor
                                    v-model="form.description"
                                    placeholder="News Description..."
                                    :error="form.errors.description"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================================= -->
                <!-- ================= RIGHT COLUMN ============== -->
                <!-- ============================================= -->
                <div class="lg:col-span-1 order-1 lg:order-2 space-y-5">
                    <!-- MEDIA CARD -->
                    <div
                        class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-md overflow-hidden"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-slate-100 px-5 py-4"
                        >
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-pink-500 to-rose-600 text-white shadow"
                            >
                                <i class="fa-solid fa-image text-sm"></i>
                            </span>
                            <div>
                                <h2
                                    class="text-base sm:text-lg font-bold text-slate-800"
                                >
                                    Media
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Featured image
                                </p>
                            </div>
                        </div>

                        <div class="p-5 space-y-3">
                            <!-- Preview -->
                            <div
                                v-if="currentImageSrc"
                                class="relative rounded-xl overflow-hidden ring-1 ring-slate-200 bg-slate-50"
                            >
                                <img
                                    :src="currentImageSrc"
                                    alt="News image"
                                    class="w-full h-48 object-cover"
                                />
                                <span
                                    class="absolute top-2 left-2 inline-flex items-center gap-1.5 rounded-full bg-white/90 backdrop-blur px-2.5 py-1 text-[10px] font-bold ring-1 shadow-sm"
                                    :class="
                                        hasNewImage
                                            ? 'text-emerald-700 ring-emerald-200'
                                            : 'text-slate-700 ring-slate-200'
                                    "
                                >
                                    <i
                                        :class="
                                            hasNewImage
                                                ? 'fa-solid fa-circle-check'
                                                : 'fa-solid fa-image'
                                        "
                                    ></i>
                                    {{
                                        hasNewImage
                                            ? "New Image"
                                            : "Current Image"
                                    }}
                                </span>
                            </div>
                            <div
                                v-else
                                class="rounded-xl bg-slate-50 ring-1 ring-slate-200 h-48 flex flex-col items-center justify-center"
                            >
                                <i
                                    class="fa-regular fa-image text-4xl text-slate-300 mb-2"
                                ></i>
                                <p class="text-xs text-slate-500">
                                    No image uploaded
                                </p>
                            </div>

                            <!-- File input -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    {{
                                        hasNewImage
                                            ? "Change Selected Image"
                                            : "Upload New Image"
                                    }}
                                </label>
                                <FileInput
                                    v-model="form.image"
                                    label="Select image"
                                    accept="image/*"
                                    :multiple="false"
                                    :error="form.errors.image"
                                />
                                <p
                                    class="text-[11px] text-slate-500 mt-2 flex items-start gap-1.5"
                                >
                                    <i
                                        class="fa-solid fa-info-circle text-blue-500 mt-0.5"
                                    ></i>
                                    <span>
                                        Leave empty to keep the current image.
                                        Uploading a new one will replace it.
                                    </span>
                                </p>
                            </div>
                            <!-- imagenote -->
                            <div class="mt-5">
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-camera text-blue-600 mr-1"
                                    ></i>
                                    Image Note
                                </label>
                                <TextInput
                                    v-model="form.imagenote"
                                    type="text"
                                    placeholder="News Image Note..."
                                    :error="form.errors.imagenote"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- TAXONOMY CARD -->
                    <div
                        class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-md overflow-hidden"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-slate-100 px-5 py-4"
                        >
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 text-white shadow"
                            >
                                <i class="fa-solid fa-sitemap text-sm"></i>
                            </span>
                            <div>
                                <h2
                                    class="text-base sm:text-lg font-bold text-slate-800"
                                >
                                    Categorize
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Category & location
                                </p>
                            </div>
                        </div>

                        <div class="p-5 space-y-4">
                            <!-- Categories (checkboxes) -->
                            <div>
                                <div
                                    class="flex items-center justify-between mb-1.5"
                                >
                                    <label
                                        class="block text-xs font-bold uppercase tracking-wider text-slate-600"
                                    >
                                        <i
                                            class="fa-solid fa-layer-group text-indigo-600 mr-1"
                                        ></i>
                                        Categories
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700 ring-1 ring-indigo-200"
                                    >
                                        <i
                                            class="fa-solid fa-check text-[9px]"
                                        ></i>
                                        {{ form.categories.length }} selected
                                    </span>
                                </div>

                                <div
                                    class="rounded-lg border border-slate-300 bg-white max-h-[220px] overflow-y-auto p-2"
                                >
                                    <label
                                        v-for="cat in props.categories"
                                        :key="cat.id"
                                        class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm text-slate-700 cursor-pointer transition hover:bg-indigo-50"
                                        :class="{
                                            'bg-indigo-50 text-indigo-700 font-semibold':
                                                form.categories.includes(
                                                    cat.id,
                                                ),
                                        }"
                                    >
                                        <input
                                            type="checkbox"
                                            :value="cat.id"
                                            v-model="form.categories"
                                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <span class="flex-1">{{
                                            cat.name
                                        }}</span>
                                        <span
                                            v-if="
                                                form.categories.indexOf(
                                                    cat.id,
                                                ) === 0
                                            "
                                            class="inline-flex items-center gap-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[9px] font-bold text-emerald-700"
                                        >
                                            <i
                                                class="fa-solid fa-star text-[8px]"
                                            ></i>
                                            Primary
                                        </span>
                                    </label>
                                </div>
                                <p
                                    class="text-[10px] text-slate-400 mt-1 italic"
                                >
                                    প্রথম সিলেক্ট করা category primary হিসেবে
                                    সেভ হবে।
                                </p>
                                <p
                                    v-if="form.errors.categories"
                                    class="text-xs text-red-500 mt-1"
                                >
                                    {{ form.errors.categories }}
                                </p>
                            </div>

                            <!-- Subcategories (checkboxes) -->
                            <div>
                                <div
                                    class="flex items-center justify-between mb-1.5"
                                >
                                    <label
                                        class="block text-xs font-bold uppercase tracking-wider text-slate-600"
                                    >
                                        <i
                                            class="fa-solid fa-diagram-project text-indigo-600 mr-1"
                                        ></i>
                                        Subcategories
                                    </label>
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700 ring-1 ring-indigo-200"
                                    >
                                        <i
                                            class="fa-solid fa-check text-[9px]"
                                        ></i>
                                        {{ form.subcategories.length }} selected
                                    </span>
                                </div>

                                <div
                                    class="rounded-lg border border-slate-300 bg-white max-h-[220px] overflow-y-auto p-2"
                                    :class="{
                                        'opacity-60 pointer-events-none':
                                            !form.categories.length,
                                    }"
                                >
                                    <p
                                        v-if="!form.categories.length"
                                        class="text-xs text-slate-400 italic text-center py-4"
                                    >
                                        আগে category সিলেক্ট করুন
                                    </p>
                                    <p
                                        v-else-if="
                                            !filteredSubcategories.length
                                        "
                                        class="text-xs text-slate-400 italic text-center py-4"
                                    >
                                        এই category-তে কোনো subcategory নেই
                                    </p>
                                    <template v-else>
                                        <label
                                            v-for="sub in filteredSubcategories"
                                            :key="sub.id"
                                            class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm text-slate-700 cursor-pointer transition hover:bg-indigo-50"
                                            :class="{
                                                'bg-indigo-50 text-indigo-700 font-semibold':
                                                    form.subcategories.includes(
                                                        sub.id,
                                                    ),
                                            }"
                                        >
                                            <input
                                                type="checkbox"
                                                :value="sub.id"
                                                v-model="form.subcategories"
                                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            />
                                            <span class="flex-1">{{
                                                sub.name
                                            }}</span>
                                            <span
                                                v-if="
                                                    form.subcategories.indexOf(
                                                        sub.id,
                                                    ) === 0
                                                "
                                                class="inline-flex items-center gap-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[9px] font-bold text-emerald-700"
                                            >
                                                <i
                                                    class="fa-solid fa-star text-[8px]"
                                                ></i>
                                                Primary
                                            </span>
                                        </label>
                                    </template>
                                </div>
                                <p
                                    v-if="form.errors.subcategories"
                                    class="text-xs text-red-500 mt-1"
                                >
                                    {{ form.errors.subcategories }}
                                </p>
                            </div>

                            <!-- Division -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-location-dot text-rose-600 mr-1"
                                    ></i>
                                    Division
                                </label>
                                <select
                                    v-model="form.division_name"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 bg-white"
                                >
                                    <option value="">Select Division</option>
                                    <option
                                        v-for="division in divisions"
                                        :key="division.name"
                                        :value="division.name"
                                    >
                                        {{ division.name }}
                                    </option>
                                </select>
                                <p
                                    v-if="form.errors.division_name"
                                    class="text-xs text-red-500 mt-1"
                                >
                                    {{ form.errors.division_name }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- FLAGS CARD -->
                    <div
                        class="rounded-2xl mb-8 bg-white ring-1 ring-slate-200 shadow-md overflow-hidden"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-slate-100 px-5 py-4"
                        >
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow"
                            >
                                <i class="fa-solid fa-star text-sm"></i>
                            </span>
                            <div>
                                <h2
                                    class="text-base sm:text-lg font-bold text-slate-800"
                                >
                                    Highlights
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Featured & breaking
                                </p>
                            </div>
                        </div>

                        <div class="p-5 space-y-4">
                            <!-- Featured -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-star text-amber-500 mr-1"
                                    ></i>
                                    Featured
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        @click="setField('featured', 'yes')"
                                        class="rounded-lg py-2 text-xs font-bold transition"
                                        :class="
                                            form.featured === 'yes'
                                                ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-md'
                                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 ring-1 ring-slate-200'
                                        "
                                    >
                                        <i class="fa-solid fa-check mr-1"></i>
                                        Yes
                                    </button>
                                    <button
                                        type="button"
                                        @click="setField('featured', 'no')"
                                        class="rounded-lg py-2 text-xs font-bold transition"
                                        :class="
                                            form.featured === 'no'
                                                ? 'bg-slate-800 text-white shadow-md'
                                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 ring-1 ring-slate-200'
                                        "
                                    >
                                        <i class="fa-solid fa-xmark mr-1"></i>
                                        No
                                    </button>
                                </div>
                            </div>

                            <!-- Breaking -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-bolt text-red-500 mr-1"
                                    ></i>
                                    Breaking News
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        @click="setField('breaking', 'yes')"
                                        class="rounded-lg py-2 text-xs font-bold transition"
                                        :class="
                                            form.breaking === 'yes'
                                                ? 'bg-gradient-to-r from-red-500 to-rose-600 text-white shadow-md'
                                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 ring-1 ring-slate-200'
                                        "
                                    >
                                        <i class="fa-solid fa-check mr-1"></i>
                                        Yes
                                    </button>
                                    <button
                                        type="button"
                                        @click="setField('breaking', 'no')"
                                        class="rounded-lg py-2 text-xs font-bold transition"
                                        :class="
                                            form.breaking === 'no'
                                                ? 'bg-slate-800 text-white shadow-md'
                                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 ring-1 ring-slate-200'
                                        "
                                    >
                                        <i class="fa-solid fa-xmark mr-1"></i>
                                        No
                                    </button>
                                </div>
                            </div>
                            <div v-if="isAdmin">
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    Status <span class="text-red-500">*</span>
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        @click="setField('status', 1)"
                                        class="flex items-center justify-center gap-2 rounded-lg py-2.5 text-xs font-bold transition"
                                        :class="
                                            Number(form.status) === 1
                                                ? 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-md'
                                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 ring-1 ring-slate-200'
                                        "
                                    >
                                        <i class="fa-solid fa-circle-check"></i>
                                        Published
                                    </button>
                                    <button
                                        type="button"
                                        @click="setField('status', 0)"
                                        class="flex items-center justify-center gap-2 rounded-lg py-2.5 text-xs font-bold transition"
                                        :class="
                                            Number(form.status) === 0
                                                ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-md'
                                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 ring-1 ring-slate-200'
                                        "
                                    >
                                        <i
                                            class="fa-solid fa-pen-to-square"
                                        ></i>
                                        Draft
                                    </button>
                                </div>
                            </div>
                            <!-- Schedule -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-clock text-amber-600 mr-1"
                                    ></i>
                                    Schedule (publish date)
                                </label>
                                <input
                                    type="datetime-local"
                                    v-model="form.schedule"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 bg-white"
                                />
                                <p
                                    class="text-[10px] text-slate-400 mt-1 italic"
                                >
                                    খালি রাখলে এখনই publish (status=Published
                                    হলে)
                                </p>
                                <p
                                    v-if="form.errors.schedule"
                                    class="text-xs text-red-500 mt-1"
                                >
                                    {{ form.errors.schedule }}
                                </p>
                            </div>

                            <!-- Expire -->
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                >
                                    <i
                                        class="fa-solid fa-hourglass-end text-rose-600 mr-1"
                                    ></i>
                                    Expire (auto-unpublish)
                                </label>
                                <input
                                    type="datetime-local"
                                    v-model="form.expire"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 bg-white"
                                />
                                <p
                                    v-if="form.errors.expire"
                                    class="text-xs text-red-500 mt-1"
                                >
                                    {{ form.errors.expire }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- SUBMIT -->
                    <div
                        class="rounded-2xl bg-gradient-to-br from-slate-900 to-slate-800 p-4 shadow-lg sticky bottom-4"
                    >
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full flex items-center justify-center gap-2 rounded-lg bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-600 hover:to-indigo-700 text-white font-bold py-3 shadow-lg hover:shadow-xl transition-all disabled:opacity-60 disabled:cursor-not-allowed active:scale-[0.98]"
                        >
                            <i
                                v-if="form.processing"
                                class="fa-solid fa-spinner fa-spin"
                            ></i>
                            <i v-else class="fa-solid fa-check"></i>
                            {{
                                form.processing ? "Updating..." : "Update News"
                            }}
                        </button>
                        <p
                            class="text-center text-[10px] text-slate-400 mt-2 uppercase tracking-wider font-semibold"
                        >
                            <i class="fa-solid fa-lock mr-1"></i>
                            All data saved securely
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </Layout>
</template>

<style scoped>
@media (prefers-reduced-motion: reduce) {
    * {
        transition: none !important;
        animation: none !important;
    }
}
</style>
