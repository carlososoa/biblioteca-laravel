<script setup lang="ts">
import { ref } from 'vue'
import Sidebar from '@/Components/Sidebar.vue'

const sidebarCollapsed = ref(false)

const toggleSidebar = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value
}
</script>

<template>
<div class="flex h-screen bg-gray-100">

    <Sidebar
        :collapsed="sidebarCollapsed"
    />

    <div class="flex flex-col flex-1 overflow-hidden">

        <header class="bg-white shadow-sm">
            <div class="flex items-center justify-between px-6 py-4">

                <button
                    @click="toggleSidebar"
                    class="text-gray-600 hover:text-gray-900"
                >
                    ☰
                </button>

                <h1 class="font-semibold text-lg">
                    
                </h1>

                <div class="text-sm text-gray-500">
                    Panel administrativo
                </div>

            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-6">
            <slot />
        </main>

    </div>

</div>
</template>