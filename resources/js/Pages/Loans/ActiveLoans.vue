<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '@/composables/useApi'

const { getActiveLoans, returnLoan } = useApi()

// ─── Emits ───────────────────────────────────────────────────────────────────
const emit = defineEmits(['success', 'error'])

// ─── Préstamos activos ───────────────────────────────────────────────────────
const activeLoans  = ref([])
const loadingLoans = ref(false)

async function fetchActiveLoans() {
    loadingLoans.value = true
    try {
        activeLoans.value = await getActiveLoans()
    } finally {
        loadingLoans.value = false
    }
}

onMounted(fetchActiveLoans)

// ─── Modal devolución ────────────────────────────────────────────────────────
const showReturnModal = ref(false)
const selectedLoan    = ref(null)
const returning       = ref(false)
const returnError     = ref('')

function openReturnModal(loan) {
    selectedLoan.value    = loan
    returnError.value     = ''
    showReturnModal.value = true
}

function closeReturnModal() {
    showReturnModal.value = false
    selectedLoan.value    = null
    returnError.value     = ''
}

async function confirmReturn() {
    returning.value   = true
    returnError.value = ''

    try {
        const result = await returnLoan(selectedLoan.value.id)

        const message = result.has_fine
            ? `Libro recibido. Multa de $${result.fine_amount.toLocaleString()} por ${result.overdue_days} día(s) de retraso.`
            : `Libro recibido correctamente. Sin multas.`

        closeReturnModal()
        await fetchActiveLoans()
        emit('success', message)

    } catch (e) {
        returnError.value = e.response?.data?.message ?? 'Error al procesar la devolución.'
    } finally {
        returning.value = false
    }
}
</script>

<template>
    <div class="bg-white px-6 py-5 rounded-2xl shadow-sm mt-4">

        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold text-gray-700">Préstamos activos</h2>
            <button
                class="text-xs text-blue-600 hover:underline"
                @click="fetchActiveLoans"
            >
                ↻ Actualizar
            </button>
        </div>

        <div v-if="loadingLoans" class="text-sm text-gray-400 py-6 text-center">
            Cargando préstamos…
        </div>

        <div v-else-if="activeLoans.length === 0" class="text-sm text-gray-400 py-6 text-center">
            No hay préstamos activos.
        </div>

        <table v-else class="w-full text-sm border-separate border-spacing-y-1">
            <thead>
                <tr class="text-left text-xs text-gray-500 uppercase tracking-wide">
                    <th class="px-3 py-2">Miembro</th>
                    <th class="px-3 py-2">Libro / Copia</th>
                    <th class="px-3 py-2">Fecha préstamo</th>
                    <th class="px-3 py-2">Fecha límite</th>
                    <th class="px-3 py-2">Estado</th>
                    <th class="px-3 py-2">Acción</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="loan in activeLoans"
                    :key="loan.id"
                    class="rounded-lg"
                    :class="loan.is_overdue ? 'bg-red-50' : 'bg-gray-50'"
                >
                    <td class="px-3 py-2.5 rounded-l-lg">
                        <p class="font-medium text-gray-800">{{ loan.member.name }}</p>
                        <p class="text-xs text-gray-400">{{ loan.member.document }}</p>
                    </td>
                    <td class="px-3 py-2.5">
                        <p class="text-gray-700">{{ loan.copy.book.title }}</p>
                        <p class="text-xs font-mono text-gray-400">{{ loan.copy.code }}</p>
                    </td>
                    <td class="px-3 py-2.5 text-gray-500">{{ loan.loan_date }}</td>
                    <td class="px-3 py-2.5 text-gray-500">{{ loan.due_date }}</td>
                    <td class="px-3 py-2.5">
                        <span
                            class="px-2 py-0.5 rounded-full text-xs font-semibold"
                            :class="loan.is_overdue
                                ? 'bg-red-100 text-red-700'
                                : 'bg-green-100 text-green-700'"
                        >
                            {{ loan.is_overdue
                                ? `Vencido ${loan.overdue_days} día(s)`
                                : 'A tiempo' }}
                        </span>
                    </td>
                    <td class="px-3 py-2.5 rounded-r-lg">
                        <button
                            class="px-3 py-1 bg-gray-800 hover:bg-gray-900 text-white text-xs font-medium rounded-lg transition-colors"
                            @click="openReturnModal(loan)"
                        >
                            Recibir libro
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ── Modal: confirmar devolución ──────────────────────────────────── -->
    <Teleport to="body">
        <Transition name="fade">
            <div
                v-if="showReturnModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm"
                @click.self="closeReturnModal"
            >
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 p-6">

                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Recibir libro</h2>
                        <button @click="closeReturnModal" class="text-gray-400 hover:text-gray-600 transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Resumen -->
                    <div class="bg-gray-50 rounded-xl p-4 space-y-2 text-sm mb-4">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Miembro</span>
                            <span class="font-medium text-gray-800">{{ selectedLoan?.member.name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Libro</span>
                            <span class="font-medium text-gray-800">{{ selectedLoan?.copy.book.title }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Copia</span>
                            <span class="font-mono text-gray-700">{{ selectedLoan?.copy.code }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Fecha límite</span>
                            <span class="text-gray-700">{{ selectedLoan?.due_date }}</span>
                        </div>
                    </div>

                    <!-- Multa o sin multa -->
                    <div
                        v-if="selectedLoan?.is_overdue"
                        class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm mb-4"
                    >
                        <p class="font-semibold text-red-700 mb-1">⚠ Devolución con retraso</p>
                        <p class="text-red-600">
                            {{ selectedLoan.overdue_days }} día(s) de retraso —
                            se generará una multa de
                            <span class="font-bold">${{ selectedLoan.fine_amount.toLocaleString() }}</span>
                        </p>
                    </div>

                    <div v-else class="bg-green-50 border border-green-200 rounded-xl px-4 py-3 text-sm mb-4">
                        <p class="text-green-700 font-medium">✓ Devolución a tiempo — sin multa</p>
                    </div>

                    <!-- Error -->
                    <p
                        v-if="returnError"
                        class="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2 mb-4"
                    >
                        {{ returnError }}
                    </p>

                    <!-- Acciones -->
                    <div class="flex justify-end gap-2">
                        <button
                            class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
                            @click="closeReturnModal"
                        >
                            Cancelar
                        </button>
                        <button
                            class="px-4 py-2 text-sm font-medium text-white rounded-lg transition-colors disabled:opacity-40"
                            :class="selectedLoan?.is_overdue
                                ? 'bg-red-600 hover:bg-red-700'
                                : 'bg-gray-800 hover:bg-gray-900'"
                            :disabled="returning"
                            @click="confirmReturn"
                        >
                            <span v-if="returning">Procesando…</span>
                            <span v-else>Confirmar devolución</span>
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
</style>