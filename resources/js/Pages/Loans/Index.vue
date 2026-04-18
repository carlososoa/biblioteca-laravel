<script setup>
import { ref, watch } from 'vue'
import { useApi } from '@/composables/useApi'
import ActiveLoans from './ActiveLoans.vue'

const { searchBooks, getAvailableCopies, searchMember } = useApi()

// ─── Tabs ────────────────────────────────────────────────────────────────────
const tab = ref('nuevo')

// ─── Búsqueda de libro ───────────────────────────────────────────────────────
const bookQuery       = ref('')
const bookResults     = ref([])
const selectedBook    = ref(null)
const searchingBooks  = ref(false)
const showBookDropdown = ref(false)
const loanDate = ref(today())
const dueDate  = ref('')
const successMessage = ref('')

let bookSearchTimer = null

watch(bookQuery, (val) => {
    selectedBook.value = null
    copies.value = []

    if (val.length < 2) {
        bookResults.value = []
        showBookDropdown.value = false
        return
    }

    clearTimeout(bookSearchTimer)
    bookSearchTimer = setTimeout(async () => {
        searchingBooks.value = true
        try {
            bookResults.value = await searchBooks(val)
            showBookDropdown.value = bookResults.value.length > 0
        } finally {
            searchingBooks.value = false
        }
    }, 350)
})

async function selectBook(book) {
    selectedBook.value = book
    bookQuery.value    = book.title
    showBookDropdown.value = false
    await loadCopies(book.id)
}

function today() {
    return new Date().toISOString().split('T')[0]
}

// ─── Copias ──────────────────────────────────────────────────────────────────
const copies        = ref([])
const loadingCopies = ref(false)

async function loadCopies(bookId) {
    loadingCopies.value = true
    try {
        const res  = await getAvailableCopies(bookId)
        copies.value = res.copies
    } finally {
        loadingCopies.value = false
    }
}

// ─── Modal nuevo préstamo ────────────────────────────────────────────────────
const showModal      = ref(false)
const selectedCopy   = ref(null)
const documentQuery  = ref('')
const memberResult   = ref(null)
const memberError    = ref('')
const searchingMember = ref(false)

function openModal(copy) {
    selectedCopy.value  = copy
    documentQuery.value = ''
    memberResult.value  = null
    memberError.value   = ''
    loanDate.value      = today()
    dueDate.value       = ''
    showModal.value     = true
}

function closeModal() {
    showModal.value = false
}

async function searchMemberByDocument() {
    if (documentQuery.value.length < 3) return

    searchingMember.value = true
    memberResult.value    = null
    memberError.value     = ''

    try {
        memberResult.value = await searchMember(documentQuery.value)
    } catch (e) {
        memberError.value = e.response?.status === 404
            ? 'No se encontró ningún miembro con ese documento.'
            : 'Error al buscar el miembro.'
    } finally {
        searchingMember.value = false
    }
}

// ─── Confirmar préstamo ──────────────────────────────────────────────────────
const submitting = ref(false)


