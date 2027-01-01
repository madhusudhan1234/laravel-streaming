<template>
    <dialog
        ref="dialog"
        aria-labelledby="embed-title"
        class="m-auto w-[min(32rem,calc(100%-2rem))] rounded-2xl border border-(--line) bg-(--surface) p-5 text-(--ink) shadow-2xl backdrop:bg-black/60 sm:p-6"
        @close="emit('close')"
        @click.self="dialog?.close()"
    >
        <h2 id="embed-title" class="text-lg font-bold">Embed code</h2>
        <p class="mt-1 text-sm text-(--muted)">
            Paste this into your website to play
            <strong class="text-(--ink)">#{{ episode?.id }}</strong>
            {{ episode?.headline }}.
        </p>

        <textarea
            ref="field"
            :value="code"
            readonly
            rows="4"
            aria-label="Embed code"
            class="focus-ring mt-4 w-full resize-none rounded-lg border border-(--line) bg-(--bg) p-3 font-mono text-xs leading-relaxed break-all"
            @focus="field?.select()"
        />
        <p role="status" class="min-h-5 text-sm text-(--muted)">{{ status }}</p>

        <div class="mt-3 flex justify-end gap-2">
            <button
                type="button"
                class="focus-ring min-h-11 cursor-pointer rounded-full border border-(--line) px-5 text-sm font-bold hover:bg-(--soft)"
                @click="dialog?.close()"
            >
                Close
            </button>
            <button
                type="button"
                class="focus-ring min-h-11 cursor-pointer rounded-full bg-(--accent) px-5 text-sm font-bold text-[#16181f] disabled:cursor-default disabled:opacity-50"
                :disabled="!code"
                @click="copy"
            >
                Copy code
            </button>
        </div>
    </dialog>
</template>

<script setup lang="ts">
import type { HomeEpisode } from '@/composables/useAudioPlayer';
import { ref, watch } from 'vue';

const props = defineProps<{ episode: HomeEpisode | null }>();
const emit = defineEmits<{ close: [] }>();

const dialog = ref<HTMLDialogElement>();
const field = ref<HTMLTextAreaElement>();
const code = ref('');
const status = ref('');

watch(
    () => props.episode,
    async (episode) => {
        code.value = '';
        status.value = '';
        if (!episode) return;

        dialog.value?.showModal();
        status.value = 'Loading…';

        try {
            const response = await fetch(`/api/embed/${episode.id}/code`);
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            // The dialog may have moved on to another episode meanwhile
            if (props.episode?.id !== episode.id) return;
            code.value = data.embedCode;
            status.value = '';
        } catch (error) {
            status.value = 'Could not load the embed code. Please try again.';
            console.error('Failed to generate embed code:', error);
        }
    },
);

const copy = async () => {
    try {
        await navigator.clipboard.writeText(code.value);
    } catch {
        // Fallback for insecure contexts and older browsers
        field.value?.select();
        document.execCommand('copy');
    }
    status.value = 'Copied to clipboard.';
};
</script>
