<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps<{
    href: string
    label: string
    icon: string
    collapsed: boolean
}>()

const page = usePage()

const isActive = computed(() => {
    return page.url.startsWith(props.href)
})
</script>

<template>

<Link
    :href="href"
    class="flex items-center gap-3 px-4 py-3 text-sm transition-colors"
    :class="[
        isActive
            ? 'bg-gray-800 text-white'
            : 'text-gray-300 hover:bg-gray-800 hover:text-white'
    ]"
>

    <span class="text-lg">
        {{ icon }}
    </span>

    <span v-if="!collapsed">
        {{ label }}
    </span>

</Link>

</template>