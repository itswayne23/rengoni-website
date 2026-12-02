<template>
    <section
        ref="sectionRef"
        class="rg-rail-section"
        :class="{ 'is-visible': isVisible }"
        v-if="items && items.length"
    >
        <div class="rg-rail-header">
            <router-link v-if="viewAllTo" :to="viewAllTo" class="rg-rail-title-link text-decoration-none">
                <h2 class="rg-rail-title">
                    <span>{{ title }}</span>
                </h2>
                <span class="rg-explore-text">Explore All</span>
                <i class="bi bi-chevron-right rg-explore-arrow"></i>
            </router-link>
            <h2 v-else class="rg-rail-title">
                <span>{{ title }}</span>
            </h2>
        </div>

        <div class="rg-rail-wrapper">
            <div v-if="isLoopable" class="rg-marquee-viewport">
                <div
                    class="rg-marquee-track"
                    :class="{ 'is-reverse': reverse }"
                    :style="{ '--rg-duration': `${duration}s` }"
                >
                    <ProgramCard
                        v-for="(entry, index) in doubledItems"
                        :key="`${entry.item.id}-${index}`"
                        :program="entry.item"
                        :rank="ranked ? entry.rank : null"
                    />
                </div>
            </div>

            <div v-else class="rg-rail-track">
                <ProgramCard
                    v-for="(item, index) in items"
                    :key="item.id"
                    :program="item"
                    :rank="ranked ? index + 1 : null"
                />
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import ProgramCard from './ProgramCard.vue';

const props = defineProps({
    title: { type: String, required: true },
    items: { type: Array, default: () => [] },
    viewAllTo: { type: [String, Object], default: null },
    ranked: { type: Boolean, default: false },
    duration: { type: Number, default: 42 },
    reverse: { type: Boolean, default: false },
});

const sectionRef = ref(null);
const isVisible = ref(false);
let observer = null;

const isLoopable = computed(() => props.items.length >= 3);

const doubledItems = computed(() => {
    const base = props.items.map((item, idx) => ({ item, rank: idx + 1 }));
    return [...base, ...base];
});

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            if (entries[0]?.isIntersecting) {
                isVisible.value = true;
                observer?.disconnect();
            }
        },
        { threshold: 0.08 }
    );
    if (sectionRef.value) {
        observer.observe(sectionRef.value);
    }
});

onUnmounted(() => {
    observer?.disconnect();
});
</script>
