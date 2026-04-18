<script setup>

import { ref , watch, computed } from 'vue'
import { useForm, router, usePage } from '@inertiajs/vue3'
import Create from './Create.vue'

const seleccionado = ref('listar')
const flash = computed(() => usePage().props.flash)

const props = defineProps({
    publishers: Object,
    filters: Object,
})

const search = ref(props.filters?.search ?? '')

watch(search, (val) => {
    router.get('/publishers', { search: val }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
})

function eliminar(id){
    if(confirm('Eliminar Editorial?')){
        router.delete(`/publishers/${id}`)
    }
}

/* ---------- MODAL EDITAR ---------- */

const showEdit = ref(false)

const form = useForm({
    id: null,
    name: '',

})

function abrirEditar(author){
    form.id = author.id
    form.name = author.name
    showEdit.value = true
}

function actualizar(){
    form.put(`/publishers/${form.id}`,{
        onSuccess: () => {
            showEdit.value = false
        }
    })
}

</script>

<template>

<div class="bg-white px-4 py-4 rounded-2xl">

    <h1 class="text-center text-2xl">
        Administración de Editoriales
    </h1>

    <div class="flex gap-2 mt-4">

        <button
            class="border bg-blue-500 text-white rounded px-2 py-1 "
            @click="seleccionado = 'nuevo'"
        >
            Nueva Editorial
        </button>

        <button
            class="border bg-blue-500 text-white rounded px-2 py-1"
            @click="seleccionado = 'listar'"
        >
            Listar
        </button>

    </div>

</div>

<div class="bg-white px-4 py-4 rounded-2xl mt-4">

    <Create v-if="seleccionado === 'nuevo'"/>

    <div v-if="seleccionado === 'listar'">
        <div class="mb-4">
            <input
                v-model="search"
                type="text"
                placeholder="Buscar por nombre…"
                class="w-full max-w-sm border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
        </div>

        <table class="w-full mt-4 text-sm">

    <thead>
        <tr class="border-b">
            <th class="text-left p-2">Nombre</th>
            <th class="text-left p-2">Acciones</th>
        </tr>
    </thead>

    <tbody>

        <tr
            v-for="publisher in publishers.data"
            :key="publisher.id"
            class="border-b"
        >

            <td class="p-2">
                {{ publisher.name }}
            </td>


            <td class="p-2 flex gap-2">

                <button
                    class="bg-yellow-500 text-white px-2 py-1 rounded text-xs"
                    @click="abrirEditar(publisher)"
                >
                    Editar
                </button>

                <button
                    class="bg-red-500 text-white px-2 py-1 rounded text-xs"
                    @click="eliminar(publisher.id)"
                >
                    Eliminar
                </button>

            </td>

        </tr>

    </tbody>

</table>
<!-- Paginación -->
<div v-if="publishers.last_page > 1" class="flex items-center justify-between mt-4 text-sm text-gray-600">
    <span>
        Mostrando {{ publishers.from }}–{{ publishers.to }} de {{ publishers.total }} miembros
    </span>
    <div class="flex gap-1">
        <template v-for="link in publishers.links" :key="link.label">
            <button
                v-if="link.url"
                class="px-3 py-1 rounded-lg border transition-colors"
                :class="link.active
                    ? 'bg-blue-600 text-white border-blue-600'
                    : 'border-gray-300 hover:bg-gray-50'"
                @click="router.get(link.url, { search }, { preserveScroll: true })"
                v-html="link.label"
            />
            <span
                v-else
                class="px-3 py-1 rounded-lg border border-gray-200 text-gray-300"
                v-html="link.label"
            />
        </template>
    </div>
</div>
<!-- MODAL EDITAR -->

<div
    v-if="showEdit"
    class="fixed inset-0 bg-black/40 flex items-center justify-center"
>

    <div class="bg-white rounded-xl p-6 w-96">

        <h2 class="text-lg font-semibold mb-4">
            Editar Editorial
        </h2>

        <form @submit.prevent="actualizar">

            <div class="mb-4">

                <label class="block mb-1">
                    Nombre
                </label>

                <input
                    v-model="form.name"
                    type="text"
                    class="w-full border px-3 py-2 rounded"
                />

                <div
                    v-if="form.errors.name"
                    class="text-red-500 text-sm mt-1"
                >
                    {{ form.errors.name }}
                </div>

            </div>

            <div class="flex justify-end gap-2">

                <button
                    type="button"
                    class="px-3 py-1 border rounded"
                    @click="showEdit = false"
                >
                    Cancelar
                </button>

                <button
                    class="bg-blue-500 text-white px-3 py-1 rounded"
                    :disabled="form.processing"
                >
                    Guardar
                </button>

            </div>

        </form>

    </div>

</div>



    </div>





</div>
<!-- Toast flash — pégalo al final del template -->
<Transition
    enter-active-class="transition ease-out duration-300"
    enter-from-class="opacity-0 translate-y-4"
    enter-to-class="opacity-100 translate-y-0"
    leave-active-class="transition ease-in duration-200"
    leave-from-class="opacity-100 translate-y-0"
    leave-to-class="opacity-0 translate-y-4"
>
    <div
        v-if="flash?.error || flash?.success"
        class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg text-white"
        :class="flash?.error ? 'bg-red-600' : 'bg-green-600'"
    >
        <span>{{ flash?.error ? '❌' : '✅' }}</span>
        <p class="text-sm">{{ flash?.error ?? flash?.success }}</p>
    </div>
</Transition>

</template>