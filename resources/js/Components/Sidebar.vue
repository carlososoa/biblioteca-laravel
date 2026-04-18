<script setup lang="ts">
import SidebarLink from './SidebarLink.vue'

defineProps<{
    collapsed: boolean
}>()
</script>

<template>

<aside
    :class="[
        'bg-gray-900 text-white transition-all duration-300',
        collapsed ? 'w-16' : 'w-64'
    ]"
>

    <div class="h-16 flex items-center justify-center border-b border-gray-800">

        <span v-if="!collapsed" class="font-bold text-lg">
            Library
        </span>

        <span v-else>
            📚
        </span>

    </div>

    <nav class="mt-4 flex flex-col">

        <SidebarLink
            href="/dashboard"
            icon="🏠"
            label="Dashboard"
            :collapsed="collapsed"
        />

        <SidebarLink
            href="/books"
            icon="📖"
            label="Libros"
            :collapsed="collapsed"
        />
        <SidebarLink
            href="/copies"
            icon="©️"
            label="Copias"
            :collapsed="collapsed"
        />

        <SidebarLink
            href="/authors"
            icon="✍️"
            label="Autores"
            :collapsed="collapsed"
        />

        <SidebarLink
            href="/categories"
            icon="🏷️"
            label="Categorías"
            :collapsed="collapsed"
        />
        <SidebarLink
            href="/publishers"
            icon="🏢"
            label="Editorial"
            :collapsed="collapsed"
        />

         <SidebarLink
            href="/availability"
            icon="🔍"
            label="Disponibilidad"
            :collapsed="collapsed"
        />

        <SidebarLink
            href="/loans"
            icon="🔄"
            label="Préstamos"
            :collapsed="collapsed"
        />

        <SidebarLink
            href="/members"
            icon="👤"
            label="Usuarios"
            :collapsed="collapsed"
        />
        <SidebarLink
            href="/fines"
            icon="🪙"
            label="Multas"
            :collapsed="collapsed"
        />

    </nav>

</aside>

</template>