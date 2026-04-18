<script setup>
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import {
    Combobox, ComboboxInput, ComboboxOptions,
    ComboboxOption, ComboboxButton,
} from '@headlessui/vue'

const props = defineProps({
    authors:    Array,
    categories: Array,
    publishers: Array,
    book:       { type: Object, default: null }, // ← nuevo
})

const emit = defineEmits(['success']) // ← nuevo

const form = useForm({
    title:          props.book?.title          ?? '',
    published_year: props.book?.published_year ?? '',
    authors:        props.book?.authors        ?? [],
    categories:     props.book?.categories     ?? [],
    publisher:      props.book?.publisher      ?? null,
    isbn:           props.book?.isbn           ?? '',
})

const authorQuery    = ref('')
const categoryQuery  = ref('')
const publisherQuery = ref('')

const filteredAuthors = computed(() =>
    authorQuery.value === ''
        ? props.authors
        : props.authors.filter(a =>
              a.name.toLowerCase().includes(authorQuery.value.toLowerCase())
          )
)

const filteredCategories = computed(() =>
    categoryQuery.value === ''
        ? props.categories
        : props.categories.filter(c =>
              c.name.toLowerCase().includes(categoryQuery.value.toLowerCase())
          )
)

const filteredPublishers = computed(() =>
    publisherQuery.value === ''
        ? props.publishers
        : props.publishers.filter(p =>
              p.name.toLowerCase().includes(publisherQuery.value.toLowerCase())
          )
)

function removeAuthor(id)   { form.authors    = form.authors.filter(a => a.id !== id) }
function removeCategory(id) { form.categories = form.categories.filter(c => c.id !== id) }

// ← lógica crear vs editar
function submit() {
    const payload = {
        ...form.data(),
        authors:      form.authors.map(a => a.id),
        categories:   form.categories.map(c => c.id),
        publisher_id: form.publisher?.id ?? null,
    }

    if (props.book) {
        form.transform(() => payload).put(`/books/${props.book.id}`, {
            onSuccess: () => emit('success'),
        })
    } else {
        form.transform(() => payload).post('/books', {
            onSuccess: () => {
                form.reset()                  // ← limpia los campos primitivos
                form.authors    = []          // ← arrays y objetos hay que limpiarlos manualmente
                form.categories = []          // ← porque useForm.reset() no los cubre
                form.publisher  = null        // ←
                emit('success', 'Libro creado correctamente') // ← payload opcional para el padre
            },
        })
    }
}
</script>

