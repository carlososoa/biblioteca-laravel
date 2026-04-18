<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
    stats:              Object,
    top_overdue_loans:  Array,
    top_fines:          Array,
    top_books:          Array,
})

const cards = computed(() => [
    {
        label:   'Préstamos activos',
        value:   props.stats.active_loans,
        icon:    '📚',
        color:   'bg-blue-50 text-blue-700',
        border:  'border-blue-200',
    },
    {
        label:   'Préstamos vencidos',
        value:   props.stats.overdue_loans,
        icon:    '⚠️',
        color:   'bg-red-50 text-red-700',
        border:  'border-red-200',
    },
    {
        label:   'Multas pendientes',
        value:   props.stats.pending_fines,
        sub:     `$${Number(props.stats.pending_fines_amount).toLocaleString()}`,
        icon:    '💰',
        color:   'bg-orange-50 text-orange-700',
        border:  'border-orange-200',
    },
    {
        label:   'Miembros con préstamo',
        value:   props.stats.active_members,
        icon:    '👤',
        color:   'bg-purple-50 text-purple-700',
        border:  'border-purple-200',
    },
    {
        label:   'Copias disponibles',
        value:   props.stats.available_copies,
        icon:    '✅',
        color:   'bg-green-50 text-green-700',
        border:  'border-green-200',
    },
])
</script>

<template>
    <!-- ── Encabezado ────────────────────────────────────────────────────── -->
    <div class="bg-white px-6 py-5 rounded-2xl shadow-sm">
        <h1 class="text-center text-2xl font-semibold text-gray-800">
            Dashboard
        </h1>
        <p class="text-center text-sm text-gray-400 mt-1">
            Resumen general del estado de la biblioteca
        </p>
    </div>

    <!-- ── Cards ─────────────────────────────────────────────────────────── -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mt-4">
        <div
            v-for="card in cards"
            :key="card.label"
            class="bg-white rounded-2xl shadow-sm px-5 py-4 border"
            :class="card.border"
        >
            <div class="text-2xl mb-2">{{ card.icon }}</div>
            <p class="text-3xl font-bold" :class="card.color.split(' ')[1]">
                {{ card.value }}
            </p>
            <p class="text-xs text-gray-500 mt-1">{{ card.label }}</p>
            <p v-if="card.sub" class="text-xs font-semibold mt-0.5" :class="card.color.split(' ')[1]">
                {{ card.sub }}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mt-4">

        <!-- ── Préstamos vencidos ─────────────────────────────────────────── -->
        <div class="bg-white px-6 py-5 rounded-2xl shadow-sm lg:col-span-1">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-700">⚠️ Préstamos vencidos</h2>
                <button
                    class="text-xs text-blue-600 hover:underline"
                    @click="router.get('/loans')"
                >
                    Ver todos
                </button>
            </div>

            <div v-if="top_overdue_loans.length === 0" class="text-sm text-gray-400 py-4 text-center">
                No hay préstamos vencidos.
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="loan in top_overdue_loans"
                    :key="loan.id"
                    class="flex items-start justify-between bg-red-50 rounded-xl px-3 py-2.5"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-800 truncate">{{ loan.member.name }}</p>
                        <p class="text-xs text-gray-500 truncate">{{ loan.book_title }}</p>
                        <p class="text-xs font-mono text-gray-400">{{ loan.copy_code }}</p>
                    </div>
                    <span class="ml-2 shrink-0 px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                        {{ loan.overdue_days }}d
                    </span>
                </div>
            </div>
        </div>

        <!-- ── Multas pendientes ──────────────────────────────────────────── -->
        <div class="bg-white px-6 py-5 rounded-2xl shadow-sm lg:col-span-1">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-700">💰 Multas pendientes</h2>
                <button
                    class="text-xs text-blue-600 hover:underline"
                    @click="router.get('/fines')"
                >
                    Ver todas
                </button>
            </div>

            <div v-if="top_fines.length === 0" class="text-sm text-gray-400 py-4 text-center">
                No hay multas pendientes.
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="fine in top_fines"
                    :key="fine.id"
                    class="flex items-start justify-between bg-orange-50 rounded-xl px-3 py-2.5"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-800 truncate">{{ fine.member.name }}</p>
                        <p class="text-xs text-gray-500 truncate">{{ fine.book_title }}</p>
                        <p class="text-xs text-gray-400">{{ fine.created_at }}</p>
                    </div>
                    <span class="ml-2 shrink-0 text-sm font-bold text-orange-700">
                        ${{ Number(fine.amount).toLocaleString() }}
                    </span>
                </div>
            </div>
        </div>

        <!-- ── Libros más prestados ───────────────────────────────────────── -->
        <div class="bg-white px-6 py-5 rounded-2xl shadow-sm lg:col-span-1">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">📖 Libros más prestados</h2>

            <div v-if="top_books.length === 0" class="text-sm text-gray-400 py-4 text-center">
                Sin datos aún.
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="(book, index) in top_books"
                    :key="book.title"
                    class="flex items-center gap-3 bg-gray-50 rounded-xl px-3 py-2.5"
                >
                    <span class="text-lg font-bold text-gray-300 w-5 text-center">
                        {{ index + 1 }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-800 truncate">{{ book.title }}</p>
                        <p class="text-xs text-gray-400">{{ book.total_loans }} préstamo(s)</p>
                    </div>

                    <!-- Barra visual proporcional -->
                    <div class="w-16 bg-gray-200 rounded-full h-1.5 shrink-0">
                        <div
                            class="bg-blue-500 h-1.5 rounded-full"
                            :style="{
                                width: `${(book.total_loans / top_books[0].total_loans) * 100}%`
                            }"
                        />
                    </div>
                </div>
            </div>
        </div>

    </div>
</template>