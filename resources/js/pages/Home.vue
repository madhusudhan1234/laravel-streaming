<template>
    <div
        class="home min-h-screen bg-(--bg) text-(--ink)"
        :class="{ 'pb-40 md:pb-24': playerEpisode }"
    >
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <header class="flex items-center gap-3 py-4">
                <img
                    src="/images/image.png"
                    alt=""
                    width="44"
                    height="44"
                    class="size-11 rounded-lg object-cover"
                />
                <div class="min-w-0">
                    <h1
                        class="text-base leading-tight font-extrabold tracking-wide uppercase"
                    >
                        <span
                            class="mr-1.5 inline-block size-2 rounded-full bg-(--accent)"
                            aria-hidden="true"
                        />Tech Weekly
                    </h1>
                    <p class="text-sm text-(--muted)">by Madhu Sudhan Subedi</p>
                </div>
            </header>

            <main class="pb-12">
                <p class="max-w-prose text-(--muted)">
                    Tech Weekly update covering Software Engineering, DevOps,
                    and Software Architecture topics.
                </p>

                <article
                    v-if="latest"
                    aria-labelledby="latest-title"
                    class="mt-5 mb-10 grid grid-cols-[5rem_minmax(0,1fr)] gap-x-4 rounded-2xl border border-(--line) bg-(--surface) p-4 sm:grid-cols-[12rem_minmax(0,1fr)] sm:grid-rows-[auto_1fr] sm:gap-x-6 sm:p-6"
                >
                    <img
                        src="/images/image.png"
                        alt=""
                        width="224"
                        height="224"
                        class="aspect-square w-full rounded-xl object-cover sm:row-span-2"
                    />
                    <div class="min-w-0 self-center sm:self-start">
                        <p
                            class="text-xs font-bold tracking-widest text-(--muted) uppercase"
                        >
                            Latest episode
                        </p>
                        <p
                            class="mt-1 text-4xl font-extrabold tracking-tight text-(--accent-text) sm:text-5xl"
                        >
                            #{{ latest.id }}
                        </p>
                    </div>
                    <div class="col-span-2 min-w-0 sm:col-span-1">
                        <h2
                            id="latest-title"
                            class="mt-3 text-lg leading-snug font-bold sm:mt-1 sm:text-2xl"
                        >
                            {{ latest.headline }}
                        </h2>

                        <ul
                            v-if="latest.topics.length"
                            aria-label="Topics"
                            class="mt-3 flex flex-wrap gap-2"
                        >
                            <li
                                v-for="topic in latest.topics"
                                :key="topic"
                                class="rounded-full border border-(--line) bg-(--soft) px-3 py-0.5 text-xs text-(--muted)"
                            >
                                {{ topic }}
                            </li>
                        </ul>

                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <button
                                type="button"
                                class="focus-ring inline-flex min-h-12 cursor-pointer items-center gap-2 rounded-full bg-(--accent) px-6 font-bold text-[#16181f] transition-transform hover:scale-[1.03] motion-reduce:transform-none motion-reduce:transition-none"
                                @click="playEpisode(latest)"
                            >
                                <PlayIcon
                                    :playing="isLatestPlaying"
                                    class="size-5"
                                />
                                {{ isLatestPlaying ? 'Pause' : 'Play' }}
                            </button>
                            <button
                                type="button"
                                class="focus-ring min-h-12 cursor-pointer rounded-full border border-(--line) px-5 text-sm font-bold hover:bg-(--soft)"
                                @click="embedEpisode = latest"
                            >
                                Embed
                            </button>
                            <p class="text-sm text-(--muted) tabular-nums">
                                {{ formatDate(latest.published_date) }}
                                <template v-if="latest.duration_seconds">
                                    ·
                                    {{ formatTime(latest.duration_seconds) }}
                                </template>
                            </p>
                        </div>
                    </div>
                </article>

                <EpisodeList
                    :episodes="episodes"
                    :current-id="playerEpisode?.id ?? null"
                    :is-playing="audioState.isPlaying"
                    @play="playEpisode"
                    @embed="embedEpisode = $event"
                />
            </main>

            <footer
                class="border-t border-(--line) py-8 text-center text-sm text-(--muted)"
            >
                <p v-if="episodes.length">
                    {{ episodes.length }} episodes · {{ totalDuration }} of
                    audio
                </p>
                <p class="mt-1">
                    © {{ new Date().getFullYear() }} Madhu Sudhan Subedi Tech
                    Weekly. All rights reserved.
                </p>
            </footer>
        </div>

        <PlayerBar
            v-if="playerEpisode"
            :episode="playerEpisode"
            :is-playing="audioState.isPlaying"
            :is-loading="audioState.isLoading"
            :current-time="audioState.currentTime"
            :duration="audioState.duration || playerEpisode.duration_seconds"
            :playback-rate="playbackRate"
            :error="audioState.error"
            @toggle="togglePlay"
            @seek="seek"
            @rate="setPlaybackRate"
        />

        <EmbedCodeDialog :episode="embedEpisode" @close="embedEpisode = null" />
    </div>
