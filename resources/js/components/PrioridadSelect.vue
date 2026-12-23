<template>
    <div ref="contenedor" class="relative">
        <button
            type="button"
            class="mt-1 flex w-full items-center justify-between rounded border border-gray-300 px-3 py-2 text-sm"
            @click="abierto = !abierto"
        >
            <span>{{ modelValue || 'Seleccionar...' }}</span>
            <span class="text-gray-400">▾</span>
        </button>

        <div v-if="abierto" class="absolute z-20 mt-1 w-full rounded border bg-white shadow">
            <ul class="max-h-48 overflow-auto py-1">
                <li v-if="permitirLimpiar && modelValue" class="px-3 py-1.5 text-sm">
                    <button type="button" class="w-full text-left text-gray-500 hover:text-gray-700" @click="limpiar">
                        Sin selección
                    </button>
                </li>
                <li
                    v-for="p in prioridades"
                    :key="p.id"
                    class="flex items-center justify-between px-3 py-1.5 text-sm hover:bg-gray-100"
                >
                    <button type="button" class="flex-1 text-left" @click="seleccionar(p.nombre)">
                        {{ p.nombre }}
                    </button>
                    <button
                        v-if="puedeEliminar"
                        type="button"
                        class="ml-2 text-red-500 hover:text-red-700"
                        @click.stop="eliminar(p)"
                    >
                        ×
                    </button>
                </li>
                <li v-if="!prioridades.length" class="px-3 py-1.5 text-sm text-gray-500">
                    Sin opciones
                </li>
            </ul>

            <div v-if="puedeCrear" class="flex gap-2 border-t p-2">
                <input
                    v-model="nuevo"
                    type="text"
                    class="flex-1 rounded border border-gray-300 px-2 py-1 text-sm"
                    placeholder="Nueva prioridad..."
                    @keydown.enter.prevent="agregar"
                />
                <button
                    type="button"
                    :disabled="agregando || !nuevo.trim()"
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
import { ref, onBeforeUnmount, onMounted, computed } from 'vue';
import client from '../api/client';
import { useAuthStore } from '../stores/auth';

const props = defineProps({
    modelValue: { type: String, default: '' },
    permitirLimpiar: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const auth = useAuthStore();
const prioridades = ref([]);
const nuevo = ref('');
const agregando = ref(false);
const abierto = ref(false);
const contenedor = ref(null);

const puedeAdministrarCampos = computed(
    () => auth.has('admin.catalogs') || auth.has('catalogs.fields'),
);
const puedeCrear = puedeAdministrarCampos;
const puedeEliminar = puedeAdministrarCampos;

async function cargar() {
    const { data } = await client.get('/admin/prioridades');
    prioridades.value = data.data ?? [];
    if (!props.modelValue && !props.permitirLimpiar && prioridades.value.length) {
        emit('update:modelValue', prioridades.value[0].nombre);
    }
}

function seleccionar(nombre) {
    emit('update:modelValue', nombre);
    abierto.value = false;
}

function limpiar() {
    emit('update:modelValue', '');
    abierto.value = false;
}

async function agregar() {
    const nombre = nuevo.value.trim().toLowerCase();
    if (!nombre) return;
    agregando.value = true;
    try {
        const { data } = await client.post('/admin/prioridades', { nombre });
        prioridades.value.push(data.data);
        prioridades.value.sort((a, b) => a.nombre.localeCompare(b.nombre));
        emit('update:modelValue', data.data.nombre);
        nuevo.value = '';
    } catch (err) {
        alert(err.response?.data?.message || 'No se pudo agregar la prioridad.');
    } finally {
        agregando.value = false;
    }
}

async function eliminar(p) {
    if (!confirm(`¿Eliminar "${p.nombre}"?`)) return;
    try {
        await client.delete('/admin/prioridades/' + p.id);
        prioridades.value = prioridades.value.filter((x) => x.id !== p.id);
        if (props.modelValue === p.nombre) {
            emit('update:modelValue', props.permitirLimpiar ? '' : (prioridades.value[0]?.nombre ?? ''));
        }
    } catch (err) {
        alert(err.response?.data?.message || 'No se pudo eliminar la prioridad.');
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
