# Manual de usuario

## SICORE - Sistema Integral de Correspondencia y Registro — Comisión para la Reconstrucción

Este manual describe el uso del Sistema de Correspondencia: registro, digitalización, turnado, seguimiento, atención y consulta de la correspondencia institucional. Está dirigido al personal de Oficialía de Partes, a las áreas y a los responsables de atención, así como a los administradores del sistema.

---

## Contenido

1. [Introducción](#1-introducción)
2. [Acceso al sistema](#2-acceso-al-sistema)
3. [Roles y permisos](#3-roles-y-permisos)
4. [Navegación general](#4-navegación-general)
5. [Registrar correspondencia](#5-registrar-correspondencia)
6. [Consultar y buscar documentos](#6-consultar-y-buscar-documentos)
7. [Detalle del documento](#7-detalle-del-documento)
8. [Turnar un documento](#8-turnar-un-documento)
9. [Seguimiento y atención de turnos](#9-seguimiento-y-atención-de-turnos)
10. [Acuses y evidencias](#10-acuses-y-evidencias)
11. [Volantes en PDF](#11-volantes-en-pdf)
12. [Bandeja de turnos](#12-bandeja-de-turnos)
13. [Copia de conocimiento](#13-copia-de-conocimiento)
14. [Inicio (panel de indicadores)](#14-inicio-panel-de-indicadores)
15. [Bitácora de auditoría](#15-bitácora-de-auditoría)
16. [Exportar información (CSV)](#16-exportar-información-csv)
17. [Administración](#17-administración)
18. [Estados y glosario](#18-estados-y-glosario)
19. [Preguntas frecuentes y solución de problemas](#19-preguntas-frecuentes-y-solución-de-problemas)
20. [Buenas prácticas](#20-buenas-prácticas)

---

## 1. Introducción

El Sistema de Correspondencia permite:

- Registrar la correspondencia institucional con un **folio único y consecutivo por año** (formato `0001-2026`).
- Adjuntar los documentos digitalizados en PDF.
- Turnar la correspondencia a una o varias áreas, con instrucciones, plazo y responsable.
- Dar seguimiento y resolver cada turno de forma independiente.
- Generar **volantes en PDF con código QR** de forma automática.
- Digitalizar los **acuses** y las **resoluciones** como evidencia.
- Registrar y consultar documentos recibidos en **copia de conocimiento**, con su PDF digitalizado.
- Consultar el historial, la bitácora de auditoría y exportar reportes.

Todo el ciclo queda trazado: **documento → turno → volante → acuse**, sin eliminar ni alterar evidencias históricas.

---

## 2. Acceso al sistema

### 2.1 Requisitos

- Navegador web actualizado (Chrome, Edge, Firefox o Safari).
- Conexión a la red institucional o a la dirección del sistema proporcionada por el administrador.
- Credenciales (correo electrónico y contraseña) asignadas por el administrador.

### 2.2 Iniciar sesión

1. Abra la dirección del sistema en el navegador.
2. En la pantalla **Iniciar sesión**, capture su **Correo electrónico** y **Contraseña**.
3. Presione **Entrar**.

Si los datos son incorrectos, el sistema mostrará un mensaje de error. Por seguridad, tras varios intentos fallidos consecutivos (límite de 10 por minuto) el acceso se bloquea temporalmente.

> Las cuentas de prueba o de demostración las proporciona el administrador. No comparta su contraseña.

### 2.3 Cerrar sesión

En la esquina superior derecha, presione **Salir**. La sesión se cerrará y volverá a la pantalla de inicio de sesión.

---

## 3. Roles y permisos

Cada usuario tiene uno o varios **perfiles** que determinan qué puede ver y hacer. El sistema incluye estos perfiles base:

| Perfil | Descripción general | Qué puede hacer |
|---|---|---|
| **Administrador** | Control total del sistema | Todo: documentos, turnos, catálogos, usuarios, roles y auditoría |
| **Oficialía de Partes** | Registro y distribución de la correspondencia | Ver, registrar, editar, subir archivos y turnar documentos; dar seguimiento y responder turnos |
| **Personal de áreas** | Áreas que reciben y atienden correspondencia | Ver documentos, subir archivos, turnar internamente y atender turnos |
| **Responsable de atención** | Persona asignada a un turno | Ver documentos, subir archivos y atender (seguimiento/resolver) sus turnos |

Además, el administrador puede crear perfiles adicionales y asignar permisos específicos.

**Regla importante:** si un botón o una sección no aparece en su pantalla, normalmente se debe a que su perfil no cuenta con el permiso correspondiente. Solicite apoyo al administrador.

---

## 4. Navegación general

El menú lateral se organiza por secciones:

- **Inicio:** panel de indicadores y accesos rápidos.
- **Correspondencia:**
  - **Documentos:** listado y búsqueda de documentos.
  - **Registrar:** alta de un nuevo documento (asigna folio).
- **Copia de conocimiento:** registro y consulta de documentos recibidos en copia.
- **Turnos:**
  - **Bandeja de turnos:** todos los turnos con filtros.
- **Administración** (según permisos):
  - **Áreas**, **Cargos**, **Titulares**, **Usuarios**, **Roles y permisos**.
- **Auditoría:**
  - **Bitácora:** registro de todas las acciones del sistema.

En la cabecera se muestra su nombre, su perfil y el botón **Salir**.

---

## 5. Registrar correspondencia

Para dar de alta un documento:

1. En el menú, elija **Registrar** (o el botón **Registrar documento**).
2. Capture los datos del formulario.
3. Presione **Registrar y asignar folio**.

El sistema asigna automáticamente el **folio consecutivo del año** y abre el detalle del documento.

### 5.1 Campos del formulario

| Campo | Obligatorio | Descripción |
|---|---|---|
| **Tipo de correspondencia** | Sí | Tipo del documento (por ejemplo, oficio). El catálogo puede ampliarse. |
| **Fecha del documento** | Sí | Fecha del documento original. |
| **Fecha de recepción** | No | Fecha en que se recibió en Oficialía de Partes. |
| **Número de Oficio** | No | Número de oficio del documento original (independiente del folio del sistema). |
| **Canal de recepción** | No | **Correo** o **Físico**. |
| **Remitente** | No | Nombre de quien envía. |
| **Dependencia** | No | Institución o dependencia de origen. |
| **Cargo del remitente** | No | Cargo de quien firma o envía. |
| **Código de vivienda** | No | Se usa cuando la correspondencia se relaciona con una vivienda. |
| **Modelo de atención** | No | **Multifamiliar** o **Unifamiliar**. |
| **Nombre o Razón Social** | No | Persona o razón social relacionada. |
| **Asunto** | Sí | Tema del documento (máximo 500 caracteres). |
| **Resumen** | No | Síntesis del contenido. |
| **Observaciones** | No | Notas internas. |
| **Anexos** | No | Descripción de anexos físicos. |
| **Prioridad** | No | Prioridad de atención (por defecto **normal**). |

Los campos con asterisco (*) son obligatorios. Si falta alguno, el sistema marcará el campo en rojo.

> Los archivos PDF se cargan después de registrar el documento, desde su detalle (ver sección 7.2).

---

## 6. Consultar y buscar documentos

En **Documentos** puede localizar cualquier correspondencia registrada.

### 6.1 Filtros disponibles

- **Folio**
- **Asunto**
- **Remitente**
- **Número de Oficio**
- **Código de vivienda**
- **Estado** (Todos, registrado, en trámite, resuelto, cancelado)
- **Desde** y **Hasta** (rango de fechas)

Presione **Buscar** para aplicar los filtros o **Limpiar** para restablecerlos.

### 6.2 Resultados

La tabla muestra: **Folio, Fecha, Tipo, Remitente, Asunto, Estado y Área**. Puede navegar entre páginas con **Anterior** y **Siguiente**. Para abrir un documento, seleccione su fila.

### 6.3 Exportar

Presione **Exportar CSV** para descargar el listado con los filtros aplicados (archivo `documentos.csv`).

---

## 7. Detalle del documento

El detalle concentra toda la información y las acciones sobre un documento.

### 7.1 Datos del documento

Se muestran los datos capturados, el estado y quién lo registró. Si su perfil lo permite, el botón **Editar** habilita la modificación de **Asunto, Estado, Prioridad, Resumen y Observaciones**. Presione **Guardar** para confirmar o **Cancelar** para descartar.

### 7.2 Archivos digitalizados

En la sección **Archivos digitalizados**:

1. Presione **Seleccionar PDF** y elija el archivo.
2. Espere el mensaje de carga.

Requisitos:

- Solo archivos **PDF**.
- Tamaño máximo **20 MB**.
- Cada archivo se guarda con su nombre, tipo, tamaño y huella de integridad (SHA-256).

Si no hay archivos, verá el aviso **“Sin archivos. Adjunte el PDF original escaneado.”**

---

## 8. Turnar un documento

Turnar significa enviar el documento a un área para su atención o conocimiento. Al turnar se genera automáticamente el **volante en PDF**.

### 8.1 Requisitos

- La Oficialía de Partes puede turnar cualquier documento.
- Un usuario de área solo puede turnar internamente si es responsable de un turno activo del documento.

### 8.2 Cómo turnar

1. Abra el detalle del documento.
2. Presione **Turnar documento**.
3. Complete la fila de turnado:
   - **Área *:** área destinataria.
   - **Tipo *:** **atención** o **conocimiento**.
   - **Responsable:** persona que atenderá (opcional; puede quedar **Sin asignar**).
   - **Instrucciones:** indicaciones para el área.
4. Para enviar a más de un área, presione **+ Agregar área** y repita los datos.
5. Presione **Confirmar turnado**.

Cada área recibe un turno independiente, con su propio estado, responsable y seguimiento.

### 8.3 Tipos de asignación

- **Atención:** requiere una acción o respuesta; puede tener plazo y puede marcarse como **vencido**.
- **Conocimiento:** solo informativo; **no vence**.

### 8.4 Turnado interno

Un área con un turno activo puede turnar el documento a otra área sin regresarlo a Oficialía de Partes. Estos turnos se identifican como **interno** y no constituyen una nueva recepción.

---

## 9. Seguimiento y atención de turnos

En la sección **Turnos** del detalle del documento, cada turno muestra su **área destino, tipo, estado, responsable, acuse e instrucciones**, así como las acciones disponibles.

### 9.1 Seguimiento

1. Presione **Seguimiento** en el turno.
2. Capture las **Notas**.
3. Presione **Confirmar**.

El turno pasa a **en trámite** y se registra el movimiento en el historial.

### 9.2 Reasignar

1. Presione **Reasignar**.
2. Seleccione el **Nuevo responsable**.
3. Presione **Confirmar**.

Se registra el cambio y queda en el historial con el responsable anterior.

### 9.3 Resolver

Solo el **responsable vigente** del turno puede resolverlo.

1. Presione **Resolver**.
2. Confirme la acción.

El turno queda **resuelto**; los demás turnos del documento conservan su propio estado y deben atenderse por separado.

### 9.4 Cancelar

1. Presione **Cancelar**.
2. Escriba el **Motivo**.
3. Presione **Confirmar**.

El turno queda **cancelado** y el motivo se guarda en el historial.

### 9.5 Corregir destinatario

Permite corregir el área, tipo, responsable o instrucciones de un turno **pendiente**.

1. Presione **Corregir destinatario**.
2. Ajuste los datos.
3. Presione **Guardar corrección**.

El sistema registra un movimiento de corrección, una entrada de auditoría y genera una **nueva versión del volante**.

> Solo se pueden corregir turnos **pendientes**. Los turnos **en trámite, resueltos o cancelados** no se editan; en su caso, use **Reasignar** o **Cancelar** según corresponda.

---

## 10. Acuses y evidencias

### 10.1 Digitalizar acuse

Cuando se entrega físicamente un turno, queda marcado como **acuse pendiente** hasta digitalizar la copia sellada.

1. En **Historial de movimientos**, ubique el movimiento **Turnado**.
2. Presione **Digitalizar acuse** y seleccione el PDF.
3. El turno deja de mostrar **acuse pendiente**.

Los acuses se conservan con versionado; **nunca sustituyen** versiones anteriores.

### 10.2 Cargar resolución

En los movimientos de **Resolución**, puede adjuntar el documento de respuesta:

1. Presione **Cargar resolución**.
2. Seleccione el PDF.

---

## 11. Volantes en PDF

El volante es el comprobante de turnado y se genera **automáticamente** al turnar.

### 11.1 Volante por turno

En **Volantes de turnado** puede:

- **Ver PDF** en el navegador.
- **Descargar** el archivo.
- **Nueva versión** (si su perfil lo permite), por ejemplo tras una corrección.

Cada volante indica su **turno**, **versión**, **origen** (**recepción inicial** o **turnado interno**), emisor, fecha y área. El encabezado institucional aparece en todas las hojas y el pie contiene los datos de la institución.

### 11.2 Volante general

El botón **Volante general** genera un PDF que concentra **todos los turnos del documento**, los más recientes al inicio, e incluye los **códigos QR de los archivos digitalizados**. Este volante es informativo y **no sustituye** los volantes emitidos por cada turno.

### 11.3 Código QR

Cada volante incluye un QR que permite consultar el estado del documento con su folio. Los archivos digitalizados también muestran su propio QR para localizarlos.

---

## 12. Bandeja de turnos

La **Bandeja de turnos** muestra todos los turnos del sistema y permite priorizar el trabajo.

### 12.1 Filtros

- **Estado** (pendiente, en trámite, resuelto, cancelado).
- **Tipo de asignación** (atención, conocimiento).
- **Área**.
- **Solo vencidos (atención)**.
- **Con acuse pendiente**.
- **Mis turnos**.
- **Entregado desde** y **Entregado hasta**.

Presione **Actualizar** para recargar la información.

### 12.2 Columnas y acciones

La tabla muestra **Folio, Asunto, Área destino, Tipo, Estado, Responsable, Acuse y Volante**.

- El botón **Imprimir volante** genera el volante del turno.
- La marca de verificación indica que el volante ya fue generado.
- El badge **pendiente** en la columna Acuse indica que falta digitalizar el acuse.

También puede **Exportar CSV** el listado filtrado (archivo `turnos.csv`).

---

## 13. Copia de conocimiento

La sección **Copia de conocimiento** permite registrar los documentos que se reciben únicamente en copia para conocimiento y conservar su PDF digitalizado. A diferencia de **Correspondencia**, estos documentos **no se turnan** ni generan volantes: sirven para dejar constancia y poder consultarlos después.

### 13.1 Acceso

La sección aparece en el menú lateral para los perfiles con permiso de consulta. La pestaña **Registrar copia** solo se muestra a los usuarios con permiso para cargar archivos; si no lo tienen, verán directamente **Consultas**.

### 13.2 Registrar una copia

1. En el menú, elija **Copia de conocimiento**.
2. Abra la pestaña **Registrar copia**.
3. Capture los datos del formulario (ver 13.3).
4. Seleccione o arrastre el archivo **PDF**.
5. Presione **Guardar**.

Al terminar, el sistema muestra el mensaje **“Copia <folio> registrada correctamente”**, limpia el formulario y abre la pestaña **Consultas** con el registro más reciente.

### 13.3 Campos del formulario

| Campo | Obligatorio | Descripción |
|---|---|---|
| **Folio** | Sí | Identificador de la copia. Debe ser único (máximo 30 caracteres). |
| **Procedencia** | Sí | Origen de la copia. Se elige del catálogo. |
| **Recepción por** | Sí | **Correo físico** (opción inicial) o **Correo electrónico**. |
| **Fecha** | Sí | Fecha del documento o de su recepción (se propone la fecha actual). |
| **Dependencia** | Sí | Institución o dependencia de origen (máximo 255 caracteres). |
| **Remitente** | Sí | Nombre de quien envía (máximo 255 caracteres). |
| **Cargo** | Sí | Cargo del remitente (máximo 255 caracteres). |
| **Número de Oficio** | No | Número de oficio del documento original (máximo 100 caracteres). |
| **Asunto** | Sí | Tema del documento (máximo 500 caracteres). |
| **Código de vivienda** | No | Se usa cuando la copia se relaciona con una vivienda (máximo 100 caracteres). |
| **Resumen** | No | Síntesis del contenido (máximo 500 caracteres). El contador muestra cuántos caracteres lleva. |
| **Documento (PDF)** | Sí | Archivo PDF de hasta **20 MB**. |

Si falta un campo obligatorio, el sistema lo marca en rojo y no guarda el registro.

### 13.4 Catálogo de procedencias

El campo **Procedencia** se alimenta de un catálogo administrable. Los usuarios con permiso de administración de catálogos pueden, desde el mismo desplegable:

- Escribir una nueva procedencia y presionar **Agregar**.
- Eliminar una opción con el botón **×** (el sistema solicita confirmación).

Los cambios quedan disponibles para todos los usuarios; si tienes el formulario abierto en otra sesión, recarga la página para ver las opciones actualizadas. Al eliminar una procedencia, las copias ya registradas conservan el valor con el que se guardaron.

### 13.5 Consultas

La pestaña **Consultas** muestra los documentos digitalizados, del más reciente al más antiguo.

- **Buscar:** por folio, asunto, remitente o dependencia.
- **Limpiar:** restablece la búsqueda y recarga la primera página.
- **Tabla:** muestra **Folio, Fecha, Procedencia, Remitente, Asunto y Acciones**.
- **Paginación:** 10 registros por página, con **Anterior** y **Siguiente**.

Acciones por registro:

- **Ver:** abre una ventana con todos los datos capturados y los botones **Abrir PDF**, **Descargar** y **Cerrar**.
- **Descargar:** descarga directamente el PDF con su nombre original.

### 13.6 Consideraciones

- El **Folio** de la copia se captura manualmente; no se genera de forma automática.
- Cada copia guarda su archivo con nombre, tipo, tamaño y huella de integridad **SHA-256**.
- El registro de la copia queda en la **bitácora de auditoría** (`copia.creada`).
- La copia de conocimiento **no se turna**. Si el documento requiere atención, regístrelo en **Correspondencia** y turnelo desde ahí.
- Para abrir o descargar el PDF se requiere una sesión activa.

---

## 14. Inicio (panel de indicadores)

El **Inicio** presenta el estado general de la correspondencia:

- **Documentos registrados**
- **Turnos pendientes**
- **Turnos en trámite**
- **Turnos resueltos**
- **Acuses por digitalizar**
- **Turnos vencidos**

Además incluye:

- **Mis turnos pendientes**, con acceso directo a la bandeja.
- **Turnos pendientes por área**.
- **Accesos rápidos** para registrar documentos, buscar correspondencia, abrir la bandeja o consultar la bitácora.

---

## 15. Bitácora de auditoría

La **Bitácora** registra las acciones realizadas en el sistema (requiere permiso de auditoría).

- Filtre por **Acción** (por ejemplo, `documento.creado`), **Desde** y **Hasta**.
- La tabla muestra **Fecha, Usuario, Acción, Entidad, Cambios e IP**.
- Los **cambios** muestran el valor anterior y el nuevo (en rojo `-` y verde `+`).

Esta sección es de solo consulta y sirve para rastrear quién hizo qué y cuándo.

---

## 16. Exportar información (CSV)

Puede descargar listados en formato CSV (compatible con Excel) desde:

- **Documentos:** botón **Exportar CSV** (respeta los filtros aplicados).
- **Bandeja de turnos:** botón **Exportar CSV** (respeta los filtros aplicados).

Los archivos se descargan como `documentos.csv` y `turnos.csv`.

---

## 17. Administración

Las secciones de administración solo están disponibles para los perfiles con los permisos correspondientes.

### 17.1 Áreas

- Agregue áreas con **Nombre *** y **Siglas** (máximo 20 caracteres).
- Active o desactive áreas con la casilla **Activa**.
- Las áreas **no se eliminan**; se desactivan para conservar el historial.

### 17.2 Cargos

- Agregue cargos con **Nombre ***.
- Active o desactive con la casilla **Activo**.

### 17.3 Titulares

- Registre un titular con **Nombre ***, **Área ***, **Cargo ***, **Vigente desde *** y, opcionalmente, **Vigente hasta**.
- Active o desactive con la casilla **Activo**.

### 17.4 Usuarios

- Cree usuarios con **Nombre ***, **Correo *** y **Contraseña** (con confirmación).
- Asigne uno o varios **Perfiles**.
- Active o desactive con la casilla **Usuario activo**.
- Al editar, deje la contraseña vacía si no desea cambiarla.

### 17.5 Roles y permisos

- Cree perfiles con **Nombre *** y **Clave *** (identificador único, en minúsculas y sin espacios).
- Marque los **Permisos** que tendrá el perfil.
- Los perfiles base (**admin, oficialia, area, responsable**) no se pueden eliminar.
- Los perfiles personalizados pueden eliminarse si no están en uso.

---

## 18. Estados y glosario

### 18.1 Estados del documento

| Estado | Significado |
|---|---|
| **Registrado** | Documento dado de alta, aún sin turnar. |
| **En trámite** | El documento ya fue turnado y está en atención. |
| **Resuelto** | Se registró la resolución de un turno; cada turno conserva además su propio estado. |
| **Cancelado** | Documento cancelado. |

> El estado general del documento es un resumen; el detalle real del avance está en el estado de **cada turno**.

### 18.2 Estados del turno

| Estado | Significado |
|---|---|
| **Pendiente** | Recibido por el área, sin iniciar atención. |
| **En trámite** | Se registró seguimiento; está en atención. |
| **Resuelto** | Atendido y cerrado por el responsable. |
| **Cancelado** | Cancelado con motivo registrado. |

### 18.3 Glosario

- **Folio:** identificador único y consecutivo del documento por año (`0001-2026`).
- **Oficio original:** número de oficio propio del documento, independiente del folio.
- **Turno:** envío del documento a un área para atención o conocimiento.
- **Volante:** comprobante en PDF del turnado, con QR y datos del documento.
- **Acuse:** copia sellada que evidencia la entrega física del turno.
- **Resolución:** documento de respuesta o cierre del turno.
- **SHA-256:** huella digital que verifica la integridad de un archivo.
- **Vencido:** turno de **atención** cuya fecha de plazo ya pasó (los de conocimiento no vencen).

---

## 19. Preguntas frecuentes y solución de problemas

**No puedo iniciar sesión.**
Verifique su correo y contraseña. Si persiste, solicite al administrador que confirme que su usuario está **activo** y que la contraseña es correcta.

**No veo un botón o una sección que otros sí ven.**
Su perfil no tiene el permiso correspondiente. Solicite al administrador que revise sus permisos.

**No puedo turnar el documento.**
Solo Oficialía de Partes puede turnar inicialmente. Un área puede turnar internamente solo si es responsable de un turno activo del documento.

**No aparece el botón Resolver.**
Solo el **responsable vigente** del turno puede resolverlo, y requiere el permiso de atención de turnos.

**El sistema rechaza mi archivo.**
Solo se aceptan archivos **PDF** de hasta **20 MB**. Verifique el formato y el tamaño.

**¿Dónde registro un documento que solo me enviaron en copia?**
Use **Copia de conocimiento** → **Registrar copia**. Ahí se guarda el PDF y los datos del documento sin turnarlo. Si el documento requiere atención, regístrelo en **Correspondencia**.

**No veo la pestaña Registrar copia.**
Su perfil no tiene permiso para cargar archivos. Puede consultar las copias existentes en la pestaña **Consultas** o solicitar el permiso al administrador.

**No se generó el volante.**
El volante se genera al turnar. Si no aparece, actualice el detalle del documento o consulte con el administrador; revise también que el turno se haya creado correctamente.

**El acuse sigue marcado como pendiente.**
Debe digitalizar la copia sellada desde **Historial de movimientos**, en el movimiento **Turnado**.

**Un turno ya no se puede editar o cancelar.**
Los turnos **resueltos** o **cancelados** son inmutables para preservar la evidencia.

**No puedo abrir el PDF del volante.**
Asegúrese de tener sesión activa; la descarga requiere autenticación. Si el problema continúa, contacte al administrador.

---

## 20. Buenas prácticas

- Registre el documento y adjunte el PDF original lo antes posible.
- Capture un **asunto claro** y un **resumen** útil para facilitar la búsqueda.
- Indique correctamente el **tipo de asignación**: use **conocimiento** solo para información que no requiere respuesta.
- Asigne un **responsable** siempre que sea posible, para evitar turnos sin atención.
- Digitalice el **acuse** en cuanto se reciba la copia sellada.
- Registre en **Copia de conocimiento** los documentos que solo se reciben para conocimiento; si requieren atención, regístrelos en **Correspondencia** y turnelos.
- Revise la **Bandeja de turnos** con el filtro **Solo vencidos** y **Con acuse pendiente** para priorizar pendientes.
- No comparta sus credenciales y cierre sesión al terminar.

---

Para dudas adicionales, contacte al administrador del Sistema de Correspondencia.
