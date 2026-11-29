import axios from "axios";
import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.axios = axios;
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: "pusher",
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
    forceTLS: true,

    authorizer: (channel) => ({
        authorize: (socketId, callback) => {
            axios
                .post("/broadcasting/auth", {
                    socket_id: socketId,
                    channel_name: channel.name,
                })
                .then((response) => {
                    callback(false, response.data);
                })
                .catch((error) => {
                    console.error("Broadcast auth error:", error);
                    callback(true, error);
                });
        },
    }),
});
