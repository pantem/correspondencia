<script setup>
import { onMounted, reactive, ref } from 'vue';
import client from '../../api/client';

const items = ref([]);
const permisos = ref([]);
const error = ref('');
const cargando = ref(false);
const editId = ref(null);

const protegidos = ['admin', 'oficialia', 'area', 'responsable'];

const form = reactive({
    name: '',
    slug: '',
    permission_ids: [],
});

async function cargar() {
    cargando.value = true;
    error.value = '';
    try {
        const { data } = await client.get('/admin/roles');
        items.value = data.data;
    } catch (err) {
        error.value = err.response?.data?.message || 'Error al cargar perfiles.';
    } finally {
        cargando.value = false;
    }
}

async function cargarPermisos() {
    const { data } = await client.get('/admin/permissions');
    permisos.value = data.data;
}

onMounted(() => {
    cargar();
    cargarPermisos();
});

function esProtegido(item) {
    return protegidos.includes(item.slug);
}

function nuevo() {
    editId.value = null;
    form.name = '';
    form.slug = '';
    form.permission_ids = [];
}

function editar(item) {
    editId.value = item.id;
    form.name = item.name;
    form.slug = item.slug;
    form.permission_ids = item.permissions?.map((p) => p.id) || [];
}

async function guardar() {
    error.value = '';
    const payload = {
        name: form.name,
        permission_ids: form.permission_ids,
    };
    if (!editId.value) {
        payload.slug = form.slug;
    }

    try {
        if (editId.value) {
            await client.put(`/admin/roles/${editId.value}`, payload);
        } else {
            await client.post('/admin/roles', payload);
        }
        nuevo();
        await cargar();
    } catch (err) {
        if (err.response?.status === 422) {
            error.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            error.value = err.response?.data?.message || 'No se pudo guardar el perfil.';
        }
    }
}

async function eliminar(item) {
    if (!window.confirm(`¿Eliminar el perfil "${item.name}"?`)) {
        return;
    }

    error.value = '';
    try {
        await client.delete(`/admin/roles/${item.id}`);
        if (editId.value === item.id) {
            nuevo();
        }
        await cargar();
    } catch (err) {
        error.value = err.response?.data?.message || 'No se pudo eliminar el perfil.';
    }
}
</script>

<template>
    <div class="mx-auto max-w-5xl">
        <h1 class="text-xl font-semibold text-ink">Roles y permisos</h1>

        <div v-if="error" class="mt-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ error }}
        </div>

        <form class="mt-4 grid grid-cols-1 gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" @submit.prevent="guardar">
            <label class="text-sm font-medium">
                Nombre *
                <input v-model="form.name" type="text" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm" />
            </label>
            <label class="text-sm font-medium">
                Clave *
                <input
                    v-model="form.slug"
                    type="text"
                    required
                    :disabled="editId && form.slug"
                    pattern="[a-z0-9_\-]+"
                    class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm disabled:bg-gray-100"
                />
                <span class="mt-1 block text-xs text-gray-500">Identificador único (minúsculas, sin espacios).</span>
            </label>
            <fieldset class="sm:col-span-2">
                <legend class="text-sm font-medium">Permisos</legend>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <label v-for="permiso in permisos" :key="permiso.id" class="flex items-start gap-2 text-sm">
                        <input v-model="form.permission_ids" type="checkbox" :value="permiso.id" class="mt-0.5" />
                        <span>
                            {{ permiso.name }}
                            <span class="block text-xs text-gray-500">{{ permiso.slug }}</span>
                        </span>
                    </label>
                </div>
            </fieldset>
            <div class="flex gap-3 sm:col-span-2">
                <button type="submit" class="rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    {{ editId ? 'Guardar cambios' : 'Crear perfil' }}
                </button>
                <button v-if="editId" type="button" class="rounded border px-4 py-2 text-sm text-gray-600 hover:bg-gray-100" @click="nuevo">
                    Cancelar
                </button>
            </div>
        </form>

        <div class="mt-4 overflow-x-auto rounded-lg border bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b bg-primary-700 text-xs font-medium uppercase text-white">
                    <tr>
                        <th class="px-4 py-3">Perfil</th>
                        <th class="px-4 py-3">Clave</th>
                        <th class="px-4 py-3">Permisos</th>
                        <th class="px-4 py-3">Usuarios</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="cargando">
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">Cargando…</td>
                    </tr>
                    <tr v-else-if="!items.length">
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">Sin perfiles registrados.</td>
                    </tr>
                    <tr v-for="item in items" :key="item.id" class="border-b last:border-0 hover:bg-gray-50">
                        <td class="px-4 py-3">
                            {{ item.name }}
                            <span v-if="esProtegido(item)" class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] uppercase text-gray-500">
                                base
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ item.slug }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">
                            {{ item.permissions?.length || 0 }} asignados
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ item.users_count ?? 0 }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" class="text-primary-700 hover:underline" @click="editar(item)">Editar</button>
                            <button
                                v-if="!esProtegido(item)"
                                type="button"
                                class="ml-3 text-red-600 hover:underline"
                                @click="eliminar(item)"
                            >
                                Eliminar
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
