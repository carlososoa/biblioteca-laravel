<script setup>
import { ref, watch } from 'vue'
import { useApi } from '@/composables/useApi'

const { searchAvailability } = useApi()

// ─── Búsqueda ────────────────────────────────────────────────────────────────
const query          = ref('')
const results        = ref([])
const searching      = ref(false)
const showDropdown   = ref(false)
const selectedBook   = ref(null)

let searchTimer = null

watch(query, (val) => {
    selectedBook.value = null
    results.value      = []

    if (val.length < 2) {
        showDropdown.value = false
        return
    }

    clearTimeout(searchTimer)
    searchTimer = setTimeout(async () => {
        searching.value = true
        try {
            results.value      = await searchAvailability(val)
            showDropdown.value = results.value.length > 0
        } finally {
            searching.value = false
        }
    }, 350)
})

function selectBook(book) {
    selectedBook.value = book
    query.value        = book.title
    showDropdown.value = false
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
const statusLabel = {
    available:   'Disponible',
    loaned:      'Prestado',
    lost:        'Perdido',
    maintenance: 'En mantenimiento',
}

const statusClass = {
    available:   'bg-green-100 text-green-700',
    loaned:      'bg-yellow-100 text-yellow-700',
    lost:        'bg-red-100 text-red-700',
    maintenance: 'bg-orange-100 text-orange-700',
}
</script>

<template>
    <!-- ── Encabezado ────────────────────────────────────────────────────── -->
    <div class="bg-white px-6 py-5 rounded-2xl shadow-sm">
        <h1 class="text-center text-2xl font-semibold text-gray-800">
            Consulta de Disponibilidad
        </h1>
        <p class="text-center text-sm text-gray-400 mt-1">
            Busca un libro para ver el estado de todas sus copias
        </p>
    </div>

    <!-- ── Buscador ──────────────────────────────────────────────────────── -->
    <div class="bg-white px-6 py-5 rounded-2xl shadow-sm mt-4">
        <div class="relative max-w-lg mx-auto">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Buscar por título o ISBN
            </label>

            <div class="relative">
                <input
                    v-model="query"
                    type="text"
                    placeholder="Ej: Cien años de soledad o 978-3-16..."
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 pr-8"
                />
                <span v-if="searching" class="absolute right-2 top-2.5">
                    <svg class="animate-spin h-4 w-4 text-blue-500" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                </span>
            </div>

            <!-- Dropdown -->
            <ul
                v-if="showDropdown"
                class="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-64 overflow-y-auto"
            >
                <li
                    v-for="book in results"
                    :key="book.id"
                    class="px-4 py-3 hover:bg-blue-50 cursor-pointer text-sm border-b last:border-0"
                    @click="selectBook(book)"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-medium text-gray-800">{{ book.title }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ book.authors }} — {{ book.isbn }}</p>
                        </div>
                        <span
                            class="ml-3 shrink-0 px-2 py-0.5 rounded-full text-xs font-semibold"
                            :class="book.available_copies_count > 0
                                ? 'bg-green-100 text-green-700'
                                : 'bg-red-100 text-red-600'"
                        >
                            {{ book.available_copies_count }} disponible(s)
                        </span>
                    </div>
                </li>
            </ul>
        </div>
    </div>

    <!-- ── Resultado ─────────────────────────────────────────────────────── -->
    <div v-if="selectedBook" class="bg-white px-6 py-5 rounded-2xl shadow-sm mt-4">

        <!-- Info del libro -->
        <div class="flex items-start justify-between mb-4">
            <div>
                <h2 class="text-base font-semibold text-gray-800">{{ selectedBook.title }}</h2>
                <p class="text-sm text-gray-400 mt-0.5">{{ selectedBook.authors }} — ISBN: {{ selectedBook.isbn }}</p>
            </div>
            <span
                class="shrink-0 px-3 py-1 rounded-full text-xs font-semibold"
                :class="selectedBook.available_copies_count > 0
                    ? 'bg-green-100 text-green-700'
                    : 'bg-red-100 text-red-600'"
            >
                {{ selectedBook.available_copies_count }} disponible(s)
            </span>
        </div>

        <!-- Sin copias -->
        <div v-if="selectedBook.copies.length === 0" class="text-sm text-gray-400 py-4 text-center">
            Este libro no tiene copias registradas.
        </div>

        <!-- Tabla de copias -->
        <table v-else class="w-full text-sm border-separate border-spacing-y-1">
            <thead>
                <tr class="text-left text-xs text-gray-500 uppercase tracking-wide">
                    <th class="px-3 py-2">Código</th>
                    <th class="px-3 py-2">Estado</th>
                    <th class="px-3 py-2">Miembro</th>
                    <th class="px-3 py-2">Fecha devolución</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="copy in selectedBook.copies"
                    :key="copy.id"
                    class="rounded-lg"
                    :class="{
                        'bg-green-50': copy.status === 'available',
                        'bg-yellow-50': copy.status === 'loaned',
                        'bg-red-50': copy.status === 'damaged',
                    }"
                >
                    <td class="px-3 py-2.5 font-mono text-gray-700 rounded-l-lg">
                        {{ copy.code }}
                    </td>
                    <td class="px-3 py-2.5">
                        <span
                            class="px-2 py-0.5 rounded-full text-xs font-semibold"
                            :class="statusClass[copy.status]"
                        >
                            {{ statusLabel[copy.status] }}
                        </span>
                    </td>
                    <td class="px-3 py-2.5">
                        <template v-if="copy.active_loan">
                            <p class="font-medium text-gray-800">{{ copy.active_loan.member.name }}</p>
                            <p class="text-xs text-gray-400">{{ copy.active_loan.member.document }}</p>
                        </template>
                        <span v-else class="text-gray-300">—</span>
                    </td>
                    <td class="px-3 py-2.5 rounded-r-lg">
                        <span v-if="copy.active_loan" class="text-gray-600">
                            {{ copy.active_loan.due_date }}
                        </span>
                        <span v-else class="text-gray-300">—</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>