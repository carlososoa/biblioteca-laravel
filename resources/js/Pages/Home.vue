<script setup>
import { resolveTypeElements } from 'vue/compiler-sfc';
import { reactive, ref } from 'vue';


const mensaje = ref("inicial")

function reset() {
    mensaje.value = ""
}

const count = ref(0)

function increment() {
    count.value++
}


</script>
<template>
  <div class="flex justify-center items-center gap-4">
    <p>Libros</p>
    <h1>¡Hola desde Inertia + Vue 3! 🎉</h1>
    <p class="border border-solid border-black rounded">{{mensaje}}</p>
    <p>{{ count }}</p>
    <label for="mensaje"></label>
    <input class="border border-solid border-black p-2 rounded" v-model="mensaje">
    <button class="bg-blue-500 text-white px-4 py-2 rounded" v-on:click="reset()">Borrar</button>
    <button class="bg-blue-500 text-white px-4 py-2 rounded" @click="increment">
    sumar
    </button>
  </div>
  <div class="bg-gray-100 min-h-screen flex items-center justify-center">

  <div class="bg-white p-6 rounded-lg shadow-lg">
    <h1 class="text-xl font-bold mb-2">
      Bienvenido
    </h1>

    <p class="text-gray-600">
      Estás aprendiendo Tailwind.
    </p>

    <button class="mt-4 bg-green-500 text-white px-4 py-2 rounded">
      Empezar
    </button>
  </div>
  <div class="max-w-sm mx-auto bg-white p-6 rounded-xl shadow-md">
  <h2 class="text-2xl font-bold mb-2">
    Tarjeta
  </h2>

  <p class="text-gray-600">
    Este es un ejemplo con Tailwind.
  </p>

  <button class="mt-4 bg-green-500 text-white px-4 py-2 rounded">
    Aceptar
  </button>
  <button class="bg-red-500 px-4 py-2 mt-4 rounded text-white block">Enviar</button>
</div>

</div>

<div class="flex justify-between p-4 bg-gray-800 text-white">
  <div>Logo</div>
  <div>Menu</div>
</div>

<div class="flex gap-4">
  <div class="bg-gray-200 p-4">1</div>
  <div class="bg-gray-200 p-4">2</div>
  <div class="bg-gray-200 p-4">3</div>
</div>

<header class="flex justify-between items-center bg-gray-900 text-white p-4">

  <h1 class="text-xl font-bold">
    MiApp
  </h1>

  <nav class="flex gap-6">
    <a href="#" class="hover:text-gray-300">Inicio</a>
    <a href="#" class="hover:text-gray-300">Productos</a>
    <a href="#" class="hover:text-gray-300">Contacto</a>
  </nav>

</header>

<div class="grid grid-cols-3 gap-4">

  <div class="bg-blue-200 p-4">1</div>
  <div class="bg-blue-200 p-4">2</div>
  <div class="bg-blue-200 p-4">3</div>
  <div class="bg-blue-200 p-4">4</div>
  <div class="bg-blue-200 p-4">5</div>
  <div class="bg-blue-200 p-4">6</div>

</div>

<div class="grid grid-cols-3 gap-6 p-8">

  <div class="bg-white shadow p-6 rounded">
    Tarjeta 1
  </div>

  <div class="bg-white shadow p-6 rounded">
    Tarjeta 2
  </div>

  <div class="bg-white shadow p-6 rounded">
    Tarjeta 3
  </div>

</div>
</template>