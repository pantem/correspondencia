<template>
    <div ref="contenedor" class="relative">
        <button
            type="button"
            class="mt-1 flex w-full items-center justify-between rounded border border-gray-300 px-3 py-2 text-sm"
            @click="abierto = !abierto"
        >
            <span>{{ modelValue || 'Selecciona una opción' }}</span>
            <span class="text-gray-400">▾</span>
        </button>

        <div v-if="abierto" class="absolute z-20 mt-1 w-full rounded border bg-white shadow">
            <ul class="max-h-48 overflow-auto py-1">
                <li
                    v-for="procedencia in procedencias"
                    :key="procedencia.id"
                    class="flex items-center justify-between px-3 py-1.5 text-sm hover:bg-gray-100"
                >
                    <button type="button" class="flex-1 text-left" @click="seleccionar(procedencia.nombre)">
                        {{ procedencia.nombre }}
                    </button>
                    <button
                        v-if="puedeEliminar"
                        type="button"
                        class="ml-2 text-red-500 hover:text-red-700"
                        @click.stop="eliminar(procedencia)"
                    >
                        ×
                    </button>
                </li>
                <li v-if="!procedencias.length" class="px-3 py-1.5 text-sm text-gray-500">
                    Sin opciones
                </li>
            </ul>

            <div v-if="puedeCrear" class="flex gap-2 border-t p-2">
                <input
                    v-model="nueva"
                    type="text"
                    class="flex-1 rounded border border-gray-300 px-2 py-1 text-sm"
                    placeholder="Nueva procedencia..."
                    @keydown.enter.prevent="agregar"
                />
                <button
                    type="button"
                    :disabled="agregando || !nueva.trim()"
                    class="rounded bg-primary-600 px-3 py-1 text-sm text-white disabled:opacity-50"
                    @click="agregar"
                >
                    {{ agregando ? '...' : 'Agregar' }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import client from '../api/client';
import { useAuthStore } from '../stores/auth';

const props = defineProps({
    modelValue: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);

const auth = useAuthStore();
const procedencias = ref([]);
const nueva = ref('');
const agregando = ref(false);
const abierto = ref(false);
const contenedor = ref(null);

const puedeAdministrarCampos = computed(
    () => auth.has('admin.catalogs') || auth.has('catalogs.fields'),
);
const puedeCrear = puedeAdministrarCampos;
const puedeEliminar = puedeAdministrarCampos;

async function cargar() {
    try {
        const { data } = await client.get('/admin/procedencias');
        procedencias.value = data.data ?? [];
        if (!props.modelValue && procedencias.value.length) {
            emit('update:modelValue', procedencias.value[0].nombre);
        }
    } catch {
        procedencias.value = [];
    }
}

function seleccionar(nombre) {
    emit('update:modelValue', nombre);
    abierto.value = false;
}

async function agregar() {
    const nombre = nueva.value.trim();
    if (!nombre) return;
    agregando.value = true;
    try {
        const { data } = await client.post('/admin/procedencias', { nombre });
        procedencias.value.push(data.data);
        procedencias.value.sort((a, b) => a.nombre.localeCompare(b.nombre));
        emit('update:modelValue', data.data.nombre);
        nueva.value = '';
    } catch (err) {
        alert(err.response?.data?.message || 'No se pudo agregar la procedencia.');
    } finally {
        agregando.value = false;
    }
}

async function eliminar(procedencia) {
    if (!confirm(`¿Eliminar "${procedencia.nombre}"?`)) return;
    try {
        await client.delete('/admin/procedencias/' + procedencia.id);
        procedencias.value = procedencias.value.filter((p) => p.id !== procedencia.id);
        if (props.modelValue === procedencia.nombre && procedencias.value.length) {
            emit('update:modelValue', procedencias.value[0].nombre);
        }
    } catch (err) {
        alert(err.response?.data?.message || 'No se pudo eliminar la procedencia.');
    }
}

function cerrarSiFuera(event) {
    if (abierto.value && contenedor.value && !contenedor.value.contains(event.target)) {
        abierto.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', cerrarSiFuera);
    cargar();
});

onBeforeUnmount(() => {
    document.removeEventListener('click', cerrarSiFuera);
});
</script>
