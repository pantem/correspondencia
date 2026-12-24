<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import client from '../api/client';
import { abrirEnNuevaVentana, descargar } from '../api/descargar';
import ProcedenciaSelect from '../components/ProcedenciaSelect.vue';
import SideIcon from '../components/SideIcon.vue';
import Spinner from '../components/Spinner.vue';
import { useAuthStore } from '../stores/auth';

const iconoCopia = 'M9 12.75 11.25 15 15 9.75M7.5 3.75h9A1.5 1.5 0 0 1 18 5.25v13.5A1.5 1.5 0 0 1 16.5 20.25h-9A1.5 1.5 0 0 1 6 18.75V5.25A1.5 1.5 0 0 1 7.5 3.75Z';
const iconoRegistrar = 'M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z';
const iconoConsultar = 'm21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z';
const iconoSubir = 'M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 8.25 12 3.75 7.5 8.25M12 3.75v12';

const auth = useAuthStore();
const puedeRegistrar = computed(() => auth.has('documents.upload') && !auth.user?.es_asistente);
const puedeTurnarCopia = computed(() => Boolean(auth.user?.roles?.some((rol) => rol.slug === 'admin') && auth.has('documents.turn')));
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
const titulares = ref([]);
const copiaTurno = ref(null);
const formTurnoCopia = reactive({
    responsable_id: '',
    instrucciones: '',
});
const guardandoTurnoCopia = ref(false);
const errorTurnoCopia = ref('');
const copiaHistorial = ref(null);
const historialCopia = ref([]);
const cargandoHistorialCopia = ref(false);
const errorHistorialCopia = ref('');
const acuseInputsCopia = ref({});
const subiendoAcuseCopia = ref({});
const generandoVolanteCopia = ref({});
const abriendo = ref({});
const abriendoFirmaCopia = ref(null);
const firmaCopia = reactive({
    abierta: false,
    movimientoId: null,
    modo: 'firmar',
    certificado: null,
    cargando: false,
    guardando: false,
    error: '',
    pin: '',
    pinActivacion: '',
    pinFirma: '',
    pinFirmaConfirmacion: '',
});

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
    const key = `pdf-${copia.id}`;
    abriendo.value[key] = true;
    errorLista.value = '';
    try {
        await abrirEnNuevaVentana(`/copias-conocimiento/${copia.id}/archivo`);
    } catch {
        errorLista.value = 'No se pudo abrir el documento.';
    } finally {
        abriendo.value[key] = false;
    }
}

async function descargarCopia(copia) {
    const key = `descarga-${copia.id}`;
    abriendo.value[key] = true;
    errorLista.value = '';
    try {
        await descargar(`/copias-conocimiento/${copia.id}/descargar`, copia.original_name || `${copia.folio}.pdf`);
    } catch {
        errorLista.value = 'No se pudo descargar el documento.';
    } finally {
        abriendo.value[key] = false;
    }
}

async function abrirArchivoCopia(archivo) {
    const key = `archivo-${archivo.id}`;
    abriendo.value[key] = true;
    errorHistorialCopia.value = '';
    try {
        await abrirEnNuevaVentana(archivo.url, archivo.mime_type);
    } catch {
        errorHistorialCopia.value = 'No se pudo abrir el archivo.';
    } finally {
        abriendo.value[key] = false;
    }
}

