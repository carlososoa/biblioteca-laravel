<script setup>
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
    books: Array,
})

const success      = ref(false)
const query        = ref('')
const selectedBook = ref(null)
const showDropdown = ref(false)

const form = useForm({
    book_id: null,
})

const filteredBooks = computed(() => {
    if (!query.value.trim()) return []

    return props.books.filter(b =>
        b.title.toLowerCase().includes(query.value.toLowerCase())
    )
})

function selectBook(book) {
    selectedBook.value = book
    form.book_id       = book.id
    query.value        = book.title
    showDropdown.value = false
}

function clearSelection() {
    selectedBook.value = null
    form.book_id       = null
    query.value        = ''
    showDropdown.value = false
}

function onInput() {
    if (selectedBook.value && query.value !== selectedBook.value.title) {
        selectedBook.value = null
        form.book_id       = null
    }
    showDropdown.value = true
}

function onBlur() {
    setTimeout(() => {
        showDropdown.value = false
        if (!selectedBook.value) query.value = ''
    }, 150)
}

function submit() {
    success.value = false

    form.post('/copies', {
        onSuccess: () => {
            success.value      = true
            selectedBook.value = null
            query.value        = ''
            form.reset()

            setTimeout(() => { success.value = false }, 3000)
        },
    })
}
</script>

<template>
<form @submit.prevent="submit" class="grid gap-4 max-w-md">

    <h1 class="text-xl font-semibold">Crear copia</h1>

    <!-- éxito -->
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
            <span>Copia creada correctamente</span>
        </div>
    </Transition>

    <!-- buscador -->
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
            Buscar libro
        </label>

        <!-- ✅ relative aquí: input + dropdown comparten el mismo ancho -->
        <div class="relative">

            <input
                v-model="query"
                type="text"
                class="border rounded-lg px-3 py-2 w-full pr-8 focus:outline-none focus:ring-2 focus:ring-blue-300 transition"
                :class="selectedBook ? 'border-blue-400 bg-blue-50' : 'border-gray-300'"
                placeholder="Escribe el título del libro..."
                autocomplete="off"
                @input="onInput"
                @focus="showDropdown = true"
                @blur="onBlur"
            />

            <button
                v-if="selectedBook"
                type="button"
                @click="clearSelection"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 text-lg leading-none"
                tabindex="-1"
            >
                &times;
            </button>

            <!-- ✅ dropdown dentro del mismo relative -->
            <Transition
                enter-active-class="transition duration-100 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-75 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="showDropdown && filteredBooks.length && !selectedBook"
                    class="absolute z-10 w-full border border-gray-200 rounded-lg mt-1 bg-white shadow-lg max-h-48 overflow-y-auto"
                >
                    <div
                        v-for="book in filteredBooks"
                        :key="book.id"
                        class="flex items-center justify-between px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm"
                        @mousedown.prevent="selectBook(book)"
                    >
                        <span>{{ book.title }}</span>
                        <span class="text-xs text-gray-400 ml-2 shrink-0">
                            {{ book.published_year }}
                        </span>
                    </div>
                </div>
            </Transition>

        </div>

        <!-- sin resultados -->
        <p
            v-if="showDropdown && query.trim() && !filteredBooks.length && !selectedBook"
            class="text-sm text-gray-400 mt-1 px-1"
        >
            No se encontraron libros con ese título.
        </p>

        <p v-if="form.errors.book_id" class="text-red-500 text-sm mt-1">
            {{ form.errors.book_id }}
        </p>
    </div>

    <!-- libro seleccionado -->
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 translate-y-1"
        enter-to-class="opacity-100 translate-y-0"
    >
        <div
            v-if="selectedBook"
            class="flex items-center gap-3 bg-blue-50 border border-blue-200 rounded-lg px-3 py-2"
        >
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-blue-800 truncate">
                    {{ selectedBook.title }}
                </p>
                <p class="text-xs text-blue-500">
                    {{ selectedBook.authors?.map(a => a.name).join(', ') }}
                </p>
            </div>
            <span class="text-xs text-blue-400 bg-blue-100 px-2 py-0.5 rounded-full shrink-0">
                Seleccionado
            </span>
        </div>
    </Transition>

    <button
        type="submit"
        class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-medium px-4 py-2 rounded-lg transition-colors"
        :disabled="form.processing || !form.book_id"
    >
        {{ form.processing ? 'Creando...' : 'Crear copia' }}
    </button>

</form>
</template>