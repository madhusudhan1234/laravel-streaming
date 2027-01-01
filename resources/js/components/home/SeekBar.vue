<template>
    <div
        ref="track"
        role="slider"
        tabindex="0"
        aria-label="Seek"
        aria-valuemin="0"
        :aria-valuemax="Math.floor(duration)"
        :aria-valuenow="Math.floor(currentTime)"
        :aria-valuetext="`${formatTime(currentTime)} of ${formatTime(duration)}`"
        class="focus-ring flex h-11 min-w-0 cursor-pointer touch-none items-center gap-px rounded-md sm:gap-0.5"
        @pointerdown="startDrag"
        @pointermove="drag"
        @keydown="onKeydown"
    >
        <span
            v-for="(height, index) in bars"
            :key="index"
            aria-hidden="true"
            class="min-w-0 flex-1 rounded-full"
            :class="
                (index + 0.5) / bars.length <= progress
                    ? 'bg-(--accent)'
                    : 'bg-(--bar)'
            "
            :style="{ height: `${height}%` }"
        />
    </div>
</template>

<script setup lang="ts">
import { formatTime } from '@/lib/format';
import { computed, ref } from 'vue';

const props = defineProps<{
    seed: number;
    currentTime: number;
    duration: number;
}>();

const emit = defineEmits<{ seek: [seconds: number] }>();

const track = ref<HTMLElement>();

const progress = computed(() =>
    props.duration > 0 ? props.currentTime / props.duration : 0,
);

// Same generator as the embed player, so an episode has one recognisable shape.
const bars = computed(() => {
    let state = props.seed >>> 0;
    const random = () => {
        state = (state + 0x6d2b79f5) >>> 0;
        let t = Math.imul(state ^ (state >>> 15), 1 | state);
        t ^= t + Math.imul(t ^ (t >>> 7), 61 | t);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
    let previous = 0.5;

    return Array.from({ length: 72 }, () => {
        previous = previous * 0.35 + random() * 0.65;
        return (0.18 + previous * 0.72) * 100;
    });
});

const seekTo = (seconds: number) => {
    emit('seek', Math.max(0, Math.min(props.duration, seconds)));
};

const seekToPointer = (event: PointerEvent) => {
    const box = track.value!.getBoundingClientRect();
    seekTo(((event.clientX - box.left) / box.width) * props.duration);
};

const startDrag = (event: PointerEvent) => {
    if (event.button !== 0) return;
    track.value!.setPointerCapture(event.pointerId);
    seekToPointer(event);
};

const drag = (event: PointerEvent) => {
    if (track.value!.hasPointerCapture(event.pointerId)) seekToPointer(event);
};

const onKeydown = (event: KeyboardEvent) => {
    const targets: Record<string, number> = {
        ArrowLeft: props.currentTime - 10,
        ArrowDown: props.currentTime - 10,
        ArrowRight: props.currentTime + 10,
        ArrowUp: props.currentTime + 10,
        PageDown: props.currentTime - 60,
        PageUp: props.currentTime + 60,
        Home: 0,
        End: props.duration,
    };
    if (!(event.key in targets)) return;
    event.preventDefault();
    seekTo(targets[event.key]);
};
</script>
