<script setup>
import { ref , watch, computed } from 'vue'
import { useForm, router, usePage  } from '@inertiajs/vue3'
import Create from './Create.vue'

const seleccionado = ref('listar')
const flash = computed(() => usePage().props.flash)

const props = defineProps({
    members: Object,
    filters: Object,
})

const search = ref(props.filters?.search ?? '')

function eliminar(id) {
    if (confirm('¿Eliminar este miembro? Esta acción no se puede deshacer.')) {
        router.delete(`/members/${id}`, { preserveScroll: true })
    }
}

watch(search, (val) => {
    router.get('/members', { search: val }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
})

/* ---------- MODAL EDITAR ---------- */

const showEdit = ref(false)

const form = useForm({
    id:       null,
    name:     '',
    document: '',
    email:    '',
    phone:    '',
    address:  '',
})

function abrirEditar(member) {
    form.clearErrors()
    form.id       = member.id
    form.name     = member.name
    form.document = member.document
    form.email    = member.email
    form.phone    = member.phone
    form.address  = member.address
    showEdit.value = true
}

function cerrarModal() {
    showEdit.value = false
    form.clearErrors()
}

function actualizar() {
    form.put(`/members/${form.id}`, {
        onSuccess: () => cerrarModal(),
    })
}
</script>

<template>
<div class="bg-white px-4 py-4 rounded-2xl">

    <h1 class="text-center text-2xl font-semibold text-gray-800">
        Administración de Miembros
    </h1>

    <div class="flex gap-2 mt-4">
        <button
            class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors"
            :class="seleccionado === 'nuevo'
                ? 'bg-blue-600 text-white'
                : 'border border-gray-300 text-gray-600 hover:bg-gray-50'"
            @click="seleccionado = 'nuevo'"
        >
            + Nuevo Miembro
        </button>
        <button
            class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors"
            :class="seleccionado === 'listar'
                ? 'bg-blue-600 text-white'
                : 'border border-gray-300 text-gray-600 hover:bg-gray-50'"
            @click="seleccionado = 'listar'"
        >
            Listar miembros
        </button>
    </div>
</div>

<div class="bg-white px-4 py-4 rounded-2xl mt-4">

    <Create v-if="seleccionado === 'nuevo'" />

    <div v-if="seleccionado === 'listar'">
        <div class="mb-4">
            <input
                v-model="search"
                type="text"
                placeholder="Buscar por nombre o documento…"
                class="w-full max-w-sm border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
        </div>

        <div v-if="members.data.length === 0" class="text-gray-400 text-sm py-6 text-center">
            No hay miembros registrados.
        </div>        

        <table v-else class="w-full mt-2 text-sm">
            <thead>
                <tr class="border-b text-gray-600">
                    <th class="p-2 text-left font-medium">Nombre</th>
                    <th class="p-2 text-left font-medium">Documento</th>
                    <th class="p-2 text-left font-medium">Teléfono</th>
                    <th class="p-2 text-left font-medium w-32">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="member in members.data"
                    :key="member.id"
                    class="border-b hover:bg-gray-50 transition-colors"
                >
                    <td class="p-2">{{ member.name }}</td>
                    <td class="p-2 text-gray-600">{{ member.document }}</td>
                    <td class="p-2 text-gray-600">{{ member.phone }}</td>
                    <td class="p-2">
                        <div class="flex gap-2">
                            <button
                                class="bg-yellow-500 hover:bg-yellow-600 text-white px-2 py-1 rounded text-xs transition-colors"
                                @click="abrirEditar(member)"
                            >
                                Editar
                            </button>
                            <button
                                class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-xs transition-colors"
                                @click="eliminar(member.id)"
                            >
                                Eliminar
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        <!-- Paginación -->
        <div v-if="members.last_page > 1" class="flex items-center justify-between mt-4 text-sm text-gray-600">
            <span>
                Mostrando {{ members.from }}–{{ members.to }} de {{ members.total }} miembros
            </span>
            <div class="flex gap-1">
                <template v-for="link in members.links" :key="link.label">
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
<Teleport to="body">
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="showEdit"
            class="fixed inset-0 z-50 flex items-center justify-center"
        >
            <!-- backdrop -->
            <div class="absolute inset-0 bg-black/50" @click="cerrarModal" />

            <!-- panel -->
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
            >
                <div
                    v-if="showEdit"
                    class="relative z-10 bg-white rounded-xl shadow-xl w-full max-w-md p-6"
                >
                    <!-- cabecera -->
                    <div class="flex items-center justify-between mb-5">
                        <h2 class="text-lg font-semibold text-gray-800">Editar Miembro</h2>
                        <button
                            type="button"
                            @click="cerrarModal"
                            class="text-gray-400 hover:text-gray-600 text-xl leading-none"
                        >
                            &times;
                        </button>
                    </div>

                    <form @submit.prevent="actualizar" class="grid gap-4">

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

                        <!-- acciones -->
                        <div class="flex justify-end gap-2 pt-1">
                            <button
                                type="button"
                                @click="cerrarModal"
                                class="border border-gray-300 text-gray-600 hover:bg-gray-50 px-4 py-2 rounded-lg text-sm transition-colors"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-medium px-4 py-2 rounded-lg text-sm transition-colors"
                                :disabled="form.processing"
                            >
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
                                {{ form.processing ? 'Guardando...' : 'Guardar cambios' }}
                            </button>
                        </div>

                    </form>
                </div>
            </Transition>
        </div>
    </Transition>
</Teleport>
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