<script setup>

import { ref, watch, computed  } from 'vue'
import { router, useForm, usePage  } from '@inertiajs/vue3'
import Create from './Create.vue'

const seleccionado = ref('listar')
const flash = computed(() => usePage().props.flash)

const props = defineProps({
    copies: Object,
    books: Array,
    filters: Object,
})

const search = ref(props.filters?.search ?? '')

watch(search, (val) => {
    router.get('/copies', { search: val }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
})

function eliminar(id){

    if(confirm('Eliminar copia?')){
        router.delete(`/copies/${id}`)
    }

}

/* ---------- MODAL EDITAR ---------- */

const showEdit = ref(false)

const form = useForm({
    id: null,
    status: ''
})

function abrirEditar(copy){

    form.id = copy.id
    form.status = copy.status
    showEdit.value = true

}

function actualizar(){

    form.put(`/copies/${form.id}`,{
        onSuccess: () => {
            showEdit.value = false
        }
    })

}

</script>

<template>

<div class="bg-white px-4 py-4 rounded-2xl">

<h1 class="text-center text-2xl">
Administración de Copias
</h1>

<div class="flex gap-2 mt-4">

<button
class="border bg-blue-500 text-white rounded px-2 py-1"
@click="seleccionado = 'nuevo'"
>
Nueva Copia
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

<Create
v-if="seleccionado === 'nuevo'"
:books="books"
/>

<div v-if="seleccionado === 'listar'">
<div class="mb-4">
    <input
        v-model="search"
        type="text"
        placeholder="Buscar por titulo o codigo…"
        class="w-full max-w-sm border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
    />
</div>

<table class="w-full mt-4 text-sm">

<thead>
<tr class="border-b">
<th class="p-2 text-left">Código</th>
<th class="p-2 text-left">Libro</th>
<th class="p-2 text-left">Estado</th>
<th class="p-2 text-left">Acciones</th>
</tr>
</thead>

<tbody>

<tr
v-for="copy in copies.data"
:key="copy.id"
class="border-b"
>

<td class="p-2">
{{ copy.code }}
</td>

<td class="p-2">
{{ copy.book.title }}
</td>

<td class="p-2">
{{ copy.status }}
</td>

<td class="p-2 flex gap-2">

<button
class="bg-yellow-500 text-white px-2 py-1 rounded text-xs"
@click="abrirEditar(copy)"
>
Editar
</button>

<button
class="bg-red-500 text-white px-2 py-1 rounded text-xs"
@click="eliminar(copy.id)"
>
Eliminar
</button>

</td>

</tr>

</tbody>

</table>
<!-- Paginación -->
<div v-if="copies.last_page > 1" class="flex items-center justify-between mt-4 text-sm text-gray-600">
    <span>
        Mostrando {{ copies.from }}–{{ copies.to }} de {{ copies.total }} miembros
    </span>
    <div class="flex gap-1">
        <template v-for="link in copies.links" :key="link.label">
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

</div>

</div>

<!-- MODAL EDITAR -->

<div
v-if="showEdit"
class="fixed inset-0 bg-black/40 flex items-center justify-center"
>

<div class="bg-white rounded-xl p-6 w-96">

<h2 class="text-lg font-semibold mb-4">
Editar estado de copia
</h2>

<form @submit.prevent="actualizar">

<select
v-model="form.status"
class="w-full border px-3 py-2 rounded mb-4"
>

<option value="available">Disponible</option>
<option value="loaned">Prestado</option>
<option value="lost">Perdido</option>
<option value="maintenance">Mantenimiento</option>

</select>

<div class="flex justify-end gap-2">

<button
type="button"
class="border px-3 py-1 rounded"
@click="showEdit=false"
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
        class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg text-white text-sm"
        :class="flash?.error ? 'bg-red-600' : 'bg-green-600'"
    >
        <span>{{ flash?.error ? '❌' : '✅' }}</span>
        <p>{{ flash?.error ?? flash?.success }}</p>
    </div>
</Transition>

</template>