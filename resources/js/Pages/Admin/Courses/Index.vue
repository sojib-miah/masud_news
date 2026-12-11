<script setup>
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import { ref } from "vue";

const props = defineProps({
    courses: { type: Object, required: true },
});

const showForm = ref(false);
const editing = ref(null);

const form = useForm({
    title: "",
    description: "",
    thumbnail: null,
    price: 0,
    preview_count: 2,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
}

function openEdit(course) {
    editing.value = course;
    form.title = course.title;
    form.description = course.description;
    form.price = course.price;
    form.preview_count = course.preview_count;
    form.thumbnail = null;
    form.clearErrors();
    showForm.value = true;
}

function submit() {
    if (editing.value) {
        form.post(route("admin.courses.update", editing.value.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => (showForm.value = false),
        });
    } else {
        form.post(route("admin.courses.store"), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => (showForm.value = false),
        });
    }
}

function destroy(id) {
    if (confirm("Delete this course?")) {
        router.delete(route("admin.courses.destroy", id));
    }
}
</script>

<template>
    <Head title="Manage Courses" />
    <Layout>
        <Breadcrumb />
        <div class="bg-slate-200 p-5 rounded-lg">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-slate-800">
                    <i
                        class="fa-solid fa-graduation-cap text-green-600 mr-2"
                    ></i>
                    Courses
                </h1>
                <button
                    @click="openCreate"
                    class="bg-green-600 hover:bg-green-700 text-white font-semibold text-sm px-4 py-2 rounded-lg"
                >
                    <i class="fa-solid fa-plus mr-1"></i> New Course
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="c in courses.data"
                    :key="c.id"
                    class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden"
                >
                    <div class="relative aspect-video bg-slate-100">
                        <img
                            v-if="c.thumbnail"
                            :src="`/storage/${c.thumbnail}`"
                            :alt="c.title"
                            class="w-full h-full object-cover"
                        />
                        <div
                            v-else
                            class="w-full h-full flex items-center justify-center text-slate-400"
                        >
                            <i class="fa-solid fa-video text-3xl"></i>
                        </div>
                    </div>

                    <div class="p-4">
                        <h3 class="font-bold text-slate-800 mb-1 line-clamp-2">
                            {{ c.title }}
                        </h3>
                        <p class="text-xs text-slate-500 mb-3">
                            {{ c.videos_count }} videos • ৳ {{ c.price }} •
                            Preview: {{ c.preview_count }}
                        </p>

                        <div class="flex gap-2">
                            <Link
                                :href="route('admin.courses.videos', c.id)"
                                class="flex-1 text-center bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded"
                            >
                                <i class="fa-solid fa-video mr-1"></i> Videos
                            </Link>
                            <button
                                @click="openEdit(c)"
                                class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded"
                            >
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button
                                @click="destroy(c.id)"
                                class="px-3 py-1.5 bg-red-100 hover:bg-red-200 text-red-700 text-xs font-semibold rounded"
                            >
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-if="!courses.data.length"
                class="text-center py-16 text-slate-400"
            >
                <i class="fa-solid fa-folder-open text-5xl mb-3"></i>
                <p>No courses yet. Create your first course.</p>
            </div>
        </div>

        <!-- Form modal -->
        <Teleport to="body">
            <div
                v-if="showForm"
                class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/50"
                @click.self="showForm = false"
            >
                <div
                    class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden max-h-[90vh] flex flex-col"
                >
                    <div
                        class="bg-gradient-to-r from-green-600 to-green-700 px-6 py-4 flex-shrink-0"
                    >
                        <h3 class="text-white font-bold text-lg">
                            {{ editing ? "Edit" : "New" }} Course
                        </h3>
                    </div>

                    <div class="p-6 overflow-y-auto space-y-3">
                        <div>
                            <label class="block text-sm font-semibold mb-1"
                                >Title *</label
                            >
                            <input
                                v-model="form.title"
                                type="text"
                                class="w-full border rounded-lg px-3 py-2 text-sm"
                            />
                            <p
                                v-if="form.errors.title"
                                class="text-red-500 text-xs mt-1"
                            >
                                {{ form.errors.title }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-1"
                                >Description</label
                            >
                            <textarea
                                v-model="form.description"
                                rows="3"
                                class="w-full border rounded-lg px-3 py-2 text-sm"
                            ></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-semibold mb-1"
                                    >Price (৳) *</label
                                >
                                <input
                                    v-model="form.price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-full border rounded-lg px-3 py-2 text-sm"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-semibold mb-1"
                                    >Preview Videos *</label
                                >
                                <input
                                    v-model="form.preview_count"
                                    type="number"
                                    min="0"
                                    class="w-full border rounded-lg px-3 py-2 text-sm"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-1"
                                >Thumbnail</label
                            >
                            <input
                                type="file"
                                accept="image/*"
                                @change="
                                    form.thumbnail = $event.target.files[0]
                                "
                                class="w-full text-sm border rounded-lg px-3 py-2"
                            />
                        </div>
                    </div>

                    <div class="flex gap-3 px-6 py-4 border-t bg-slate-50">
                        <button
                            @click="showForm = false"
                            class="flex-1 px-4 py-2 border rounded-lg text-sm font-semibold"
                        >
                            Cancel
                        </button>
                        <button
                            @click="submit"
                            :disabled="form.processing"
                            class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold disabled:opacity-50"
                        >
                            {{ form.processing ? "Saving..." : "Save" }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </Layout>
</template>
