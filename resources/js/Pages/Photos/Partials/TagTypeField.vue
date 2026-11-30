<script setup>
import {computed, nextTick, ref} from 'vue';
import {
    Combobox,
    ComboboxButton,
    ComboboxInput,
    ComboboxLabel,
    ComboboxOption,
    ComboboxOptions,
} from '@headlessui/vue';

const props = defineProps({
    label: String,
    options: {
        type: Array,
        default: () => [],
    },
    selected: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['add', 'remove']);

const maxVisibleOptions = 100;

const query = ref('');
const selection = ref(null);
const row = ref(null);
const input = ref(null);
const button = ref(null);

const normalize = value => value.toLowerCase().replace(/\s+/g, '');

const normalizedOptions = computed(() => props.options.map(option => ({
    option,
    normalized: normalize(option.name),
})));

const matchingOptions = computed(() => {
    const normalizedQuery = normalize(query.value);

    if (normalizedQuery === '') {
        return props.options;
    }

    return normalizedOptions.value
        .filter(({normalized}) => normalized.includes(normalizedQuery))
        .sort((a, b) => a.normalized.indexOf(normalizedQuery) - b.normalized.indexOf(normalizedQuery))
        .map(({option}) => option);
});

const visibleOptions = computed(() => matchingOptions.value.slice(0, maxVisibleOptions));

const selectedIds = computed(() => new Set(props.selected.map(tag => tag.id)));

const isTouchScreen = () => window.matchMedia('(pointer: coarse)').matches;

const focusInput = () => {
    input.value.$el.focus();
};

const openOptions = (event, isOpen) => {
    if (isOpen || event.target.closest('button')) {
        return;
    }

    focusInput();
    button.value.$el.click();
};

const revealOnTouchScreens = () => {
    if (isTouchScreen()) {
        row.value.scrollIntoView({block: 'start', behavior: 'smooth'});
    }
};

const toggle = tag => {
    if (! tag) {
        return;
    }

    emit(selectedIds.value.has(tag.id) ? 'remove' : 'add', tag);

    nextTick(() => {
        selection.value = null;
        query.value = '';

        if (isTouchScreen()) {
            input.value.$el.blur();
        }
    });
};

const remove = (tag, event) => {
    emit('remove', tag);

    if (event.detail === 0) {
        focusInput();
    }
};
</script>

<template>
    <Combobox
        as="div"
        class="group relative"
        v-model="selection"
        by="id"
        nullable
        v-slot="{ open }"
        @update:modelValue="toggle"
    >
        <div
            ref="row"
            class="flex min-h-10 scroll-mt-4 cursor-pointer items-start gap-2 py-1.5 pl-3 pr-8 hover:bg-gray-50 group-first:rounded-t-md group-last:rounded-b-md group-focus-within:ring-2 group-focus-within:ring-inset group-focus-within:ring-indigo-500 dark:hover:bg-gray-800"
            @click="openOptions($event, open)"
        >
            <ComboboxLabel class="pointer-events-none w-14 shrink-0 py-1 text-sm leading-5 text-gray-500 dark:text-gray-400">
                {{ label }}
            </ComboboxLabel>

            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-1.5">
                <span
                    v-for="tag in selected"
                    :key="tag.id"
                    class="inline-flex min-w-0 max-w-full items-start rounded bg-gray-100 text-sm leading-5 text-gray-900 dark:bg-gray-700 dark:text-gray-100"
                >
                    <span class="py-0.5 pl-2 [overflow-wrap:anywhere]">{{ tag.name }}</span>
                    <button
                        type="button"
                        class="flex size-6 shrink-0 items-center justify-center rounded text-gray-500 hover:bg-gray-200 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-gray-400 dark:hover:bg-gray-600 dark:hover:text-white"
                        @click="remove(tag, $event)"
                    >
                        <span class="sr-only">Remove {{ tag.name }}</span>
                        <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/>
                        </svg>
                    </button>
                </span>
            </div>

            <ComboboxButton
                ref="button"
                class="absolute right-0 top-0 flex h-10 w-8 items-center justify-center text-gray-400"
            >
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 3a.75.75 0 01.55.24l3.25 3.5a.75.75 0 11-1.1 1.02L10 4.852 7.3 7.76a.75.75 0 01-1.1-1.02l3.25-3.5A.75.75 0 0110 3zm-3.76 9.2a.75.75 0 011.06.04l2.7 2.908 2.7-2.908a.75.75 0 111.1 1.02l-3.25 3.5a.75.75 0 01-1.1 0l-3.25-3.5a.75.75 0 01.04-1.06z" clip-rule="evenodd" />
                </svg>
            </ComboboxButton>
        </div>

        <div
            class="absolute inset-x-0 top-full z-20 mt-1 overflow-hidden rounded-md bg-white shadow-lg ring-1 ring-black/5 dark:bg-gray-700 dark:ring-white/10"
            :class="{'pointer-events-none opacity-0': ! open}"
            @keydown.tab.capture.stop
        >
            <ComboboxInput
                ref="input"
                class="block w-full border-0 border-b border-gray-200 bg-transparent px-3 py-2 text-base text-gray-900 placeholder:text-gray-400 focus:border-gray-200 focus:ring-0 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-400 dark:focus:border-gray-600 sm:text-sm"
                placeholder="Search…"
                :displayValue="tag => tag?.name"
                autocomplete="off"
                @change="query = $event.target.value"
                @focus="revealOnTouchScreens"
            />

            <ComboboxOptions
                class="max-h-60 overflow-auto py-1 text-base focus:outline-none sm:text-sm"
                tabindex="-1"
            >
                <div v-if="visibleOptions.length === 0" class="px-3 py-2 text-gray-500 dark:text-gray-300">
                    Nothing found.
                </div>

                <ComboboxOption
                    v-for="option in visibleOptions"
                    :key="option.id"
                    :value="option"
                    as="template"
                    v-slot="{ active }"
                >
                    <li
                        class="relative cursor-default select-none py-2.5 pl-9 pr-3 [overflow-wrap:anywhere] sm:py-2"
                        :class="active ? 'bg-indigo-600 text-white' : 'text-gray-900 dark:text-gray-100'"
                    >
                        <span :class="{'font-semibold': selectedIds.has(option.id)}">{{ option.name }}</span>
                        <span
                            v-if="selectedIds.has(option.id)"
                            class="absolute inset-y-0 left-0 flex items-center pl-3"
                            :class="active ? 'text-white' : 'text-indigo-600 dark:text-indigo-300'"
                        >
                            <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                            </svg>
                            <span class="sr-only">Added</span>
                        </span>
                    </li>
                </ComboboxOption>

                <div
                    v-if="matchingOptions.length > visibleOptions.length"
                    class="px-3 py-2 text-xs text-gray-500 dark:text-gray-300"
                >
                    Showing {{ visibleOptions.length }} of {{ matchingOptions.length }}. Type to narrow down.
                </div>
            </ComboboxOptions>
        </div>
    </Combobox>
</template>
