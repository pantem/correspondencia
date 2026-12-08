<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import client from '../api/client';
import { abrirEnNuevaVentana, descargar } from '../api/descargar';
import ProcedenciaSelect from '../components/ProcedenciaSelect.vue';
import SideIcon from '../components/SideIcon.vue';
import { useAuthStore } from '../stores/auth';

const iconoCopia = 'M9 12.75 11.25 15 15 9.75M7.5 3.75h9A1.5 1.5 0 0 1 18 5.25v13.5A1.5 1.5 0 0 1 16.5 20.25h-9A1.5 1.5 0 0 1 6 18.75V5.25A1.5 1.5 0 0 1 7.5 3.75Z';
const iconoRegistrar = 'M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z';
const iconoConsultar = 'm21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z';
const iconoSubir = 'M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 8.25 12 3.75 7.5 8.25M12 3.75v12';

const auth = useAuthStore();
const puedeRegistrar = computed(() => auth.has('documents.upload'));
const tab = ref(puedeRegistrar.value ? 'registrar' : 'consultas');
const form = reactive({
    folio: '',
    procedencia: '',
    recepcion_por: 'correo_fisico',
    fecha: new Date().toISOString().slice(0, 10),
    dependencia: '',
    remitente: '',
    cargo: '',
    numero_oficio: '',
    asunto: '',
    codigo_vivienda: '',
    resumen: '',
});
const documento = ref(null);
const inputArchivo = ref(null);
const arrastrando = ref(false);
const errores = ref({});
const error = ref('');
const exito = ref('');
const guardando = ref(false);

const copias = ref([]);
const meta = ref(null);
const buscando = ref('');
const cargandoLista = ref(false);
const errorLista = ref('');
const seleccionada = ref(null);

function elegirArchivo(event) {
    documento.value = event.target.files?.[0] ?? null;
    error.value = '';
    if (errores.value.documento) {
        delete errores.value.documento;
    }
}

function soltarArchivo(event) {
    arrastrando.value = false;
    const archivo = event.dataTransfer?.files?.[0];
    if (!archivo) return;

    if (archivo.type !== 'application/pdf' && !archivo.name.toLowerCase().endsWith('.pdf')) {
        error.value = 'El documento debe ser un archivo PDF.';
        return;
    }

    documento.value = archivo;
    error.value = '';
    if (errores.value.documento) {
        delete errores.value.documento;
    }
}

function limpiarFormulario() {
    Object.assign(form, {
        folio: '',
        procedencia: '',
        recepcion_por: 'correo_fisico',
        fecha: new Date().toISOString().slice(0, 10),
        dependencia: '',
        remitente: '',
        cargo: '',
        numero_oficio: '',
        asunto: '',
        codigo_vivienda: '',
        resumen: '',
    });
    documento.value = null;
    errores.value = {};
    if (inputArchivo.value) {
        inputArchivo.value.value = '';
    }
}

async function guardar() {
    error.value = '';
    exito.value = '';
    errores.value = {};

    if (!documento.value) {
        errores.value = { documento: ['Selecciona el documento PDF.'] };
        return;
    }

    guardando.value = true;
    try {
        const datos = new FormData();
        Object.entries(form).forEach(([clave, valor]) => {
            if (valor !== '' && valor !== null) {
                datos.append(clave, valor);
            }
        });
        datos.append('documento', documento.value);

        const { data } = await client.post('/copias-conocimiento', datos);
        exito.value = `Copia ${data.data.folio} registrada correctamente.`;
        limpiarFormulario();
        tab.value = 'consultas';
        await cargarCopias(1);
    } catch (err) {
        if (err.response?.status === 422) {
            errores.value = err.response.data.errors || {};
        } else {
            error.value = err.response?.data?.message || 'No se pudo registrar la copia.';
        }
    } finally {
        guardando.value = false;
    }
}

function cambiarTab(nuevo) {
    tab.value = nuevo;
    if (nuevo === 'consultas') {
        cargarCopias(meta.value?.current_page || 1);
    }
}

async function cargarCopias(page = 1) {
    cargandoLista.value = true;
    errorLista.value = '';
    try {
        const params = { page };
        if (buscando.value.trim()) {
            params.buscar = buscando.value.trim();
        }
        const { data } = await client.get('/copias-conocimiento', { params });
        copias.value = data.data;
        meta.value = data.meta;
    } catch (err) {
        errorLista.value = err.response?.data?.message || 'No se pudieron cargar las copias.';
    } finally {
        cargandoLista.value = false;
    }
}

function limpiarBusqueda() {
    buscando.value = '';
    cargarCopias(1);
}

function ver(copia) {
    seleccionada.value = copia;
}

