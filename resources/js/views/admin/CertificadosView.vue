<script setup>
import { onMounted, reactive, ref } from 'vue';
import client from '../../api/client';

const items = ref([]);
const meta = ref(null);
const error = ref('');
const cargando = ref(false);
const busqueda = ref('');
const pinGenerado = ref(null);

const accion = reactive({
    abierta: false,
    modo: 'emitir',
    usuario: null,
    certificado: null,
    dias: 365,
    pin: '',
    guardando: false,
});

const revocacion = reactive({
    abierta: false,
    usuario: null,
    motivo: '',
    guardando: false,
});

const estadoTexto = {
    pendiente_activacion: 'Pendiente de activación',
    vigente: 'Activo',
    por_vencer: 'Por vencer',
    vencido: 'Vencido',
    revocado: 'Revocado',
};

const estadoClase = {
    pendiente_activacion: 'bg-blue-100 text-blue-700',
    vigente: 'bg-green-100 text-green-700',
    por_vencer: 'bg-amber-100 text-amber-800',
    vencido: 'bg-red-100 text-red-700',
    revocado: 'bg-gray-100 text-gray-600',
};

async function cargar(page = 1) {
    cargando.value = true;
    error.value = '';
    try {
        const { data } = await client.get('/admin/certificados', {
            params: { page, buscar: busqueda.value || undefined },
        });
        items.value = data.data;
        meta.value = data.meta;
    } catch (err) {
        error.value = err.response?.data?.message || 'No se pudieron cargar los certificados.';
    } finally {
        cargando.value = false;
    }
}

onMounted(() => cargar());

function abrirEmitir(usuario) {
    accion.abierta = true;
    accion.modo = 'emitir';
    accion.usuario = usuario;
    accion.certificado = usuario.certificado;
    accion.dias = 365;
    accion.pin = '';
    error.value = '';
}

function abrirRenovar(usuario) {
    accion.abierta = true;
    accion.modo = 'renovar';
    accion.usuario = usuario;
    accion.certificado = usuario.certificado;
    accion.dias = 365;
    accion.pin = '';
    error.value = '';
}

function cerrarAccion() {
    accion.abierta = false;
    accion.usuario = null;
    accion.certificado = null;
    accion.pin = '';
}

async function confirmar() {
    if (!accion.usuario) return;

    accion.guardando = true;
    error.value = '';
    try {
        const payload = {
            dias_vigencia: Number(accion.dias),
            pin_activacion: accion.pin || null,
        };

        const { data } = accion.modo === 'renovar'
            ? await client.post(`/admin/certificados/${accion.certificado.id}/renovar`, payload)
            : await client.post('/admin/certificados', { ...payload, user_id: accion.usuario.id });

        pinGenerado.value = {
            pin: data.pin_activacion,
            usuario: data.data?.user?.name || accion.usuario.name,
        };

        cerrarAccion();
        await cargar();
    } catch (err) {
        if (err.response?.status === 422) {
            error.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            error.value = err.response?.data?.message || 'No se pudo emitir el certificado.';
        }
    } finally {
        accion.guardando = false;
    }
}

function abrirRevocar(usuario) {
    if (!usuario.certificado) return;

    revocacion.abierta = true;
    revocacion.usuario = usuario;
    revocacion.motivo = '';
    error.value = '';
}

function cerrarRevocar() {
    revocacion.abierta = false;
    revocacion.usuario = null;
    revocacion.motivo = '';
    revocacion.guardando = false;
    error.value = '';
}

async function confirmarRevocar() {
    if (!revocacion.usuario?.certificado) return;

    if (!revocacion.motivo.trim()) {
        error.value = 'Indique el motivo de la revocación.';
        return;
    }

    revocacion.guardando = true;
    error.value = '';
    try {
        await client.post(`/admin/certificados/${revocacion.usuario.certificado.id}/revocar`, {
            motivo: revocacion.motivo.trim(),
        });
        cerrarRevocar();
        await cargar();
    } catch (err) {
        if (err.response?.status === 422) {
            error.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            error.value = err.response?.data?.message || 'No se pudo revocar el certificado.';
        }
    } finally {
        revocacion.guardando = false;
    }
}

function puedeEmitir(usuario) {
    return !usuario.certificado || usuario.certificado.estado === 'revocado';
}

function puedeRenovar(usuario) {
    return Boolean(usuario.certificado) && usuario.certificado.estado !== 'revocado';
}

function puedeRevocar(usuario) {
    return Boolean(usuario.certificado) && usuario.certificado.estado !== 'revocado';
}

function formatearFecha(valor) {
    return valor ? new Date(valor).toLocaleString() : '—';
}

function formatearDia(valor) {
    return valor ? new Date(valor).toLocaleDateString() : '—';
}

function formatearArea(usuario) {
    return usuario.area?.siglas
        || usuario.area?.nombre
        || usuario.titular?.area?.siglas
        || usuario.titular?.area?.nombre
        || '—';
}

