<script setup>
import { ref, computed } from "vue";
import { useForm, usePage, Head } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import axios from "axios";
import Layout from "@/Components/FrontEnd/Pathock/Layout.vue";

const props = defineProps({
    balance: { type: Number, default: 0 },
    recent: { type: Array, default: () => [] },
});

const page = usePage();

// Search state
const phone = ref("");
const searching = ref(false);
const foundUser = ref(null);
const findError = ref("");

// Transfer form
const transferForm = useForm({
    receiver_id: null,
    amount: "",
    note: "",
});

const submitting = ref(false);
const successMsg = ref("");
const errorMsg = ref("");

// ==================== FEE (2%) ====================
const feePercent = 2;

const fee = computed(() => {
    const amt = Number(transferForm.amount) || 0;
    return Math.round(amt * feePercent) / 100;
});

const totalDebit = computed(() => {
    const amt = Number(transferForm.amount) || 0;
    return Math.round((amt + fee.value) * 100) / 100;
});

// Max amount user can send (accounting for 2% fee)
const maxSendable = computed(() => {
    return Math.floor((props.balance / (1 + feePercent / 100)) * 100) / 100;
});

// Can transfer: found user + amount > 0 + total debit <= balance
const canTransfer = computed(() => {
    return (
        foundUser.value &&
        transferForm.amount > 0 &&
        totalDebit.value <= props.balance
    );
});

// ==================== SEARCH ====================
async function searchUser() {
    findError.value = "";
    foundUser.value = null;
    transferForm.receiver_id = null;

    if (!phone.value || phone.value.trim().length < 6) {
        findError.value = "সঠিক ফোন নম্বর দিন (কমপক্ষে ৬ ডিজিট)।";
        return;
    }

    searching.value = true;
    try {
        const { data } = await axios.get(route("pathock.find"), {
            params: { phone: phone.value.trim() },
        });

        if (data.success) {
            foundUser.value = data.user;
            transferForm.receiver_id = data.user.id;
        }
    } catch (e) {
        if (e.response?.data?.message) {
            findError.value = e.response.data.message;
        } else {
            findError.value = "সার্চ ব্যর্থ হয়েছে।";
        }
    } finally {
        searching.value = false;
    }
}

