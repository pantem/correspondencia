<script setup>
import { computed, onMounted, ref } from 'vue';
import client from '../../api/client';

const items = ref([]);
const error = ref('');
const cargando = ref(false);
const guardandoId = ref(null);

async function cargar() {
    cargando.value = true;
    try {
        const { data } = await client.get('/admin/areas', { params: { todas: 1 } });
        items.value = data.data;
    } catch (err) {
        error.value = err.response?.data?.message || 'Error al cargar la jerarquía de áreas.';
    } finally {
        cargando.value = false;
    }
}

onMounted(cargar);

function descendientesDe(id) {
    const resultado = new Set();
    const pila = [Number(id)];

    while (pila.length) {
        const actual = pila.pop();

        for (const area of items.value) {
            if (Number(area.parent_id) === actual && !resultado.has(area.id)) {
                resultado.add(area.id);
                pila.push(area.id);
            }
        }
    }

    return resultado;
}

function candidatosPadre(area) {
    const prohibidos = descendientesDe(area.id);
    prohibidos.add(area.id);

    return items.value.filter((item) => !prohibidos.has(item.id));
}

const ordenados = computed(() => {
    const porPadre = new Map();

    for (const area of items.value) {
        const clave = area.parent_id ?? 0;
        if (!porPadre.has(clave)) {
            porPadre.set(clave, []);
        }
        porPadre.get(clave).push(area);
    }

    const resultado = [];
    const visitados = new Set();

    const recorrer = (padreId, nivel) => {
        for (const area of porPadre.get(padreId) || []) {
            if (visitados.has(area.id)) {
                continue;
            }
            visitados.add(area.id);
            resultado.push({ area, nivel });
            recorrer(area.id, nivel + 1);
        }
    };

    recorrer(0, 0);

    for (const area of items.value) {
        if (!visitados.has(area.id)) {
            resultado.push({ area, nivel: 0 });
        }
    }

    return resultado;
});

async function guardarPadre(area) {
    guardandoId.value = area.id;
    error.value = '';

    try {
        await client.put(`/admin/areas/${area.id}`, {
            parent_id: area.parent_id === '' ? null : area.parent_id,
        });
        await cargar();
    } catch (err) {
        if (err.response?.status === 422) {
            error.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            error.value = err.response?.data?.message || 'No se pudo actualizar la jerarquía.';
        }
        await cargar();
    } finally {
        guardandoId.value = null;
    }
}
</script>

<template>
    <div class="mx-auto max-w-4xl">
        <h1 class="text-xl font-semibold text-ink">Jerarquía de áreas</h1>
        <p class="mt-1 text-sm text-gray-600">
            Las áreas sin padre son direcciones raíz y pueden turnar a cualquier rama. Las áreas subordinadas solo pueden turnar dentro de su propia rama.
        </p>

        <div v-if="error" class="mt-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ error }}
        </div>

        <div class="mt-4 overflow-x-auto rounded-lg border bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b bg-primary-700 text-xs font-medium uppercase text-white">
                    <tr>
                        <th class="px-4 py-3">Área</th>
                        <th class="px-4 py-3">Área padre</th>
                        <th class="px-4 py-3">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="cargando">
                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">Cargando…</td>
                    </tr>
                    <tr v-else-if="!items.length">
                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">Sin áreas registradas.</td>
                    </tr>
                    <tr
                        v-for="fila in ordenados"
                        :key="fila.area.id"
                        class="border-b last:border-0 hover:bg-gray-50"
                    >
                        <td class="px-4 py-3">
                            <div :style="{ paddingLeft: `${fila.nivel * 1.25}rem` }">
                                <span v-if="fila.nivel" class="mr-1 text-gray-400">↳</span>
                                <span class="font-medium">{{ fila.area.nombre }}</span>
                                <span v-if="fila.area.siglas" class="ml-2 text-xs text-gray-500">{{ fila.area.siglas }}</span>
                                <span v-if="!fila.area.parent_id" class="ml-2 rounded-full bg-primary-100 px-2 py-0.5 text-[10px] font-medium uppercase text-primary-700">
                                    Raíz
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <select
                                v-model="fila.area.parent_id"
                                class="w-72 rounded border border-gray-300 px-3 py-2 text-sm disabled:bg-gray-100"
                                :disabled="guardandoId === fila.area.id"
                                @change="guardarPadre(fila.area)"
                            >
                                <option :value="null">— Sin padre (dirección raíz) —</option>
                                <option v-for="opcion in candidatosPadre(fila.area)" :key="opcion.id" :value="opcion.id">
                                    {{ opcion.nombre }}
                                </option>
                            </select>
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs"
                                :class="fila.area.activo ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'"
                            >
                                {{ fila.area.activo ? 'Activa' : 'Inactiva' }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="mt-3 text-xs text-gray-500">
            Para crear áreas nuevas usa Catálogos → Áreas; después asígnales su padre en esta pantalla.
        </p>
    </div>
</template>
