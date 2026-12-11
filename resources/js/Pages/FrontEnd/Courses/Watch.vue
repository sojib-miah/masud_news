<script setup>
import Layout from "@/Components/Layout.vue";
import { Head, Link } from "@inertiajs/vue3";
import { route } from "ziggy-js";

const props = defineProps({
    course: { type: Object, required: true },
    video: { type: Object, required: true },
    isFree: { type: Boolean, default: false },
    hasAccess: { type: Boolean, default: false },
});
</script>

<template>
    <Head :title="video.title" />
    <Layout>
        <div class="py-6 sm:py-8">
            <div class="container mx-auto px-3 sm:px-4 lg:px-6 font-robo">
                <Link
                    :href="route('courses.show', course.slug)"
                    class="inline-flex items-center gap-2 text-sm text-slate-600 hover:text-green-600 mb-4"
                >
                    <i class="fa-solid fa-arrow-left"></i> Back to Course
                </Link>

                <!-- Video player -->
                <div
                    class="bg-black rounded-xl overflow-hidden shadow-2xl mb-6"
                >
                    <video
                        :src="route('courses.stream', video.id)"
                        controls
                        controlsList="nodownload noremoteplayback noplaybackrate"
                        disablePictureInPicture
                        oncontextmenu="return false;"
                        playsinline
                        class="w-full aspect-video"
                    >
                        Your browser does not support the video tag.
                    </video>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <h1
                            class="text-xl sm:text-2xl font-bold text-slate-800"
                        >
                            {{ video.title }}
                        </h1>
                        <span
                            v-if="isFree"
                            class="bg-green-100 text-green-700 text-xs font-bold px-2 py-1 rounded flex-shrink-0"
                        >
                            FREE
                        </span>
                    </div>
                    <p class="text-slate-600 text-sm">
                        {{ video.description }}
                    </p>
                    <p
                        v-if="video.duration"
                        class="text-xs text-slate-400 mt-3"
                    >
                        <i class="fa-regular fa-clock mr-1"></i
                        >{{ video.duration }}
                    </p>
                </div>
            </div>
        </div>
    </Layout>
</template>

<style scoped>
video::-webkit-media-controls-download-button {
    display: none !important;
}
video::-webkit-media-controls-enclosure {
    overflow: hidden !important;
}
</style>
