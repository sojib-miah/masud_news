<script setup>
import Layout from "@/Shared/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import { ref } from "vue";

const props = defineProps({
    course: { type: Object, required: true },
    videos: { type: Array, default: () => [] },
});

const showForm = ref(false);
const editing = ref(null);

const form = useForm({
    title: "",
    description: "",
    video_file: null,
    thumbnail: null,
    duration: "",
    sort_order: 0,
    is_preview: false,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
}

function openEdit(video) {
    editing.value = video;
    form.title = video.title;
    form.description = video.description || "";
    form.video_file = null;
    form.thumbnail = null;
    form.duration = video.duration || "";
    form.sort_order = video.sort_order || 0;
    form.is_preview = !!video.is_preview;
    form.clearErrors();
    showForm.value = true;
}

function submit() {
    if (editing.value) {
        // Use POST with _method spoofing since we have file upload
        form.transform((data) => ({
            ...data,
            _method: "PUT",
        })).post(route("admin.courses.videos.update", editing.value.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                showForm.value = false;
                editing.value = null;
            },
        });
    } else {
        form.post(route("admin.courses.videos.store", props.course.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                showForm.value = false;
            },
        });
    }
}

function destroy(id) {
    if (confirm("Delete this video?")) {
        router.delete(route("admin.courses.videos.destroy", id), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head :title="`Videos — ${course.title}`" />
    <Layout>
        <Breadcrumb />
        <div class="bg-slate-200 p-5 rounded-lg">
            <Link
                :href="route('admin.courses.index')"
                class="inline-flex items-center gap-2 text-sm text-slate-600 hover:text-green-600 mb-4"
            >
                <i class="fa-solid fa-arrow-left"></i> Back to Courses
            </Link>

            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        {{ course.title }}
                    </h1>
                    <p class="text-xs text-slate-500">
                        Videos: {{ videos.length }}
                    </p>
                </div>
                <button
                    @click="openCreate"
                    class="bg-green-600 hover:bg-green-700 text-white font-semibold text-sm px-4 py-2 rounded-lg"
                >
                    <i class="fa-solid fa-plus mr-1"></i> Add Video
                </button>
            </div>

            <div
                class="bg-white rounded-xl border border-slate-200 overflow-hidden"
            >
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">#</th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Title
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Duration
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Preview
                            </th>
                            <th class="px-4 py-3 text-right font-semibold">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(v, i) in videos"
                            :key="v.id"
                            class="border-b hover:bg-slate-50"
                        >
                            <td class="px-4 py-3">{{ i + 1 }}</td>
                            <td class="px-4 py-3 font-medium">{{ v.title }}</td>
                            <td class="px-4 py-3 text-slate-500">
                                {{ v.duration || "—" }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    v-if="v.is_preview"
                                    class="bg-green-100 text-green-700 text-xs px-2 py-0.5 rounded font-semibold"
                                    >YES</span
                                >
                                <span v-else class="text-slate-400 text-xs"
                                    >No</span
                                >
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    @click="openEdit(v)"
                                    class="bg-blue-100 hover:bg-blue-200 text-blue-700 text-xs font-semibold px-3 py-1.5 rounded mr-2"
                                >
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button
                                    @click="destroy(v.id)"
                                    class="bg-red-100 hover:bg-red-200 text-red-700 text-xs font-semibold px-3 py-1.5 rounded"
                                >
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!videos.length">
                            <td
                                colspan="5"
                                class="text-center py-10 text-slate-400"
                            >
                                No videos yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Video modal (create + edit) -->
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
                            {{ editing ? "Edit Video" : "Add Video" }}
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
                                rows="2"
                                class="w-full border rounded-lg px-3 py-2 text-sm"
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-1">
                                Video File
                                <span v-if="!editing" class="text-red-500"
                                    >*</span
                                >
                                <span v-else class="text-xs text-slate-400"
                                    >(leave empty to keep current)</span
                                >
                            </label>
                            <input
                                type="file"
                                accept="video/*"
                                @change="
                                    form.video_file = $event.target.files[0]
                                "
                                class="w-full text-sm border rounded-lg px-3 py-2"
                            />
                            <p
                                v-if="form.errors.video_file"
                                class="text-red-500 text-xs mt-1"
                            >
                                {{ form.errors.video_file }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-semibold mb-1"
                                    >Duration</label
                                >
                                <input
                                    v-model="form.duration"
                                    type="text"
                                    placeholder="10:30"
                                    class="w-full border rounded-lg px-3 py-2 text-sm"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-semibold mb-1"
                                    >Sort Order</label
                                >
                                <input
                                    v-model="form.sort_order"
                                    type="number"
                                    min="0"
                                    class="w-full border rounded-lg px-3 py-2 text-sm"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-1">
                                Thumbnail
                                <span
                                    v-if="editing"
                                    class="text-xs text-slate-400"
                                    >(leave empty to keep current)</span
                                >
                            </label>
                            <input
                                type="file"
                                accept="image/*"
                                @change="
                                    form.thumbnail = $event.target.files[0]
                                "
                                class="w-full text-sm border rounded-lg px-3 py-2"
                            />
                        </div>

                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="form.is_preview"
                                type="checkbox"
                                class="accent-green-600"
                            />
                            Mark as FREE preview
                        </label>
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
                            {{
                                form.processing
                                    ? "Saving..."
                                    : editing
                                      ? "Update"
                                      : "Save"
                            }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </Layout>
</template>
