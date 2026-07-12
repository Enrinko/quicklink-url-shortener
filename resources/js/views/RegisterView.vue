<template>
    <main class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center"><BrandMark /></div>

            <form class="bg-surface border-line rounded-xl border p-6" novalidate @submit.prevent="submit">
                <div class="hairline -mx-6 -mt-6 mb-6 rounded-t-xl"></div>
                <h1 class="mb-6 text-xl font-semibold">Регистрация</h1>

                <label class="text-muted mb-1 block text-sm" for="name">Имя</label>
                <input
                    id="name"
                    v-model.trim="form.name"
                    type="text"
                    autocomplete="name"
                    required
                    class="border-line bg-surface-2 focus:border-accent w-full rounded-lg border px-3 py-2 outline-none"
                />
                <FieldError :message="errors.name?.[0]" />

                <label class="text-muted mt-4 mb-1 block text-sm" for="email">Email</label>
                <input
                    id="email"
                    v-model.trim="form.email"
                    type="email"
                    autocomplete="email"
                    required
                    class="border-line bg-surface-2 focus:border-accent w-full rounded-lg border px-3 py-2 outline-none"
                />
                <FieldError :message="errors.email?.[0]" />

                <label class="text-muted mt-4 mb-1 block text-sm" for="password">Пароль (не короче 8 символов)</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    required
                    minlength="8"
                    class="border-line bg-surface-2 focus:border-accent w-full rounded-lg border px-3 py-2 outline-none"
                />
                <FieldError :message="errors.password?.[0]" />

                <p v-if="failure" class="text-danger mt-4 text-sm">{{ failure }}</p>

                <button
                    type="submit"
                    :disabled="busy"
                    class="bg-accent mt-6 w-full rounded-lg py-2.5 font-semibold text-white transition hover:brightness-110 disabled:opacity-60"
                >
                    {{ busy ? 'Создаём аккаунт…' : 'Создать аккаунт' }}
                </button>
            </form>

            <p class="text-muted mt-4 text-center text-sm">
                Уже есть аккаунт?
                <router-link class="text-accent-2 hover:underline" :to="{ name: 'login' }">Войти</router-link>
            </p>
        </div>
    </main>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { register } from '../auth';
import BrandMark from '../components/BrandMark.vue';
import FieldError from '../components/FieldError.vue';

const router = useRouter();
const form = reactive({ name: '', email: '', password: '' });
const errors = ref({});
const failure = ref('');
const busy = ref(false);

async function submit() {
    busy.value = true;
    errors.value = {};
    failure.value = '';

    try {
        await register(form);
        router.push({ name: 'dashboard' });
    } catch (error) {
        if (error.status === 422) {
            errors.value = error.errors;
        } else if (error.status === 429) {
            failure.value = 'Слишком много попыток. Подождите минуту и повторите.';
        } else {
            failure.value = 'Не удалось создать аккаунт. Повторите попытку.';
        }
    } finally {
        busy.value = false;
    }
}
</script>
