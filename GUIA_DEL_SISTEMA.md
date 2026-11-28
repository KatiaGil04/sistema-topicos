# Guía del sistema RSU — Gestión del recojo de residuos sólidos

Resumen para repasar y explicar el sistema. Explica qué hace cada menú del panel web, las reglas de negocio más importantes y cómo se conecta todo.

## 1. Qué es el sistema

Es una plataforma para que la municipalidad organice el recojo de residuos sólidos. Tiene tres partes:

| Parte | Carpeta | Quién la usa |
|---|---|---|
| Panel web (Laravel) | `sistema-topicos` | Administradores y personal de oficina |
| App del conductor | `mobile_conductor` | Conductores, en el camión |
| App del ciudadano | `mobile_ciudadano` | Vecinos que quieren saber cuándo pasa el camión |

Las dos apps móviles se conectan al panel web por la API (`routes/api.php`).

### El flujo principal en una frase

Se registran **vehículos** y **personal** con su **contrato** → se arman **grupos de trabajo** (conductor + ayudantes + vehículo + zona + turno) → se generan las **programaciones** por fechas → cada día se controla la **asistencia** y se **inicia el recorrido** → el conductor envía su **GPS** desde la app y el ciudadano ve por dónde va el camión.

## 2. Cómo está hecho (lo común a todos los módulos)

- **Laravel + AdminLTE** para el panel. Cada módulo tiene su **migración** (tabla), **modelo**, **controlador** y **vistas** (`index.blade.php` y `modal.blade.php`).
- **Todo es asíncrono (AJAX)** gracias a `public/js/admin/crud.js`:
  - Las tablas cargan sus datos por AJAX: el `index` del controlador devuelve **JSON** si la petición es AJAX, o la **vista** si no.
  - Los formularios están en **modales** y se envían con `fetch`. Si hay errores de validación (código 422), se muestran debajo de cada campo sin recargar la página.
  - Las eliminaciones y los cambios de estado piden confirmación con **SweetAlert**.
- **Permisos**: cada menú tiene permisos de ver, crear, editar y eliminar, definidos en `app/Support/PermissionRegistry.php`. El permiso se deduce del nombre de la ruta; por ejemplo, `admin.vehicles.store` pide `vehicles.create`.
- **Menú lateral**: `config/adminlte.php`.
- **Rutas del panel**: `routes/web.php`, todas dentro del grupo `admin`.

## 3. Menús del panel

### Inicio
Página de bienvenida del panel.

### Gestión de vehículos

| Menú | Qué hace |
|---|---|
| **Colores** | Catálogo de colores de vehículo, con selector de color (código hexadecimal). |
| **Marcas** | Catálogo de marcas, con logo opcional. |
| **Modelos** | Modelos de cada marca; un modelo siempre pertenece a una marca. |
| **Tipos de vehículo** | Compactador, baranda, etc. |
| **Vehículos** | Datos del vehículo (placa, año, capacidades) y su **galería de imágenes**: hasta 8 fotos, una marcada como principal. |
| **Mantenimiento** | Programa los mantenimientos de los vehículos (ver detalle abajo). |

Reglas importantes:
- La placa tiene formato validado y no se repite entre vehículos activos.
- El modelo elegido debe pertenecer a la marca elegida.
- En los catálogos se usa **baja lógica** (activar/desactivar) en lugar de borrar.

**Mantenimiento** funciona en tres niveles:
1. **Mantenimiento**: un periodo con nombre, fecha de inicio y fecha de fin. Las fechas de dos mantenimientos no pueden cruzarse. No se puede eliminar un mantenimiento que todavía tiene horarios.
2. **Horarios** del mantenimiento: vehículo, tipo (preventivo, limpieza o reparación), día de la semana, hora de inicio y fin, y responsable. El mismo vehículo no puede tener dos horarios el mismo día con horas que se crucen.
3. **Días**: al guardar un horario se **generan solos** todos los días del periodo que caen en ese día de la semana. Cada día se edita para poner observación, imagen y si se **realizó**. Si cambias el día de la semana de un horario, el sistema pide confirmación porque se borran los días anteriores.

### Gestión de personal

| Menú | Qué hace |
|---|---|
| **Tipos de personal** | Conductor, Ayudante, etc. Conductor y Ayudante están **protegidos**: no se pueden editar ni eliminar desde el panel. |
| **Personal** | Trabajadores: DNI, datos personales, foto, correo y contraseña (para la app del conductor). Si es **Conductor**, debe registrar su licencia. |
| **Tipos de contrato** | Temporal, Permanente, Nombrado. Los temporales requieren fecha de fin. |
| **Contratos** | Contratos de cada trabajador. |
| **Asistencias** | Marcas de entrada y salida por turno. |
| **Vacaciones** | Solicitudes de vacaciones y su aprobación. |

Reglas importantes:
- **Personal**:
  - El DNI y el correo no se repiten.
  - El correo tampoco puede ser el de un **usuario del sistema**, y viceversa.
- **Contratos**: después de terminar un contrato temporal, la persona debe esperar un tiempo antes de ser contratada otra vez (constante `REHIRE_WAITING_MONTHS` en el modelo `Contract`).
- **Asistencias**:
  - Solo se registra asistencia en fechas en las que el trabajador tiene un **contrato vigente** (método `validOn` del modelo `Contract`).
  - El sistema detecta el turno según la hora y decide si la marca es entrada o salida.
  - Al registrar o editar una asistencia, se actualizan al instante las programaciones del día.
