<script setup>
import { ref, watch, computed  } from 'vue'
import { router , usePage } from '@inertiajs/vue3'
import debounce from 'lodash/debounce'
import BookForm from '../../Components/forms/BooksForm.vue'
import { useApi } from '../../composables/useApi'

const { getBook } = useApi()
const flash = computed(() => usePage().props.flash)
const props = defineProps({
    books:      Object,
    filters:    Object,
    // necesarios para pasarlos al formulario de edición
    authors:    Array,
    categories: Array,
    publishers: Array,
})

const search = ref(props.filters?.search ?? '')

watch(
    search,
    debounce((value) => {
        router.get('/books', { search: value }, {
            preserveState: true,
            replace: true,
        })
    }, 400)
)

/* ---------- modal edición ---------- */
const editingBook = ref(null)  // libro activo en el modal
const showModal   = ref(false)
/* ---------- modal detalles ---------- */
const viewingBook  = ref(null)
const showDetail   = ref(false)
const loadingDetail = ref(false)

function openEdit(book) {
    editingBook.value = book
    showModal.value   = true
}

function closeModal() {
    showModal.value   = false
    editingBook.value = null
}

/* ---------- eliminar ---------- */
function destroy(book) {
    if (!confirm(`¿Eliminar "${book.title}"? Esta acción no se puede deshacer.`)) return

    router.delete(`/books/${book.id}`, {
        preserveScroll: true,
    })
}
async function openDetail(book) {
    loadingDetail.value = true
    showDetail.value    = true

    try {
        viewingBook.value = await getBook(book.id)
    } finally {
        loadingDetail.value = false
    }
}
function closeDetail() {
    showDetail.value  = false
    viewingBook.value = null
}
</script>

<template>
<div class="bg-white p-4 rounded-xl shadow-sm">

    <h2 class="text-lg font-semibold mb-4">Buscar libro</h2>

    <input
        v-model="search"
        type="text"
        placeholder="Buscar por título, autor o ISBN..."
        class="w-full border rounded-lg px-3 py-2 mb-4"
    />

    <div v-if="books.data.length === 0" class="text-gray-500 text-sm">
        No se encontraron resultados
    </div>

    <table v-else class="w-full text-sm">
        <thead>
            <tr class="border-b text-left text-gray-600">
                <th class="p-2">Título</th>
                <th class="p-2">Autor(es)</th>
                <th class="p-2 w-32">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <tr
                v-for="book in books.data"
                :key="book.id"
                class="border-b hover:bg-gray-50 cursor-pointer"
                @click="openDetail(book)"
            >
                <td class="p-2">{{ book.title }}</td>
                <td class="p-2 text-gray-600">
                    {{ book.authors.map(a => a.name).join(', ') }}
                </td>
                <td class="p-2" @click.stop>
                    <div class="flex gap-2">
                        <button
                            @click="openEdit(book)"
                            class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs transition-colors"
                        >
                            Editar
                        </button>
                        <button
                            @click="destroy(book)"
                            class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-xs transition-colors"
                        >
                            Delete
                        </button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
    <div v-if="books.last_page > 1" class="flex items-center justify-between mt-4 text-sm">

        <span class="text-gray-500">
            Mostrando {{ books.from }}–{{ books.to }} de {{ books.total }} libros
        </span>

        <div class="flex gap-1">
            <template v-for="link in books.links" :key="link.label">
                <button
                    v-if="link.url"
                    @click="router.get(link.url, { search }, { preserveState: true, replace: true })"
                    :class="[
                        'px-3 py-1 rounded border text-sm transition-colors',
                        link.active
                            ? 'bg-blue-600 text-white border-blue-600'
                            : 'hover:bg-gray-50 text-gray-700'
                    ]"
                    v-html="link.label"
                />
                <span
                    v-else
                    class="px-3 py-1 rounded border text-gray-300 cursor-not-allowed"
                    v-html="link.label"
                />
            </template>
        </div>

    </div>
</div>

<!-- ✅ Modal de edición -->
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
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center"
        >
            <!-- backdrop -->
            <div
                class="absolute inset-0 bg-black/50"
                @click="closeModal"
            />

            <!-- panel -->
            <div class="relative z-10 bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6">
                <button
                    @click="closeModal"
                    class="absolute top-3 right-4 text-gray-400 hover:text-gray-600 text-xl leading-none"
                >
                    &times;
                </button>

                <BookForm
                    :book="editingBook"
                    :authors="authors"
                    :categories="categories"
                    :publishers="publishers"
                    @success="closeModal"
                    @cancel="closeModal"
                />
            </div>
        </div>
    </Transition>
</Teleport>
<!-- Modal de detalle -->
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
            v-if="showDetail"
            class="fixed inset-0 z-50 flex items-center justify-center"
        >
            <!-- backdrop -->
            <div class="absolute inset-0 bg-black/50" @click="closeDetail" />

            <!-- panel -->
            <div class="relative z-10 bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6">
                <button
                    @click="closeDetail"
                    class="absolute top-3 right-4 text-gray-400 hover:text-gray-600 text-xl leading-none"
                >
                    &times;
                </button>

                <!-- loading -->
                <div v-if="loadingDetail" class="flex justify-center items-center py-12">
                    <span class="text-gray-400 text-sm animate-pulse">Cargando...</span>
                </div>

                <!-- contenido -->
                <template v-else-if="viewingBook">
                    <h2 class="text-xl font-semibold pr-6 mb-4">{{ viewingBook.title }}</h2>

                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-3 text-sm">

                        <dt class="font-medium text-gray-500">ISBN</dt>
                        <dd>{{ viewingBook.isbn ?? '—' }}</dd>

                        <dt class="font-medium text-gray-500">Año</dt>
                        <dd>{{ viewingBook.published_year ?? '—' }}</dd>

                        <dt class="font-medium text-gray-500">Editorial</dt>
                        <dd>{{ viewingBook.publisher?.name ?? '—' }}</dd>

                        <dt class="font-medium text-gray-500">Autores</dt>
                        <dd>
                            <span
                                v-if="viewingBook.authors.length"
                                class="flex flex-wrap gap-1"
                            >
                                <span
                                    v-for="author in viewingBook.authors"
                                    :key="author.id"
                                    class="bg-blue-100 text-blue-800 text-xs font-medium px-2 py-0.5 rounded-full"
                                >
                                    {{ author.name }}
                                </span>
                            </span>
                            <span v-else>—</span>
                        </dd>

                        <dt class="font-medium text-gray-500">Categorías</dt>
                        <dd>
                            <span
                                v-if="viewingBook.categories.length"
                                class="flex flex-wrap gap-1"
                            >
                                <span
                                    v-for="category in viewingBook.categories"
                                    :key="category.id"
                                    class="bg-green-100 text-green-800 text-xs font-medium px-2 py-0.5 rounded-full"
                                >
                                    {{ category.name }}
                                </span>
                            </span>
                            <span v-else>—</span>
                        </dd>

                        <template v-if="viewingBook.description">
                            <dt class="font-medium text-gray-500">Descripción</dt>
                            <dd class="text-gray-700 leading-relaxed">{{ viewingBook.description }}</dd>
                        </template>

                    </dl>

                    <!-- acciones rápidas -->
                    <div class="flex justify-end gap-2 mt-6 pt-4 border-t">
                        
                        <button
                            @click="closeDetail()"
                            class="border px-4 py-2 rounded text-sm hover:bg-gray-50"
                        >
                            Cerrar
                        </button>
                    </div>
                </template>
            </div>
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