<script setup>
import { ref } from 'vue'
import BooksForm from '../Components/forms/BooksForm.vue';
import BuscarLibro from './Books/BuscarLibro.vue'

const seleccionado = ref("buscar")
const successMessage = ref('')
const props = defineProps({
    books: Object,
    filters: Object,
    authors: Array,
    categories: Array,
    publishers: Array,

})
function onBookCreated(message) {
    successMessage.value = message ?? 'Operación exitosa'
    setTimeout(() => successMessage.value = '', 3000) // desaparece solo
}
</script>

<template>
    <!-- Alerta de éxito -->
<Transition name="fade">
    <div
        v-if="successMessage"
        class="bg-green-100 border border-green-300 text-green-800 text-sm px-4 py-3 rounded mb-4"
    >
        ✓ {{ successMessage }}
    </div>
</Transition>

<div class="bg-white px-4 py-4 rounded-2xl">

    <h1 class="text-center text-2xl">
        Administración de libros
    </h1>

    <div class="flex gap-2 mt-4">

        <button
            class="border bg-blue-500 text-white rounded px-2 py-1 "
            @click="seleccionado = 'nuevo'"
        >
            Nuevo Libro
        </button>

        <button
            class="border bg-blue-500 text-white rounded px-2 py-1"
            @click="seleccionado = 'buscar'"
        >
            Buscar Libro
        </button>

    </div>

</div>

<div class="bg-white px-4 py-4 rounded-2xl mt-4">

   <BooksForm
    v-if="seleccionado === 'nuevo'"
    :authors="authors"
    :categories="categories"
    :publishers="publishers"
    @success="onBookCreated"
/>

    <BuscarLibro
        v-if="seleccionado === 'buscar'"
        :books="books"
        :filters="filters"
        :authors="authors"
        :categories="categories"
        :publishers="publishers"
        
    />

</div>

</template>
<style>
    .fade-enter-active, .fade-leave-active { transition: opacity 0.4s ease; }
    .fade-enter-from, .fade-leave-to       { opacity: 0; }
</style>