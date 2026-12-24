<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import client from '../api/client';
import { abrirEnNuevaVentana, descargar } from '../api/descargar';
import { useAuthStore } from '../stores/auth';
import PrioridadSelect from '../components/PrioridadSelect.vue';
import Spinner from '../components/Spinner.vue';

const props = defineProps({ folio: { type: String, required: true } });

const auth = useAuthStore();
const router = useRouter();

const doc = ref(null);
const turnos = ref([]);
const areas = ref([]);
const areasCorreccion = ref([]);
const usuarios = ref([]);
const error = ref('');
const abriendo = ref({});
const editando = ref(false);
const guardandoDocumento = ref(false);
const borrando = ref(null);
const abriendoFirma = ref(null);
const ejecutandoAccion = ref(false);
const subiendo = ref(false);
const subiendoResolucion = ref(false);
const archivoInput = ref(null);
const resolucionInput = ref(null);
const mostrarFormTurno = ref(false);
const turnando = ref(false);
const errorTurno = ref('');

const volantes = ref([]);
const volanteGenerando = ref(null);
const volanteGeneralGenerando = ref(false);
const historial = ref([]);
const cargandoHistorial = ref(false);
const acuseInputs = ref({});
const subiendoAcuse = ref({});
const resolucionInputs = ref({});
const subiendoResolucionMov = ref({});
const correccion = reactive({
    abierta: false,
    area_destino_id: '',
    responsable_id: '',
    tipo_asignacion: '',
    instrucciones: '',
    guardando: false,
});

