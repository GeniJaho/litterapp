<script>
let turnstileScript = null;

const loadTurnstile = () => {
    turnstileScript ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.onload = () => resolve(window.turnstile);
        script.onerror = () => {
            turnstileScript = null;
            script.remove();
            reject(new Error('Turnstile failed to load'));
        };
        document.head.appendChild(script);
    });

    return turnstileScript;
};
</script>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    modelValue: String,
    siteKey: String,
});

const emit = defineEmits(['update:modelValue']);

const container = ref(null);
const failedToLoad = ref(false);
let widgetId = null;

onMounted(async () => {
    let turnstile;

    try {
        turnstile = await loadTurnstile();
    } catch {
        failedToLoad.value = true;
        return;
    }

    if (! container.value) {
        return;
    }

    widgetId = turnstile.render(container.value, {
        sitekey: props.siteKey,
        size: 'flexible',
        theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
        callback: (token) => emit('update:modelValue', token),
        'expired-callback': () => emit('update:modelValue', ''),
        'error-callback': () => emit('update:modelValue', ''),
    });
});

onBeforeUnmount(() => {
    if (widgetId !== null) {
        window.turnstile.remove(widgetId);
    }
});

const reset = () => {
    emit('update:modelValue', '');

    if (widgetId !== null) {
        window.turnstile.reset(widgetId);
    }
};

defineExpose({ reset });
</script>

<template>
    <div>
        <div ref="container"></div>
        <InputError
            :message="failedToLoad ? 'The security check could not load. Turn off content blockers for this site and reload the page.' : ''"
        />
    </div>
</template>
