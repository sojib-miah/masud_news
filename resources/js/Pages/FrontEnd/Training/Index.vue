<script setup>
import { useForm, Link, Head } from "@inertiajs/vue3";
import Layout from "@/Components/Layout.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";

const props = defineProps({
    access: Object,
    fee: Number,
    isActive: Boolean,
    referralLink: String,
    wallet: Number,
    totalCommission: Number,
    referralCount: Number,
    commissionHistory: Object,
});

const form = useForm({
    payment_method: "bkash",
    transaction_id: "",
    payment_screenshot: null,
});

const submit = () => {
    form.post(route("training.apply"), {
        forceFormData: true,
    });
};

const copyReferral = async () => {
    if (props.referralLink) {
        await navigator.clipboard.writeText(props.referralLink);
        alert("Referral link copied!");
    }
};
</script>

<template>
    <Layout>
        <Head title="AI Training" />

        <FlashMessage
            v-if="$page.props.flash?.status"
            :message="$page.props.flash.status"
            type="success"
        />

        <div class="py-6 sm:py-8 bg-slate-200 font-robo">
            <div class="max-w-4xl mx-auto px-3 sm:px-4 lg:px-6 space-y-5">
                <h1 class="text-2xl font-bold">AI Training</h1>

                <div v-if="!isActive" class="rounded-xl bg-red-50 p-4">
                    Training is currently unavailable.
                </div>

                <template v-else>
                    <div v-if="!access" class="bg-white shadow rounded-xl p-5">
                        <h2 class="font-bold text-xl mb-2">
                            Get Training Access |
                            <span class="text-red-500"
                                >(Buy The Course Please Contact Our Admin
                                01320991356)</span
                            >
                        </h2>

                        <p class="mb-4">
                            Training Fee:
                            <strong>৳{{ fee }}</strong>
                        </p>

                        <form @submit.prevent="submit" class="space-y-4">
                            <div>
                                <label class="block mb-1">Payment Method</label>
                                <select
                                    v-model="form.payment_method"
                                    class="w-full border rounded-lg p-3"
                                >
                                    <option value="bkash">bKash</option>
                                    <option value="nagad">Nagad</option>
                                    <option value="rocket">Rocket</option>
                                    <option value="cod">
                                        Cash on Delivery
                                    </option>
                                </select>
                            </div>

                            <div v-if="form.payment_method !== 'cod'">
                                <label class="block mb-1">Transaction ID</label>
                                <input
                                    v-model="form.transaction_id"
                                    type="text"
                                    class="w-full border rounded-lg p-3"
                                />
                                <div class="text-red-500 text-sm">
                                    {{ form.errors.transaction_id }}
                                </div>

                                <label class="block mt-3 mb-1">
                                    Payment Screenshot
                                </label>
                                <input
                                    type="file"
                                    accept="image/*"
                                    @input="
                                        form.payment_screenshot =
                                            $event.target.files[0]
                                    "
                                    class="w-full border rounded-lg p-3"
                                />
                                <div class="text-red-500 text-sm">
                                    {{ form.errors.payment_screenshot }}
                                </div>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="bg-green-600 text-white px-6 py-3 rounded-lg"
                            >
                                {{
                                    form.processing
                                        ? "Submitting..."
                                        : "Submit Request"
                                }}
                            </button>
                        </form>

                        <div class="text-red-500 mt-3">
                            {{ form.errors.training }}
                        </div>
                    </div>

                    <div
                        v-else-if="access.status === 'pending'"
                        class="bg-yellow-50 rounded-xl p-5"
                    >
                        <h2 class="font-bold text-lg">Request Pending</h2>
                        Your payment is waiting for Admin approval.
                    </div>

                    <div
                        v-else-if="access.status === 'rejected'"
                        class="bg-red-50 rounded-xl p-5"
                    >
                        <h2 class="font-bold text-lg">Request Rejected</h2>
                        {{ access.admin_note || "Please contact Admin." }}
                    </div>

                    <div
                        v-else-if="access.status === 'approved'"
                        class="space-y-4"
                    >
                        <div class="bg-green-50 rounded-xl p-5">
                            <h2 class="font-bold text-lg">
                                Training Approved!
                            </h2>
                            <p>
                                You now have access to the AI Training
                                Classroom.
                            </p>

                            <Link
                                :href="route('training.classroom')"
                                class="inline-block mt-3 bg-green-600 text-white px-5 py-3 rounded-lg"
                            >
                                Enter Classroom
                            </Link>
                        </div>

                        <div class="bg-white shadow rounded-xl p-5 space-y-3">
                            <h2 class="font-bold text-lg">
                                Your Referral Dashboard
                            </h2>

                            <div>
                                Training Wallet:
                                <strong
                                    >৳{{ Number(wallet).toFixed(2) }}</strong
                                >
                            </div>

                            <div>
                                Direct Referrals:
                                <strong>{{ referralCount }}</strong>
                            </div>

                            <div v-if="referralLink">
                                <label class="block mb-2"
                                    >Your Referral Link</label
                                >
                                <div class="flex gap-2">
                                    <input
                                        :value="referralLink"
                                        readonly
                                        class="flex-1 border rounded-lg p-2 min-w-0"
                                    />
                                    <button
                                        @click="copyReferral"
                                        class="bg-blue-600 text-white px-4 rounded-lg"
                                    >
                                        Copy
                                    </button>
                                </div>
                            </div>

                            <p class="text-sm text-gray-600">
                                You earn 10% commission when someone purchases
                                Training through your direct referral link and
                                their payment is approved.
                            </p>
                        </div>
                    </div>
                </template>

                <div class="bg-white shadow rounded-xl p-5">
                    <h2 class="font-bold text-lg mb-3">
                        Commission History
                        <span class="text-xs font-normal text-orange-400"
                            >(If Withdrow Your Commission Please Contact Admin
                            01320991356)</span
                        >
                    </h2>

                    <div
                        v-for="item in commissionHistory.data"
                        :key="item.id"
                        class="flex justify-between border-b py-3"
                    >
                        <div>
                            <div class="font-medium">
                                {{ item.buyer?.name }}
                            </div>
                            <div class="text-sm text-gray-500">
                                {{
                                    new Date(
                                        item.created_at,
                                    ).toLocaleDateString()
                                }}
                            </div>
                        </div>
                        <div class="font-bold text-green-600">
                            +৳{{ Number(item.commission_amount).toFixed(2) }}
                        </div>
                    </div>

                    <div
                        v-if="!commissionHistory.data.length"
                        class="text-gray-500"
                    >
                        No commission received yet.
                    </div>

                    <!-- Total Row -->
                    <div
                        v-if="commissionHistory.data.length"
                        class="flex justify-between items-center mt-4 pt-4 border-t-2 border-slate-200"
                    >
                        <span class="font-bold text-slate-700">মোট</span>
                        <span class="font-extrabold text-lg text-green-700">
                            ৳
                            {{ Number(props.totalCommission || 0).toFixed(2) }}
                        </span>
                    </div>

                    <!--  Pagination -->
                    <div
                        v-if="commissionHistory.last_page > 1"
                        class="flex flex-wrap items-center justify-center gap-1.5 mt-5 pt-4 border-t border-slate-100"
                    >
                        <template
                            v-for="(link, i) in commissionHistory.links"
                            :key="i"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                preserve-state
                                class="min-w-[36px] h-9 flex items-center justify-center rounded-lg px-3 text-xs font-bold transition"
                                :class="
                                    link.active
                                        ? 'bg-green-600 text-white shadow'
                                        : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'
                                "
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="min-w-[36px] h-9 flex items-center justify-center rounded-lg px-3 text-xs font-bold text-slate-300 bg-white border border-slate-100"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </Layout>
</template>
