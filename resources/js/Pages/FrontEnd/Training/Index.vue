<script setup>
import { computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import Layout from "@/Components/Layout.vue";

const page = usePage();

const studentId = computed(
    () => page.props.auth.user?.id || page.props.auth.user?.email || "guest",
);

const iframeSrc = computed(() => {
    const baseUrl = "https://www.platinaspark.com/embed/academy/all";
    const key = "ps_live_0b1fab58cefa6f0ba0c9a1da2e2b";
    return `${baseUrl}?key=${key}&student=${studentId.value}`;
});
</script>

<template>
    <Layout>
        <Head title="AI ট্রেনিং সেশন" />

        <div class="py-6 sm:py-8 bg-slate-50 font-robo">
            <div class="container mx-auto px-3 sm:px-4 lg:px-6">
                <div>
                    <h1 class="text-2xl font-bold mb-4">AI ট্রেনিং সেশন</h1>

                    <!-- এখানে iframe বসবে -->
                    <div class="w-full overflow-hidden rounded-2xl shadow-lg">
                        <iframe
                            :src="iframeSrc"
                            width="100%"
                            height="780"
                            style="border: 0; overflow: hidden"
                            allow="clipboard-write"
                            loading="lazy"
                        >
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </Layout>
</template>