</template>

<script setup lang="ts">
import EpisodeList from '@/components/EpisodeList.vue';
import EmbedCodeDialog from '@/components/home/EmbedCodeDialog.vue';
import PlayerBar from '@/components/home/PlayerBar.vue';
import PlayIcon from '@/components/home/PlayIcon.vue';
import { useAudioPlayer, type HomeEpisode } from '@/composables/useAudioPlayer';
import { formatDate, formatTime } from '@/lib/format';
import { computed, ref, shallowRef } from 'vue';

const props = defineProps<{ episodes: HomeEpisode[] }>();

const {
    audioState,
    initAudio,
    play,
    togglePlay,
    seek,
    playbackRate,
    setPlaybackRate,
} = useAudioPlayer();

const latest = computed(() =>
    props.episodes.reduce<HomeEpisode | null>(
        (newest, episode) =>
            !newest || episode.id > newest.id ? episode : newest,
        null,
    ),
);

// Set on first play; the player bar appears with it.
const playerEpisode = shallowRef<HomeEpisode | null>(null);
const embedEpisode = ref<HomeEpisode | null>(null);

const isLatestPlaying = computed(
    () => audioState.isPlaying && playerEpisode.value?.id === latest.value?.id,
);

const totalDuration = computed(() => {
    const minutes = Math.floor(
        props.episodes.reduce((sum, e) => sum + e.duration_seconds, 0) / 60,
    );
    const hours = Math.floor(minutes / 60);

    return hours > 0 ? `${hours}h ${minutes % 60}m` : `${minutes}m`;
});

const playEpisode = (episode: HomeEpisode) => {
    if (playerEpisode.value?.id === episode.id) {
        togglePlay();
        return;
    }

    playerEpisode.value = episode;
    initAudio(episode);
    // Called in the click itself, so mobile browsers count it as a user gesture.
    play();
};
</script>

<style scoped>
.home {
    --bg: #fbfaf7;
    --surface: #ffffff;
    --ink: #16181f;
    --muted: #535869;
    --line: rgba(22, 24, 31, 0.14);
    --soft: rgba(22, 24, 31, 0.06);
    --bar: #bfc2cf;
    --accent: #ff6b35;
    --accent-text: #a93c0c;
}

:global(.dark .home) {
    --bg: #14161f;
    --surface: #1b1e2a;
    --ink: #f4f1ea;
    --muted: #a9adbf;
    --line: rgba(255, 255, 255, 0.12);
    --soft: rgba(255, 255, 255, 0.07);
    --bar: #4a4f66;
    --accent-text: #ff8a5c;
}

.home :deep(.focus-ring:focus-visible) {
    outline: 3px solid var(--accent-text);
    outline-offset: 2px;
}
</style>
