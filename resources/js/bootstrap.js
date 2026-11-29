import axios from "axios";
import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.axios = axios;
window.Pusher = Pusher;

axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";
axios.defaults.headers.common["Accept"] = "application/json";

window.Echo = new Echo({
    broadcaster: "pusher",

    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,

    forceTLS: true,
    enabledTransports: ["ws", "wss"],

    authorizer: (channel) => ({
        authorize: (socketId, callback) => {
            axios
                .post("/broadcasting/auth", {
                    socket_id: socketId,
                    channel_name: channel.name,
                })
                .then((response) => {
                    if (!response.data?.auth) {
                        throw new Error(
                            "Pusher authorization signature missing.",
                        );
                    }
                    callback(false, response.data);
                })
                .catch((error) => {
                    console.error("Broadcast authorization failed:", {
                        status: error.response?.status,
                        response: error.response?.data,
                        message: error.message,
                    });
                    callback(true, error);
                });
        },
    }),
});