<template>
<form @submit.prevent="submit" class="grid gap-4 max-w-2xl">

    <h2 class="text-xl font-semibold">
        {{ book ? 'Editar libro' : 'Nuevo libro' }}
    </h2>

    <!-- titulo -->
    <div>
        <label class="block text-sm font-medium">Título</label>
        <input
            v-model="form.title"
            type="text"
            class="border px-3 py-2 rounded w-full mt-1"
        />
        <p v-if="form.errors.title" class="text-red-500 text-sm mt-1">
            {{ form.errors.title }}
        </p>
    </div>
    <div>
        <label class="block text-sm font-medium">ISBN</label>
        <input
            v-model="form.isbn"
            type="text"
            inputmode="numeric"
            maxlength="17"
            placeholder="978-3-16-148410-0"
            class="border px-3 py-2 rounded w-full mt-1 font-mono tracking-wide"
        />
        <p v-if="form.errors.isbn" class="text-red-500 text-sm mt-1">
            {{ form.errors.isbn }}
        </p>
    </div>

    <!-- año -->
    <div>
        <label class="block text-sm font-medium">Año de publicación</label>
        <input
            v-model="form.published_year"
            type="number"
            class="border px-3 py-2 rounded w-full mt-1"
        />
        <p v-if="form.errors.published_year" class="text-red-500 text-sm mt-1">
            {{ form.errors.published_year }}
        </p>
    </div>

    <!-- autores -->
    <div>
        <label class="block text-sm font-medium mb-1">Autores</label>
        <div v-if="form.authors.length" class="flex flex-wrap gap-1 mb-2">
            <span
                v-for="author in form.authors"
                :key="author.id"
                class="inline-flex items-center gap-1 bg-blue-100 text-blue-800 text-xs font-medium px-2 py-1 rounded-full"
            >
                {{ author.name }}
                <button type="button" @click="removeAuthor(author.id)" class="hover:text-blue-600">&times;</button>
            </span>
        </div>
        <Combobox v-model="form.authors" multiple>
            <div class="relative">
                <div class="border rounded flex items-center px-2">
                    <ComboboxInput
                        class="w-full py-2 outline-none text-sm"
                        placeholder="Buscar autor..."
                        :display-value="() => authorQuery"
                        @change="authorQuery = $event.target.value"
                    />
                    <ComboboxButton class="text-gray-400 hover:text-gray-600">▾</ComboboxButton>
                </div>
                <ComboboxOptions class="absolute z-10 w-full border mt-1 rounded bg-white shadow-md max-h-40 overflow-y-auto">
                    <li v-if="filteredAuthors.length === 0" class="px-3 py-2 text-sm text-gray-500">Sin resultados</li>
                    <ComboboxOption
                        v-for="author in filteredAuthors"
                        :key="author.id"
                        :value="author"
                        v-slot="{ active, selected }"
                    >
                        <li class="px-3 py-2 text-sm cursor-pointer flex items-center justify-between"
                            :class="active ? 'bg-blue-500 text-white' : 'text-gray-900'">
                            {{ author.name }}
                            <span v-if="selected">✓</span>
                        </li>
                    </ComboboxOption>
                </ComboboxOptions>
            </div>
        </Combobox>
        <p v-if="form.errors.authors" class="text-red-500 text-sm mt-1">{{ form.errors.authors }}</p>
    </div>

    <!-- categorias -->
    <div>
        <label class="block text-sm font-medium mb-1">Categorías</label>
        <div v-if="form.categories.length" class="flex flex-wrap gap-1 mb-2">
            <span
                v-for="category in form.categories"
                :key="category.id"
                class="inline-flex items-center gap-1 bg-green-100 text-green-800 text-xs font-medium px-2 py-1 rounded-full"
            >
                {{ category.name }}
                <button type="button" @click="removeCategory(category.id)" class="hover:text-green-600">&times;</button>
            </span>
        </div>
        <Combobox v-model="form.categories" multiple>
            <div class="relative">
                <div class="border rounded flex items-center px-2">
                    <ComboboxInput
                        class="w-full py-2 outline-none text-sm"
                        placeholder="Buscar categoría..."
                        :display-value="() => categoryQuery"
                        @change="categoryQuery = $event.target.value"
                    />
                    <ComboboxButton class="text-gray-400 hover:text-gray-600">▾</ComboboxButton>
                </div>
                <ComboboxOptions class="absolute z-10 w-full border mt-1 rounded bg-white shadow-md max-h-40 overflow-y-auto">
                    <li v-if="filteredCategories.length === 0" class="px-3 py-2 text-sm text-gray-500">Sin resultados</li>
                    <ComboboxOption
                        v-for="category in filteredCategories"
                        :key="category.id"
                        :value="category"
                        v-slot="{ active, selected }"
                    >
                        <li class="px-3 py-2 text-sm cursor-pointer flex items-center justify-between"
                            :class="active ? 'bg-green-500 text-white' : 'text-gray-900'">
                            {{ category.name }}
                            <span v-if="selected">✓</span>
                        </li>
                    </ComboboxOption>
                </ComboboxOptions>
            </div>
        </Combobox>
        <p v-if="form.errors.categories" class="text-red-500 text-sm mt-1">{{ form.errors.categories }}</p>
    </div>

    <!-- editorial -->
    <div>
        <label class="block text-sm font-medium mb-1">Editorial</label>
        <Combobox v-model="form.publisher">
            <div class="relative">
                <div class="border rounded flex items-center px-2">
                    <ComboboxInput
                        class="w-full py-2 outline-none text-sm"
                        placeholder="Buscar editorial..."
                        :display-value="(p) => p?.name ?? ''"
                        @change="publisherQuery = $event.target.value"
                    />
                    <ComboboxButton class="text-gray-400 hover:text-gray-600">▾</ComboboxButton>
                </div>
                <ComboboxOptions class="absolute z-10 w-full border mt-1 rounded bg-white shadow-md max-h-40 overflow-y-auto">
                    <li v-if="filteredPublishers.length === 0" class="px-3 py-2 text-sm text-gray-500">Sin resultados</li>
                    <ComboboxOption
                        v-for="publisher in filteredPublishers"
                        :key="publisher.id"
                        :value="publisher"
                        v-slot="{ active, selected }"
                    >
                        <li class="px-3 py-2 text-sm cursor-pointer flex items-center justify-between"
                            :class="active ? 'bg-blue-500 text-white' : 'text-gray-900'">
                            {{ publisher.name }}
                            <span v-if="selected">✓</span>
                        </li>
                    </ComboboxOption>
                </ComboboxOptions>
            </div>
        </Combobox>
        <p v-if="form.errors.publisher_id" class="text-red-500 text-sm mt-1">{{ form.errors.publisher_id }}</p>
    </div>

    <div class="flex justify-end gap-2 pt-2">
        <!-- el padre puede escuchar @cancel para cerrar el modal -->
        <button
            type="button"
            @click="$emit('cancel')"
            class="border px-4 py-2 rounded text-sm hover:bg-gray-50"
        >
            Cancelar
        </button>
        <button
            type="submit"
            class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-4 py-2 rounded text-sm disabled:opacity-50 transition-colors"
            :disabled="form.processing"
        >
            {{ form.processing ? 'Guardando...' : (book ? 'Actualizar' : 'Guardar') }}
        </button>
    </div>

</form>
</template>