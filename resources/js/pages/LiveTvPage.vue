<template>
    <div class="container-fluid px-3 px-lg-5" style="padding-top: 90px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-danger d-inline-flex align-items-center gap-2 rounded-pill px-3 py-1">
                        <span class="rg-live-dot" style="background: #fff;"></span>
                        LIVE TV
                    </span>
                    <span class="text-secondary small">IST {{ serverTime }}</span>
                </div>
                <h1 class="h2 fw-bold mb-0">Rengoni Live Broadcast</h1>
            </div>

            <div class="d-flex gap-2" v-if="channels.length > 1">
                <button
                    v-for="ch in channels"
                    :key="ch.id"
                    class="rg-chip"
                    :class="{ active: activeChannel?.id === ch.id }"
                    @click="selectChannel(ch)"
                >
                    <i class="bi bi-broadcast"></i>
                    <span>{{ ch.name }}</span>
                </button>
            </div>
        </div>

        <div v-if="loading" class="d-flex justify-content-center py-5">
            <div class="spinner-border text-danger"></div>
        </div>

        <div class="row g-4" v-else-if="activeChannel">
            <!-- Player Column -->
            <div class="col-lg-8">
                <div class="rg-player-shell position-relative">
                    <video
                        ref="videoRef"
                        class="w-100 d-block"
                        style="aspect-ratio: 16 / 9; background: #000;"
                        controls
                        autoplay
                        muted
                        playsinline
                        :poster="activeChannel.poster_url"
                    ></video>
                </div>

                <div class="mt-3 p-3 p-md-4 rounded-4" style="background: var(--rg-bg-card); border: 1px solid var(--rg-border);">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <h2 class="h4 fw-bold mb-1">{{ activeChannel.name }}</h2>
                            <p class="text-secondary small mb-0">{{ activeChannel.tagline }}</p>
                        </div>
                        <span class="rg-badge-meta">
                            <i class="bi bi-eye-fill text-danger me-1"></i>
                            {{ activeChannel.viewer_count.toLocaleString() }} watching
                        </span>
                    </div>

                    <hr class="border-secondary opacity-25 my-3" />

                    <div class="row g-3" v-if="activeChannel.current_program">
                        <div class="col-md-6">
                            <div class="small text-danger fw-semibold text-uppercase mb-1">On Air Now</div>
                            <div class="fw-bold text-white">{{ activeChannel.current_program.program_title }}</div>
                            <div class="small text-secondary">
                                {{ activeChannel.current_program.start_time }} – {{ activeChannel.current_program.end_time }}
                                • {{ activeChannel.current_program.category }}
                            </div>
                        </div>
                        <div class="col-md-6" v-if="activeChannel.next_program">
                            <div class="small text-warning fw-semibold text-uppercase mb-1">Up Next</div>
                            <div class="fw-bold text-white">{{ activeChannel.next_program.program_title }}</div>
                            <div class="small text-secondary">
                                {{ activeChannel.next_program.start_time }} – {{ activeChannel.next_program.end_time }}
                                • {{ activeChannel.next_program.category }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- EPG Schedule Column -->
            <div class="col-lg-4">
                <div class="p-3 rounded-4" style="background: var(--rg-bg-elevated); border: 1px solid var(--rg-border);">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h5 fw-bold mb-0"><i class="bi bi-calendar3 text-warning me-2"></i>Today's TV Guide</h3>
                        <span class="badge bg-dark border border-secondary text-secondary">IST</span>
                    </div>

                    <div class="d-flex flex-column gap-2" style="max-height: 540px; overflow-y: auto;">
                        <div
                            v-for="slot in activeChannel.schedules"
                            :key="slot.id"
                            class="rg-epg-item"
                            :class="{ 'is-now': activeChannel.current_program?.id === slot.id }"
                        >
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold" :class="activeChannel.current_program?.id === slot.id ? 'text-danger' : 'text-warning'">
                                    {{ slot.start_time }} – {{ slot.end_time }}
                                </span>
                                <span v-if="activeChannel.current_program?.id === slot.id" class="badge bg-danger" style="font-size: 0.65rem;">
                                    ON AIR
                                </span>
                                <span v-else class="badge bg-dark text-secondary" style="font-size: 0.68rem;">
                                    {{ slot.category }}
                                </span>
                            </div>
                            <div class="fw-semibold text-white small">{{ slot.program_title }}</div>
                            <div class="text-secondary" style="font-size: 0.76rem;">{{ slot.description }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import Hls from 'hls.js';
import { nextTick, onMounted, onUnmounted, ref } from 'vue';
import { apiFetch } from '../store/auth';

const loading = ref(true);
const channels = ref([]);
const activeChannel = ref(null);
const serverTime = ref('');
const videoRef = ref(null);
let hlsInstance = null;

function initPlayer(streamUrl) {
    if (!videoRef.value || !streamUrl) return;
    if (hlsInstance) {
        hlsInstance.destroy();
        hlsInstance = null;
    }

    if (Hls.isSupported()) {
        hlsInstance = new Hls();
        hlsInstance.loadSource(streamUrl);
        hlsInstance.attachMedia(videoRef.value);
    } else if (videoRef.value.canPlayType('application/vnd.apple.mpegurl')) {
        videoRef.value.src = streamUrl;
    }
}

async function selectChannel(channel) {
    activeChannel.value = channel;
    await nextTick();
    initPlayer(channel.stream_url);
}

onMounted(async () => {
    try {
        const res = await apiFetch('/api/live-tv');
        channels.value = res.channels || [];
        serverTime.value = res.server_time_ist || '';
        if (channels.value.length) {
            await selectChannel(channels.value[0]);
        }
    } finally {
        loading.value = false;
    }
});

onUnmounted(() => {
    if (hlsInstance) {
        hlsInstance.destroy();
    }
});
</script>
