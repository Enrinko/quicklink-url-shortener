<template>
    <li class="bg-surface border-line rounded-xl border p-4">
        <div class="flex flex-wrap items-center gap-3">
            <button
                type="button"
                class="ticket group flex items-center gap-2 rounded-md px-3 py-1.5 text-sm"
                :title="`Скопировать ${link.short_url}`"
                @click="copy"
            >
                <span>{{ link.code }}</span>
                <span class="text-muted group-hover:text-accent-2 text-xs">{{ copied ? '✓ скопировано' : 'копировать' }}</span>
            </button>

            <span
                class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                :class="statusClass"
            >{{ statusLabel }}</span>

            <span class="text-muted ml-auto text-xs">{{ formatDate(link.created_at) }}</span>
        </div>

        <p class="text-muted mt-3 truncate text-sm" :title="link.original_url">
            → <a :href="link.original_url" target="_blank" rel="noopener noreferrer" class="hover:text-ink">{{ link.original_url }}</a>
        </p>

        <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
            <span>Переходы: <strong>{{ link.clicks_count }}</strong></span>
            <span class="text-muted">Последний: {{ link.last_visited_at ? formatDate(link.last_visited_at) : 'ещё не было' }}</span>

            <span class="ml-auto flex gap-2">
                <button
                    type="button"
                    class="border-line text-muted hover:text-ink rounded-lg border px-3 py-1 text-xs transition"
                    @click="toggleStats"
                >
                    {{ statsOpen ? 'Скрыть статистику' : 'Статистика' }}
                </button>
                <button
                    type="button"
                    class="border-line text-danger rounded-lg border px-3 py-1 text-xs transition hover:border-red-400"
                    @click="$emit('remove', link)"
                >
                    Удалить
                </button>
            </span>
        </div>

        <div v-if="statsOpen" class="border-line mt-3 rounded-lg border border-dashed p-3 text-sm">
            <p v-if="statsBusy" class="text-muted">Загружаем…</p>
            <template v-else-if="stats">
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <div><span class="text-muted block text-xs">Переходы</span>{{ stats.clicks_count }}</div>
                    <div><span class="text-muted block text-xs">Последний переход</span>{{ stats.last_visited_at ? formatDate(stats.last_visited_at) : '—' }}</div>
                    <div><span class="text-muted block text-xs">Истекает</span>{{ stats.expires_at ? formatDate(stats.expires_at) : 'бессрочная' }}</div>
                    <div><span class="text-muted block text-xs">Создана</span>{{ formatDate(stats.created_at) }}</div>
                </div>
            </template>
            <p v-else class="text-danger">Не удалось загрузить статистику.</p>
        </div>
    </li>
</template>

<script setup>
import { computed, ref } from 'vue';
import { api } from '../api';

const props = defineProps({
    link: { type: Object, required: true },
});

defineEmits(['remove']);

const copied = ref(false);
const statsOpen = ref(false);
const statsBusy = ref(false);
const stats = ref(null);

const statusLabel = computed(() => {
    if (props.link.is_expired) return 'Истекла';
    if (props.link.expires_at) return `До ${formatDate(props.link.expires_at)}`;

    return 'Активна';
});

const statusClass = computed(() => {
    if (props.link.is_expired) return 'bg-danger/15 text-danger';
    if (props.link.expires_at) return 'bg-warn/15 text-warn';

    return 'bg-ok/15 text-ok';
});

async function copy() {
    try {
        await navigator.clipboard.writeText(props.link.short_url);
        copied.value = true;
        setTimeout(() => (copied.value = false), 1500);
    } catch {
        window.prompt('Скопируйте ссылку вручную:', props.link.short_url);
    }
}

async function toggleStats() {
    statsOpen.value = !statsOpen.value;

    if (!statsOpen.value) return;

    statsBusy.value = true;
    try {
        const { data } = await api(`/links/${props.link.id}/stats`);
        stats.value = data;
    } catch {
        stats.value = null;
    } finally {
        statsBusy.value = false;
    }
}

function formatDate(value) {
    return new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
}
</script>
