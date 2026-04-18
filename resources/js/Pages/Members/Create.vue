<script setup>
import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

const success = ref(false)

const form = useForm({
    name:     '',
    document: '',
    email:    '',
    phone:    '',
    address:  '',
})

function submit() {
    success.value = false

    form.post('/members', {
        onSuccess: () => {
            form.reset()
            success.value = true
            setTimeout(() => { success.value = false }, 4000)
        },
    })
}
</script>

<template>
<form @submit.prevent="submit" class="grid grid-cols-1 max-w-sm gap-4">

    <h1 class="text-2xl font-semibold text-gray-800">Registrar Miembro</h1>

    <!-- ✅ Éxito -->
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="opacity-0 -translate-y-1"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="success"
            class="flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 px-3 py-2 rounded-lg text-sm"
        >
            <span>✓</span>
            <span>Miembro registrado correctamente</span>
        </div>
    </Transition>

    <!-- nombre -->
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
            Nombre completo
        </label>
        <input
            v-model="form.name"
            type="text"
            placeholder="Ej: Juan García"
            class="border rounded-lg px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-blue-300 transition"
            :class="form.errors.name ? 'border-red-400 bg-red-50' : 'border-gray-300'"
        />
        <p v-if="form.errors.name" class="text-red-500 text-xs mt-1">
            {{ form.errors.name }}
        </p>
    </div>

    <!-- documento -->
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
            Documento
        </label>
        <input
            v-model="form.document"
            type="text"
            placeholder="Ej: 1234567890"
            class="border rounded-lg px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-blue-300 transition"
            :class="form.errors.document ? 'border-red-400 bg-red-50' : 'border-gray-300'"
        />
        <p v-if="form.errors.document" class="text-red-500 text-xs mt-1">
            {{ form.errors.document }}
        </p>
    </div>

    <!-- email -->
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
            Correo electrónico
        </label>
        <input
            v-model="form.email"
            type="email"
            placeholder="Ej: juan@correo.com"
            class="border rounded-lg px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-blue-300 transition"
            :class="form.errors.email ? 'border-red-400 bg-red-50' : 'border-gray-300'"
        />
        <p v-if="form.errors.email" class="text-red-500 text-xs mt-1">
            {{ form.errors.email }}
        </p>
    </div>

    <!-- teléfono -->
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
            Teléfono
        </label>
        <input
            v-model="form.phone"
            type="tel"
            placeholder="Ej: 3001234567"
            class="border rounded-lg px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-blue-300 transition"
            :class="form.errors.phone ? 'border-red-400 bg-red-50' : 'border-gray-300'"
        />
        <p v-if="form.errors.phone" class="text-red-500 text-xs mt-1">
            {{ form.errors.phone }}
        </p>
    </div>

    <!-- dirección -->
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
            Dirección
        </label>
        <input
            v-model="form.address"
            type="text"
            placeholder="Ej: Calle 123 # 45-67"
            class="border rounded-lg px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-blue-300 transition"
            :class="form.errors.address ? 'border-red-400 bg-red-50' : 'border-gray-300'"
        />
        <p v-if="form.errors.address" class="text-red-500 text-xs mt-1">
            {{ form.errors.address }}
        </p>
    </div>

    <!-- submit -->
    <button
        type="submit"
        class="flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-medium px-4 py-2 rounded-lg transition-colors"
        :disabled="form.processing"
    >
        <!-- spinner -->
        <svg
            v-if="form.processing"
            class="animate-spin h-4 w-4 text-white"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>

        {{ form.processing ? 'Guardando...' : 'Guardar miembro' }}
    </button>

</form>
</template>