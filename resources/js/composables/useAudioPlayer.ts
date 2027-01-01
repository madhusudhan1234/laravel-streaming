import { formatTime } from '@/lib/format';
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import { useGlobalAudioManager } from './useGlobalAudioManager';

export interface Episode {
    id: number;
    title: string;
    filename: string;
    duration: string;
    file_size: string;
    format: string;
    published_date: string;
    description: string;
    url: string;
}

/** Episode as the home page receives it, with the title already parsed. */
export interface HomeEpisode extends Episode {
    headline: string;
    topics: string[];
    duration_seconds: number;
}

export interface AudioState {
    isPlaying: boolean;
    currentTime: number;
    duration: number;
    volume: number;
    isLoading: boolean;
    error: string | null;
    buffered: number;
}

export function useAudioPlayer(episode?: Episode) {
    const audioElement = ref<HTMLAudioElement | null>(null);

    // Initialize global audio manager
    const { registerPlayer } = useGlobalAudioManager();
    const audioManager = registerPlayer(() => {
        // Pause callback for global audio manager
        if (audioElement.value && !audioElement.value.paused) {
            audioElement.value.pause();
        }
    });

    const audioState = reactive<AudioState>({
        isPlaying: false,
        currentTime: 0,
        duration: 0,
        volume: 80,
        isLoading: false,
        error: null,
        buffered: 0,
    });

    const playbackRate = ref(1);

    // Computed properties
    const progress = computed(() => {
        if (audioState.duration === 0) return 0;
        return (audioState.currentTime / audioState.duration) * 100;
    });

    const formattedCurrentTime = computed(() =>
        formatTime(audioState.currentTime),
    );
    const formattedDuration = computed(() => formatTime(audioState.duration));

    // Initialize audio element
    const initAudio = (episodeData: Episode) => {
        if (audioElement.value) {
            audioElement.value.pause();
            audioElement.value.src = '';
        }

        Object.assign(audioState, {
            isPlaying: false,
            currentTime: 0,
            duration: 0,
            isLoading: false,
            error: null,
            buffered: 0,
        });

        const source =
            episodeData.url && episodeData.url.startsWith('http')
                ? episodeData.url
                : `/api/stream/${episodeData.filename}`;

        const audio = new Audio(source);

        // Configure for progressive streaming like SoundCloud
        audio.preload = 'none'; // Only load when user clicks play
        audio.crossOrigin = 'anonymous';
        audio.volume = audioState.volume / 100;
        audio.defaultPlaybackRate = playbackRate.value;
        audio.playbackRate = playbackRate.value;

        audioElement.value = audio;
        setupAudioListeners(audio);
    };

    // Setup event listeners
    const setupAudioListeners = (audio: HTMLAudioElement) => {
        // A replaced element still fires events (emptying src raises an error),
        // which must not overwrite the state of the episode that replaced it.
        const on = (event: string, handler: () => void) => {
            audio.addEventListener(event, () => {
                if (audioElement.value === audio) handler();
            });
        };

        on('loadstart', () => {
            audioState.isLoading = true;
            audioState.error = null;
        });

        on('loadedmetadata', () => {
            audioState.duration = audio.duration || 0;
            audioState.isLoading = false;
        });

        on('timeupdate', () => {
            audioState.currentTime = audio.currentTime || 0;
        });

        on('progress', () => {
            if (audio.buffered.length > 0) {
                const bufferedEnd = audio.buffered.end(
                    audio.buffered.length - 1,
                );
                audioState.buffered = (bufferedEnd / audioState.duration) * 100;
            }
        });

        on('play', () => {
            audioState.isPlaying = true;
            audioState.error = null;
            // Notify global audio manager
            audioManager.notifyPlay(episode?.id);
        });

        on('pause', () => {
            audioState.isPlaying = false;
            // Notify global audio manager
            audioManager.notifyPause();
        });

        on('ended', () => {
            audioState.isPlaying = false;
            audioState.currentTime = 0;
            // Notify global audio manager
            audioManager.notifyStop();
        });

        on('error', () => {
            audioState.error = 'Failed to load audio file';
            audioState.isLoading = false;
            audioState.isPlaying = false;
        });

        on('waiting', () => {
            audioState.isLoading = true;
        });

        on('playing', () => {
            audioState.isLoading = false;
        });

        on('canplay', () => {
            audioState.isLoading = false;
        });
    };

    // Audio control methods
    const play = async () => {
        if (!audioElement.value) return;

        try {
            // Notify global audio manager before playing
            audioManager.notifyPlay(episode?.id);
            await audioElement.value.play();
        } catch (error) {
            // Pausing or switching while the audio loads aborts play()
            if ((error as DOMException).name === 'AbortError') return;
            audioState.error = 'Failed to play audio';
            console.error('Audio play error:', error);
        }
    };

    const pause = () => {
        if (!audioElement.value) return;
        audioElement.value.pause();
    };

    const togglePlay = () => {
        if (audioState.isPlaying) {
            pause();
        } else {
            play();
        }
    };

    const seek = (time: number) => {
        if (!audioElement.value) return;
        audioElement.value.currentTime = time;
    };

    const seekToPercentage = (percentage: number) => {
        if (!audioElement.value || audioState.duration === 0) return;
        const time = (percentage / 100) * audioState.duration;
        seek(time);
    };

    const setVolume = (volume: number) => {
        audioState.volume = Math.max(0, Math.min(100, volume));
        if (audioElement.value) {
            audioElement.value.volume = audioState.volume / 100;
        }
    };

    const setPlaybackRate = (rate: number) => {
        playbackRate.value = rate;
        if (audioElement.value) {
            audioElement.value.defaultPlaybackRate = rate;
            audioElement.value.playbackRate = rate;
        }
    };

    const mute = () => {
        if (audioElement.value) {
            audioElement.value.muted = !audioElement.value.muted;
        }
    };

    // Cleanup
    const cleanup = () => {
        if (audioElement.value) {
            audioElement.value.pause();
            audioElement.value.src = '';
            audioElement.value = null;
        }
        // Unregister from global audio manager
        audioManager.unregister();
    };

    // Initialize with episode if provided
    if (episode) {
        onMounted(() => {
            initAudio(episode);
        });
    }

    onUnmounted(() => {
        cleanup();
    });

    return {
        audioState,
        progress,
        formattedCurrentTime,
        formattedDuration,
        initAudio,
        play,
        pause,
        togglePlay,
        seek,
        seekToPercentage,
        setVolume,
        mute,
        playbackRate,
        setPlaybackRate,
        formatTime,
        cleanup,
        audioManager, // Expose audio manager for advanced use cases
    };
}