async function confirmLoan() {
    if (!memberResult.value || memberResult.value.active_loans_count > 0) return

    submitting.value = true
    const memberName = memberResult.value.name  // ← guarda antes de cerrar

    try {
        await axios.post('/loans', {
            copy_id:   selectedCopy.value.id,
            member_id: memberResult.value.id,
            loan_date: loanDate.value,
            due_date:  dueDate.value,
        })
        closeModal()
        await loadCopies(selectedBook.value.id)
        successMessage.value = `Préstamo creado correctamente para ${memberName}.`
        setTimeout(() => successMessage.value = '', 4000)
    } catch (e) {
        // El mensaje del backend se muestra directamente en el modal
        memberError.value = e.response?.data?.message ?? 'Error al crear el préstamo.'
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <!-- ── Encabezado + tabs ─────────────────────────────────────────────── -->
    <div class="bg-white px-6 py-5 rounded-2xl shadow-sm">
        <!-- Mensaje de éxito -->
                    <Transition name="slide-down">
                        <div
                            v-if="successMessage"
                            class="flex items-center gap-3 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl text-sm mb-4"
                        >
                            <svg class="w-5 h-5 shrink-0 text-green-500" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            {{ successMessage }}
                        </div>
                    </Transition>
        <h1 class="text-center text-2xl font-semibold text-gray-800">
            Administración de Préstamos
        </h1>

        <div class="flex gap-2 mt-4">
            <button
                class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors"
                :class="tab === 'nuevo'
                    ? 'bg-blue-600 text-white'
                    : 'border border-gray-300 text-gray-600 hover:bg-gray-50'"
                @click="tab = 'nuevo'"
            >
                + Nuevo Préstamo
            </button>
            <button
                class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors"
                :class="tab === 'listar'
                    ? 'bg-blue-600 text-white'
                    : 'border border-gray-300 text-gray-600 hover:bg-gray-50'"
                @click="tab = 'listar'"
            >
                Listar Préstamos Activos
            </button>
        </div>
    </div>

    <!-- ── Panel: Nuevo Préstamo ─────────────────────────────────────────── -->
    <div v-if="tab === 'nuevo'" class="bg-white px-6 py-5 rounded-2xl shadow-sm mt-4">

        <!-- Buscador de libro -->
        <div class="relative max-w-md">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Buscar libro por título o ISBN
            </label>

            <div class="relative">
                <input
                    v-model="bookQuery"
                    type="text"
                    placeholder="Ej: Don Quijote o 978-3-16..."
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 pr-8"
                />
                <span v-if="searchingBooks" class="absolute right-2 top-2.5">
                    <svg class="animate-spin h-4 w-4 text-blue-500" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                </span>
            </div>

            <!-- Dropdown resultados -->
            <ul
                v-if="showBookDropdown"
                class="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-56 overflow-y-auto"
            >
                <li
                    v-for="book in bookResults"
                    :key="book.id"
                    class="px-3 py-2 hover:bg-blue-50 cursor-pointer text-sm"
                    @click="selectBook(book)"
                >
                    <span class="font-medium text-gray-800">{{ book.title }}</span>
                    <span class="text-gray-400 ml-2 text-xs">{{ book.isbn }}</span>
                    <span
                        class="ml-2 text-xs font-semibold"
                        :class="book.available_copies_count > 0 ? 'text-green-600' : 'text-red-500'"
                    >
                        {{ book.available_copies_count }} disponible(s)
                    </span>
                </li>
            </ul>
        </div>

        <!-- Tabla de copias -->
        <div v-if="selectedBook" class="mt-6">
            <h2 class="text-sm font-semibold text-gray-700 mb-3">
                Copias de: <span class="text-blue-600">{{ selectedBook.title }}</span>
            </h2>

            <div v-if="loadingCopies" class="text-sm text-gray-400 py-4">Cargando copias…</div>

            <div v-else-if="copies.length === 0" class="text-sm text-gray-400 py-4">
                No hay copias disponibles para este libro.
            </div>

            <table v-else class="w-full text-sm border-separate border-spacing-y-1">
                <thead>
                    <tr class="text-left text-xs text-gray-500 uppercase tracking-wide">
                        <th class="px-3 py-2">Código</th>
                        <th class="px-3 py-2">Estado</th>
                        <th class="px-3 py-2">Fecha disponible</th>
                        <th class="px-3 py-2">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="copy in copies"
                        :key="copy.id"
                        class="bg-gray-50 rounded-lg"
                    >
                        <td class="px-3 py-2.5 font-mono text-gray-700 rounded-l-lg">
                            {{ copy.code }}
                        </td>
                        <td class="px-3 py-2.5">
                            <span
                                class="px-2 py-0.5 rounded-full text-xs font-semibold"
                                :class="{
                                    'bg-green-100 text-green-700': copy.status === 'available',
                                    'bg-yellow-100 text-yellow-700': copy.status === 'loaned',
                                    'bg-red-100 text-red-700': copy.status === 'damaged',
                                }"
                            >
                                {{ copy.status === 'available' ? 'Disponible'
                                 : copy.status === 'loaned'    ? 'Prestado'
                                 : 'Dañado' }}
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-gray-500">
                            {{ copy.status === 'available' ? '—' : (copy.expected_return_date ?? 'N/A') }}
                        </td>
                        <td class="px-3 py-2.5 rounded-r-lg">
                            <button
                                v-if="copy.status === 'available'"
                                class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg transition-colors"
                                @click="openModal(copy)"
                            >
                                Iniciar préstamo
                            </button>
                            <span v-else class="text-gray-300 text-xs">No disponible</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Préstamos activos — componente separado -->
    <ActiveLoans
        v-if="tab === 'listar'"
        @success="(msg) => { successMessage = msg; setTimeout(() => successMessage = '', 5000) }"
        @error="(msg) => { successMessage = msg; setTimeout(() => successMessage = '', 5000) }"
    />

    <!-- ── Modal: buscar miembro y confirmar préstamo ────────────────────── -->
    <Teleport to="body">
        <Transition name="fade">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm"
                @click.self="closeModal"
            >
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 p-6">
                    

                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Nuevo Préstamo</h2>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600 transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Info de la copia seleccionada -->
                    <div class="bg-blue-50 rounded-lg px-4 py-3 mb-4 text-sm">
                        <span class="text-gray-500">Copia seleccionada:</span>
                        <span class="ml-1 font-semibold text-blue-700 font-mono">{{ selectedCopy?.code }}</span>
                        <span class="text-gray-400 ml-2">— {{ selectedBook?.title }}</span>
                    </div>

                    <!-- Buscar miembro -->
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Número de documento del miembro
                    </label>
                    <div class="flex gap-2">
                        <input
                            v-model="documentQuery"
                            type="text"
                            placeholder="Ej: 10234567"
                            class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                            @keyup.enter="searchMemberByDocument"
                        />
                        <button
                            class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm rounded-lg transition-colors disabled:opacity-50"
                            :disabled="searchingMember || documentQuery.length < 3"
                            @click="searchMemberByDocument"
                        >
                            <span v-if="searchingMember">…</span>
                            <span v-else>Buscar</span>
                        </button>
                    </div>

                    <!-- Error -->
                    <p v-if="memberError" class="mt-2 text-sm text-red-500">{{ memberError }}</p>

                    <!-- Resultado miembro -->
                    <div v-if="memberResult" class="mt-4 border rounded-xl p-4 text-sm space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-gray-800 text-base">{{ memberResult.name }}</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-xs font-semibold"
                                :class="memberResult.active_loans_count === 0
                                    ? 'bg-green-100 text-green-700'
                                    : 'bg-red-100 text-red-600'"
                            >
                                {{ memberResult.active_loans_count === 0
                                    ? 'Sin préstamos activos'
                                    : `${memberResult.active_loans_count} préstamo(s) activo(s)` }}
                            </span>
                        </div>
                        <p class="text-gray-500">Doc: <span class="text-gray-700">{{ memberResult.document }}</span></p>
                        <p class="text-gray-500">Email: <span class="text-gray-700">{{ memberResult.email }}</span></p>

                        <p
                            v-if="memberResult.active_loans_count > 0"
                            class="mt-2 text-xs text-red-500 bg-red-50 rounded-lg px-3 py-2"
                        >
                            Este miembro tiene préstamos activos y no puede recibir un nuevo préstamo.
                        </p>
                    </div>

                    <!-- Acciones -->
                     <!-- Fechas del préstamo -->
                        <div v-if="memberResult && memberResult.active_loans_count === 0" class="mt-4 grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Fecha de préstamo
                                </label>
                                <input
                                    v-model="loanDate"
                                    type="date"
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    disabled=""
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Fecha de devolución
                                </label>
                                <input
                                    v-model="dueDate"
                                    type="date"
                                    :min="loanDate"
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                                />
                            </div>
                        </div>
                    <div class="flex justify-end gap-2 mt-6">
                        <button
                            class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
                            @click="closeModal"
                        >
                            Cancelar
                        </button>
                        <button
                            class="px-4 py-2 text-sm font-medium bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                            :disabled="!memberResult || memberResult.active_loans_count > 0 || !loanDate || !dueDate || submitting"
                            @click="confirmLoan"
                        >
                            <span v-if="submitting">Guardando…</span>
                            <span v-else>Confirmar Préstamo</span>
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
.slide-down-enter-active,
.slide-down-leave-active {
    transition: all 0.3s ease;
}
.slide-down-enter-from,
.slide-down-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}
</style>