// ==================== TRANSFER ====================
async function submitTransfer() {
    errorMsg.value = "";
    successMsg.value = "";

    if (!foundUser.value) {
        errorMsg.value = "প্রথমে একটি পাঠক খুঁজে বের করুন।";
        return;
    }

    if (!transferForm.amount || transferForm.amount <= 0) {
        errorMsg.value = "সঠিক পরিমাণ লিখুন।";
        return;
    }

    if (totalDebit.value > props.balance) {
        errorMsg.value = `পর্যাপ্ত ব্যালেন্স নেই (প্রয়োজন ৳${totalDebit.value.toFixed(2)})।`;
        return;
    }

    submitting.value = true;
    try {
        const { data } = await axios.post(route("pathock.transfer.submit"), {
            receiver_id: foundUser.value.id,
            amount: transferForm.amount,
            note: transferForm.note,
        });

        if (data.success) {
            successMsg.value = data.message;

            // Reset
            phone.value = "";
            foundUser.value = null;
            transferForm.amount = "";
            transferForm.note = "";
            transferForm.receiver_id = null;

            // Reload to refresh balance + recent list
            setTimeout(() => {
                window.location.reload();
            }, 1200);
        }
    } catch (e) {
        if (e.response?.data?.message) {
            errorMsg.value = e.response.data.message;
        } else {
            errorMsg.value = "ট্রান্সফার ব্যর্থ হয়েছে।";
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Head title="Balance Transfer" />
    <Layout>
        <div>
            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">
                    <i
                        class="fa-solid fa-money-bill-transfer text-green-600 mr-2"
                    ></i>
                    ব্যালেন্স ট্রান্সফার
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    অন্য পাঠকের নম্বরে ব্যালেন্স পাঠান (২% ফি প্রযোজ্য)।
                </p>
            </div>

            <!-- Current balance -->
            <div
                class="bg-gradient-to-r from-green-600 to-green-700 rounded-2xl p-5 mb-6 text-white"
            >
                <p class="text-green-100 text-sm">আপনার বর্তমান ব্যালেন্স</p>
                <p class="text-3xl font-extrabold mt-1">
                    ৳
                    {{
                        Number(props.balance).toLocaleString("en-BD", {
                            minimumFractionDigits: 2,
                        })
                    }}
                </p>
            </div>

            <!-- Success / Error messages -->
            <div
                v-if="successMsg"
                class="mb-4 bg-green-50 border border-green-200 rounded-lg p-4 flex items-center gap-2"
            >
                <i class="fa-solid fa-circle-check text-green-600"></i>
                <p class="text-sm font-semibold text-green-800">
                    {{ successMsg }}
                </p>
            </div>

            <div
                v-if="errorMsg"
                class="mb-4 bg-red-50 border border-red-200 rounded-lg p-4 flex items-center gap-2"
            >
                <i class="fa-solid fa-circle-exclamation text-red-600"></i>
                <p class="text-sm font-semibold text-red-800">{{ errorMsg }}</p>
            </div>

            <!-- ==================== SEARCH BOX ==================== -->
            <div
                class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 mb-5"
            >
                <label class="block text-sm font-semibold text-slate-700 mb-2">
                    পাঠকের ফোন নম্বর
                </label>

                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <i
                            class="fa-solid fa-phone absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"
                        ></i>
                        <input
                            v-model="phone"
                            type="tel"
                            placeholder="01XXXXXXXXX"
                            @keyup.enter="searchUser"
                            class="w-full border border-slate-300 rounded-lg pl-9 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                        />
                    </div>
                    <button
                        @click="searchUser"
                        :disabled="searching || phone.trim().length < 6"
                        class="bg-green-600 hover:bg-green-700 text-white font-semibold px-5 py-2.5 rounded-lg text-sm disabled:opacity-50 flex items-center gap-2"
                    >
                        <i
                            v-if="searching"
                            class="fa-solid fa-spinner fa-spin"
                        ></i>
                        <i v-else class="fa-solid fa-magnifying-glass"></i>
                        খুঁজুন
                    </button>
                </div>

                <p v-if="findError" class="text-red-500 text-xs mt-2">
                    <i class="fa-solid fa-circle-exclamation mr-1"></i>
                    {{ findError }}
                </p>
            </div>

            <!-- ==================== FOUND USER ==================== -->
            <Transition
                enter-active-class="transition-all duration-300 ease-out"
                enter-from-class="opacity-0 translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
            >
                <div
                    v-if="foundUser"
                    class="bg-white rounded-2xl shadow-sm border border-green-200 overflow-hidden mb-5"
                >
                    <!-- User info -->
                    <div class="p-5 border-b border-slate-100">
                        <div class="flex items-start gap-4">
                            <div
                                class="w-14 h-14 rounded-full bg-green-100 text-green-700 flex items-center justify-center text-xl font-bold flex-shrink-0"
                            >
                                {{ foundUser.name.charAt(0).toUpperCase() }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p
                                    class="text-xs text-slate-400 font-semibold uppercase mb-1"
                                >
                                    প্রাপক
                                </p>
                                <h3 class="font-bold text-lg text-slate-800">
                                    {{ foundUser.name }}
                                </h3>
                                <p class="text-sm text-slate-600 mt-1">
                                    <i
                                        class="fa-solid fa-phone mr-1 text-xs"
                                    ></i
                                    >{{ foundUser.phone }}
                                </p>
                                <p
                                    v-if="foundUser.email"
                                    class="text-sm text-slate-600 mt-0.5"
                                >
                                    <i
                                        class="fa-solid fa-envelope mr-1 text-xs"
                                    ></i
                                    >{{ foundUser.email }}
                                </p>
                            </div>
                            <span
                                class="bg-green-100 text-green-700 text-xs font-bold px-2 py-1 rounded-full"
                            >
                                <i class="fa-solid fa-check mr-1"></i>Pathock
                            </span>
                        </div>
                    </div>

                    <!-- Amount form -->
                    <div class="p-5 space-y-4">
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 mb-2"
                            >
                                পরিমাণ (৳) <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span
                                    class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 font-bold"
                                    >৳</span
                                >
                                <input
                                    v-model.number="transferForm.amount"
                                    type="number"
                                    min="1"
                                    :max="maxSendable"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="w-full border border-slate-300 rounded-lg pl-8 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                />
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                সর্বোচ্চ পাঠানো যাবে: ৳
                                {{ maxSendable.toFixed(2) }} (২% ফি সহ)
                            </p>
                        </div>

                        <!-- Fee breakdown -->
                        <div
                            v-if="transferForm.amount > 0"
                            class="bg-slate-50 border border-slate-200 rounded-lg p-3 space-y-1.5 text-sm"
                        >
                            <div class="flex justify-between">
                                <span class="text-slate-600"
                                    >পাঠানোর পরিমাণ:</span
                                >
                                <span class="font-semibold text-slate-800">
                                    ৳
                                    {{ Number(transferForm.amount).toFixed(2) }}
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-600"
                                    >ফি ({{ feePercent }}%):</span
                                >
                                <span class="font-semibold text-amber-600">
                                    + ৳ {{ fee.toFixed(2) }}
                                </span>
                            </div>
                            <div
                                class="flex justify-between border-t border-slate-200 pt-1.5"
                            >
                                <span class="font-bold text-slate-700"
                                    >মোট কাটা হবে:</span
                                >
                                <span
                                    class="font-extrabold"
                                    :class="
                                        totalDebit > props.balance
                                            ? 'text-red-600'
                                            : 'text-green-700'
                                    "
                                >
                                    ৳ {{ totalDebit.toFixed(2) }}
                                </span>
                            </div>
                            <p
                                v-if="totalDebit > props.balance"
                                class="text-xs text-red-600 pt-1"
                            >
                                <i
                                    class="fa-solid fa-circle-exclamation mr-1"
                                ></i>
                                পর্যাপ্ত ব্যালেন্স নেই — আরও ৳
                                {{
                                    (totalDebit - props.balance).toFixed(2)
                                }}
                                প্রয়োজন।
                            </p>
                        </div>

                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 mb-2"
                            >
                                নোট (ঐচ্ছিক)
                            </label>
                            <input
                                v-model="transferForm.note"
                                type="text"
                                placeholder="যেমন: বন্ধুকে পাঠানো"
                                class="w-full border border-slate-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                            />
                        </div>

                        <button
                            @click="submitTransfer"
                            :disabled="submitting || !canTransfer"
                            class="w-full bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white font-bold py-3 rounded-lg shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                        >
                            <i
                                v-if="submitting"
                                class="fa-solid fa-spinner fa-spin"
                            ></i>
                            <i v-else class="fa-solid fa-paper-plane"></i>
                            {{ submitting ? "পাঠানো হচ্ছে..." : "টাকা পাঠান" }}
                        </button>

                        <p
                            v-if="!canTransfer && transferForm.amount > 0"
                            class="text-xs text-red-500 text-center"
                        >
                            {{
                                totalDebit > props.balance
                                    ? `পর্যাপ্ত ব্যালেন্স নেই (প্রয়োজন ৳${totalDebit.toFixed(2)})।`
                                    : "সঠিক পরিমাণ দিন।"
                            }}
                        </p>
                    </div>
                </div>
            </Transition>

            <!-- ==================== RECENT TRANSFERS ==================== -->
            <div
                v-if="props.recent?.length"
                class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden"
            >
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50">
                    <h3 class="text-sm font-bold text-slate-700 uppercase">
                        <i class="fa-solid fa-clock-rotate-left mr-1"></i>
                        সাম্প্রতিক ট্রান্সফার
                    </h3>
                </div>
                <div class="divide-y divide-slate-100">
                    <div
                        v-for="t in props.recent"
                        :key="t.id"
                        class="px-5 py-3 flex items-center gap-3 hover:bg-slate-50"
                    >
                        <div
                            class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0"
                            :class="
                                t.sender_id === page.props.auth.user.id
                                    ? 'bg-red-100 text-red-600'
                                    : 'bg-green-100 text-green-600'
                            "
                        >
                            <i
                                :class="
                                    t.sender_id === page.props.auth.user.id
                                        ? 'fa-solid fa-arrow-up'
                                        : 'fa-solid fa-arrow-down'
                                "
                            ></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p
                                class="text-sm font-semibold text-slate-800 truncate"
                            >
                                {{
                                    t.sender_id === page.props.auth.user.id
                                        ? "পাঠানো"
                                        : "পাওয়া"
                                }}
                                —
                                {{
                                    t.sender_id === page.props.auth.user.id
                                        ? t.receiver?.name
                                        : t.sender?.name
                                }}
                            </p>
                            <p class="text-xs text-slate-500">
                                {{
                                    t.sender_id === page.props.auth.user.id
                                        ? t.receiver?.phone
                                        : t.sender?.phone
                                }}
                                ·
                                {{
                                    new Date(t.created_at).toLocaleString(
                                        "en-BD",
                                    )
                                }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p
                                class="font-bold text-sm"
                                :class="
                                    t.sender_id === page.props.auth.user.id
                                        ? 'text-red-600'
                                        : 'text-green-600'
                                "
                            >
                                {{
                                    t.sender_id === page.props.auth.user.id
                                        ? "-"
                                        : "+"
                                }}৳
                                {{ Number(t.amount).toLocaleString("en-BD") }}
                            </p>
                            <p
                                v-if="
                                    t.sender_id === page.props.auth.user.id &&
                                    Number(t.fee) > 0
                                "
                                class="text-[10px] text-slate-400"
                            >
                                ফি: ৳{{ Number(t.fee).toFixed(2) }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Layout>
</template>