async function copiarPin() {
    if (!pinGenerado.value?.pin) return;

    try {
        await navigator.clipboard.writeText(pinGenerado.value.pin);
    } catch {}
}
</script>

<template>
    <div class="mx-auto max-w-6xl">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-ink">Administración de Certificados</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Genere, renueve o revoque el certificado de cada usuario. El PIN de activación se muestra una sola
                    vez; la contraseña de acceso del usuario nunca se solicita ni se almacena.
                </p>
            </div>
            <form class="flex items-end gap-2" @submit.prevent="cargar(1)">
                <label class="text-sm font-medium">
                    Buscar
                    <input
                        v-model="busqueda"
                        type="text"
                        placeholder="Nombre, correo, rol o área"
                        class="mt-1 w-56 rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                </label>
                <button type="submit" class="rounded border px-3 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    Filtrar
                </button>
            </form>
        </div>

        <div v-if="error" class="mt-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ error }}
        </div>

        <div
            v-if="pinGenerado"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="pinGenerado = null"
        >
            <div class="w-full max-w-lg rounded-lg bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-ink">PIN de activación generado</h2>
                        <p class="text-sm text-gray-500">{{ pinGenerado.usuario }}</p>
                    </div>
                    <button
                        type="button"
                        class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Cerrar"
                        @click="pinGenerado = null"
                    >
                        ✕
                    </button>
                </div>

                <div class="mt-4 rounded border border-amber-300 bg-amber-50 p-4 text-center">
                    <p class="font-mono text-3xl tracking-widest text-amber-900">{{ pinGenerado.pin }}</p>
                </div>

                <p class="mt-3 text-sm text-amber-800">
                    Entréguelo por un canal seguro. No se volverá a mostrar y no se guarda en la base de datos.
                </p>

                <div class="mt-4 flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded border px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                        @click="copiarPin"
                    >
                        Copiar PIN
                    </button>
                    <button
                        type="button"
                        class="rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700"
                        @click="pinGenerado = null"
                    >
                        Entendido
                    </button>
                </div>
            </div>
        </div>

        <section v-if="accion.abierta" class="mt-4 rounded-lg border border-primary-200 bg-primary-50/50 p-4">
            <h2 class="text-sm font-semibold text-primary-800">
                {{ accion.modo === 'renovar' ? 'Renovar' : 'Generar' }} certificado ·
                {{ accion.usuario?.name }}
            </h2>
            <p class="mt-1 text-xs text-gray-600">
                {{ accion.modo === 'renovar'
                    ? 'El certificado anterior se revocará y su llave privada se eliminará.'
                    : 'Se generará un par de llaves RSA y un contenedor PKCS#12 protegido con el PIN de activación.' }}
            </p>

            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <label class="text-sm font-medium">
                    Vigencia (días)
                    <input
                        v-model="accion.dias"
                        type="number"
                        min="1"
                        max="3650"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                </label>
                <label class="text-sm font-medium sm:col-span-2">
                    PIN de activación (opcional)
                    <input
                        v-model="accion.pin"
                        type="text"
                        minlength="6"
                        maxlength="64"
                        placeholder="Si lo deja vacío se genera uno aleatorio"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                </label>
            </div>

            <div class="mt-3 flex flex-wrap gap-3">
                <button
                    type="button"
                    class="rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:opacity-50"
                    :disabled="accion.guardando"
                    @click="confirmar"
                >
                    {{ accion.guardando
                        ? 'Procesando…'
                        : (accion.modo === 'renovar' ? 'Renovar certificado' : 'Generar certificado') }}
                </button>
                <button type="button" class="rounded border px-4 py-2 text-sm text-gray-600 hover:bg-gray-100" @click="cerrarAccion">
                    Cancelar
                </button>
            </div>
        </section>

        <p v-if="cargando" class="mt-6 text-sm text-gray-500">Cargando…</p>

        <div v-else class="mt-4 overflow-x-auto rounded-lg border bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b bg-primary-700 text-xs font-medium uppercase text-white">
                    <tr>
                        <th class="px-3 py-2">Usuario</th>
                        <th class="px-3 py-2">Rol / Área</th>
                        <th class="px-3 py-2">Certificado</th>
                        <th class="px-3 py-2">Estado</th>
                        <th class="px-3 py-2">Vigencia</th>
                        <th class="px-3 py-2 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!items.length">
                        <td colspan="6" class="px-3 py-5 text-center text-gray-500">Sin usuarios registrados.</td>
                    </tr>
                    <tr v-for="usuario in items" :key="usuario.id" class="border-b last:border-0 align-top">
                        <td class="px-3 py-3">
                            <p class="font-medium">{{ usuario.name }}</p>
                            <p class="text-xs text-gray-500">{{ usuario.email }}</p>
                            <span v-if="!usuario.activo" class="text-xs text-red-600">Inactivo</span>
                        </td>
                        <td class="px-3 py-3 text-xs text-gray-600">
                            <p>{{ usuario.roles?.map((rol) => rol.name).join(', ') || '—' }}</p>
                            <p class="text-gray-400">{{ formatearArea(usuario) }}</p>
                        </td>
                        <td class="px-3 py-3 text-xs">
                            <template v-if="usuario.certificado">
                                <p class="font-mono text-[11px] text-gray-700" :title="usuario.certificado.serial">
                                    {{ usuario.certificado.serial }}
                                </p>
                                <p class="text-gray-500">{{ usuario.certificado.algoritmo }} · {{ usuario.certificado.fingerprint.slice(0, 16) }}…</p>
                                <p v-if="usuario.certificado.activado_at" class="text-gray-400">
                                    Activado {{ formatearFecha(usuario.certificado.activado_at) }}
                                </p>
                            </template>
                            <span v-else class="text-gray-400">Sin certificado</span>
                        </td>
                        <td class="px-3 py-3">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="usuario.certificado ? estadoClase[usuario.certificado.estado] : 'bg-gray-100 text-gray-600'"
                            >
                                {{ usuario.certificado ? estadoTexto[usuario.certificado.estado] : 'Sin certificado' }}
                            </span>
                            <p v-if="usuario.certificado && usuario.certificado.revocado_at" class="mt-1 text-xs text-gray-500">
                                Revocado {{ formatearFecha(usuario.certificado.revocado_at) }}
                            </p>
                            <p v-if="usuario.certificado?.motivo_revocacion" class="mt-1 text-xs text-gray-500">
                                Motivo: {{ usuario.certificado.motivo_revocacion }}
                            </p>
                        </td>
                        <td class="px-3 py-3 text-xs text-gray-600">
                            <template v-if="usuario.certificado">
                                {{ formatearDia(usuario.certificado.valido_desde) }} —
                                {{ formatearDia(usuario.certificado.valido_hasta) }}
                                <p v-if="usuario.certificado.estado === 'por_vencer'" class="text-amber-700">
                                    Vence en {{ usuario.certificado.dias_para_vencer }} días
                                </p>
                            </template>
                            <span v-else>—</span>
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap justify-end gap-2 text-xs">
                                <button
                                    v-if="puedeEmitir(usuario)"
                                    type="button"
                                    class="rounded border px-3 py-1.5 text-primary-700 hover:bg-primary-50"
                                    @click="abrirEmitir(usuario)"
                                >
                                    Generar certificado
                                </button>
                                <button
                                    v-if="puedeRenovar(usuario)"
                                    type="button"
                                    class="rounded border px-3 py-1.5 text-primary-700 hover:bg-primary-50"
                                    @click="abrirRenovar(usuario)"
                                >
                                    Renovar
                                </button>
                                <button
                                    v-if="puedeRevocar(usuario)"
                                    type="button"
                                    class="rounded border px-3 py-1.5 text-red-700 hover:bg-red-50"
                                    @click="abrirRevocar(usuario)"
                                >
                                    Revocar
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="meta && meta.last_page > 1" class="mt-4 flex items-center justify-between text-sm text-gray-600">
            <span>Página {{ meta.current_page }} de {{ meta.last_page }}</span>
            <div class="flex gap-2">
                <button
                    type="button"
                    class="rounded border px-3 py-1.5 disabled:opacity-40"
                    :disabled="meta.current_page <= 1"
                    @click="cargar(meta.current_page - 1)"
                >
                    Anterior
                </button>
                <button
                    type="button"
                    class="rounded border px-3 py-1.5 disabled:opacity-40"
                    :disabled="meta.current_page >= meta.last_page"
                    @click="cargar(meta.current_page + 1)"
                >
                    Siguiente
                </button>
            </div>
        </div>

        <div
            v-if="revocacion.abierta"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="cerrarRevocar"
        >
            <div class="w-full max-w-lg rounded-lg bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-ink">Revocar certificado</h2>
                        <p class="text-sm text-gray-500">
                            {{ revocacion.usuario?.name }} ·
                            <span class="font-mono">{{ revocacion.usuario?.certificado?.serial }}</span>
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Cerrar"
                        @click="cerrarRevocar"
                    >
                        ✕
                    </button>
                </div>

                <p class="mt-3 text-sm text-gray-700">
                    La llave privada se eliminará del almacenamiento y el usuario no podrá firmar más volantes con este
                    certificado.
                </p>

                <label class="mt-4 block text-sm font-medium">
                    Motivo de la revocación
                    <textarea
                        v-model="revocacion.motivo"
                        rows="3"
                        maxlength="255"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                        placeholder="Ej. Compromiso de la llave privada, baja del usuario, renovación..."
                    ></textarea>
                </label>

                <div v-if="error" class="mt-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ error }}
                </div>

                <div class="mt-4 flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded border px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                        @click="cerrarRevocar"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        class="rounded bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-50"
                        :disabled="revocacion.guardando"
                        @click="confirmarRevocar"
                    >
                        {{ revocacion.guardando ? 'Revocando…' : 'Revocar certificado' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
