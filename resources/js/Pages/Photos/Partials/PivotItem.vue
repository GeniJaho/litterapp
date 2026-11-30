<script setup>
import IconPrimaryButton from "@/Components/IconPrimaryButton.vue";
import ToggleInput from "@/Components/ToggleInput.vue";
import IconDangerButton from "@/Components/IconDangerButton.vue";
import TextInput from "@/Components/TextInput.vue";
import ItemTagFields from "@/Pages/Photos/Partials/ItemTagFields.vue";

defineProps({
    pivotItem: Object,
    tags: Object,
});

defineEmits([
    'add-tags-to-item',
    'remove-item',
    'remove-tag-from-item',
    'update-quantity',
    'toggle-picked-up',
    'toggle-recycled',
    'toggle-deposit',
    'copy-item',
]);
</script>

<template>
    <li class="col-span-1 flex flex-col divide-y divide-gray-200 dark:divide-gray-700 rounded-lg bg-white dark:bg-gray-800 shadow">
        <div class="flex-1 p-4">
            <div class="flex items-start justify-between gap-3">
                <h3 class="min-w-0 text-lg font-bold text-gray-900 [overflow-wrap:anywhere] dark:text-gray-100">
                    {{ pivotItem.quantity }}
                    <template v-for="(part, index) in pivotItem.item.name.split('/')" :key="index"><template v-if="index">/<wbr></template>{{ part }}</template>
                </h3>
                <div class="flex shrink-0 gap-2">
                    <IconPrimaryButton
                        type="button"
                        @click="$emit('copy-item', pivotItem.id)"
                    >
                        <span class="sr-only">Copy item</span>
                        <i class="far fa-fw fa-copy text-xs" aria-hidden="true"></i>
                    </IconPrimaryButton>
                    <IconDangerButton
                        type="button"
                        @click="$emit('remove-item', pivotItem.id)"
                    >
                        <span class="sr-only">Remove item</span>
                        <i class="fas fa-fw fa-trash-alt text-xs" aria-hidden="true"></i>
                    </IconDangerButton>
                </div>
            </div>

            <ItemTagFields
                class="mt-4"
                :tags="tags"
                :item-tags="pivotItem.tags"
                @add-tags="$emit('add-tags-to-item', pivotItem, $event)"
                @remove-tag="$emit('remove-tag-from-item', pivotItem, $event)"
            />
        </div>
        <div class="grid grid-cols-2 gap-3 p-4">
            <div class="flex items-center gap-2">
                <TextInput
                    :id="`quantity-${pivotItem.id}`"
                    type="number"
                    :model-value="pivotItem.quantity"
                    class="w-14 px-2"
                    required
                    min="1"
                    max="1000"
                    @input="$emit('update-quantity', pivotItem.id, $event.target.value)"
                />
                <label :for="`quantity-${pivotItem.id}`" class="block font-medium text-sm text-gray-900 dark:text-gray-100">
                    Quantity
                </label>
            </div>

            <ToggleInput
                v-model="pivotItem.picked_up"
                @update:modelValue="$emit('toggle-picked-up', pivotItem.id, pivotItem.picked_up)"
            >
                <template #label><span class="whitespace-nowrap">Picked Up</span></template>
            </ToggleInput>
            <ToggleInput
                v-model="pivotItem.recycled"
                @update:modelValue="$emit('toggle-recycled', pivotItem.id, pivotItem.recycled)"
            >
                <template #label>Recycled</template>
            </ToggleInput>
            <ToggleInput
                v-model="pivotItem.deposit"
                @update:modelValue="$emit('toggle-deposit', pivotItem.id, pivotItem.deposit)"
            >
                <template #label>Deposit</template>
            </ToggleInput>
        </div>
    </li>
</template>
