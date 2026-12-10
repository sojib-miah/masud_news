<script setup>
import Layout from "@/Components/Layout.vue";
import { Head } from "@inertiajs/vue3";
import Home from "@/Components/FrontEnd/Home/Home.vue";
defineProps({
    divisions: Array,
    homeCategories: Array,
    rajcategories: Array,
    techCategories: Array,
    subCategories: Array,
    sompadokiyos: Array, // ধর্ম
    subCategory: Object,
    mainCategories: Array,
    sarades: Object,
    bivag: Object,
    video: Array,
    videos: Array,
    dhormos: Array,
    allNews: {
        type: Object,
        default: () => ({ data: [], links: [], current_page: 1, last_page: 1 }),
    },
});
</script>

<template>
    <Layout>
        <Head title="Home Page" />
        <Home
            :divisions="divisions"
            :homeCategories="homeCategories"
            :rajcategories="rajcategories"
            :techCategories="techCategories"
            :subCategories="subCategories"
            :sompadokiyos="sompadokiyos"
            :mainCategories="mainCategories"
            :subCategory="subCategory"
            :sarades="sarades"
            :allNews="allNews"
            :bivag="bivag"
            :video="video"
            :videos="videos"
            :dhormos="dhormos"
        />
    </Layout>
</template>
