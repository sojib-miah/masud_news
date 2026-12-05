<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from "vue";
import { usePage, router } from "@inertiajs/vue3";
import { route } from "ziggy-js";

const page = usePage();
const count = ref(Number(page.props.unreadCount ?? 0));
const userId = page.props.auth?.user?.id;
const channelName = userId ? `App.Models.User.${userId}` : null;
let channel = null;

// Sync unread count from Laravel
watch(
    () => page.props.unreadCount,
    (value) => {
        count.value = Number(value ?? 0);
    },
);

onMounted(() => {
    if (!userId || !window.Echo) {
        return;
    }
    const pusher = window.Echo.connector.pusher;
    // pusher.connection.bind("state_change", (states) => {
    //     console.log("Pusher:", states.previous, "=>", states.current);
    // });
    channel = window.Echo.private(channelName);
    channel
        // .subscribed(() => {
        //     console.log("PRIVATE CHANNEL SUBSCRIBED:", channelName);
        // })
        .error((error) => {
            console.error("CHANNEL ERROR:", error);
        })
        .notification((notification) => {
            count.value++;
            // Desktop notification
            if (
                "Notification" in window &&
                window.Notification.permission === "granted"
            ) {
                new window.Notification(
                    notification.title ?? "নতুন নোটিফিকেশন",
                    {
                        body: notification.message ?? "",
                        icon: "/favicon.ico",
                    },
                );
            }
        });
});

onBeforeUnmount(() => {
    if (channel && window.Echo && channelName) {
        window.Echo.leave(channelName);
        channel = null;
    }
});

function goToNotifications() {
    router.visit(route("notifications.index"));
}
</script>

<template>
    <div class="inline-block">
        <button
            type="button"
            class="relative rounded-full p-2 transition hover:bg-white/10"
            aria-label="নোটিফিকেশন দেখুন"
            @click="goToNotifications"
        >
            <i class="fa-solid fa-bell text-2xl"></i>

            <span
                v-if="count > 0"
                class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white ring-2 ring-white"
            >
                {{ count > 9 ? "99+" : count }}
            </span>
        </button>
    </div>
</template>
