<script setup>
import {computed} from "vue";
import TagTypeField from "@/Pages/Photos/Partials/TagTypeField.vue";

const props = defineProps({
    tags: Object,
    itemTags: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['add-tags', 'remove-tag']);

const tagTypes = [
    {slug: 'material', label: 'Material'},
    {slug: 'brand', label: 'Brand'},
    {slug: 'content', label: 'Content'},
    {slug: 'size', label: 'Size'},
    {slug: 'state', label: 'State'},
    {slug: 'event', label: 'Event'},
];

const slugByTagTypeId = computed(() => Object.fromEntries(
    Object.entries(props.tags).map(([slug, tags]) => [tags[0]?.tag_type_id, slug])
));

const itemTagsByType = computed(() => Object.fromEntries(tagTypes.map(type => [
    type.slug,
    props.itemTags.filter(tag => slugByTagTypeId.value[tag.tag_type_id] === type.slug),
])));
</script>

<template>
    <div class="divide-y divide-gray-200 rounded-md border border-gray-300 bg-white shadow-sm dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-900">
        <TagTypeField
            v-for="type in tagTypes"
            :key="type.slug"
            :label="type.label"
            :options="tags[type.slug] ?? []"
            :selected="itemTagsByType[type.slug]"
            @add="tag => emit('add-tags', [tag.id])"
            @remove="tag => emit('remove-tag', tag.id)"
        />
    </div>
</template>