async function abrirPdf(copia) {
    try {
        await abrirEnNuevaVentana(`/copias-conocimiento/${copia.id}/archivo`);
    } catch {
        errorLista.value = 'No se pudo abrir el documento.';
    }
}

async function descargarCopia(copia) {
    try {
        await descargar(`/copias-conocimiento/${copia.id}/descargar`, copia.original_name || `${copia.folio}.pdf`);
    } catch {
        errorLista.value = 'No se pudo descargar el documento.';
    }
}

function etiquetaRecepcion(valor) {
    return valor === 'correo_electronico' ? 'Correo electrónico' : 'Correo físico';
}

function formatearFecha(fecha) {
    if (!fecha) return '—';
    const [anio, mes, dia] = fecha.split('-');
    return `${dia}/${mes}/${anio}`;
}

onMounted(() => {
    if (!puedeRegistrar.value) {
        cargarCopias(1);
    }
});
</script>

<template>
    <div>
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                <SideIcon :path="iconoCopia" class="h-5 w-5" />
            </span>
            <div>
                <h1 class="text-xl font-semibold text-ink">Copia de conocimiento</h1>
                <p class="text-sm text-gray-500">Registro de documentos recibidos en copia de conocimiento.</p>
            </div>
        </div>

        <div class="mt-4 inline-flex rounded-lg border border-primary-100 bg-white p-1">
            <button
                v-if="puedeRegistrar"
                type="button"
                class="flex items-center gap-2 rounded-md px-4 py-2 text-sm font-medium transition-colors"
                :class="tab === 'registrar' ? 'bg-primary-600 text-white' : 'text-gray-600 hover:bg-primary-50'"
                @click="cambiarTab('registrar')"
            >
                <SideIcon :path="iconoRegistrar" />
                Registrar copia
            </button>
            <button
                type="button"
                class="flex items-center gap-2 rounded-md px-4 py-2 text-sm font-medium transition-colors"
                :class="tab === 'consultas' ? 'bg-primary-600 text-white' : 'text-gray-600 hover:bg-primary-50'"
                @click="cambiarTab('consultas')"
            >
                <SideIcon :path="iconoConsultar" />
                Consultas
            </button>
        </div>

        <div v-if="exito" class="mt-4 rounded border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
            {{ exito }}
        </div>
        <div v-if="error" class="mt-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ error }}
        </div>

        <form
            v-if="tab === 'registrar' && puedeRegistrar"
            class="mt-4 max-w-3xl rounded-lg border border-primary-100 bg-white p-6"
            @submit.prevent="guardar"
        >
            <h2 class="flex items-center gap-2 text-base font-semibold text-ink">
                <SideIcon :path="iconoCopia" class="text-primary-600" />
                Registrar copia de conocimiento
            </h2>

            <div class="mt-4 grid grid-cols-1 gap-4">
                <label class="text-sm font-medium">
                    Folio *
                    <input
                        v-model="form.folio"
                        type="text"
                        required
                        maxlength="30"
                        placeholder="Ej. 0001-2027"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                    <span v-if="errores.folio" class="mt-1 block text-xs text-red-600">{{ errores.folio[0] }}</span>
                </label>

                <label class="text-sm font-medium">
                    Procedencia *
                    <ProcedenciaSelect v-model="form.procedencia" />
                    <span v-if="errores.procedencia" class="mt-1 block text-xs text-red-600">{{ errores.procedencia[0] }}</span>
                </label>

                <fieldset class="text-sm font-medium">
                    <legend>Recepción por *</legend>
                    <div class="mt-2 flex flex-wrap gap-6">
                        <label class="flex items-center gap-2 font-normal">
                            <input v-model="form.recepcion_por" type="radio" value="correo_fisico" class="text-primary-600" />
                            Correo físico
                        </label>
                        <label class="flex items-center gap-2 font-normal">
                            <input v-model="form.recepcion_por" type="radio" value="correo_electronico" class="text-primary-600" />
                            Correo electrónico
                        </label>
                    </div>
                    <span v-if="errores.recepcion_por" class="mt-1 block text-xs text-red-600">{{ errores.recepcion_por[0] }}</span>
                </fieldset>

                <label class="text-sm font-medium">
                    Fecha *
                    <input
                        v-model="form.fecha"
                        type="date"
                        required
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                    <span v-if="errores.fecha" class="mt-1 block text-xs text-red-600">{{ errores.fecha[0] }}</span>
                </label>

                <label class="text-sm font-medium">
                    Dependencia *
                    <input
                        v-model="form.dependencia"
                        type="text"
                        required
                        maxlength="255"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                    <span v-if="errores.dependencia" class="mt-1 block text-xs text-red-600">{{ errores.dependencia[0] }}</span>
                </label>

                <label class="text-sm font-medium">
                    Remitente *
                    <input
                        v-model="form.remitente"
                        type="text"
                        required
                        maxlength="255"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                    <span v-if="errores.remitente" class="mt-1 block text-xs text-red-600">{{ errores.remitente[0] }}</span>
                </label>

                <label class="text-sm font-medium">
                    Cargo *
                    <input
                        v-model="form.cargo"
                        type="text"
                        required
                        maxlength="255"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                    <span v-if="errores.cargo" class="mt-1 block text-xs text-red-600">{{ errores.cargo[0] }}</span>
                </label>

                <label class="text-sm font-medium">
                    Número de Oficio
                    <input
                        v-model="form.numero_oficio"
                        type="text"
                        maxlength="100"
                        placeholder="Ej. SG/1234/2026"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                    <span v-if="errores.numero_oficio" class="mt-1 block text-xs text-red-600">{{ errores.numero_oficio[0] }}</span>
                </label>

                <label class="text-sm font-medium">
                    Asunto *
                    <input
                        v-model="form.asunto"
                        type="text"
                        required
                        maxlength="500"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                    <span v-if="errores.asunto" class="mt-1 block text-xs text-red-600">{{ errores.asunto[0] }}</span>
                </label>

                <label class="text-sm font-medium">
                    Código de vivienda
                    <input
                        v-model="form.codigo_vivienda"
                        type="text"
                        maxlength="100"
                        placeholder="Ej. CV-000123"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    />
                    <span v-if="errores.codigo_vivienda" class="mt-1 block text-xs text-red-600">{{ errores.codigo_vivienda[0] }}</span>
                </label>

                <label class="text-sm font-medium">
                    Resumen
                    <textarea
                        v-model="form.resumen"
                        rows="3"
                        maxlength="500"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                    ></textarea>
                    <span class="mt-1 block text-right text-xs font-normal text-gray-500">{{ form.resumen.length }}/500</span>
                    <span v-if="errores.resumen" class="mt-1 block text-xs text-red-600">{{ errores.resumen[0] }}</span>
                </label>

                <div class="text-sm font-medium">
                    Documento (PDF) *
                    <div
                        class="mt-1 flex flex-col items-center justify-center rounded-lg border-2 border-dashed px-6 py-8 text-center transition-colors"
                        :class="arrastrando ? 'border-primary-500 bg-primary-50' : 'border-primary-200 bg-primary-50/40'"
                        @dragover.prevent="arrastrando = true"
                        @dragleave.prevent="arrastrando = false"
                        @drop.prevent="soltarArchivo"
                    >
                        <SideIcon :path="iconoSubir" class="h-8 w-8 text-primary-600" />
                        <p class="mt-2 text-sm font-normal text-gray-700">Selecciona o arrastra el archivo aquí</p>
                        <button
                            type="button"
                            class="mt-2 rounded border border-primary-300 bg-white px-4 py-1.5 text-sm font-medium text-primary-700 hover:bg-primary-50"
                            @click="inputArchivo?.click()"
                        >
                            Seleccionar archivo
                        </button>
                        <input
                            ref="inputArchivo"
                            type="file"
                            accept="application/pdf,.pdf"
                            class="hidden"
                            @change="elegirArchivo"
                        />
                        <p class="mt-2 text-xs font-normal text-gray-500">Formato: PDF | Tamaño máximo: 20 MB</p>
                        <p v-if="documento" class="mt-2 text-sm font-medium text-primary-700">{{ documento.name }}</p>
                    </div>
                    <span v-if="errores.documento" class="mt-1 block text-xs text-red-600">{{ errores.documento[0] }}</span>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    class="rounded border px-5 py-2 text-sm text-gray-600 hover:bg-gray-100"
                    @click="limpiarFormulario"
                >
                    Cancelar
                </button>
                <button
                    type="submit"
                    :disabled="guardando"
                    class="rounded bg-primary-600 px-5 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:opacity-50"
                >
                    {{ guardando ? 'Guardando…' : 'Guardar' }}
                </button>
            </div>
        </form>

        <div v-else class="mt-4">
            <form
                class="flex flex-wrap items-end gap-3 rounded-lg border border-primary-100 bg-white p-4"
                @submit.prevent="cargarCopias(1)"
            >
                <label class="min-w-56 flex-1 text-sm">
                    Buscar
                    <input
                        v-model="buscando"
                        type="text"
                        placeholder="Folio, asunto, remitente o dependencia"
                        class="mt-1 w-full rounded border border-gray-300 px-3 py-1.5 text-sm"
                    />
                </label>
                <button type="submit" class="rounded bg-primary-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-primary-700">
                    Buscar
                </button>
                <button
                    type="button"
                    class="rounded border px-4 py-1.5 text-sm text-gray-600 hover:bg-gray-100"
                    @click="limpiarBusqueda"
                >
                    Limpiar
                </button>
            </form>

            <div v-if="errorLista" class="mt-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                {{ errorLista }}
            </div>

            <div class="mt-4 overflow-x-auto rounded-lg border bg-white">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b bg-primary-700 text-xs font-medium uppercase text-white">
                        <tr>
                            <th class="px-4 py-3">Folio</th>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Procedencia</th>
                            <th class="px-4 py-3">Remitente</th>
                            <th class="px-4 py-3">Asunto</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="cargandoLista">
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">Cargando…</td>
                        </tr>
                        <tr v-else-if="!copias.length">
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">No hay copias registradas.</td>
                        </tr>
                        <tr
                            v-for="copia in copias"
                            :key="copia.id"
                            class="border-b last:border-0 hover:bg-gray-50"
                        >
                            <td class="px-4 py-3 font-mono">{{ copia.folio }}</td>
                            <td class="px-4 py-3">{{ formatearFecha(copia.fecha) }}</td>
                            <td class="px-4 py-3">{{ copia.procedencia }}</td>
                            <td class="px-4 py-3">{{ copia.remitente }}</td>
                            <td class="max-w-xs truncate px-4 py-3" :title="copia.asunto">{{ copia.asunto }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-3">
                                    <button type="button" class="text-primary-700 hover:underline" @click="ver(copia)">
                                        Ver
                                    </button>
                                    <button type="button" class="text-primary-700 hover:underline" @click="descargarCopia(copia)">
                                        Descargar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="meta" class="mt-3 flex items-center justify-between text-sm text-gray-600">
                <span>
                    Página {{ meta.current_page }} de {{ meta.last_page }} — {{ meta.total }} documentos
                </span>
                <div class="flex gap-2">
                    <button
                        type="button"
                        class="rounded border px-3 py-1.5 disabled:opacity-40"
                        :disabled="meta.current_page <= 1"
                        @click="cargarCopias(meta.current_page - 1)"
                    >
                        Anterior
                    </button>
                    <button
                        type="button"
                        class="rounded border px-3 py-1.5 disabled:opacity-40"
                        :disabled="meta.current_page >= meta.last_page"
                        @click="cargarCopias(meta.current_page + 1)"
                    >
                        Siguiente
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="seleccionada"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="seleccionada = null"
        >
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-lg bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-ink">Copia de conocimiento</h2>
                        <p class="font-mono text-sm text-primary-700">{{ seleccionada.folio }}</p>
                    </div>
                    <button
                        type="button"
                        class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Cerrar"
                        @click="seleccionada = null"
                    >
                        ✕
                    </button>
                </div>

                <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-gray-500">Fecha</dt>
                        <dd class="font-medium">{{ formatearFecha(seleccionada.fecha) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Procedencia</dt>
                        <dd class="font-medium">{{ seleccionada.procedencia }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Recepción por</dt>
                        <dd class="font-medium">{{ etiquetaRecepcion(seleccionada.recepcion_por) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Dependencia</dt>
                        <dd class="font-medium">{{ seleccionada.dependencia }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Remitente</dt>
                        <dd class="font-medium">{{ seleccionada.remitente }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Cargo</dt>
                        <dd class="font-medium">{{ seleccionada.cargo }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Número de Oficio</dt>
                        <dd class="font-medium">{{ seleccionada.numero_oficio || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Código de vivienda</dt>
                        <dd class="font-medium">{{ seleccionada.codigo_vivienda || '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Asunto</dt>
                        <dd class="font-medium">{{ seleccionada.asunto }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Resumen</dt>
                        <dd class="whitespace-pre-line font-medium">{{ seleccionada.resumen || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Archivo</dt>
                        <dd class="font-medium">{{ seleccionada.original_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Registrado por</dt>
                        <dd class="font-medium">{{ seleccionada.user?.name || '—' }}</dd>
                    </div>
                </dl>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <button
                        type="button"
                        class="rounded border px-4 py-2 text-sm text-gray-600 hover:bg-gray-100"
                        @click="seleccionada = null"
                    >
                        Cerrar
                    </button>
                    <button
                        type="button"
                        class="rounded border border-primary-300 px-4 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50"
                        @click="descargarCopia(seleccionada)"
                    >
                        Descargar
                    </button>
                    <button
                        type="button"
                        class="rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700"
                        @click="abrirPdf(seleccionada)"
                    >
                        Abrir PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
