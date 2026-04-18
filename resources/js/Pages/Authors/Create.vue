<script setup>

import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

const success = ref(false)

const form = useForm({
    name: '',
    biography:''
})

function submit() {

    success.value = false

    form.post('/authors', {

        onSuccess: () => {

            form.reset()
            success.value = true

            setTimeout(() => {
                success.value = false
            }, 3000)

        }

    })
}

</script>


<template>

<form @submit.prevent="submit" class="grid grid-cols-1 max-w-xs gap-3">

    <h1 class="text-2xl">
        Llena los datos del autor
    </h1>

    <!-- mensaje éxito -->

    <div
        v-if="success"
        class="bg-green-100 text-green-700 px-3 py-2 rounded"
    >
        Autor creado correctamente
    </div>


    <div class="grid grid-cols-1">

        <label>Nombre</label>

        <input
            type="text"
            v-model="form.name"
            class="border px-2 py-2 mt-2 rounded"
        />

        <div
            v-if="form.errors.name"
            class="text-red-500 text-sm mt-1"
        >
            {{ form.errors.name }}
        </div>

    </div>
    <div class="grid grid-cols-1">

        <label>Biografia</label>

        <input
            type="text"
            v-model="form.biography"
            class="border px-2 py-2 mt-2 rounded"
        />

        <div
            v-if="form.errors.biography"
            class="text-red-500 text-sm mt-1"
        >
            {{ form.errors.biography }}
        </div>

    </div>

    <button
        class="bg-blue-500 text-white rounded px-3 py-2 mt-2 disabled:opacity-50"
        :disabled="form.processing"
    >
        <span v-if="form.processing">
            Guardando...
        </span>

        <span v-else>
            Guardar
        </span>
    </button>

</form>

</template>