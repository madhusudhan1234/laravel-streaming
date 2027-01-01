<template>
    <section aria-labelledby="episodes-heading">
        <h2 id="episodes-heading" class="text-lg font-bold">All episodes</h2>

        <ol v-if="episodes.length" class="mt-3 divide-y divide-(--line)">
            <li
                v-for="episode in sortedEpisodes"
                :key="episode.id"
                class="grid grid-cols-[auto_minmax(0,1fr)_auto_auto] items-center gap-x-2 rounded-lg px-2 py-3 sm:gap-x-4 sm:px-3"
                :class="{ 'bg-(--soft)': currentId === episode.id }"
                :aria-current="currentId === episode.id ? 'true' : undefined"
            >
                <span
                    class="col-start-1 row-start-1 min-w-11 self-start text-xl font-extrabold tracking-tight text-(--accent-text) tabular-nums sm:row-end-3 sm:min-w-14 sm:self-center sm:text-2xl"
                    >#{{ episode.id }}</span
                >

                <h3
                    class="col-start-2 col-end-5 row-start-1 line-clamp-2 text-sm leading-snug font-semibold sm:col-end-3 sm:self-end sm:text-base"
                    :title="episode.title"
                >
                    {{ episode.headline }}
                </h3>
                <p
                    class="col-start-1 col-end-3 row-start-2 text-xs text-(--muted) tabular-nums sm:col-start-2 sm:mt-1 sm:self-start"
                >
                    <time :datetime="episode.published_date">{{
                        formatDate(episode.published_date)
                    }}</time>
                    <template v-if="episode.duration_seconds">
                        · {{ formatTime(episode.duration_seconds) }}
                    </template>
                </p>

                <button
                    type="button"
                    class="focus-ring col-start-3 row-start-2 flex size-11 cursor-pointer items-center justify-center rounded-full text-(--muted) hover:bg-(--soft) hover:text-(--ink) sm:row-start-1 sm:row-end-3"
                    :aria-label="`Embed code for episode ${episode.id}`"
                    @click="emit('embed', episode)"
                >
                    <svg
                        viewBox="0 0 24 24"
                        class="size-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="m16 18 6-6-6-6M8 6l-6 6 6 6" />
                    </svg>
                </button>

                <button
                    type="button"
                    class="focus-ring col-start-4 row-start-2 flex size-11 cursor-pointer items-center justify-center rounded-full border transition-colors motion-reduce:transition-none sm:row-start-1 sm:row-end-3"
                    :class="
                        currentId === episode.id && isPlaying
                            ? 'border-(--accent) bg-(--accent) text-[#16181f]'
                            : 'border-(--line) hover:border-(--accent) hover:bg-(--accent) hover:text-[#16181f]'
                    "
                    :aria-label="`${currentId === episode.id && isPlaying ? 'Pause' : 'Play'} episode ${episode.id}: ${episode.headline}`"
                    @click="emit('play', episode)"
                >
                    <PlayIcon
                        :playing="currentId === episode.id && isPlaying"
                        class="size-5"
                    />
                </button>
            </li>
        </ol>

        <p v-else class="py-12 text-center text-(--muted)">
            No episodes yet. Check back soon.
        </p>
    </section>
</template>

<script setup lang="ts">
import PlayIcon from '@/components/home/PlayIcon.vue';
import type { HomeEpisode } from '@/composables/useAudioPlayer';
import { formatDate, formatTime } from '@/lib/format';
import { computed } from 'vue';

const props = defineProps<{
    episodes: HomeEpisode[];
    currentId: number | null;
    isPlaying: boolean;
}>();

const emit = defineEmits<{
    play: [episode: HomeEpisode];
    embed: [episode: HomeEpisode];
}>();

// Newest first
const sortedEpisodes = computed(() =>
    [...props.episodes].sort((a, b) => b.id - a.id),
);
</script>
