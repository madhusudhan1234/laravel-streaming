<template>
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path v-if="playing" d="M6 5h4v14H6zm8 0h4v14h-4z" />
        <path v-else d="M8 5v14l11-7z" />
    </svg>
</template>

<script setup lang="ts">
defineProps<{ playing?: boolean }>();
</script>
