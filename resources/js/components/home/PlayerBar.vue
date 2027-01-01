<template>
    <section
        aria-label="Player"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-(--line) bg-(--surface) pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_30px_rgb(0_0_0/0.18)]"
    >
        <p
            v-if="error"
            role="alert"
            class="bg-red-100 px-4 py-2 text-center text-sm text-red-900"
        >
            {{ error }}
        </p>

        <div
            class="mx-auto grid max-w-5xl grid-cols-[minmax(0,1fr)] gap-x-6 gap-y-1 px-4 py-2 sm:px-6 md:grid-cols-[minmax(0,14rem)_auto_minmax(0,1fr)] md:items-center lg:grid-cols-[minmax(0,19rem)_auto_minmax(0,1fr)]"
        >
            <div class="flex min-w-0 items-center gap-3">
                <img
                    src="/images/image.png"
                    alt=""
                    width="44"
                    height="44"
                    class="hidden size-11 shrink-0 rounded-lg object-cover sm:block"
                />
                <p class="min-w-0 truncate text-sm font-semibold">
                    <span class="mr-1 font-extrabold text-(--accent-text)"
                        >#{{ episode.id }}</span
                    >
                    <span :title="episode.title">{{ episode.headline }}</span>
                </p>
            </div>

            <div class="flex items-center justify-center gap-1">
                <button
                    type="button"
                    class="tool"
                    aria-label="Back 10 seconds"
                    @click="skip(-10)"
                >
                    <SkipIcon />
                </button>
                <button
                    type="button"
                    class="focus-ring flex size-12 shrink-0 cursor-pointer items-center justify-center rounded-full bg-(--accent) text-[#16181f] transition-transform hover:scale-105 active:scale-95 motion-reduce:transform-none motion-reduce:transition-none"
                    :aria-label="isPlaying ? 'Pause' : 'Play'"
                    @click="emit('toggle')"
                >
                    <span
                        v-if="isPlaying && isLoading"
                        class="size-6 animate-spin rounded-full border-2 border-current border-t-transparent motion-reduce:animate-none"
                    />
                    <PlayIcon v-else :playing="isPlaying" class="size-6" />
                </button>
                <button
                    type="button"
                    class="tool"
                    aria-label="Forward 10 seconds"
                    @click="skip(10)"
                >
                    <SkipIcon forward />
                </button>
                <button
                    type="button"
                    class="tool text-xs font-bold"
                    :aria-label="`Playback speed ${playbackRate}x`"
                    @click="cycleRate"
                >
                    {{ playbackRate }}x
                </button>
            </div>

            <div
                class="flex min-w-0 items-center gap-3 text-xs text-(--muted) tabular-nums"
            >
                <span class="font-bold text-(--ink)">{{
                    formatTime(currentTime)
                }}</span>
                <SeekBar
                    class="flex-1"
                    :seed="episode.id"
                    :current-time="currentTime"
                    :duration="duration"
                    @seek="emit('seek', $event)"
                />
                <span>{{ formatTime(duration) }}</span>
            </div>
        </div>
    </section>
</template>

<script setup lang="ts">
import PlayIcon from '@/components/home/PlayIcon.vue';
import SeekBar from '@/components/home/SeekBar.vue';
import SkipIcon from '@/components/home/SkipIcon.vue';
import type { HomeEpisode } from '@/composables/useAudioPlayer';
import { formatTime } from '@/lib/format';

const props = defineProps<{
    episode: HomeEpisode;
    isPlaying: boolean;
    isLoading: boolean;
    currentTime: number;
    duration: number;
    playbackRate: number;
    error: string | null;
}>();

const emit = defineEmits<{
    toggle: [];
    seek: [seconds: number];
    rate: [rate: number];
}>();

const rates = [1, 1.25, 1.5, 2];

const cycleRate = () => {
    emit('rate', rates[(rates.indexOf(props.playbackRate) + 1) % rates.length]);
};

const skip = (seconds: number) => {
    emit(
        'seek',
        Math.max(0, Math.min(props.duration, props.currentTime + seconds)),
    );
};
</script>

<style scoped>
.tool {
    display: flex;
    width: 2.75rem;
    height: 2.75rem;
    flex-shrink: 0;
    cursor: pointer;
    align-items: center;
    justify-content: center;
    border-radius: 9999px;
}

.tool:hover {
    background: var(--soft);
}

.tool:focus-visible {
    outline: 3px solid var(--accent-text);
    outline-offset: 1px;
}
</style>
