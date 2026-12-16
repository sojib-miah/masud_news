<script setup>
import { useForm } from "@inertiajs/vue3";
import Layout from "@/Shared/Layout.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import { route } from "ziggy-js";

const props = defineProps({
    setting: Object,
});

const form = useForm({
    training_fee: props.setting?.training_fee ?? 1000,
    commission_rate: props.setting?.commission_rate ?? 10,
    iframe_key: props.setting?.iframe_key ?? "",
    is_active: props.setting?.is_active ?? true,
});

const submit = () => {
    form.put(route("admin.training.settings.update"));
};
</script>

<template>
    <Layout>
        <Head title="Training Settings" />

        <FlashMessage
            v-if="$page.props.flash?.status"
            :message="$page.props.flash.status"
            type="success"
        />

        <Breadcrumb />
        <div class="max-w-2xl mx-auto p-4">
            <div class="bg-white rounded-xl shadow p-6">
                <h1 class="text-2xl font-bold mb-5">Training Settings</h1>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block mb-1">Training Fee (BDT)</label>
                        <input
                            v-model="form.training_fee"
                            type="number"
                            min="0"
                            step="0.01"
                            class="w-full border rounded-lg p-3"
                        />
                        <div class="text-red-500">
                            {{ form.errors.training_fee }}
                        </div>
                    </div>

                    <div>
                        <label class="block mb-1"
                            >Direct Referral Commission (%)</label
                        >
                        <input
                            v-model="form.commission_rate"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            class="w-full border rounded-lg p-3"
                        />
                        <div class="text-red-500">
                            {{ form.errors.commission_rate }}
                        </div>
                    </div>

                    <div>
                        <label class="block mb-1">PlatinaSpark Embed Key</label>
                        <input
                            v-model="form.iframe_key"
                            type="text"
                            class="w-full border rounded-lg p-3"
                        />
                        <div class="text-red-500">
                            {{ form.errors.iframe_key }}
                        </div>
                    </div>

                    <label class="flex items-center gap-2">
                        <input v-model="form.is_active" type="checkbox" />
                        Enable Training
                    </label>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="bg-blue-600 text-white px-6 py-3 rounded-lg"
                    >
                        Save Settings
                    </button>
                </form>
            </div>
        </div>
    </Layout>
</template>
