<template>
    <p v-if="message" class="text-danger mt-1 text-sm">{{ message }}</p>
</template>

<script setup>
defineProps({
    message: { type: String, default: '' },
});
</script>