const firma = reactive({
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

const formTurno = ref([]);

const accion = ref({ turnoId: null, tipo: '', notas: '', responsable_id: '' });

const form = reactive({
    asunto: '',
    estado: 'registrado',
    prioridad: 'normal',
    folio_invi: '',
    plazo: '',
    resumen: '',
    observaciones: '',
});

const estados = ['registrado', 'en_tramite', 'resuelto', 'cancelado'];

async function cargar() {
    error.value = '';
    try {
        const { data } = await client.get(`/documents/${props.folio}`);
        doc.value = data.data;
        Object.assign(form, {
            asunto: data.data.asunto,
            estado: data.data.estado,
            prioridad: data.data.prioridad || '',
            folio_invi: data.data.folio_invi || '',
            plazo: data.data.plazo || '',
            resumen: data.data.resumen || '',
            observaciones: data.data.observaciones || '',
        });
    } catch (err) {
        error.value = err.response?.status === 404
            ? 'Documento no encontrado.'
            : 'No se pudo cargar el documento.';
    }
}

async function cargarTurnos() {
    try {
        const { data } = await client.get(`/documents/${props.folio}/turnos`);
        turnos.value = data.data;
    } catch (err) {
        if (err.response?.status === 403) {
            errorTurno.value = 'No tiene permiso para consultar los turnos de este documento.';
        }
    }
}

async function cargarUsuarios() {
    try {
        const { data } = await client.get('/catalogos/usuarios');
        usuarios.value = data.data;
    } catch {
        // Los selects se poblarán en el próximo intento.
    }
}

async function cargarAreasTurnado() {
    try {
        const { data } = await client.get(`/documents/${props.folio}/areas-turnado`);
        areas.value = data.data;
    } catch {
        areas.value = [];
    }
}

function nombreArea(area) {
    return area.parent_id ? `↳ ${area.nombre}` : area.nombre;
}

function responsablesDeArea(areaId) {
    if (!areaId) {
        return [];
    }

    return usuarios.value.filter(
        (usuario) => Number(usuario.area_efectiva_id ?? usuario.area_id) === Number(areaId),
    );
}

async function cargarVolantes() {
    try {
        const { data } = await client.get(`/documents/${props.folio}/volantes`);
        volantes.value = data.data;
    } catch {
        // Los volantes se cargan de forma independiente del documento.
    }
}

async function cargarHistorial() {
    cargandoHistorial.value = true;
    try {
        const { data } = await client.get(`/documents/${props.folio}/historial`);
        historial.value = data.data;
    } catch {
        // El historial no bloquea el detalle.
    } finally {
        cargandoHistorial.value = false;
    }
}

onMounted(() => {
    cargar();
    cargarTurnos();
    cargarVolantes();
    cargarHistorial();
    if (auth.has('documents.turn')) {
        cargarAreasTurnado();
    }
    if (auth.has('documents.turn') || auth.has('turns.update')) {
        cargarUsuarios();
    }
});

function tipoTurnoInicial() {
    return doc.value?.datos_extra?.copia_conocimiento_id ? 'conocimiento' : 'atencion';
}

function abrirFormTurno() {
    formTurno.value = [{ area_id: '', tipo_asignacion: tipoTurnoInicial(), instrucciones: '', responsable_id: '' }];
    errorTurno.value = '';
    mostrarFormTurno.value = true;
    cargarAreasTurnado();
}

function agregarFilaTurno() {
    formTurno.value.push({ area_id: '', tipo_asignacion: tipoTurnoInicial(), instrucciones: '', responsable_id: '' });
}

async function turnar() {
    errorTurno.value = '';
    const turnosPayload = formTurno.value
        .filter((fila) => fila.area_id)
        .map((fila) => {
            const payload = {
                area_id: Number(fila.area_id),
                tipo_asignacion: fila.tipo_asignacion,
            };
            if (fila.instrucciones) payload.instrucciones = fila.instrucciones;
            if (fila.responsable_id) payload.responsable_id = Number(fila.responsable_id);
            return payload;
        });

    if (!turnosPayload.length) {
        errorTurno.value = 'Seleccione al menos un área destinataria.';
        return;
    }

    turnando.value = true;
    try {
        await client.post(`/documents/${props.folio}/turnos`, { turnos: turnosPayload });
        mostrarFormTurno.value = false;
        await Promise.all([cargarTurnos(), cargarVolantes(), cargarHistorial()]);
    } catch (err) {
        if (err.response?.status === 422) {
            errorTurno.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            errorTurno.value = err.response?.data?.message || 'No se pudo turnar el documento.';
        }
    } finally {
        turnando.value = false;
    }
}

async function borrarTurno(turno) {
    if (!confirm(`¿Borrar el turno #${turno.id}? Esta acción no se puede deshacer.`)) return;

    borrando.value = turno.id;
    errorTurno.value = '';

    try {
        await client.delete(`/turnos/${turno.id}`);
        accion.value = { turnoId: null, tipo: '', notas: '', responsable_id: '' };
        await Promise.all([cargarTurnos(), cargarVolantes(), cargarHistorial()]);
    } catch (err) {
        errorTurno.value = err.response?.data?.message || 'No se pudo borrar el turno.';
    } finally {
        borrando.value = null;
    }
}

function iniciarAccion(turno, tipo) {
    accion.value = { turnoId: turno.id, tipo, notas: '', responsable_id: '' };
    errorTurno.value = '';
}

async function ejecutarAccion() {
    const { turnoId, tipo } = accion.value;
    ejecutandoAccion.value = true;
    errorTurno.value = '';
    try {
        if (tipo === 'seguimiento') {
            await client.post(`/turnos/${turnoId}/seguimiento`, { notas: accion.value.notas });
        } else if (tipo === 'cancelar') {
            await client.post(`/turnos/${turnoId}/cancelar`, { motivo: accion.value.notas });
        } else if (tipo === 'reasignar') {
            await client.post(`/turnos/${turnoId}/reasignar`, {
                responsable_id: Number(accion.value.responsable_id),
                notas: accion.value.notas || null,
            });
        } else if (tipo === 'resolver') {
            await client.post(`/turnos/${turnoId}/resolver`);
        }
        accion.value = { turnoId: null, tipo: '', notas: '', responsable_id: '' };
        await Promise.all([cargarTurnos(), cargarHistorial()]);
    } catch (err) {
        if (err.response?.status === 422) {
            errorTurno.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            errorTurno.value = err.response?.data?.message || 'No se pudo ejecutar la acción.';
        }
    } finally {
        ejecutandoAccion.value = false;
    }
}

function esResponsable(turno) {
    return turno.responsable?.id === auth.user?.id;
}

function turnoAbierto(turno) {
    return turno.estado === 'pendiente' || turno.estado === 'en_tramite';
}

function claseEstado(estado) {
    return {
        registrado: 'bg-primary-100 text-primary-700',
        pendiente: 'bg-primary-100 text-primary-700',
        en_tramite: 'bg-amber-100 text-amber-800',
        resuelto: 'bg-green-100 text-green-700',
        cancelado: 'bg-gray-100 text-gray-500',
    }[estado] || 'bg-gray-100 text-gray-600';
}

function puedeReasignar(turno) {
    return turnoAbierto(turno) && !auth.user?.es_asistente && (auth.has('turns.update') || esResponsable(turno));
}

function iniciarEdicion() {
    editando.value = true;
}

async function guardar() {
    guardandoDocumento.value = true;
    error.value = '';
    try {
        const payload = { ...form };
        const { data } = await client.put(`/documents/${props.folio}`, payload);
        doc.value = data.data;
        editando.value = false;
    } catch (err) {
        if (err.response?.status === 422) {
            error.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            error.value = err.response?.data?.message || 'No se pudo actualizar el documento.';
        }
    } finally {
        guardandoDocumento.value = false;
    }
}

async function subirArchivo(event) {
    const file = event.target.files?.[0];
    if (!file) return;

    subiendo.value = true;
    error.value = '';
    try {
        const data = new FormData();
        data.append('archivo', file);
        await client.post(`/documents/${props.folio}/archivos`, data, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        await cargar();
        if (archivoInput.value) archivoInput.value.value = '';
    } catch (err) {
        if (err.response?.status === 422) {
            error.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            error.value = 'No se pudo cargar el archivo.';
        }
    } finally {
        subiendo.value = false;
    }
}

async function subirResolucion(event) {
    const file = event.target.files?.[0];
    if (!file) return;

    subiendoResolucion.value = true;
    error.value = '';
    try {
        const data = new FormData();
        data.append('archivo', file);
        data.append('tipo', 'resolucion');
        await client.post(`/documents/${props.folio}/archivos`, data, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        await cargar();
        if (resolucionInput.value) resolucionInput.value.value = '';
    } catch (err) {
        if (err.response?.status === 422) {
            error.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            error.value = 'No se pudo cargar la resolución.';
        }
    } finally {
        subiendoResolucion.value = false;
    }
}

async function generarVolante(turnoId) {
    volanteGenerando.value = turnoId;
    errorTurno.value = '';
    try {
        await client.post(`/turnos/${turnoId}/volantes`);
        await Promise.all([cargarVolantes(), cargarHistorial()]);
    } catch (err) {
        errorTurno.value = err.response?.data?.message || 'No se pudo generar el volante.';
    } finally {
        volanteGenerando.value = null;
    }
}

async function abrirVolantePdf(volanteId) {
    const key = `pdf-${volanteId}`;
    abriendo.value[key] = true;
    error.value = '';
    try {
        await abrirEnNuevaVentana(`/volantes/${volanteId}/pdf`);
    } catch (err) {
        error.value = err.response?.data?.message || 'No se pudo abrir el volante.';
    } finally {
        abriendo.value[key] = false;
    }
}

async function abrirAcuseTurno(turno) {
    const key = `acuse-turno-${turno.id}`;
    abriendo.value[key] = true;
    error.value = '';
    try {
        await abrirEnNuevaVentana(turno.acuse_url || `/turnos/${turno.id}/acuse`);
    } catch (err) {
        error.value = err.response?.data?.message || 'No se pudo abrir el acuse.';
    } finally {
        abriendo.value[key] = false;
    }
}

async function abrirAcuseMovimiento(mov) {
    const key = `acuse-mov-${mov.id}`;
    abriendo.value[key] = true;
    error.value = '';
    try {
        await abrirEnNuevaVentana(mov.acuse_url || `/movimientos/${mov.id}/acuse`);
    } catch (err) {
        error.value = err.response?.data?.message || 'No se pudo abrir el acuse.';
    } finally {
        abriendo.value[key] = false;
    }
}

async function abrirArchivo(archivo) {
    const key = `archivo-${archivo.id}`;
    abriendo.value[key] = true;
    error.value = '';
    try {
        await abrirEnNuevaVentana(archivo.url, archivo.mime_type);
    } catch {
        error.value = 'No se pudo abrir el archivo.';
    } finally {
        abriendo.value[key] = false;
    }
}

async function abrirVolanteGeneral() {
    volanteGeneralGenerando.value = true;
    errorTurno.value = '';
    try {
        await abrirEnNuevaVentana(`/documents/${props.folio}/volantes/general/pdf`);
    } catch (err) {
        errorTurno.value = err.response?.data?.message || 'No se pudo generar el volante general.';
    } finally {
        volanteGeneralGenerando.value = false;
    }
}

async function descargarVolante(volanteId) {
    const key = `descarga-${volanteId}`;
    abriendo.value[key] = true;
    error.value = '';
    try {
        await descargar(`/volantes/${volanteId}/pdf`, 'volante.pdf');
    } catch (err) {
        error.value = err.response?.data?.message || 'No se pudo descargar el volante.';
    } finally {
        abriendo.value[key] = false;
    }
}

async function subirAcuse(movimientoId, event) {
    const file = event.target.files?.[0];
    if (!file) return;

    subiendoAcuse.value[movimientoId] = true;
    error.value = '';
    try {
        const data = new FormData();
        data.append('archivo', file);
        await client.post(`/movimientos/${movimientoId}/acuse`, data, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        await Promise.all([cargarTurnos(), cargarHistorial()]);
    } catch (err) {
        if (err.response?.status === 422) {
            error.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            error.value = err.response?.data?.message || 'No se pudo cargar el acuse.';
        }
    } finally {
        subiendoAcuse.value[movimientoId] = false;
        if (acuseInputs.value[movimientoId]) acuseInputs.value[movimientoId].value = '';
    }
}

async function subirResolucionMovimiento(movimientoId, event) {
    const file = event.target.files?.[0];
    if (!file) return;

    subiendoResolucionMov.value[movimientoId] = true;
    error.value = '';
    try {
        const data = new FormData();
        data.append('archivo', file);
        await client.post(`/movimientos/${movimientoId}/resolucion`, data, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        await Promise.all([cargarTurnos(), cargarHistorial()]);
    } catch (err) {
        if (err.response?.status === 422) {
            error.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            error.value = 'No se pudo cargar la resolución.';
        }
    } finally {
        subiendoResolucionMov.value[movimientoId] = false;
        if (resolucionInputs.value[movimientoId]) resolucionInputs.value[movimientoId].value = '';
    }
}

function limpiarFirma() {
    firma.pin = '';
    firma.pinActivacion = '';
    firma.pinFirma = '';
    firma.pinFirmaConfirmacion = '';
    firma.error = '';
}

function cerrarFirma() {
    firma.abierta = false;
    firma.movimientoId = null;
    firma.certificado = null;
    firma.modo = 'firmar';
    firma.cargando = false;
    firma.guardando = false;
    limpiarFirma();
}

async function abrirFirma(mov) {
    abriendoFirma.value = mov.id;
    firma.abierta = true;
    firma.movimientoId = mov.id;
    firma.certificado = null;
    firma.modo = 'firmar';
    firma.cargando = true;
    firma.error = '';
    limpiarFirma();

    try {
        const { data } = await client.get('/certificados/mi-certificado');
        firma.certificado = data.data;

        if (!firma.certificado) {
            firma.modo = 'sin_certificado';
        } else if (firma.certificado.estado === 'pendiente_activacion') {
            firma.modo = 'activar';
        } else if (!['vigente', 'por_vencer'].includes(firma.certificado.estado)) {
            firma.modo = 'sin_certificado';
        }
    } catch (err) {
        firma.error = err.response?.data?.message || 'No se pudo consultar su certificado.';
    } finally {
        firma.cargando = false;
        abriendoFirma.value = null;
    }
}

function manejarErrorFirma(err) {
    if (err.response?.status === 422) {
        const errores = err.response.data.errors || {};
        firma.error = Object.values(errores).flat().join(' ');
        if (errores.pin_activacion) {
            firma.modo = 'activar';
        } else if (errores.pin) {
            firma.modo = 'firmar';
        }
    } else if (err.response?.status === 409) {
        firma.error = err.response.data.message || 'El volante ya fue firmado o el certificado no está disponible.';
        cargarHistorial();
    } else {
        firma.error = err.response?.data?.message || 'No se pudo firmar el volante.';
    }
}

async function activarYFirmar() {
    firma.error = '';

    if (!firma.pinActivacion || !firma.pinFirma) {
        firma.error = 'Ingrese el PIN de activación y defina su PIN de firma.';
        return;
    }

    if (firma.pinFirma !== firma.pinFirmaConfirmacion) {
        firma.error = 'Los PIN de firma no coinciden.';
        return;
    }

    firma.guardando = true;
    try {
        const { data } = await client.post('/certificados/activar', {
            pin_activacion: firma.pinActivacion,
            pin_firma: firma.pinFirma,
            pin_firma_confirmation: firma.pinFirmaConfirmacion,
        });
        firma.certificado = data.data;
        firma.modo = 'firmar';

        await client.post(`/movimientos/${firma.movimientoId}/firma`, { pin: firma.pinFirma });
        cerrarFirma();
        await cargarHistorial();
    } catch (err) {
        manejarErrorFirma(err);
    } finally {
        firma.guardando = false;
    }
}

async function firmarVolante() {
    firma.error = '';

    if (!firma.pin) {
        firma.error = 'Ingrese su PIN de firma.';
        return;
    }

    firma.guardando = true;
    try {
        await client.post(`/movimientos/${firma.movimientoId}/firma`, { pin: firma.pin });
        cerrarFirma();
        await cargarHistorial();
    } catch (err) {
        manejarErrorFirma(err);
    } finally {
        firma.guardando = false;
    }
}

async function abrirCorreccion(turno) {
    correccion.abierta = true;
    correccion.area_destino_id = turno.area_destino?.id || '';
    correccion.responsable_id = turno.responsable?.id || '';
    correccion.tipo_asignacion = turno.tipo_asignacion;
    correccion.instrucciones = turno.instrucciones || '';
    accion.value = { turnoId: turno.id, tipo: 'corregir', notas: '', responsable_id: '' };
    errorTurno.value = '';
    areasCorreccion.value = turno.area_destino ? [turno.area_destino] : [];

    try {
        const { data } = await client.get(`/turnos/${turno.id}/areas-turnado`);
        areasCorreccion.value = data.data;
    } catch {
        // Se conserva el área actual como única opción disponible.
    }
}

async function guardarCorreccion() {
    correccion.guardando = true;
    errorTurno.value = '';
    try {
        const payload = {
            area_destino_id: Number(correccion.area_destino_id),
            tipo_asignacion: correccion.tipo_asignacion,
            instrucciones: correccion.instrucciones || null,
        };
        if (correccion.responsable_id) {
            payload.responsable_id = Number(correccion.responsable_id);
        } else {
            payload.responsable_id = null;
        }
        await client.put(`/turnos/${accion.value.turnoId}`, payload);
        correccion.abierta = false;
        accion.value = { turnoId: null, tipo: '', notas: '', responsable_id: '' };
        await Promise.all([cargarTurnos(), cargarVolantes(), cargarHistorial()]);
    } catch (err) {
        if (err.response?.status === 422) {
            errorTurno.value = Object.values(err.response.data.errors || {}).flat().join(' ');
        } else {
            errorTurno.value = err.response?.data?.message || 'No se pudo corregir el turno.';
        }
    } finally {
        correccion.guardando = false;
    }
}

function cancelarCorreccion() {
    correccion.abierta = false;
    accion.value = { turnoId: null, tipo: '', notas: '', responsable_id: '' };
}

function tipoMovimientoLegible(tipo) {
    return {
        turnado: 'Turnado',
        seguimiento: 'Seguimiento',
        resolucion: 'Resolución',
        cancelacion: 'Cancelación',
        reasignacion: 'Reasignación',
        correccion: 'Corrección de destinatario',
    }[tipo] || tipo;
}

function claseMovimiento(tipo) {
    return {
        turnado: 'bg-primary-100 text-primary-700',
        seguimiento: 'bg-blue-100 text-blue-700',
        resolucion: 'bg-green-100 text-green-700',
        cancelacion: 'bg-red-100 text-red-700',
        reasignacion: 'bg-orange-100 text-orange-800',
        correccion: 'bg-purple-100 text-purple-700',
    }[tipo] || 'bg-gray-100 text-gray-600';
}
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <RouterLink to="/documentos" class="text-sm text-primary-700 hover:underline">← Volver al listado</RouterLink>
                <h1 class="mt-1 flex items-center gap-3 text-xl font-semibold">
                    <span class="font-mono">{{ folio }}</span>
                    <span
                        v-if="doc"
                        class="rounded-full px-2 py-0.5 text-xs font-normal"
                        :class="claseEstado(doc.estado)"
                    >
                        {{ doc.estado.replace('_', ' ') }}
                    </span>
                </h1>
            </div>
            <button
                v-if="doc && auth.has('documents.update') && !editando"
                type="button"
                class="rounded border px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                @click="iniciarEdicion"
            >
                Editar
            </button>
        </div>

        <div v-if="error" class="mt-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ error }}
        </div>

        <p v-if="!doc && !error" class="mt-6 text-sm text-gray-500">Cargando…</p>

        <div v-if="doc" class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
            <section class="rounded-lg border bg-white p-5 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Datos del documento</h2>
                    <span class="text-xs text-gray-500">Folio {{ doc.folio }} · {{ doc.anio }}</span>
                </div>

                <form v-if="editando" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2" @submit.prevent="guardar">
                    <label class="text-sm font-medium sm:col-span-2">
                        Asunto
                        <input v-model="form.asunto" type="text" required class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm" />
                    </label>
                    <label class="text-sm font-medium">
                        Estado
                        <select v-model="form.estado" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                            <option v-for="e in estados" :key="e" :value="e">{{ e.replace('_', ' ') }}</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium">
                        Prioridad
                        <PrioridadSelect v-model="form.prioridad" permitir-limpiar />
                    </label>
                    <label class="text-sm font-medium">
                        Término / Plazo Atención
                        <input v-model="form.plazo" type="date" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm" />
                    </label>
                    <label class="text-sm font-medium">
                        Folio INVI
                        <input v-model="form.folio_invi" type="text" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm" />
                    </label>
                    <label class="text-sm font-medium sm:col-span-2">
                        Resumen
                        <textarea v-model="form.resumen" rows="3" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"></textarea>
                    </label>
                    <label class="text-sm font-medium sm:col-span-2">
                        Observaciones
                        <textarea v-model="form.observaciones" rows="2" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"></textarea>
                    </label>
                    <div class="flex gap-3 sm:col-span-2">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                            :disabled="guardandoDocumento"
                        >
                            <Spinner v-if="guardandoDocumento" />
                            <span>{{ guardandoDocumento ? 'Guardando…' : 'Guardar' }}</span>
                        </button>
                        <button type="button" class="rounded border px-4 py-2 text-sm text-gray-600 hover:bg-gray-100" @click="editando = false">
                            Cancelar
                        </button>
                    </div>
                </form>

                <dl v-else class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-gray-500">Tipo</dt>
                        <dd>{{ doc.tipo_correspondencia }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Fecha del documento</dt>
                        <dd>{{ doc.fecha_documento }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Fecha de recepción</dt>
                        <dd>{{ doc.fecha_recepcion || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Oficio original</dt>
                        <dd>{{ doc.oficio_original || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Folio INVI</dt>
                        <dd>{{ doc.folio_invi || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Canal</dt>
                        <dd>{{ doc.canal_recepcion?.replace('_', ' ') || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Remitente</dt>
                        <dd>{{ doc.remitente || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Dependencia</dt>
                        <dd>{{ doc.dependencia || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Cargo del remitente</dt>
                        <dd>{{ doc.cargo_remitente || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Prioridad</dt>
                        <dd>{{ doc.prioridad }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Término / Plazo Atención</dt>
                        <dd>{{ doc.plazo || '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Asunto</dt>
                        <dd>{{ doc.asunto }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Resumen</dt>
                        <dd class="whitespace-pre-wrap">{{ doc.resumen || '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Observaciones</dt>
                        <dd class="whitespace-pre-wrap">{{ doc.observaciones || '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Anexos</dt>
                        <dd class="whitespace-pre-wrap">{{ doc.anexos || '—' }}</dd>
                    </div>
                    <div v-if="doc.datos_extra?.codigo_vivienda">
                        <dt class="text-gray-500">Código de vivienda</dt>
                        <dd>{{ doc.datos_extra.codigo_vivienda }}</dd>
                    </div>
                    <div v-if="doc.datos_extra?.modelo_atencion">
                        <dt class="text-gray-500">Modelo de atención</dt>
                        <dd>{{ doc.datos_extra.modelo_atencion }}</dd>
                    </div>
                    <div v-if="doc.datos_extra?.nombre_razon_social">
                        <dt class="text-gray-500">Nombre o Razón Social</dt>
                        <dd>{{ doc.datos_extra.nombre_razon_social }}</dd>
                    </div>
                    <div v-if="doc.datos_extra && Object.keys(doc.datos_extra).some(k => !['codigo_vivienda','modelo_atencion','nombre_razon_social'].includes(k))" class="sm:col-span-2">
                        <dt class="text-gray-500">Datos especializados</dt>
                        <dd class="font-mono text-xs">{{ JSON.stringify(doc.datos_extra, null, 2) }}</dd>
                    </div>
                    <div class="sm:col-span-2 text-xs text-gray-400">
                        Registrado por {{ doc.user?.name || '—' }} · ID interno {{ doc.id }}
                    </div>
                </dl>
            </section>

            <section class="h-fit rounded-lg border bg-white p-5">
                <h2 class="font-semibold">Archivos digitalizados</h2>

                <ul v-if="doc.archivos?.length" class="mt-3 space-y-2 text-sm">
                    <li
                        v-for="archivo in doc.archivos"
                        :key="archivo.id"
                        class="flex items-center justify-between gap-2 rounded border px-3 py-2"
                    >
                        <div class="min-w-0">
                            <button
                                type="button"
                                class="inline-flex max-w-full items-center gap-1 text-left text-primary-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                                :disabled="abriendo[`archivo-${archivo.id}`]"
                                @click="abrirArchivo(archivo)"
                            >
                                <Spinner v-if="abriendo[`archivo-${archivo.id}`]" />
                                <span class="truncate">{{ archivo.original_name }}</span>
                            </button>
                            <span class="text-xs text-gray-500">
                                {{ archivo.tipo }} · {{ (archivo.size / 1024).toFixed(1) }} KB
                            </span>
                        </div>
                        <span class="shrink-0 font-mono text-[10px] text-gray-400" :title="archivo.sha256">
                            {{ archivo.sha256.slice(0, 8) }}
                        </span>
                    </li>
                </ul>
                <p v-else class="mt-3 text-sm text-gray-500">
                    Sin archivos. Adjunte el PDF original escaneado.
                </p>

                <div v-if="auth.has('documents.upload')" class="mt-4">
                    <label class="block text-sm font-medium">Cargar PDF</label>
                    <label
                        class="mt-2 inline-flex cursor-pointer items-center gap-2 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700"
                        :class="{ 'opacity-50 pointer-events-none': subiendo }"
                    >
                        <Spinner v-if="subiendo" />
                        <span>{{ subiendo ? 'Subiendo…' : 'Seleccionar PDF' }}</span>
                        <input
                            ref="archivoInput"
                            type="file"
                            accept="application/pdf"
                            class="hidden"
                            :disabled="subiendo"
                            @change="subirArchivo"
                        />
                    </label>
                    <p class="mt-2 text-xs text-gray-400">Máximo 20 MB. Solo archivos PDF.</p>
                </div>
            </section>
        </div>

        <section v-if="doc" class="mt-4 rounded-lg border bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">
                    Volantes de turnado
                    <span class="text-sm font-normal text-gray-500">({{ volantes.length }})</span>
                </h2>
                <p class="text-xs text-gray-400">El volante se genera automáticamente al turnar.</p>
            </div>

            <ul v-if="volantes.length" class="mt-3 divide-y text-sm">
                <li v-for="volante in volantes" :key="volante.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <p class="font-medium">
                            Turno #{{ volante.turno_id }}
                            <span class="ml-2 rounded-full bg-primary-100 px-2 py-0.5 text-xs text-primary-700">
                                v{{ volante.version }}
                            </span>
                            <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">
                                {{ volante.origen === 'recepcion_inicial' ? 'recepción inicial' : 'turnado interno' }}
                            </span>
                        </p>
                        <p class="text-xs text-gray-500">
                            Emitido por {{ volante.emitido_por?.name || '—' }} ·
                            {{ volante.emitido_at ? new Date(volante.emitido_at).toLocaleString() : '' }}
                            · {{ volante.turno?.area_destino?.nombre || '' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded border px-3 py-1.5 text-primary-700 hover:bg-primary-50 disabled:cursor-wait disabled:opacity-60"
                            :disabled="abriendo[`pdf-${volante.id}`]"
                            :aria-busy="Boolean(abriendo[`pdf-${volante.id}`])"
                            @click="abrirVolantePdf(volante.id)"
                        >
                            <Spinner v-if="abriendo[`pdf-${volante.id}`]" />
                            <span>{{ abriendo[`pdf-${volante.id}`] ? 'Abriendo…' : 'Ver PDF' }}</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded border px-3 py-1.5 text-gray-700 hover:bg-gray-100 disabled:cursor-wait disabled:opacity-60"
                            :disabled="abriendo[`descarga-${volante.id}`]"
                            :aria-busy="Boolean(abriendo[`descarga-${volante.id}`])"
                            @click="descargarVolante(volante.id)"
                        >
                            <Spinner v-if="abriendo[`descarga-${volante.id}`]" />
                            <span>{{ abriendo[`descarga-${volante.id}`] ? 'Descargando…' : 'Descargar' }}</span>
                        </button>
                        <button
                            v-if="auth.has('turns.update')"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded border px-3 py-1.5 text-gray-700 hover:bg-gray-100 disabled:cursor-wait disabled:opacity-50"
                            :disabled="volanteGenerando === volante.turno_id"
                            @click="generarVolante(volante.turno_id)"
                        >
                            <Spinner v-if="volanteGenerando === volante.turno_id" />
                            <span>{{ volanteGenerando === volante.turno_id ? 'Generando…' : 'Nueva versión' }}</span>
                        </button>
                    </div>
                </li>
            </ul>
            <p v-else class="mt-3 text-sm text-gray-500">
                Sin volantes. Se generan al realizar el turnado.
            </p>
        </section>

        <section v-if="doc" class="mt-4 rounded-lg border bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">Turnos <span class="text-sm font-normal text-gray-500">({{ turnos.length }})</span></h2>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="!auth.user?.es_asistente"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded border px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-wait disabled:opacity-50"
                        :disabled="volanteGeneralGenerando"
                        @click="abrirVolanteGeneral"
                    >
                        <Spinner v-if="volanteGeneralGenerando" />
                        <span>{{ volanteGeneralGenerando ? 'Generando…' : 'Volante general' }}</span>
                    </button>
                    <button
                        v-if="auth.has('documents.turn') && !mostrarFormTurno"
                        type="button"
                        class="rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700"
                        @click="abrirFormTurno"
                    >
                        Turnar documento
                    </button>
                </div>
            </div>

            <div v-if="mostrarFormTurno" class="mt-4 rounded border border-primary-100 bg-primary-50/50 p-4">
                <h3 class="text-sm font-semibold">Nuevo turnado (una o varias áreas)</h3>
                <p class="mt-1 text-xs text-gray-500">
                    Solo se muestran las áreas de tu rama jerárquica; las áreas raíz pueden turnar a cualquier dirección.
                </p>

                <p v-if="!areas.length" class="mt-3 rounded border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    No hay áreas disponibles para tu rama. Verifica que tengas un turno activo en este documento.
                </p>

                <div
                    v-for="(fila, index) in formTurno"
                    :key="index"
                    class="mt-3 grid grid-cols-1 gap-3 rounded border bg-white p-3 sm:grid-cols-2 lg:grid-cols-5"
                >
                    <label class="text-sm font-medium">
                        Área *
                        <select
                            v-model="fila.area_id"
                            class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                            @change="fila.responsable_id = ''"
                        >
                            <option value="" disabled>Seleccione…</option>
                            <option v-for="a in areas" :key="a.id" :value="a.id">{{ nombreArea(a) }}</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium">
                        Tipo *
                        <select v-model="fila.tipo_asignacion" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                            <option value="atencion" :disabled="!!doc.datos_extra?.copia_conocimiento_id">atención</option>
                            <option value="conocimiento">conocimiento</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium">
                        Responsable
                        <select
                            v-model="fila.responsable_id"
                            :disabled="!fila.area_id"
                            class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm disabled:bg-gray-100"
                        >
                            <option value="">{{ fila.area_id ? 'Sin asignar' : 'Seleccione un área' }}</option>
                            <option v-for="u in responsablesDeArea(fila.area_id)" :key="u.id" :value="u.id">{{ u.name }}</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium">
                        Instrucciones
                        <input v-model="fila.instrucciones" type="text" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm" />
                    </label>
                </div>

                <div class="mt-3 flex flex-wrap gap-3">
                    <button type="button" class="rounded border px-3 py-2 text-sm text-gray-700 hover:bg-gray-100" @click="agregarFilaTurno">
                        + Agregar área
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                        :disabled="turnando"
                        @click="turnar"
                    >
                        <Spinner v-if="turnando" />
                        <span>{{ turnando ? 'Turnando…' : 'Confirmar turnado' }}</span>
                    </button>
                    <button type="button" class="rounded border px-4 py-2 text-sm text-gray-600 hover:bg-gray-100" @click="mostrarFormTurno = false">
                        Cancelar
                    </button>
                </div>
            </div>

            <div v-if="errorTurno" class="mt-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                {{ errorTurno }}
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b bg-primary-700 text-xs font-medium uppercase text-white">
                        <tr>
                            <th class="px-3 py-2">Área destino</th>
                            <th class="px-3 py-2">Tipo</th>
                            <th class="px-3 py-2">Estado</th>
                            <th class="px-3 py-2">Responsable</th>
                            <th class="px-3 py-2">Acuse</th>
                            <th class="px-3 py-2">Instrucciones</th>
                            <th class="px-3 py-2 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!turnos.length">
                            <td colspan="8" class="px-3 py-5 text-center text-gray-500">Sin turnos. El documento aún no se ha turnado.</td>
                        </tr>
                        <tr v-for="turno in turnos" :key="turno.id" class="border-b last:border-0 align-top">
                            <td class="px-3 py-3">
                                {{ turno.area_destino?.nombre || '—' }}
                                <span v-if="turno.es_turnado_inicial" class="ml-1 text-xs text-gray-400">(inicial)</span>
                                <span v-else class="ml-1 text-xs text-gray-400">(interno)</span>
                            </td>
                            <td class="px-3 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs"
                                    :class="turno.tipo_asignacion === 'atencion' ? 'bg-primary-100 text-primary-700' : 'bg-green-100 text-green-700'"
                                >
                                    {{ turno.tipo_asignacion }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs"
                                    :class="{
                                        'bg-primary-100 text-primary-700': turno.estado === 'pendiente',
                                        'bg-amber-100 text-amber-800': turno.estado === 'en_tramite',
                                        'bg-green-100 text-green-700': turno.estado === 'resuelto',
                                        'bg-gray-100 text-gray-500': turno.estado === 'cancelado',
                                    }"
                                >
                                    {{ turno.estado.replace('_', ' ') }}
                                </span>
                            </td>
                            <td class="px-3 py-3">{{ turno.responsable?.name || 'Sin asignar' }}</td>
                            <td class="px-3 py-3 text-xs">
                                <button
                                    v-if="turno.firmado"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded border border-emerald-600 px-2 py-1 font-medium text-emerald-700 hover:bg-emerald-50 disabled:cursor-wait disabled:opacity-60"
                                    :disabled="abriendo[`acuse-turno-${turno.id}`]"
                                    :aria-busy="Boolean(abriendo[`acuse-turno-${turno.id}`])"
                                    title="Consultar el volante firmado electrónicamente como acuse de recibo."
                                    @click="abrirAcuseTurno(turno)"
                                >
                                    <Spinner v-if="abriendo[`acuse-turno-${turno.id}`]" />
                                    <span>{{ abriendo[`acuse-turno-${turno.id}`] ? 'Abriendo…' : 'Ver acuse' }}</span>
                                </button>
                                <span
                                    v-else-if="turno.acuse_pendiente"
                                    class="rounded-full bg-orange-100 px-2 py-0.5 font-medium text-orange-800"
                                >
                                    pendiente
                                </span>
                                <span v-else class="text-gray-400">—</span>
                            </td>
                            <td class="max-w-48 px-3 py-3 text-xs text-gray-600">{{ turno.instrucciones || '—' }}</td>
                            <td class="px-3 py-3 text-right">
                                <div class="flex flex-wrap justify-end gap-2 text-xs">
                                    <button
                                        v-if="auth.has('turns.respond') && !auth.user?.es_asistente && turnoAbierto(turno)"
                                        type="button"
                                        class="text-primary-700 hover:underline"
                                        @click="iniciarAccion(turno, 'seguimiento')"
                                    >
                                        Seguimiento
                                    </button>
                                    <button
                                        v-if="auth.has('turns.respond') && turnoAbierto(turno) && turno.puede_resolver"
                                        type="button"
                                        class="text-green-700 hover:underline"
                                        @click="iniciarAccion(turno, 'resolver')"
                                    >
                                        Resolver
                                    </button>
                                    <button
                                        v-if="auth.has('turns.update') && turnoAbierto(turno)"
                                        type="button"
                                        class="text-orange-700 hover:underline"
                                        @click="abrirCorreccion(turno)"
                                    >
                                        Corregir destinatario
                                    </button>
                                    <button
                                        v-if="puedeReasignar(turno)"
                                        type="button"
                                        class="text-orange-700 hover:underline"
                                        @click="iniciarAccion(turno, 'reasignar')"
                                    >
                                        Reasignar
                                    </button>
                                    <button
                                        v-if="auth.has('turns.update') && turnoAbierto(turno)"
                                        type="button"
                                        class="text-red-700 hover:underline"
                                        @click="iniciarAccion(turno, 'cancelar')"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        v-if="turno.puede_eliminar"
                                        type="button"
                                        class="inline-flex items-center gap-1 text-red-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                                        :disabled="borrando === turno.id"
                                        @click="borrarTurno(turno)"
                                    >
                                        <Spinner v-if="borrando === turno.id" />
                                        <span>{{ borrando === turno.id ? 'Borrando…' : 'Borrar' }}</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="correccion.abierta" class="mt-4 rounded border border-purple-200 bg-purple-50/50 p-4">
                <h3 class="text-sm font-semibold text-purple-800">
                    Corregir destinatario · turno #{{ accion.turnoId }}
                </h3>
                <p class="mt-1 text-xs text-gray-600">
                    Solo se permite en turnos pendientes y dentro de la misma rama jerárquica. Se registrará un movimiento de corrección, auditoría y una nueva versión del volante.
                </p>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <label class="text-sm font-medium">
                        Área *
                        <select
                            v-model="correccion.area_destino_id"
                            class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                            @change="correccion.responsable_id = ''"
                        >
                            <option value="" disabled>Seleccione…</option>
                            <option v-for="a in areasCorreccion" :key="a.id" :value="a.id">{{ nombreArea(a) }}</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium">
                        Tipo *
                        <select v-model="correccion.tipo_asignacion" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm">
                            <option value="atencion" :disabled="!!doc.datos_extra?.copia_conocimiento_id">atención</option>
                            <option value="conocimiento">conocimiento</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium">
                        Responsable
                        <select
                            v-model="correccion.responsable_id"
                            :disabled="!correccion.area_destino_id"
                            class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm disabled:bg-gray-100"
                        >
                            <option value="">{{ correccion.area_destino_id ? 'Sin asignar' : 'Seleccione un área' }}</option>
                            <option v-for="u in responsablesDeArea(correccion.area_destino_id)" :key="u.id" :value="u.id">{{ u.name }}</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium">
                        Instrucciones
                        <input v-model="correccion.instrucciones" type="text" class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm" />
                    </label>
                </div>
                <div class="mt-3 flex flex-wrap gap-3">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                        :disabled="correccion.guardando"
                        @click="guardarCorreccion"
                    >
                        <Spinner v-if="correccion.guardando" />
                        <span>{{ correccion.guardando ? 'Guardando…' : 'Guardar corrección' }}</span>
                    </button>
                    <button type="button" class="rounded border px-4 py-2 text-sm text-gray-600 hover:bg-gray-100" @click="cancelarCorreccion">
                        Cancelar
                    </button>
                </div>
            </div>

            <div v-if="accion.turnoId && accion.tipo !== 'corregir'" class="mt-4 rounded border border-gray-200 bg-gray-50 p-4">
                <h3 class="text-sm font-semibold capitalize">
                    {{ accion.tipo }} · turno #{{ accion.turnoId }}
                </h3>

                <div class="mt-3 flex flex-wrap items-end gap-3">
                    <label v-if="accion.tipo === 'reasignar'" class="text-sm font-medium">
                        Nuevo responsable *
                        <select v-model="accion.responsable_id" class="mt-1 block w-56 rounded border border-gray-300 px-3 py-2 text-sm">
                            <option value="" disabled>Seleccione…</option>
                            <option v-for="u in usuarios" :key="u.id" :value="u.id">{{ u.name }}</option>
                        </select>
                    </label>
                    <label v-if="accion.tipo !== 'resolver'" class="min-w-64 flex-1 text-sm font-medium">
                        {{ accion.tipo === 'cancelar' ? 'Motivo *' : 'Notas' }}
                        <textarea
                            v-model="accion.notas"
                            rows="2"
                            :required="accion.tipo === 'cancelar'"
                            class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                        ></textarea>
                    </label>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                        :disabled="ejecutandoAccion"
                        @click="ejecutarAccion"
                    >
                        <Spinner v-if="ejecutandoAccion" />
                        <span>{{ ejecutandoAccion ? 'Confirmando…' : 'Confirmar' }}</span>
                    </button>
                    <button
                        type="button"
                        class="rounded border px-4 py-2 text-sm text-gray-600 hover:bg-gray-100"
                        @click="accion = { turnoId: null, tipo: '', notas: '', responsable_id: '' }"
                    >
                        Descartar
                    </button>
                </div>
            </div>
        </section>

        <section v-if="doc" class="mt-4 rounded-lg border bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">
                    Historial de movimientos
                    <span class="text-sm font-normal text-gray-500">({{ historial.length }})</span>
                </h2>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded border px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-wait disabled:opacity-50"
                    :disabled="cargandoHistorial"
                    @click="cargarHistorial"
                >
                    <Spinner v-if="cargandoHistorial" />
                    <span>{{ cargandoHistorial ? 'Cargando…' : 'Actualizar' }}</span>
                </button>
            </div>

            <p v-if="cargandoHistorial" class="mt-3 text-sm text-gray-500">Cargando…</p>

            <ol v-else-if="historial.length" class="mt-3 space-y-3">
                <li
                    v-for="mov in historial"
                    :key="mov.id"
                    class="rounded border p-3 text-sm"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="claseMovimiento(mov.tipo)">
                                {{ tipoMovimientoLegible(mov.tipo) }}
                            </span>
                            <span class="text-xs text-gray-500">
                                {{ mov.fecha ? new Date(mov.fecha).toLocaleString() : '' }}
                            </span>
                            <span v-if="mov.usuario_origen?.name" class="text-xs text-gray-500">
                                por {{ mov.usuario_origen.name }}
                            </span>
                        </div>
                        <span
                            v-if="mov.acuse_pendiente"
                            class="rounded-full bg-orange-100 px-2 py-0.5 text-xs font-medium text-orange-800"
                        >
                            acuse pendiente de digitalizar
                        </span>
                    </div>

                    <p v-if="mov.notas" class="mt-2 whitespace-pre-wrap text-gray-700">
                        {{ mov.notas }}
                    </p>

                    <div v-if="mov.tipo === 'turnado'" class="mt-3 flex flex-wrap items-center gap-2">
                        <label
                            v-if="mov.puede_subir_acuse"
                            class="inline-flex cursor-pointer items-center gap-2 rounded border px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-100"
                        >
                            <Spinner v-if="subiendoAcuse[mov.id]" />
                            <span>{{ subiendoAcuse[mov.id] ? 'Subiendo…' : 'Digitalizar acuse' }}</span>
                            <input
                                :ref="(el) => (acuseInputs[mov.id] = el)"
                                type="file"
                                accept="application/pdf"
                                class="hidden"
                                :disabled="subiendoAcuse[mov.id]"
                                @change="subirAcuse(mov.id, $event)"
                            />
                        </label>
                        <ul v-if="mov.archivos?.length" class="flex flex-wrap gap-2">
                            <li v-for="archivo in mov.archivos" :key="archivo.id" class="text-xs">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 text-primary-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                                    :disabled="abriendo[`archivo-${archivo.id}`]"
                                    @click="abrirArchivo(archivo)"
                                >
                                    <Spinner v-if="abriendo[`archivo-${archivo.id}`]" />
                                    <span>{{ archivo.original_name }} (v{{ archivo.version }})</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div v-if="mov.tipo === 'resolucion'" class="mt-3 flex flex-wrap items-center gap-2">
                        <label
                            v-if="auth.has('documents.upload')"
                            class="inline-flex cursor-pointer items-center gap-2 rounded border px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-100"
                        >
                            <Spinner v-if="subiendoResolucionMov[mov.id]" />
                            <span>{{ subiendoResolucionMov[mov.id] ? 'Subiendo…' : 'Cargar resolución' }}</span>
                            <input
                                :ref="(el) => (resolucionInputs[mov.id] = el)"
                                type="file"
                                accept="application/pdf"
                                class="hidden"
                                :disabled="subiendoResolucionMov[mov.id]"
                                @change="subirResolucionMovimiento(mov.id, $event)"
                            />
                        </label>
                        <ul v-if="mov.archivos?.length" class="flex flex-wrap gap-2">
                            <li v-for="archivo in mov.archivos" :key="archivo.id" class="text-xs">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 text-primary-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                                    :disabled="abriendo[`archivo-${archivo.id}`]"
                                    @click="abrirArchivo(archivo)"
                                >
                                    <Spinner v-if="abriendo[`archivo-${archivo.id}`]" />
                                    <span>{{ archivo.original_name }} (v{{ archivo.version }})</span>
                                </button>
                            </li>
                        </ul>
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
                            Fecha y hora:
                            {{ mov.firma_electronica.fecha_firma ? new Date(mov.firma_electronica.fecha_firma).toLocaleString() : '—' }}
                        </p>
                        <p>
                            Serie del certificado:
                            <span class="font-mono">{{ mov.firma_electronica.serial }}</span>
                            · Algoritmo: {{ mov.firma_electronica.algoritmo }}
                            · Firma {{ mov.firma_electronica.firma_valida ? 'verificada' : 'no verificada' }}
                        </p>
                        <p class="break-all">
                            Hash SHA-256:
                            <span class="font-mono">{{ mov.firma_electronica.hash_volante }}</span>
                        </p>
                        <p v-if="mov.firma_electronica.ip_address" class="text-emerald-800">
                            IP {{ mov.firma_electronica.ip_address }}
                        </p>
                        <button
                            type="button"
                            class="mt-2 inline-flex items-center gap-1.5 rounded border border-emerald-600 px-3 py-1.5 font-medium text-emerald-700 hover:bg-emerald-100 disabled:cursor-wait disabled:opacity-60"
                            :disabled="abriendo[`acuse-mov-${mov.id}`]"
                            :aria-busy="Boolean(abriendo[`acuse-mov-${mov.id}`])"
                            @click="abrirAcuseMovimiento(mov)"
                        >
                            <Spinner v-if="abriendo[`acuse-mov-${mov.id}`]" />
                            <span>{{ abriendo[`acuse-mov-${mov.id}`] ? 'Abriendo…' : 'Ver acuse' }}</span>
                        </button>
                    </div>

                    <div v-else-if="mov.puede_firmar" class="mt-3 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded border border-primary-600 px-3 py-1.5 text-xs font-medium text-primary-700 hover:bg-primary-50 disabled:cursor-wait disabled:opacity-60"
                            :disabled="abriendoFirma === mov.id"
                            @click="abrirFirma(mov)"
                        >
                            <Spinner v-if="abriendoFirma === mov.id" />
                            <span>{{ abriendoFirma === mov.id ? 'Consultando…' : 'Firmar volante' }}</span>
                        </button>
                        <span class="text-xs text-gray-500">
                            Solo asistentes del titular al que fue turnado.
                        </span>
                    </div>
                </li>
            </ol>

            <p v-else class="mt-3 text-sm text-gray-500">
                Sin movimientos registrados.
            </p>

            <div v-if="firma.abierta" class="mt-4 rounded border border-primary-200 bg-primary-50/50 p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h3 class="text-sm font-semibold text-primary-800">
                        Firma electrónica del volante · movimiento #{{ firma.movimientoId }}
                    </h3>
                    <button type="button" class="rounded border px-3 py-1 text-xs text-gray-600 hover:bg-gray-100" @click="cerrarFirma">
                        Cerrar
                    </button>
                </div>

                <p v-if="firma.cargando" class="mt-2 text-sm text-gray-500">Consultando su certificado…</p>

                <template v-else>
                    <div v-if="firma.error" class="mt-2 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                        {{ firma.error }}
                    </div>

                    <template v-if="firma.modo === 'sin_certificado'">
                        <p class="mt-2 text-sm text-gray-700">
                            No cuenta con un certificado vigente y activado. Solicite al administrador que emita o renueve su
                            certificado de firma electrónica.
                        </p>
                    </template>

                    <template v-else-if="firma.modo === 'activar'">
                        <p class="mt-2 text-sm text-gray-700">
                            Primer uso: ingrese el PIN de activación que le entregó el administrador y defina su PIN de firma.
                            Este PIN es independiente de su contraseña de acceso y no se almacena en el sistema.
                        </p>
                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <label class="text-sm font-medium">
                                PIN de activación
                                <input
                                    v-model="firma.pinActivacion"
                                    type="password"
                                    autocomplete="one-time-code"
                                    class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                                />
                            </label>
                            <label class="text-sm font-medium">
                                Nuevo PIN de firma
                                <input
                                    v-model="firma.pinFirma"
                                    type="password"
                                    autocomplete="new-password"
                                    class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                                />
                            </label>
                            <label class="text-sm font-medium sm:col-span-2">
                                Confirmar PIN de firma
                                <input
                                    v-model="firma.pinFirmaConfirmacion"
                                    type="password"
                                    autocomplete="new-password"
                                    class="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                                />
                            </label>
                        </div>
                        <button
                            type="button"
                            class="mt-3 inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                            :disabled="firma.guardando"
                            @click="activarYFirmar"
                        >
                            <Spinner v-if="firma.guardando" />
                            <span>{{ firma.guardando ? 'Activando…' : 'Activar y firmar' }}</span>
                        </button>
                    </template>

                    <template v-else>
                        <p class="mt-2 text-sm text-gray-700">
                            Certificado
                            <span class="font-mono">{{ firma.certificado?.serial }}</span>
                            · {{ firma.certificado?.estado }}. Ingrese su PIN de firma.
                        </p>
                        <div class="mt-3 flex flex-wrap items-end gap-3">
                            <label class="text-sm font-medium">
                                PIN de firma
                                <input
                                    v-model="firma.pin"
                                    type="password"
                                    autocomplete="current-password"
                                    class="mt-1 block w-56 rounded border border-gray-300 px-3 py-2 text-sm"
                                />
                            </label>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:cursor-wait disabled:opacity-50"
                                :disabled="firma.guardando"
                                @click="firmarVolante"
                            >
                                <Spinner v-if="firma.guardando" />
                                <span>{{ firma.guardando ? 'Firmando…' : 'Firmar volante' }}</span>
                            </button>
                        </div>
                    </template>
                </template>
            </div>
        </section>
    </div>
</template>
