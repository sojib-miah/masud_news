<script setup>
import { onMounted, onUnmounted } from "vue";

let observer;

onMounted(() => {
    const loadFacebookSDK = () => {
        if (window.FB) {
            window.FB.XFBML.parse();
            return;
        }

        if (!document.getElementById("facebook-jssdk")) {
            const script = document.createElement("script");

            script.id = "facebook-jssdk";
            script.async = true;
            script.defer = true;
            script.crossOrigin = "anonymous";
            script.src =
                "https://connect.facebook.net/en_US/sdk.js#xfbml=1&version=v23.0";

            document.body.appendChild(script);
        } else {
            window.fbAsyncInit = () => {
                window.FB?.XFBML.parse();
            };
        }
    };

    loadFacebookSDK();
});

onUnmounted(() => {
    if (!document.getElementById("facebook-jssdk")) {
        const script = document.createElement("script");

        script.id = "facebook-jssdk";
        script.async = true;
        script.defer = true;
        script.crossOrigin = "anonymous";
        script.src =
            "https://connect.facebook.net/en_US/sdk.js#xfbml=1&version=v23.0";

        document.body.appendChild(script);
    } else if (window.FB) {
        window.FB.XFBML.parse();
    }
});
</script>

<template>
    <div
        class="w-full bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden font-robo"
    >
        <!-- Header -->
        <div class="border-b-2 border-red-600 w-fit mx-4 pt-4 pb-2">
            <h2 class="text-xl font-bold text-slate-800">
                সোশ্যাল মিডিয়া পোস্ট
            </h2>
        </div>

        <!-- Facebook Widget Container -->
        <div class="p-4 flex justify-center bg-slate-50/50">
            <div
                class="w-full max-w-[340px] bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden"
            >
                <div id="fb-root"></div>

                <!-- Facebook Page Plugin -->
                <!-- 
                  data-width="100%" এর বদলে ট্রিকস ব্যবহার করা হয়েছে যাতে মোবাইলে রেসপন্সিভ হয়।
                  আপনার পেজের সঠিক আইডি (61575885493498) ব্যবহার করা হয়েছে।
                -->
                <div
                    class="fb-page"
                    data-href="https://www.facebook.com/61575885493498"
                    data-tabs="timeline"
                    data-width="340"
                    data-height="600"
                    data-small-header="false"
                    data-adapt-container-width="true"
                    data-hide-cover="false"
                    data-show-facepile="true"
                >
                    <blockquote
                        cite="https://www.facebook.com/61575885493498"
                        class="fb-xfbml-parse-ignore"
                    >
                        <a href="https://www.facebook.com/61575885493498">
                            বাংলাদেশ নিউজ টুডে
                        </a>
                    </blockquote>
                </div>
            </div>
        </div>

        <!-- Optional Footer Link -->
        <div class="text-center p-3 border-t border-slate-100 bg-white">
            <a
                href="https://www.facebook.com/61575885493498"
                target="_blank"
                class="text-sm text-[#1877F2] font-semibold hover:underline"
            >
                View More on Facebook
            </a>
        </div>
    </div>
</template>
