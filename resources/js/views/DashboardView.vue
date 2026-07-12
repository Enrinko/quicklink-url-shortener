<template>
    <div class="min-h-screen">
        <header class="border-line border-b">
            <div class="mx-auto flex max-w-4xl items-center justify-between px-4 py-4">
                <BrandMark />
                <div class="flex items-center gap-3 text-sm">
                    <span class="text-muted hidden sm:inline">{{ currentUser?.email }}</span>
                    <button
                        type="button"
                        class="border-line text-muted hover:text-ink rounded-lg border px-3 py-1.5 transition"
                        @click="signOut"
                    >
                        Выйти
                    </button>
                </div>
            </div>
            <div class="hairline"></div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8">
            <section class="bg-surface border-line rounded-xl border p-5">
                <h1 class="text-lg font-semibold">Сократить ссылку</h1>
                <form class="mt-4 flex flex-col gap-3 sm:flex-row" novalidate @submit.prevent="createLink">
                    <div class="flex-1">
                        <label class="sr-only" for="url">Длинная ссылка</label>
                        <input
                            id="url"
                            v-model.trim="form.original_url"
                            type="url"
                            required
                            placeholder="https://example.com/очень/длинная/ссылка"
                            class="border-line bg-surface-2 focus:border-accent w-full rounded-lg border px-3 py-2 outline-none"
                        />
                        <FieldError :message="errors.original_url?.[0]" />
                    </div>
                    <div>
                        <label class="sr-only" for="expires">Срок действия (необязательно)</label>
                        <input
                            id="expires"
                            v-model="form.expires_at"
                            type="datetime-local"
                            :min="minExpiry"
                            title="Срок действия (необязательно)"
                            class="border-line bg-surface-2 focus:border-accent w-full rounded-lg border px-3 py-2 outline-none sm:w-auto"
                        />
                        <FieldError :message="errors.expires_at?.[0]" />
                    </div>
                    <button
                        type="submit"
                        :disabled="busy"
                        class="bg-accent h-[42px] rounded-lg px-5 font-semibold text-white transition hover:brightness-110 disabled:opacity-60"
                    >
                        {{ busy ? 'Сокращаем…' : 'Сократить' }}
                    </button>
                </form>
                <p class="text-muted mt-2 text-xs">Поле срока действия можно оставить пустым — ссылка будет бессрочной.</p>
                <p v-if="failure" class="text-danger mt-2 text-sm">{{ failure }}</p>
            </section>

            <section class="mt-8">
                <div class="mb-3 flex items-baseline justify-between">
                    <h2 class="text-muted text-xs font-semibold tracking-widest uppercase">Мои ссылки</h2>
                    <span v-if="meta.total" class="text-muted text-xs">Всего: {{ meta.total }}</span>
                </div>

                <p v-if="loading" class="text-muted py-8 text-center">Загружаем…</p>

                <div v-else-if="links.length === 0" class="border-line rounded-xl border border-dashed p-10 text-center">
                    <p class="font-medium">Пока пусто</p>
                    <p class="text-muted mt-1 text-sm">Вставьте ссылку выше и нажмите «Сократить» — короткий адрес появится здесь.</p>
                </div>

                <ul v-else class="space-y-3">
                    <LinkRow v-for="link in links" :key="link.id" :link="link" @remove="removeLink" />
                </ul>

                <nav v-if="meta.last_page > 1" class="mt-6 flex items-center justify-center gap-3 text-sm">
                    <button
                        type="button"
                        class="border-line rounded-lg border px-3 py-1.5 disabled:opacity-40"
                        :disabled="meta.current_page <= 1"
                        @click="fetchLinks(meta.current_page - 1)"
                    >
                        ← Назад
                    </button>
                    <span class="text-muted">{{ meta.current_page }} / {{ meta.last_page }}</span>
                    <button
                        type="button"
                        class="border-line rounded-lg border px-3 py-1.5 disabled:opacity-40"
                        :disabled="meta.current_page >= meta.last_page"
                        @click="fetchLinks(meta.current_page + 1)"
                    >
                        Вперёд →
                    </button>
                </nav>
            </section>
        </main>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { api } from '../api';
import { currentUser, loadUser, logout } from '../auth';
import BrandMark from '../components/BrandMark.vue';
import FieldError from '../components/FieldError.vue';
import LinkRow from '../components/LinkRow.vue';

const router = useRouter();

const links = ref([]);
const meta = reactive({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(true);

const form = reactive({ original_url: '', expires_at: '' });
const errors = ref({});
const failure = ref('');
const busy = ref(false);

const minExpiry = computed(() => new Date(Date.now() + 60_000).toISOString().slice(0, 16));

onMounted(async () => {
    const user = await loadUser();

    if (!user) {
        router.push({ name: 'login' });

        return;
    }

    await fetchLinks(1);
});

async function fetchLinks(page) {
    loading.value = true;

    try {
        const response = await api(`/links?page=${page}`);
        links.value = response.data;
        Object.assign(meta, {
            current_page: response.meta.current_page,
            last_page: response.meta.last_page,
            total: response.meta.total,
        });
    } catch (error) {
        if (error.status === 401) router.push({ name: 'login' });
    } finally {
        loading.value = false;
    }
}

async function createLink() {
    busy.value = true;
    errors.value = {};
    failure.value = '';

    try {
        await api('/links', {
            method: 'POST',
            body: {
                original_url: form.original_url,
                expires_at: form.expires_at ? new Date(form.expires_at).toISOString() : null,
            },
        });
        form.original_url = '';
        form.expires_at = '';
        await fetchLinks(1);
    } catch (error) {
        if (error.status === 422) {
            errors.value = error.errors;
        } else {
            failure.value = 'Не удалось сократить ссылку. Повторите попытку.';
        }
    } finally {
        busy.value = false;
    }
}

async function removeLink(link) {
    if (!window.confirm(`Удалить короткую ссылку ${link.code}? Переходы по ней перестанут работать.`)) {
        return;
    }

    try {
        await api(`/links/${link.id}`, { method: 'DELETE' });
        const page = links.value.length === 1 && meta.current_page > 1 ? meta.current_page - 1 : meta.current_page;
        await fetchLinks(page);
    } catch {
        failure.value = 'Не удалось удалить ссылку. Обновите страницу и повторите.';
    }
}

async function signOut() {
    await logout();
    router.push({ name: 'login' });
}
</script>
