<script setup>
import { ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const props = defineProps({
    fines:   Object,
    filters: Object,
})

// ─── Búsqueda ────────────────────────────────────────────────────────────────
const search = ref(props.filters?.search ?? '')

let searchTimer = null
watch(search, (val) => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
        router.get('/fines', { search: val }, {
            preserveState:  true,
            preserveScroll: true,
            replace:        true,
        })
    }, 350)
})

// ─── Mensaje de éxito ────────────────────────────────────────────────────────
const page           = usePage()
const successMessage = ref(page.props.flash?.success ?? '')

watch(() => page.props.flash?.success, (val) => {
    if (val) {
        successMessage.value = val
        setTimeout(() => successMessage.value = '', 4000)
    }
})

// ─── Modal pagar multa ───────────────────────────────────────────────────────
const showModal     = ref(false)
const selectedFine  = ref(null)
const paying        = ref(false)

function openModal(fine) {
    selectedFine.value = fine
    showModal.value    = true
}

function closeModal() {
    showModal.value    = false
    selectedFine.value = null
}

function confirmPayment() {
    paying.value = true
    router.patch(`/fines/${selectedFine.value.id}/mark-as-paid`, {}, {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onFinish:  () => paying.value = false,
    })
}
</script>

<template>
    <!-- ── Encabezado ────────────────────────────────────────────────────── -->
    <div class="bg-white px-6 py-5 rounded-2xl shadow-sm">
        <h1 class="text-center text-2xl font-semibold text-gray-800">
            Gestión de Multas
        </h1>
    </div>

    <!-- ── Mensaje éxito ─────────────────────────────────────────────────── -->
    <Transition name="slide-down">
        <div
            v-if="successMessage"
            class="flex items-center gap-3 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl text-sm mt-4"
        >
            <svg class="w-5 h-5 shrink-0 text-green-500" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ successMessage }}
        </div>
    </Transition>

    <!-- ── Tabla ─────────────────────────────────────────────────────────── -->
    <div class="bg-white px-6 py-5 rounded-2xl shadow-sm mt-4">

        <!-- Buscador -->
        <div class="mb-4">
            <input
                v-model="search"
                type="text"
                placeholder="Buscar por nombre o documento del miembro…"
                class="w-full max-w-sm border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
        </div>

        <div v-if="fines.data.length === 0" class="text-sm text-gray-400 py-6 text-center">
            No hay multas pendientes.
        </div>

        <table v-else class="w-full text-sm border-separate border-spacing-y-1">
            <thead>
                <tr class="text-left text-xs text-gray-500 uppercase tracking-wide">
                    <th class="px-3 py-2">Miembro</th>
                    <th class="px-3 py-2">Libro / Copia</th>
                    <th class="px-3 py-2">Días de retraso</th>
                    <th class="px-3 py-2">Monto</th>
                    <th class="px-3 py-2">Fecha generada</th>
                    <th class="px-3 py-2">Acción</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="fine in fines.data"
                    :key="fine.id"
                    class="bg-red-50 rounded-lg"
                >
                    <td class="px-3 py-2.5 rounded-l-lg">
                        <p class="font-medium text-gray-800">{{ fine.loan.member.name }}</p>
                        <p class="text-xs text-gray-400">{{ fine.loan.member.document }}</p>
                    </td>
                    <td class="px-3 py-2.5">
                        <p class="text-gray-700">{{ fine.loan.copy.book.title }}</p>
                        <p class="text-xs font-mono text-gray-400">{{ fine.loan.copy.code }}</p>
                    </td>
                    <td class="px-3 py-2.5">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                            {{ Math.round(fine.amount / 1000) }} día(s)
                        </span>
                    </td>
                    <td class="px-3 py-2.5 font-semibold text-red-700">
                        ${{ Number(fine.amount).toLocaleString() }}
                    </td>
                    <td class="px-3 py-2.5 text-gray-500">
                        {{ new Date(fine.created_at).toLocaleDateString('es-CO') }}
                    </td>
                    <td class="px-3 py-2.5 rounded-r-lg">
                        <button
                            class="px-3 py-1 bg-green-600 hover:bg-green-700 text-white text-xs font-medium rounded-lg transition-colors"
                            @click="openModal(fine)"
                        >
                            Marcar pagada
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Paginación -->
        <div v-if="fines.last_page > 1" class="flex items-center justify-between mt-4 text-sm text-gray-600">
            <span>
                Mostrando {{ fines.from }}–{{ fines.to }} de {{ fines.total }} multas
            </span>
            <div class="flex gap-1">
                <template v-for="link in fines.links" :key="link.label">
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

    <!-- ── Modal confirmar pago ──────────────────────────────────────────── -->
    <Teleport to="body">
        <Transition name="fade">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm"
                @click.self="closeModal"
            >
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 p-6">

                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Confirmar pago</h2>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600 transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Resumen -->
                    <div class="bg-gray-50 rounded-xl p-4 space-y-2 text-sm mb-4">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Miembro</span>
                            <span class="font-medium text-gray-800">{{ selectedFine?.loan.member.name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Libro</span>
                            <span class="font-medium text-gray-800">{{ selectedFine?.loan.copy.book.title }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Monto</span>
                            <span class="font-bold text-red-600">${{ Number(selectedFine?.amount).toLocaleString() }}</span>
                        </div>
                    </div>

                    <p class="text-sm text-gray-600 mb-4">
                        ¿Confirmas que el miembro realizó el pago de esta multa?
                    </p>

                    <div class="flex justify-end gap-2">
                        <button
                            class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
                            @click="closeModal"
                        >
                            Cancelar
                        </button>
                        <button
                            class="px-4 py-2 text-sm font-medium bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors disabled:opacity-40"
                            :disabled="paying"
                            @click="confirmPayment"
                        >
                            <span v-if="paying">Procesando…</span>
                            <span v-else>Confirmar pago</span>
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from,
.fade-leave-to { opacity: 0; }
.slide-down-enter-active,
.slide-down-leave-active { transition: all 0.3s ease; }
.slide-down-enter-from,
.slide-down-leave-to { opacity: 0; transform: translateY(-8px); }
</style>