async function abrirVolantePdfCopia(volante) {
    const key = `pdf-volante-${volante.id}`;
    abriendo.value[key] = true;
    errorHistorialCopia.value = '';
    try {
        await abrirEnNuevaVentana(`/volantes/${volante.id}/pdf`);
    } catch (err) {
        errorHistorialCopia.value = err.response?.data?.message || 'No se pudo abrir el volante.';
    } finally {
        abriendo.value[key] = false;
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

function tipoMovimientoLegible(tipo) {
    return {
        turnado: 'Turnado',
        seguimiento: 'Seguimiento',
        resolucion: 'Resolución',
        reasignacion: 'Reasignación',
        correccion: 'Corrección',
        cancelacion: 'Cancelación',
    }[tipo] || tipo;
}

async function cargarTitulares() {
    if (titulares.value.length) return;

    const { data } = await client.get('/catalogos/usuarios');
    titulares.value = (data.data || []).filter((usuario) => usuario.es_titular && usuario.activo !== false);
}

function abrirTurno(copia) {
    copiaTurno.value = copia;
    formTurnoCopia.responsable_id = '';
    formTurnoCopia.instrucciones = '';
    errorTurnoCopia.value = '';
    cargarTitulares().catch(() => {
        errorTurnoCopia.value = 'No se pudieron cargar los titulares.';
    });
}

async function turnarCopia() {
    errorTurnoCopia.value = '';

    if (!formTurnoCopia.responsable_id) {
        errorTurnoCopia.value = 'Seleccione un titular destino.';
        return;
    }

    guardandoTurnoCopia.value = true;

    try {
        const { data } = await client.post(`/copias-conocimiento/${copiaTurno.value.id}/turnos`, {
            responsable_id: Number(formTurnoCopia.responsable_id),
            instrucciones: formTurnoCopia.instrucciones || null,
        });
        const copiaAnterior = copiaTurno.value;
        const folio = copiaAnterior.folio;
        const documentoId = data.data?.[0]?.document_id;
        copiaTurno.value = null;
        exito.value = `Copia ${folio} turnada como conocimiento.`;
        await cargarCopias(1);
        const actualizada = copias.value.find((copia) => copia.folio === folio);
        if (actualizada?.document_id || documentoId) {
            abrirHistorial(actualizada || { ...copiaAnterior, document_id: documentoId });
        }
    } catch (err) {
        errorTurnoCopia.value = err.response?.status === 422
            ? Object.values(err.response.data.errors || {}).flat().join(' ')
            : err.response?.data?.message || 'No se pudo turnar la copia.';
    } finally {
        guardandoTurnoCopia.value = false;
    }
}

async function abrirHistorial(copia) {
    copiaHistorial.value = copia;
    seleccionada.value = null;
    await cargarHistorialCopia();
}

async function cargarHistorialCopia() {
    if (!copiaHistorial.value) return;

    cargandoHistorialCopia.value = true;
    errorHistorialCopia.value = '';

    try {
        const { data } = await client.get(`/copias-conocimiento/${copiaHistorial.value.id}/historial`);
        historialCopia.value = data.data || [];
    } catch (err) {
        errorHistorialCopia.value = err.response?.data?.message || 'No se pudo cargar el historial.';
    } finally {
        cargandoHistorialCopia.value = false;
    }
}

async function subirAcuseCopia(movimientoId, event) {
    const archivo = event.target.files?.[0];
    if (!archivo) return;

    subiendoAcuseCopia.value[movimientoId] = true;

    try {
        const datos = new FormData();
        datos.append('archivo', archivo);
        await client.post(`/movimientos/${movimientoId}/acuse`, datos);
        await cargarHistorialCopia();
    } catch (err) {
        errorHistorialCopia.value = err.response?.data?.message || 'No se pudo digitalizar el acuse.';
    } finally {
        subiendoAcuseCopia.value[movimientoId] = false;
        if (acuseInputsCopia.value[movimientoId]) {
            acuseInputsCopia.value[movimientoId].value = '';
        }
    }
}

function volanteActual(mov) {
    return [...(mov.volantes || [])].sort((a, b) => b.id - a.id)[0] ?? null;
}

async function generarVolanteCopia(mov) {
    if (!mov.turno_id) return;

    generandoVolanteCopia.value[mov.turno_id] = true;

    try {
        await client.post(`/turnos/${mov.turno_id}/volantes`);
        await cargarHistorialCopia();
    } catch (err) {
        errorHistorialCopia.value = err.response?.data?.message || 'No se pudo generar el volante.';
    } finally {
        generandoVolanteCopia.value[mov.turno_id] = false;
    }
}

async function abrirAcuseCopia(copia) {
    if (!copia?.acuse_url) return;

    const key = `acuse-${copia.id}`;
    abriendo.value[key] = true;
    errorHistorialCopia.value = '';
    errorLista.value = '';
    try {
        await abrirEnNuevaVentana(copia.acuse_url);
    } catch (err) {
        const mensaje = err.response?.data?.message || 'No se pudo abrir el acuse.';
        errorHistorialCopia.value = mensaje;
        errorLista.value = mensaje;
    } finally {
        abriendo.value[key] = false;
    }
}

async function abrirAcuseMovimientoCopia(mov) {
    const key = `acuse-mov-${mov.id}`;
    abriendo.value[key] = true;
    errorHistorialCopia.value = '';
    try {
        await abrirEnNuevaVentana(mov.acuse_url || `/movimientos/${mov.id}/acuse`);
    } catch (err) {
        errorHistorialCopia.value = err.response?.data?.message || 'No se pudo abrir el acuse.';
    } finally {
        abriendo.value[key] = false;
    }
}

async function abrirVolanteGeneralCopia(copia) {
    if (!copia?.document?.folio) return;

    const key = `volante-general-${copia.id}`;
    abriendo.value[key] = true;
    errorHistorialCopia.value = '';
    errorLista.value = '';
    try {
        await abrirEnNuevaVentana(`/documents/${copia.document.folio}/volantes/general/pdf`);
    } catch (err) {
        const mensaje = err.response?.data?.message || 'No se pudo abrir el volante general.';
        errorHistorialCopia.value = mensaje;
        errorLista.value = mensaje;
    } finally {
        abriendo.value[key] = false;
    }
}

async function descargarVolanteCopia(volante) {
    const key = `descarga-volante-${volante.id}`;
    abriendo.value[key] = true;
    errorHistorialCopia.value = '';
    try {
        await descargar(
            `/volantes/${volante.id}/pdf`,
            `volante-${copiaHistorial.value.folio}-v${volante.version}.pdf`,
        );
    } catch {
        errorHistorialCopia.value = 'No se pudo descargar el volante.';
    } finally {
        abriendo.value[key] = false;
    }
}

function limpiarFirmaCopia() {
    firmaCopia.pin = '';
    firmaCopia.pinActivacion = '';
    firmaCopia.pinFirma = '';
    firmaCopia.pinFirmaConfirmacion = '';
    firmaCopia.error = '';
}

function cerrarFirmaCopia() {
    firmaCopia.abierta = false;
    firmaCopia.movimientoId = null;
    firmaCopia.certificado = null;
    firmaCopia.modo = 'firmar';
    firmaCopia.cargando = false;
    firmaCopia.guardando = false;
    limpiarFirmaCopia();
}

async function abrirFirmaCopia(mov) {
    abriendoFirmaCopia.value = mov.id;
    firmaCopia.abierta = true;
    firmaCopia.movimientoId = mov.id;
    firmaCopia.certificado = null;
    firmaCopia.modo = 'firmar';
    firmaCopia.cargando = true;
    firmaCopia.error = '';
    limpiarFirmaCopia();

    try {
        const { data } = await client.get('/certificados/mi-certificado');
        firmaCopia.certificado = data.data;

        if (!firmaCopia.certificado) {
            firmaCopia.modo = 'sin_certificado';
        } else if (firmaCopia.certificado.estado === 'pendiente_activacion') {
            firmaCopia.modo = 'activar';
        } else if (!['vigente', 'por_vencer'].includes(firmaCopia.certificado.estado)) {
            firmaCopia.modo = 'sin_certificado';
        }
    } catch (err) {
        firmaCopia.error = err.response?.data?.message || 'No se pudo consultar su certificado.';
    } finally {
        firmaCopia.cargando = false;
        abriendoFirmaCopia.value = null;
    }
}

function manejarErrorFirmaCopia(err) {
    if (err.response?.status === 422) {
        const errores = err.response.data.errors || {};
        firmaCopia.error = Object.values(errores).flat().join(' ');

        if (errores.pin_activacion) {
            firmaCopia.modo = 'activar';
        } else if (errores.pin) {
            firmaCopia.modo = 'firmar';
        }
    } else if (err.response?.status === 409) {
        firmaCopia.error = err.response.data.message || 'El volante ya fue firmado o el certificado no está disponible.';
        cargarHistorialCopia();
    } else {
        firmaCopia.error = err.response?.data?.message || 'No se pudo firmar el volante.';
    }
}

async function activarYFirmarCopia() {
    firmaCopia.error = '';

    if (!firmaCopia.pinActivacion || !firmaCopia.pinFirma) {
        firmaCopia.error = 'Ingrese el PIN de activación y defina su PIN de firma.';
        return;
    }

    if (firmaCopia.pinFirma !== firmaCopia.pinFirmaConfirmacion) {
        firmaCopia.error = 'La confirmación del PIN de firma no coincide.';
        return;
    }

    firmaCopia.guardando = true;

    try {
        const { data } = await client.post('/certificados/activar', {
            pin_activacion: firmaCopia.pinActivacion,
            pin_firma: firmaCopia.pinFirma,
            pin_firma_confirmation: firmaCopia.pinFirmaConfirmacion,
        });
        firmaCopia.certificado = data.data;
        firmaCopia.modo = 'firmar';
        await client.post(`/movimientos/${firmaCopia.movimientoId}/firma`, { pin: firmaCopia.pinFirma });
        cerrarFirmaCopia();
        await cargarHistorialCopia();
    } catch (err) {
        manejarErrorFirmaCopia(err);
    } finally {
        firmaCopia.guardando = false;
    }
}

async function firmarCopia() {
    firmaCopia.error = '';

    if (!firmaCopia.pin) {
        firmaCopia.error = 'Ingrese su PIN de firma.';
        return;
    }

    firmaCopia.guardando = true;

    try {
        await client.post(`/movimientos/${firmaCopia.movimientoId}/firma`, { pin: firmaCopia.pin });
        cerrarFirmaCopia();
        await cargarHistorialCopia();
    } catch (err) {
        manejarErrorFirmaCopia(err);
    } finally {
        firmaCopia.guardando = false;
    }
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
                    class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-5 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                >
                    <Spinner v-if="guardando" />
                    <span>{{ guardando ? 'Guardando…' : 'Guardar' }}</span>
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
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                    :disabled="cargandoLista"
                >
                    <Spinner v-if="cargandoLista" />
                    <span>{{ cargandoLista ? 'Buscando…' : 'Buscar' }}</span>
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
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="cargandoLista">
                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">Cargando…</td>
                        </tr>
                        <tr v-else-if="!copias.length">
                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">No hay copias registradas.</td>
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
                                <span
                                    v-if="!copia.document_id"
                                    class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600"
                                >
                                    Sin turnar
                                </span>
                                <span
                                    v-else-if="copia.firmada"
                                    class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800"
                                >
                                    Firmada
                                </span>
                                <span
                                    v-else-if="copia.acuse_pendiente"
                                    class="rounded-full bg-orange-100 px-2 py-0.5 text-xs font-medium text-orange-800"
                                >
                                    Acuse pendiente
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800"
                                >
                                    Acuse cargado
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-3">
                                    <button
                                        v-if="copia.firmada"
                                        type="button"
                                        class="inline-flex items-center gap-1 text-emerald-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                                        :disabled="abriendo[`acuse-${copia.id}`]"
                                        :aria-busy="Boolean(abriendo[`acuse-${copia.id}`])"
                                        title="Consultar el volante firmado electrónicamente como acuse de recibo."
                                        @click="abrirAcuseCopia(copia)"
                                    >
                                        <Spinner v-if="abriendo[`acuse-${copia.id}`]" />
                                        <span>{{ abriendo[`acuse-${copia.id}`] ? 'Abriendo…' : 'Ver acuse' }}</span>
                                    </button>
                                    <button type="button" class="text-primary-700 hover:underline" @click="ver(copia)">
                                        Ver
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 text-primary-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                                        :disabled="abriendo[`descarga-${copia.id}`]"
                                        :aria-busy="Boolean(abriendo[`descarga-${copia.id}`])"
                                        @click="descargarCopia(copia)"
                                    >
                                        <Spinner v-if="abriendo[`descarga-${copia.id}`]" />
                                        <span>{{ abriendo[`descarga-${copia.id}`] ? 'Descargando…' : 'Descargar' }}</span>
                                    </button>
                                    <button
                                        v-if="puedeTurnarCopia"
                                        type="button"
                                        class="text-primary-700 hover:underline"
                                        @click="abrirTurno(copia)"
                                    >
                                        Turnar
                                    </button>
                                    <button
                                        v-if="copia.document_id"
                                        type="button"
                                        class="text-primary-700 hover:underline"
                                        @click="abrirHistorial(copia)"
                                    >
                                        Historial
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
                        v-if="puedeTurnarCopia"
                        type="button"
                        class="rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700"
                        @click="abrirTurno(seleccionada)"
                    >
                        Turnar copia
                    </button>
                    <button
                        v-if="seleccionada.firmada"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded border border-emerald-600 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-50 disabled:cursor-wait disabled:opacity-60"
                        :disabled="abriendo[`acuse-${seleccionada.id}`]"
                        :aria-busy="Boolean(abriendo[`acuse-${seleccionada.id}`])"
                        @click="abrirAcuseCopia(seleccionada)"
                    >
                        <Spinner v-if="abriendo[`acuse-${seleccionada.id}`]" />
                        <span>{{ abriendo[`acuse-${seleccionada.id}`] ? 'Abriendo…' : 'Ver acuse' }}</span>
                    </button>
                    <button
                        v-if="seleccionada.document_id"
                        type="button"
                        class="rounded border border-primary-300 px-4 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50"
                        @click="abrirHistorial(seleccionada)"
                    >
                        Historial
                    </button>
                    <button
                        v-if="seleccionada.document_id"
                        type="button"
                        class="rounded border border-primary-300 px-4 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50"
                        @click="abrirHistorial(seleccionada)"
                    >
                        Volante del turno
                    </button>
                    <button
                        v-if="seleccionada.document_id && !auth.user?.es_asistente"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded border border-primary-300 px-4 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50 disabled:cursor-wait disabled:opacity-60"
                        :disabled="abriendo[`volante-general-${seleccionada.id}`]"
                        @click="abrirVolanteGeneralCopia(seleccionada)"
                    >
                        <Spinner v-if="abriendo[`volante-general-${seleccionada.id}`]" />
                        <span>{{ abriendo[`volante-general-${seleccionada.id}`] ? 'Abriendo…' : 'Volante general' }}</span>
                    </button>
                    <button
                        type="button"
                        class="rounded border px-4 py-2 text-sm text-gray-600 hover:bg-gray-100"
                        @click="seleccionada = null"
                    >
                        Cerrar
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded border border-primary-300 px-4 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50 disabled:cursor-wait disabled:opacity-60"
                        :disabled="abriendo[`descarga-${seleccionada.id}`]"
                        :aria-busy="Boolean(abriendo[`descarga-${seleccionada.id}`])"
                        @click="descargarCopia(seleccionada)"
                    >
                        <Spinner v-if="abriendo[`descarga-${seleccionada.id}`]" />
                        <span>{{ abriendo[`descarga-${seleccionada.id}`] ? 'Descargando…' : 'Descargar' }}</span>
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-60"
                        :disabled="abriendo[`pdf-${seleccionada.id}`]"
                        :aria-busy="Boolean(abriendo[`pdf-${seleccionada.id}`])"
                        @click="abrirPdf(seleccionada)"
                    >
                        <Spinner v-if="abriendo[`pdf-${seleccionada.id}`]" />
                        <span>{{ abriendo[`pdf-${seleccionada.id}`] ? 'Abriendo…' : 'Abrir PDF' }}</span>
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="copiaTurno"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="copiaTurno = null"
        >
            <div class="w-full max-w-lg rounded-lg bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-ink">Turnar copia de conocimiento</h2>
                        <p class="font-mono text-sm text-primary-700">{{ copiaTurno.folio }}</p>
                    </div>
                    <button
                        type="button"
                        class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Cerrar"
                        @click="copiaTurno = null"
                    >
                        ✕
                    </button>
                </div>

                <div v-if="errorTurnoCopia" class="mt-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ errorTurnoCopia }}
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4">
                    <label class="text-sm font-medium">
                        Tipo
                        <input value="Conocimiento" disabled class="mt-1 w-full rounded border border-gray-300 bg-gray-50 px-3 py-2 text-sm" />
                    </label>
                    <label class="text-sm font-medium">
                        Titular destino *
                        <select v-model="formTurnoCopia.responsable_id" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                            <option value="" disabled>Seleccione un titular</option>
                            <option v-for="titular in titulares" :key="titular.id" :value="titular.id">{{ titular.name }}</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium">
                        Instrucciones
                        <input v-model="formTurnoCopia.instrucciones" type="text" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm" />
                    </label>
                    <p class="text-xs text-gray-500">
                        El área destino se toma del área del titular seleccionado. El turnado siempre será de conocimiento.
                    </p>
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <button
                        type="button"
                        class="rounded border px-4 py-2 text-sm text-gray-600 hover:bg-gray-100"
                        @click="copiaTurno = null"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                        :disabled="guardandoTurnoCopia"
                        @click="turnarCopia"
                    >
                        <Spinner v-if="guardandoTurnoCopia" />
                        <span>{{ guardandoTurnoCopia ? 'Turnando…' : 'Confirmar turnado' }}</span>
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="copiaHistorial"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="copiaHistorial = null"
        >
            <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-lg bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-ink">Historial de movimientos</h2>
                        <p class="font-mono text-sm text-primary-700">{{ copiaHistorial.folio }}</p>
                    </div>
                    <button
                        type="button"
                        class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Cerrar"
                        @click="copiaHistorial = null"
                    >
                        ✕
                    </button>
                </div>

                <button
                    type="button"
                    class="mt-3 inline-flex items-center gap-1.5 rounded border px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-wait disabled:opacity-50"
                    :disabled="cargandoHistorialCopia"
                    @click="cargarHistorialCopia"
                >
                    <Spinner v-if="cargandoHistorialCopia" />
                    <span>{{ cargandoHistorialCopia ? 'Cargando…' : 'Actualizar' }}</span>
                </button>
                <button
                    v-if="copiaHistorial.document_id && !auth.user?.es_asistente"
                    type="button"
                    class="mt-3 inline-flex items-center gap-1.5 rounded border px-3 py-1.5 text-sm text-primary-700 hover:bg-primary-50 disabled:cursor-wait disabled:opacity-60"
                    :disabled="abriendo[`volante-general-${copiaHistorial.id}`]"
                    @click="abrirVolanteGeneralCopia(copiaHistorial)"
                >
                    <Spinner v-if="abriendo[`volante-general-${copiaHistorial.id}`]" />
                    <span>{{ abriendo[`volante-general-${copiaHistorial.id}`] ? 'Abriendo…' : 'Volante general' }}</span>
                </button>

                <div v-if="errorHistorialCopia" class="mt-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ errorHistorialCopia }}
                </div>

                <p v-if="cargandoHistorialCopia" class="mt-3 text-sm text-gray-500">Cargando…</p>

                <ol v-else-if="historialCopia.length" class="mt-3 space-y-3">
                    <li v-for="mov in historialCopia" :key="mov.id" class="rounded border p-3 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-primary-100 px-2 py-0.5 text-xs font-medium text-primary-700">
                                    {{ tipoMovimientoLegible(mov.tipo) }}
                                </span>
                                <span class="text-xs text-gray-500">
                                    {{ mov.fecha ? new Date(mov.fecha).toLocaleString() : '' }}
                                </span>
                                <span v-if="mov.usuario_origen?.name" class="text-xs text-gray-500">por {{ mov.usuario_origen.name }}</span>
                            </div>
                            <span v-if="mov.acuse_pendiente" class="rounded-full bg-orange-100 px-2 py-0.5 text-xs font-medium text-orange-800">
                                acuse pendiente de digitalizar
                            </span>
                        </div>

                        <p v-if="mov.notas" class="mt-2 whitespace-pre-wrap text-gray-700">{{ mov.notas }}</p>

                        <div v-if="mov.tipo === 'turnado'" class="mt-3 flex flex-wrap items-center gap-2">
                            <label
                                v-if="mov.puede_subir_acuse"
                                class="inline-flex cursor-pointer items-center gap-2 rounded border px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-100"
                            >
                                <Spinner v-if="subiendoAcuseCopia[mov.id]" />
                                <span>{{ subiendoAcuseCopia[mov.id] ? 'Subiendo…' : 'Digitalizar acuse' }}</span>
                                <input
                                    :ref="(el) => (acuseInputsCopia[mov.id] = el)"
                                    type="file"
                                    accept="application/pdf"
                                    class="hidden"
                                    :disabled="subiendoAcuseCopia[mov.id]"
                                    @change="subirAcuseCopia(mov.id, $event)"
                                />
                            </label>
                            <ul v-if="mov.archivos?.length" class="flex flex-wrap gap-2">
                                <li v-for="archivo in mov.archivos" :key="archivo.id" class="text-xs">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 text-primary-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                                        :disabled="abriendo[`archivo-${archivo.id}`]"
                                        @click="abrirArchivoCopia(archivo)"
                                    >
                                        <Spinner v-if="abriendo[`archivo-${archivo.id}`]" />
                                        <span>{{ archivo.original_name }} (v{{ archivo.version }})</span>
                                    </button>
                                </li>
                            </ul>
                            <div
                                v-if="volanteActual(mov)"
                                class="flex w-full flex-wrap items-center gap-2 rounded border border-primary-100 bg-primary-50/50 px-3 py-2 text-xs"
                            >
                                <span class="font-medium text-primary-800">
                                    Volante v{{ volanteActual(mov).version }}
                                </span>
                                <span class="text-gray-500">
                                    Emitido por {{ volanteActual(mov).emitido_por?.name || '—' }}
                                    · {{ volanteActual(mov).emitido_at ? new Date(volanteActual(mov).emitido_at).toLocaleString() : '' }}
                                </span>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded border px-2 py-1 text-primary-700 hover:bg-white disabled:cursor-wait disabled:opacity-60"
                                    :disabled="abriendo[`pdf-volante-${volanteActual(mov).id}`]"
                                    :aria-busy="Boolean(abriendo[`pdf-volante-${volanteActual(mov).id}`])"
                                    @click="abrirVolantePdfCopia(volanteActual(mov))"
                                >
                                    <Spinner v-if="abriendo[`pdf-volante-${volanteActual(mov).id}`]" />
                                    <span>{{ abriendo[`pdf-volante-${volanteActual(mov).id}`] ? 'Abriendo…' : 'Ver PDF' }}</span>
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded border px-2 py-1 text-gray-700 hover:bg-white disabled:cursor-wait disabled:opacity-60"
                                    :disabled="abriendo[`descarga-volante-${volanteActual(mov).id}`]"
                                    @click="descargarVolanteCopia(volanteActual(mov))"
                                >
                                    <Spinner v-if="abriendo[`descarga-volante-${volanteActual(mov).id}`]" />
                                    <span>{{ abriendo[`descarga-volante-${volanteActual(mov).id}`] ? 'Descargando…' : 'Descargar' }}</span>
                                </button>
                                <button
                                    v-if="auth.has('turns.update') && !auth.user?.es_asistente && ['pendiente', 'en_tramite'].includes(mov.turno?.estado)"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded border px-2 py-1 text-gray-700 hover:bg-white disabled:cursor-wait disabled:opacity-50"
                                    :disabled="generandoVolanteCopia[mov.turno_id]"
                                    @click="generarVolanteCopia(mov)"
                                >
                                    <Spinner v-if="generandoVolanteCopia[mov.turno_id]" />
                                    <span>{{ generandoVolanteCopia[mov.turno_id] ? 'Generando…' : 'Nueva versión' }}</span>
                                </button>
                            </div>
                            <button
                                v-else-if="auth.has('turns.update') && !auth.user?.es_asistente && ['pendiente', 'en_tramite'].includes(mov.turno?.estado)"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded border px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-100 disabled:cursor-wait disabled:opacity-50"
                                :disabled="generandoVolanteCopia[mov.turno_id]"
                                @click="generarVolanteCopia(mov)"
                            >
                                <Spinner v-if="generandoVolanteCopia[mov.turno_id]" />
                                <span>{{ generandoVolanteCopia[mov.turno_id] ? 'Generando…' : 'Generar volante' }}</span>
                            </button>
                        </div>

                        <div v-if="mov.firma_electronica" class="mt-3 rounded border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-900">
                            <p class="font-semibold">Volante firmado electrónicamente</p>
                            <p class="mt-1">
                                Asistente firmante:
                                <span class="font-medium">{{ mov.firma_electronica.firmante?.name || '—' }}</span>
                                · Titular del turno:
                                <span class="font-medium">{{ mov.firma_electronica.titular?.nombre || '—' }}</span>
                                · Área del titular:
                                <span class="font-medium">{{ mov.firma_electronica.titular?.area?.nombre || '—' }}</span>
                                <template v-if="mov.firma_electronica.titular?.area?.siglas">
                                    ({{ mov.firma_electronica.titular.area.siglas }})
                                </template>
                            </p>
                            <p>
                                Serie del certificado:
                                <span class="font-mono">{{ mov.firma_electronica.serial }}</span>
                                · Firma {{ mov.firma_electronica.firma_valida ? 'verificada' : 'no verificada' }}
                            </p>
                            <button
                                type="button"
                                class="mt-2 inline-flex items-center gap-1.5 rounded border border-emerald-600 px-3 py-1.5 font-medium text-emerald-700 hover:bg-emerald-100 disabled:cursor-wait disabled:opacity-60"
                                :disabled="abriendo[`acuse-mov-${mov.id}`]"
                                :aria-busy="Boolean(abriendo[`acuse-mov-${mov.id}`])"
                                @click="abrirAcuseMovimientoCopia(mov)"
                            >
                                <Spinner v-if="abriendo[`acuse-mov-${mov.id}`]" />
                                <span>{{ abriendo[`acuse-mov-${mov.id}`] ? 'Abriendo…' : 'Ver acuse' }}</span>
                            </button>
                        </div>

                        <div v-else-if="mov.puede_firmar" class="mt-3 flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded border border-primary-600 px-3 py-1.5 text-xs font-medium text-primary-700 hover:bg-primary-50 disabled:cursor-wait disabled:opacity-60"
                                :disabled="abriendoFirmaCopia === mov.id"
                                @click="abrirFirmaCopia(mov)"
                            >
                                <Spinner v-if="abriendoFirmaCopia === mov.id" />
                                <span>{{ abriendoFirmaCopia === mov.id ? 'Consultando…' : 'Firmar volante' }}</span>
                            </button>
                            <span class="text-xs text-gray-500">Solo asistentes del titular al que fue turnado.</span>
                        </div>
                    </li>
                </ol>

                <p v-else class="mt-3 text-sm text-gray-500">Sin movimientos registrados.</p>

                <div v-if="firmaCopia.abierta" class="mt-4 rounded border border-primary-200 bg-primary-50/50 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <h3 class="text-sm font-semibold text-primary-800">
                            Firma electrónica del volante · movimiento #{{ firmaCopia.movimientoId }}
                        </h3>
                        <button type="button" class="rounded border px-3 py-1 text-xs text-gray-600 hover:bg-gray-100" @click="cerrarFirmaCopia">
                            Cerrar
                        </button>
                    </div>

                    <p v-if="firmaCopia.cargando" class="mt-2 text-sm text-gray-500">Consultando su certificado…</p>

                    <template v-else>
                        <div v-if="firmaCopia.error" class="mt-2 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            {{ firmaCopia.error }}
                        </div>

                        <template v-if="firmaCopia.modo === 'sin_certificado'">
                            <p class="mt-2 text-sm text-gray-700">
                                No cuenta con un certificado vigente y activado. Solicite al administrador que emita o renueve su certificado de firma electrónica.
                            </p>
                        </template>

                        <template v-else-if="firmaCopia.modo === 'activar'">
                            <p class="mt-2 text-sm text-gray-700">
                                Primer uso: ingrese el PIN de activación que le entregó el administrador y defina su PIN de firma.
                            </p>
                            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <label class="text-sm font-medium">
                                    PIN de activación
                                    <input v-model="firmaCopia.pinActivacion" type="password" autocomplete="one-time-code" class="mt-1 w-full rounded border border-gray-300 bg-white px-3 py-2 text-sm" />
                                </label>
                                <label class="text-sm font-medium">
                                    PIN de firma
                                    <input v-model="firmaCopia.pinFirma" type="password" autocomplete="new-password" class="mt-1 w-full rounded border border-gray-300 bg-white px-3 py-2 text-sm" />
                                </label>
                                <label class="text-sm font-medium">
                                    Confirmar PIN de firma
                                    <input v-model="firmaCopia.pinFirmaConfirmacion" type="password" autocomplete="new-password" class="mt-1 w-full rounded border border-gray-300 bg-white px-3 py-2 text-sm" />
                                </label>
                            </div>
                            <button
                                type="button"
                                class="mt-3 inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                                :disabled="firmaCopia.guardando"
                                @click="activarYFirmarCopia"
                            >
                                <Spinner v-if="firmaCopia.guardando" />
                                <span>{{ firmaCopia.guardando ? 'Activando…' : 'Activar y firmar' }}</span>
                            </button>
                        </template>

                        <template v-else>
                            <p class="mt-2 text-sm text-gray-700">
                                Certificado <span class="font-mono">{{ firmaCopia.certificado?.serial }}</span> · {{ firmaCopia.certificado?.estado }}. Ingrese su PIN de firma.
                            </p>
                            <div class="mt-3 flex flex-wrap items-end gap-3">
                                <label class="text-sm font-medium">
                                    PIN de firma
                                    <input v-model="firmaCopia.pin" type="password" autocomplete="current-password" class="mt-1 w-full rounded border border-gray-300 bg-white px-3 py-2 text-sm" />
                                </label>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                                    :disabled="firmaCopia.guardando"
                                    @click="firmarCopia"
                                >
                                    <Spinner v-if="firmaCopia.guardando" />
                                    <span>{{ firmaCopia.guardando ? 'Firmando…' : 'Firmar volante' }}</span>
                                </button>
                            </div>
                        </template>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
