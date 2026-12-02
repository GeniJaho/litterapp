<script setup>
import {computed, ref} from "vue";
import IconPrimaryButton from "@/Components/IconPrimaryButton.vue";
import ToggleInput from "@/Components/ToggleInput.vue";
import IconDangerButton from "@/Components/IconDangerButton.vue";
import TextInput from "@/Components/TextInput.vue";
import ItemTagFields from "@/Pages/Photos/Partials/ItemTagFields.vue";

const props = defineProps({
    propItem: Object,
    tags: Object,
});

const item = ref(props.propItem);

const itemTags = computed(() => {
    return item.value.tag_ids.map(function (tagId) {
        for (const tags of Object.values(props.tags)) {
            const tag = tags.find(tag => tag.id === tagId);
            if (tag) {
                return tag;
            }
        }
    });
});

const addTagsToItem = (tagIds) => {
    item.value.tag_ids = [...new Set([...item.value.tag_ids, ...tagIds])];

    emit('change', item.value);
};

const removeTagFromItem = (tagId) => {
    item.value.tag_ids = item.value.tag_ids.filter(itemTag => itemTag !== tagId);
    emit('change', item.value);
};

const emit = defineEmits([
    'change',
    'copy-item',
    'remove-item',
]);

const change = () => {
    emit('change', item.value);
};

const copyItem = () => {
    emit('copy-item', item.value);
};
</script>

<template>
    <li class="col-span-1 flex flex-col divide-y divide-gray-200 dark:divide-gray-700 rounded-lg bg-white dark:bg-gray-800 shadow">
        <div class="flex-1 p-4">
            <div class="flex items-start justify-between gap-3">
                <h3 class="min-w-0 text-lg font-bold text-gray-900 [overflow-wrap:anywhere] dark:text-gray-100">
                    {{ item.quantity }}
                    <template v-for="(part, index) in item.name.split('/')" :key="index"><template v-if="index">/<wbr></template>{{ part }}</template>
                </h3>
                <div class="flex shrink-0 gap-2">
                    <IconPrimaryButton
                        type="button"
                        @click="copyItem"
                    >
                        <span class="sr-only">Copy item</span>
                        <i class="far fa-fw fa-copy text-xs" aria-hidden="true"></i>
                    </IconPrimaryButton>
                    <IconDangerButton
                        type="button"
                        @click="$emit('remove-item', item.key)"
                    >
                        <span class="sr-only">Remove item</span>
                        <i class="fas fa-fw fa-trash-alt text-xs" aria-hidden="true"></i>
                    </IconDangerButton>
                </div>
            </div>

            <ItemTagFields
                class="mt-4"
                :tags="tags"
                :item-tags="itemTags"
                @add-tags="addTagsToItem"
                @remove-tag="removeTagFromItem"
            />
        </div>
        <div class="grid grid-cols-2 gap-3 p-4">
            <div class="flex items-center gap-2">
                <TextInput
                    :id="`quantity-${item.key}`"
                    type="number"
                    v-model="item.quantity"
                    class="w-14 px-2"
                    required
                    min="1"
                    max="1000"
                    @input="change"
                />
                <label :for="`quantity-${item.key}`" class="block font-medium text-sm text-gray-900 dark:text-gray-100">
                    Quantity
                </label>
            </div>

            <ToggleInput
                v-model="item.picked_up"
                @update:modelValue="change"
            >
                <template #label><span class="whitespace-nowrap">Picked Up</span></template>
            </ToggleInput>
            <ToggleInput
                v-model="item.recycled"
                @update:modelValue="change"
            >
                <template #label>Recycled</template>
            </ToggleInput>
            <ToggleInput
                v-model="item.deposit"
                @update:modelValue="change"
            >
                <template #label>Deposit</template>
            </ToggleInput>
        </div>
    </li>
</template>
