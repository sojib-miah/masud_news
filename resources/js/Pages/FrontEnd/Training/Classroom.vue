<script setup>
import Layout from "@/Components/Layout.vue";
import { Head } from "@inertiajs/vue3";

defineProps({
    iframeUrl: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Layout>
        <Head title="AI Training Classroom" />

        <div class="py-6 sm:py-8 bg-slate-100 font-robo">
            <div class="container mx-auto px-3 sm:px-4 lg:px-6">
                <h1 class="text-2xl font-bold mb-4">AI Training Classroom</h1>

                <div class="bg-white rounded-xl shadow overflow-hidden">
                    <iframe
                        :src="iframeUrl"
                        class="w-full"
                        style="height: 780px; border: 0"
                        allow="clipboard-write"
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                    ></iframe>
                </div>
            </div>
        </div>
    </Layout>
</template>
