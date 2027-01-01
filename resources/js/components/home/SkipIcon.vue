<template>
    <svg
        viewBox="0 0 24 24"
        class="size-6"
        fill="currentColor"
        aria-hidden="true"
    >
        <path
            :d="
                forward
                    ? 'M12 5V1l5 5-5 5V7a6 6 0 1 0 6 6h2a8 8 0 1 1-8-8z'
                    : 'M12 5V1L7 6l5 5V7a6 6 0 1 1-6 6H4a8 8 0 1 0 8-8z'
            "
        />
        <text
            x="12"
            y="16"
            text-anchor="middle"
            font-size="7.5"
            font-weight="700"
        >
            10
        </text>
    </svg>
</template>

<script setup lang="ts">
defineProps<{ forward?: boolean }>();
</script>