- **Vacaciones**:
  - Solo pueden pedirlas quienes tienen contrato **Permanente o Nombrado** activo.
  - Hay un tope de **30 días por año** (`Vacation::DAYS_PER_YEAR`).
  - Una solicitud no puede cruzarse con otra pendiente o aprobada.

### Gestión de zonas
Zonas de recojo dibujadas en un **mapa** (polígonos), organizadas por distrito y sector. No puede haber dos zonas activas con el mismo nombre. La app del ciudadano usa estas zonas para saber en cuál vive.

### Gestión de turnos
**Turnos** con hora de inicio y fin: mañana, tarde y noche. Un turno puede cruzar la medianoche, por ejemplo de 22:00 a 06:00.

### Programación

| Menú | Qué hace |
|---|---|
| **Grupos de personal** | Equipos fijos: conductor + ayudante 1 (+ ayudante 2 opcional), vehículo, zona, turno y días de trabajo. Ninguna persona puede repetirse dentro del grupo. |
| **Programaciones** | Genera las operaciones del día a día a partir de los grupos, para un rango de fechas. También permite la **programación masiva**. |
| **Feriados** | Días feriados que se tienen en cuenta al programar. Se pueden cargar los feriados nacionales de Perú con un botón. |
| **Dashboard de programaciones** | Vista del día: qué programaciones están completas, cuáles tienen faltantes (por asistencia) y permite reemplazar personal desde ahí. |

Reglas importantes:
- **Disponibilidad calculada**: al programar se revisa que el conductor, los ayudantes y el vehículo estén libres en ese turno, que el personal no esté de vacaciones y que el día no sea feriado. La lógica está en `app/ScheduleAvailability.php`.
- **Estados de una programación**: Programada → Reprogramado (si se cambió) → En recorrido → Finalizada, o Cancelada.

### Operación del día

| Menú | Qué hace |
|---|---|
| **Operación e inicio** | Lista las operaciones del día y permite **iniciar el recorrido**. Desde aquí se registran **sustituciones** de personal o vehículo, que quedan en una bitácora. |
| **Monitoreo en tiempo real** | Mapa con la posición de los camiones en recorrido (GPS enviado desde la app del conductor). |
| **Historial de recorridos** | Recorridos ya terminados, con la ruta que siguió el camión. |

### Gestión de cambios

| Menú | Qué hace |
|---|---|
| **Motivos** | Catálogo de motivos de cambio, por ejemplo «Reprogramación por obras». El nombre no se repite. No se puede eliminar un motivo que ya se usó en algún cambio. |
| **Cambios** | Cambios sobre programaciones ya generadas: reemplazar un recurso (persona o vehículo), cambiar fechas o hacer cambios masivos por rango y zona. Todo cambio exige un motivo del catálogo y queda registrado con el antes y el después. |

### Gestión de incidencias

| Menú | Qué hace |
|---|---|
| **Tipos de incidencia** | Catálogo de incidencias, por ejemplo avería o accidente. |
| **Listado y totales** | Incidencias reportadas (desde el panel o desde el campo), con urgencia, foto opcional, historial de estados y totales. |

### Gestión de usuarios

| Menú | Qué hace |
|---|---|
| **Lista de Usuarios** | Usuarios que entran al panel web. El usuario debe ser mayor de edad, y su DNI y correo no se repiten. El correo tampoco puede ser el de alguien del personal. |
| **Tipos de Usuario** | Roles: Administrador, Gestión Vehicular, etc. A cada tipo se le asignan **permisos** por módulo, y también se pueden dar permisos individuales a un usuario. |

## 4. Apps móviles (API)

| App | Qué puede hacer |
|---|---|
| **Conductor** (`/api/mobile/...`) | Iniciar sesión con su correo y contraseña de **Personal**, ver sus programaciones del día, iniciar el recorrido, enviar puntos GPS y finalizar. |
| **Ciudadano** (`/api/citizen/...`) | Registrarse, elegir o detectar su zona, ver cuándo pasa el camión, seguirlo en el mapa y **calificar** el servicio. |

La autenticación de las apps usa **Sanctum** (tokens).

## 5. Comandos útiles

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed     # crea las tablas y carga datos de prueba
php artisan storage:link             # para que se vean las imágenes subidas
php artisan serve                    # http://localhost:8000
```

Si las imágenes no se ven, borra `public/storage` y vuelve a ejecutar `php artisan storage:link`.

## 6. Preguntas típicas al exponer

- **¿Cómo funciona el AJAX?** Con `crud.js`: las tablas piden los datos en JSON y los formularios se envían con `fetch`, sin recargar la página.
- **¿Dónde están las validaciones?** En el controlador (`$request->validate(...)`) o en un `FormRequest` (`app/Http/Requests/Admin`). Las reglas de negocio más complejas están en métodos privados del controlador o en *scopes* del modelo.
- **¿Por qué no se borran los catálogos?** Por la baja lógica: se desactivan para no perder el historial de registros que los usan.
- **¿Cómo se evita programar a alguien dos veces?** Con `ScheduleAvailability`, que revisa turno, fecha, vacaciones y feriados antes de guardar.
