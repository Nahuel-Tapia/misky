# 🐾 MISKY - Sistema de Gestión Veterinaria

Sistema completo de gestión veterinaria con 6 CRUDs implementados: Usuarios, Mascotas, Consultas Médicas, Roles, Citas y Recordatorios.

## 📁 Estructura del Proyecto

```
crudpoo_Bootstrap/
│
├── css/
│   ├── login.css              # Estilos del sistema de autenticación
│   ├── mascotas.css           # Estilos para módulo de mascotas y formularios
│   ├── perfil.css             # Estilos del perfil de usuario
│   └── historial.css          # Estilos para consultas médicas e historial
│
├── database/
│   ├── instalar_base.sql      # Script principal de creación de BD
│   ├── setup_roles.sql        # Sistema de roles y permisos
│   ├── crear_citas_recordatorios.sql  # Tablas de citas y recordatorios
│   └── actualizar_consultas.sql       # Actualizaciones de estructura
│
├── images/                    # Imágenes del sistema
│
├── includes/
│   ├── header.php             # Navegación principal con menú dinámico por roles
│   ├── footer.php             # Pie de página común
│   └── permisos.php           # Sistema de permisos (13 funciones helper)
│
├── uploads/
│   └── mascotas/              # Fotos de mascotas subidas por usuarios
│
├── ========== AUTENTICACIÓN ==========
├── login.php                  # Interfaz de inicio de sesión
├── login_process.php          # Backend: procesa login y verifica credenciales
├── register.php               # Formulario de registro de usuarios
├── register_process.php       # Backend: crea nuevos usuarios
├── logout.php                 # Cierra sesión y destruye variables
│
├── ========== CRUD 1: USUARIOS ==========
├── mi_perfil.php              # Vista del perfil del usuario actual
├── editar_perfil.php          # Formulario de edición de datos personales
├── actualizar_perfil.php      # Backend: procesa actualización de perfil
├── eliminar_cuenta.php        # Backend: elimina cuenta de usuario
│
├── ========== CRUD 2: MASCOTAS ==========
├── agregar_mascota.php        # Formulario para registrar nueva mascota (16 campos)
├── mis_mascotas.php           # Listado de mascotas del usuario con grid de cards
├── ver_mascota.php            # Vista detallada de una mascota específica
├── editar_mascota.php         # Formulario de edición de mascota existente
├── mascotas_process.php       # Backend: CREATE, UPDATE, DELETE de mascotas
├── get_mascotas.php           # API: devuelve mascotas en JSON por usuario
│
├── ========== CRUD 3: CONSULTAS MÉDICAS ==========
├── historial.php              # Vista de historial de consultas (usuarios)
├── consultas_medicas.php      # Gestión completa de consultas (solo veterinarios)
├── gestionar_consulta.php     # Formulario crear/editar consulta médica
├── consulta_process.php       # Backend: CREATE, UPDATE, DELETE de consultas
├── diagnostico.php            # (Placeholder para IA - futuro)
│
├── ========== CRUD 4: ROLES ==========
├── roles.php                  # Dashboard de gestión de roles (solo admin)
├── gestionar_rol.php          # Formulario crear/editar roles con permisos JSON
├── rol_process.php            # Backend: CREATE, UPDATE, DELETE, ASIGNAR roles
├── diagnostico_roles.php      # Herramienta de diagnóstico del sistema de roles
│
├── ========== CRUD 5: CITAS ==========
├── agregar_cita.php           # Formulario solicitud de cita (usuarios)
├── mis_citas.php              # Listado de citas del usuario con filtros
├── editar_cita.php            # Editar cita existente (solo pendientes/confirmadas)
├── gestionar_citas.php        # Agenda completa de citas (solo veterinarios)
├── citas_process.php          # Backend: CRUD citas + auto-crear recordatorios
│
├── ========== CRUD 6: RECORDATORIOS ==========
├── recordatorios.php          # Vista de recordatorios del usuario
├── gestionar_recordatorio.php # Crear/editar recordatorios (solo vets/admins)
├── recordatorios_process.php  # Backend: CRUD recordatorios + marcar visto/completado
│
├── ========== OTROS ==========
├── index.php                  # Dashboard principal con 8 cards según rol
├── crear_admin.php            # Script de utilidad para crear usuario admin
└── README.md                  # Este archivo
```


## 📚 Descripción Detallada de Archivos

### 🔐 SISTEMA DE AUTENTICACIÓN

#### **login.php**
- **Propósito:** Interfaz de inicio de sesión
- **Funcionalidad:** Formulario con campos username y password
- **Diseño:** Tema oscuro, gradientes teal, responsive
- **Validación:** Frontend con HTML5 required

#### **login_process.php**
- **Propósito:** Backend del login
- **Proceso:**
  1. Recibe POST con username y password
  2. Consulta BD con PDO (seguro contra SQL injection)
  3. Verifica password con `password_verify()`
  4. Crea sesión con user_id, username, rol_id
  5. Redirige a index.php o muestra error
- **Seguridad:** Preparadas statements, hash de contraseñas

#### **register.php**
- **Propósito:** Formulario de registro de nuevos usuarios
- **Campos:** Username, email, password, confirmar password
- **Validación:** Coincidencia de contraseñas en frontend

#### **register_process.php**
- **Propósito:** Backend del registro
- **Proceso:**
  1. Valida que username no exista
  2. Verifica que passwords coincidan
  3. Hashea password con `password_hash(PASSWORD_DEFAULT)`
  4. Inserta usuario con rol 'usuario' por defecto
  5. Redirige a login
- **Validaciones:** Username único, email válido, passwords iguales

#### **logout.php**
- **Propósito:** Cerrar sesión
- **Proceso:** Destruye sesión PHP y redirige a login.php

---

### 👤 CRUD 1: GESTIÓN DE USUARIOS

#### **mi_perfil.php**
- **Propósito:** Vista del perfil del usuario actual
- **Muestra:** Username, email, rol con icono y color, fecha de registro
- **Botones:** Editar Perfil, Eliminar Cuenta
- **Seguridad:** Solo muestra datos del usuario en sesión

#### **editar_perfil.php**
- **Propósito:** Formulario de edición de datos personales
- **Campos Editables:** Username, email, password (opcional)
- **Pre-llenado:** Carga datos actuales del usuario
- **Validación:** Username único (excepto el propio)

#### **actualizar_perfil.php**
- **Propósito:** Backend actualización de perfil
- **Proceso:**
  1. Verifica que el usuario esté autenticado
  2. Valida username único
  3. Si hay nueva password, hashea con password_hash()
  4. UPDATE en tabla usuarios WHERE id = session user_id
  5. Actualiza variables de sesión
- **Seguridad:** Solo actualiza datos del usuario actual

#### **eliminar_cuenta.php**
- **Propósito:** Backend eliminación de cuenta
- **Proceso:**
  1. Verifica confirmación del usuario
  2. DELETE de tabla usuarios WHERE id = session user_id
  3. Destruye sesión y redirige a login
- **Advertencia:** Acción irreversible

---

### 🐾 CRUD 2: GESTIÓN DE MASCOTAS

#### **agregar_mascota.php**
- **Propósito:** Formulario de registro de mascota
- **16 Campos:**
  - Básicos: nombre, especie, raza, sexo
  - Edad: años y meses separados
  - Físicos: peso, color
  - Identificación: microchip, fecha_nacimiento
  - Salud: esterilizado (sí/no), vacunado (sí/no)
  - Médicos: alergias, enfermedades, medicamentos
  - Otros: notas, foto
- **Upload:** Permite subir foto (jpg, png, gif, max 5MB)
- **Diseño:** Secciones colapsables, iconos temáticos

#### **mis_mascotas.php**
- **Propósito:** Listado de mascotas del usuario
- **Vista:** Grid de cards responsivos (3 columnas desktop)
- **Información por Card:** 
  - Foto (o placeholder si no tiene)
  - Nombre, especie, raza
  - Edad calculada
  - Badges: vacunado, esterilizado
- **Acciones:** Ver Detalle, Eliminar (con modal confirmación)
- **Filtro:** Solo muestra mascotas WHERE usuario_id = session

#### **ver_mascota.php**
- **Propósito:** Vista detallada de una mascota
- **Muestra:** TODOS los 16 campos en secciones organizadas
- **Validación:** Verifica que la mascota pertenezca al usuario
- **Botones:** Editar, Eliminar, Volver
- **Modal:** Confirmación de eliminación con nombre de mascota

#### **editar_mascota.php**
- **Propósito:** Formulario de edición de mascota existente
- **Igual que agregar_mascota.php pero:**
  - Pre-llena todos los campos con datos actuales
  - Muestra foto actual si existe
  - Permite cambiar foto (elimina la anterior)
  - Botón "Guardar Cambios" en lugar de "Registrar"

#### **mascotas_process.php**
- **Propósito:** Backend CRUD completo de mascotas
- **Acciones por POST['action']:**
  
  **'crear':**
  1. Procesa upload de foto (upload/mascotas/)
  2. Genera nombre único: tiempo_nombreoriginal.ext
  3. INSERT en tabla mascotas con usuario_id = session
  4. Redirige a mis_mascotas.php
  
  **'editar':**
  1. Verifica ownership (mascota.usuario_id = session.user_id)
  2. Si hay nueva foto, elimina la anterior y sube nueva
  3. UPDATE de todos los campos
  4. Redirige a ver_mascota.php
  
  **'eliminar':**
  1. Verifica ownership
  2. Elimina foto del servidor si existe
  3. DELETE de tabla mascotas
  4. Redirige a mis_mascotas.php

- **Seguridad:** Validación de ownership en TODAS las operaciones

#### **get_mascotas.php**
- **Propósito:** API interna para obtener mascotas en JSON
- **Uso:** AJAX en formularios de consultas médicas
- **Filtro:** Por usuario_id pasado por GET
- **Retorna:** Array JSON con [id, nombre, especie, raza]

---

### 🏥 CRUD 3: CONSULTAS MÉDICAS

#### **historial.php**
- **Propósito:** Vista de historial para usuarios regulares
- **Muestra:** Solo consultas de sus propias mascotas
- **Filtros:** Por mascota, por estado, búsqueda
- **Información:** 
  - Fecha, mascota, veterinario
  - Diagnóstico, tratamiento
  - Prioridad (urgente, alta, media, baja)
  - Estado (pendiente, en_proceso, completada)
- **Acceso:** Todos los usuarios autenticados

#### **consultas_medicas.php**
- **Propósito:** Dashboard de gestión médica (veterinarios)
- **Solo:** Rol veterinario o admin (usa `esVeterinario()`)
- **Muestra:** TODAS las consultas del sistema
- **Filtros Avanzados:**
  - Por estado (pendiente, en_proceso, completada)
  - Por prioridad (urgente, alta, media, baja)
  - Por fecha
  - Búsqueda por mascota/dueño
- **Estadísticas:** Total, urgentes, en proceso, hoy
- **Botones:** Nueva Consulta, Editar, Eliminar (con modal)
- **Ordenamiento:** Por prioridad descendente, fecha reciente

#### **gestionar_consulta.php**
- **Propósito:** Formulario crear/editar consulta médica
- **Solo:** Veterinarios y admins
- **Modos:**
  
  **Modo Crear:**
  - Seleccionar propietario
  - Dropdown de mascotas (se filtra por dueño con AJAX)
  - Todos los campos vacíos
  
  **Modo Editar (GET id):**
  - Pre-llena todos los campos
  - Propietario bloqueado (disabled)
  - Muestra datos de la mascota
  
  **Modo Desde Cita (GET cita_id):**
  - Pre-selecciona mascota y propietario de la cita
  - Carga motivo de la cita como base
  - Al guardar, marca cita como completada

- **Campos:**
  - Información del Paciente: propietario, mascota
  - Diagnóstico: síntomas, diagnóstico_ia (opcional), diagnóstico_medico
  - Tratamiento: tratamiento, medicamentos, recomendaciones
  - Seguimiento: próximo_control (fecha), estado, prioridad
  - Notas: notas_medicas (internas)

#### **consulta_process.php**
- **Propósito:** Backend CRUD de consultas médicas
- **Validaciones:**
  - Solo veterinarios/admins
  - Mascota debe pertenecer al propietario
  - Campos requeridos completos

- **Acciones:**
  
  **'crear':**
  1. Valida relación mascota-propietario
  2. INSERT en consultas_ia
  3. Registra creado_por = session user_id
  4. Si viene de cita_id: UPDATE cita SET consulta_id, estado='completada'
  5. Redirige a consultas_medicas.php
  
  **'editar':**
  1. Verifica que consulta exista
  2. UPDATE todos los campos
  3. Registra modificado_por = session user_id
  4. Actualiza fecha_modificacion
  
  **'eliminar':**
  1. DELETE de consultas_ia WHERE id
  2. Redirige con mensaje de éxito

- **Seguridad:** PDO prepared statements, validación de rol

---

### 👑 CRUD 4: SISTEMA DE ROLES

#### **includes/permisos.php**
- **Propósito:** Biblioteca de funciones de permisos
- **13 Funciones Helper:**

```php
// Verificación de permisos
tienePermiso($modulo, $accion)  // Verifica permiso JSON específico
tieneRol($nombre)                // Verifica si tiene rol específico
esAdmin()                        // Shortcut para admin
esVeterinario()                  // Shortcut para veterinario o admin

// Seguridad
requierePermiso($modulo, $accion) // Bloquea acceso si no tiene permiso
requiereRol($nombre)              // Bloquea acceso si no tiene rol

// Información
obtenerRolUsuario()              // Retorna objeto completo del rol
getNombreRol()                   // Retorna nombre_display
getColorRol()                    // Retorna color hex del rol
getIconoRol()                    // Retorna emoji/icono del rol

// Auditoría
registrarCambioRol($usuario_id, $rol_anterior, $rol_nuevo, $realizado_por)
```

- **Uso:** Se importa con `require_once 'includes/permisos.php'`

#### **roles.php**
- **Propósito:** Dashboard de gestión de roles
- **Solo:** Administradores
- **Muestra:**
  - Grid de cards con todos los roles
  - Nombre con color e icono personalizados
  - Descripción del rol
  - Lista de permisos (decodifica JSON)
  - Contador de usuarios con ese rol
  - Badge "Sistema" si es rol protegido
- **Acciones:**
  - ➕ Crear Rol
  - ✏️ Editar (todos)
  - 🗑️ Eliminar (solo roles custom, protege admin/veterinario/usuario)
- **Estadísticas:** Total de roles, roles activos, usuarios por rol

#### **gestionar_rol.php**
- **Propósito:** Formulario crear/editar roles
- **Solo:** Administradores
- **Campos:**
  - **Identificación:**
    - nombre: slug técnico (admin, veterinario, custom_rol)
    - nombre_display: nombre visible (Administrador)
    - descripción: texto descriptivo
  
  - **Visualización:**
    - color: hex picker (#4ec9b0)
    - icono: emoji/texto (👑, 👨‍⚕️)
  
  - **Permisos (checkboxes organizados):**
    - Mascotas: ver, crear, editar, eliminar
    - Consultas: ver_todas, ver_propias, crear, editar, eliminar
    - Citas: ver_todas, gestionar, crear
    - Recordatorios: ver, crear, editar
    - Roles: gestionar
    - Usuarios: gestionar
  
  - **Configuración:**
    - activo: activar/desactivar rol
    - es_sistema: marcar como protegido

- **Codificación:** Permisos se guardan como JSON:
  ```json
  {
    "mascotas": {"ver": true, "crear": true},
    "consultas": {"ver_todas": true, "crear": true}
  }
  ```

#### **rol_process.php**
- **Propósito:** Backend CRUD de roles
- **Solo:** Administradores

- **Acciones:**
  
  **'crear':**
  1. Valida nombre único
  2. Codifica permisos a JSON
  3. INSERT en tabla roles
  4. Redirige a roles.php
  
  **'actualizar':**
  1. UPDATE de todos los campos
  2. Re-codifica permisos a JSON
  3. Mantiene es_sistema si ya era true
  
  **'eliminar':**
  1. Verifica que NO sea rol de sistema
  2. Reasigna usuarios con ese rol a 'usuario' (seguridad)
  3. DELETE de tabla roles
  4. Registra en auditoria_roles
  
  **'asignar':**
  1. Recibe usuario_id y nuevo_rol_id
  2. Guarda rol anterior para auditoría
  3. UPDATE usuarios SET rol_id
  4. Llama a registrarCambioRol()

- **Seguridad:** Protege roles de sistema (admin, veterinario, usuario)

#### **diagnostico_roles.php**
- **Propósito:** Herramienta de diagnóstico del sistema de roles
- **Muestra:**
  - Rol del usuario actual
  - Todos sus permisos decodificados
  - Listado de todas las funciones de permisos.php
  - Test de cada función con el rol actual
- **Uso:** Debug y verificación del sistema de permisos

---

### 📅 CRUD 5: GESTIÓN DE CITAS

#### **agregar_cita.php**
- **Propósito:** Formulario para solicitar cita
- **Para:** Todos los usuarios
- **Campos:**
  - **Información:**
    - mascota_id: dropdown de mascotas del usuario
    - fecha_hora: datetime picker (min=hoy)
    - tipo_cita: consulta, vacunación, control, emergencia, cirugía, estética, otro
    - veterinario_id: opcional, dropdown de veterinarios
    - duracion_minutos: 15, 30, 45, 60, 90, 120
    - motivo: textarea obligatorio
    - observaciones: textarea opcional
  
  - **Recordatorio automático:**
    - crear_recordatorio: checkbox (default checked)
    - recordatorio_dias: 0, 1, 2, 3, 7 días antes

- **Comportamiento:**
  - Si no tiene mascotas, muestra alerta y link a agregar_mascota.php
  - Estado inicial: 'pendiente'
  - Crea recordatorio automático si está marcado

#### **mis_citas.php**
- **Propósito:** Listado de citas del usuario
- **Muestra:** Solo citas WHERE usuario_id = session
- **Estadísticas:** Total, pendientes, confirmadas, completadas
- **Filtros:**
  - Estado: pendiente, confirmada, en_proceso, completada, cancelada, no_asistio
  - Tipo: todos los tipos de cita

- **Cards de Cita:**
  - Foto y nombre de mascota
  - Fecha y hora destacada
  - Badge de estado con colores
  - Tipo de cita
  - Duración
  - Veterinario asignado (si tiene)
  - Consultorio (si tiene)
  - Motivo y observaciones
  
- **Acciones según estado:**
  - Pendiente/Confirmada: ✏️ Editar, ❌ Cancelar
  - Completada: 📋 Ver Consulta (si tiene consulta_id)

#### **editar_cita.php**
- **Propósito:** Editar cita existente
- **Restricción:** Solo citas pendientes o confirmadas
- **Campos editables:**
  - fecha_hora
  - tipo_cita
  - veterinario_id
  - duracion_minutos
  - motivo
  - observaciones
  - recordatorio_dias (si tiene recordatorio)
- **Bloqueado:** mascota_id (no se puede cambiar)
- **Actualización:** Si cambia fecha, actualiza recordatorio automáticamente

#### **gestionar_citas.php**
- **Propósito:** Agenda completa de la clínica
- **Solo:** Veterinarios y administradores
- **Muestra:** TODAS las citas del sistema
- **Estadísticas:** Total, pendientes, confirmadas, en proceso, citas de hoy
- **Filtros Avanzados:**
  - Fecha específica
  - Estado
  - Veterinario (incluye "sin asignar")

- **Vista tipo Agenda:**
  - Cards ordenados por fecha ascendente
  - Hora destacada con badge
  - Información completa de mascota y dueño
  - Tipo de cita con icono
  
- **Botones de Acción Rápida:**
  - Pendiente → ✓ Confirmar
  - Confirmada → ▶ Iniciar (pasa a en_proceso)
  - En Proceso → 📋 Crear Consulta
  
- **Asignación de Veterinario:**
  - Para citas pendientes sin veterinario
  - Form inline: seleccionar vet + consultorio
  - Al asignar, cambia a estado 'confirmada'

- **Marcadores Visuales:**
  - Borde amarillo: citas de hoy
  - Borde rojo + fondo rojizo: emergencias

#### **citas_process.php**
- **Propósito:** Backend CRUD completo de citas
- **Acciones:**

  **'crear' (usuarios):**
  1. Valida que mascota pertenezca al usuario
  2. INSERT cita con estado 'pendiente'
  3. Si crear_recordatorio=1:
     - Calcula fecha_recordatorio = fecha_cita - dias_antelacion
     - INSERT recordatorio tipo 'cita'
     - Enlaza con cita_id
  4. Redirige a mis_citas.php
  
  **'editar' (usuarios):**
  1. Verifica ownership y estado (solo pendiente/confirmada)
  2. UPDATE todos los campos editables
  3. Si tiene recordatorio asociado:
     - Recalcula fecha_recordatorio
     - UPDATE recordatorio
     - Resetea enviado=0, fecha_envio=NULL
  4. Redirige a mis_citas.php
  
  **'cancelar' (usuarios):**
  1. Verifica ownership y estado
  2. UPDATE cita SET estado='cancelada', motivo_cancelacion
  3. UPDATE recordatorios SET estado='cancelado' WHERE cita_id
  4. Redirige con mensaje
  
  **'cambiar_estado' (vets/admins):**
  1. Valida rol
  2. UPDATE cita SET estado = nuevo_estado
  3. Redirige a gestionar_citas.php
  
  **'asignar_veterinario' (vets/admins):**
  1. UPDATE cita SET veterinario_id, consultorio, estado='confirmada'
  2. Redirige a gestionar_citas.php

- **Integración con Consultas:**
  - Botón "Crear Consulta" pasa cita_id por GET
  - gestionar_consulta.php pre-llena datos
  - Al guardar consulta, se actualiza cita.consulta_id y estado='completada'

---

### 🔔 CRUD 6: RECORDATORIOS

#### **recordatorios.php**
- **Propósito:** Vista de recordatorios del usuario
- **Muestra:** Solo recordatorios WHERE usuario_id = session
- **Estadísticas:** Total, pendientes, urgentes (prioridad), completados

- **Filtros:**
  - Tipo: cita, vacuna, control, medicación, desparasitación, otro
  - Estado: pendiente, enviado, visto, completado, cancelado
  - Prioridad: urgente, alta, media, baja

- **Cards de Recordatorio:**
  - Icono según tipo (📅 🔔 💉 📋 💊 🐛)
  - Título
  - Badge de prioridad (color según urgencia)
  - Badge de estado
  - **Tiempo restante calculado:**
    - "Hace X días" (pasados)
    - "Hoy"
    - "Mañana"
    - "En X días" (futuros)
  - Descripción completa
  - Mascota asociada (si aplica)
  - Configuración de repetición
  - Notas adicionales
  
- **Acciones:**
  - 👁️ Marcar como Visto (pendiente/enviado → visto)
  - ✓ Completar (cualquiera → completado)
  - 📅 Ver Cita (si tiene cita_id)
  - 📋 Ver Consulta (si tiene consulta_id)

- **Códigos de color:**
  - 🔴 Urgente: borde rojo
  - 🟠 Alta: borde naranja
  - 🟢 Media: borde teal (default)
  - ⚪ Baja: borde gris
  - Completados y cancelados: opacity reducida

#### **gestionar_recordatorio.php**
- **Propósito:** Crear/editar recordatorios manualmente
- **Solo:** Veterinarios y administradores
- **Uso:** Recordatorios custom no ligados a citas

- **Formulario Completo:**
  
  **Información del Recordatorio:**
  - usuario_id: dropdown de todos los usuarios (bloqueado en edición)
  - mascota_id: opcional, dropdown de todas las mascotas
  - tipo: cita, vacuna, control, medicación, desparasitación, otro
  - prioridad: urgente, alta, media, baja
  - titulo: texto libre
  - descripcion: textarea
  
  **Configuración de Fecha:**
  - fecha_recordatorio: datetime picker
  - notificar_dias: días de antelación (0-30)
  - repetir: no_repetir, diario, semanal, mensual, anual
  
  **Enlaces Opcionales:**
  - cita_id: dropdown de citas pendientes/confirmadas
  - consulta_id: dropdown de consultas recientes (50 últimas)
  
  **Notas:**
  - notas: textarea para uso interno

- **Modo Editar:**
  - Pre-llena todos los campos
  - Botón "Eliminar Recordatorio" en footer

#### **recordatorios_process.php**
- **Propósito:** Backend CRUD de recordatorios
- **Acciones:**

  **'marcar_visto' (usuarios):**
  1. Verifica ownership
  2. UPDATE SET estado='visto', visto=1, fecha_visto=NOW()
  3. Redirige a recordatorios.php
  
  **'completar' (usuarios):**
  1. Verifica ownership
  2. UPDATE SET estado='completado', visto=1, fecha_visto=NOW()
  3. Redirige con mensaje
  
  **'crear' (vets/admins):**
  1. Valida rol
  2. INSERT recordatorio con todos los campos
  3. Estado inicial: 'pendiente'
  4. Redirige a gestionar_recordatorio.php
  
  **'editar' (vets/admins):**
  1. Valida rol
  2. UPDATE de campos editables
  3. Mantiene usuario_id, mascota_id original
  4. Redirige con mensaje
  
  **'eliminar' (vets/admins):**
  1. Valida rol
  2. DELETE de recordatorios WHERE id
  3. Redirige a gestionar_recordatorio.php

- **Creación Automática:**
  - Se llama desde citas_process.php al crear/editar cita
  - Se llama desde consulta_process.php si hay proximo_control (futuro)

---

### 🏠 DASHBOARD Y NAVEGACIÓN

#### **index.php**
- **Propósito:** Página principal del sistema
- **Acceso:** Requiere sesión activa
- **Diseño:** Grid de cards responsivos

- **Cards Universales (todos los usuarios):**
  1. 🏥 Consultas IA (próximamente)
  2. 🐶 Mis Mascotas → mis_mascotas.php
  3. 📋 Historial → historial.php
  4. 📅 Mis Citas → mis_citas.php
  5. 🔔 Recordatorios → recordatorios.php
  6. 👤 Mi Perfil → mi_perfil.php

- **Cards para Veterinarios:**
  7. 👨‍⚕️ Gestión Médica → consultas_medicas.php
  8. 📋 Agenda de Citas → gestionar_citas.php

- **Card para Administradores:**
  9. 👑 Gestión de Roles → roles.php
     - Bloqueado visualmente para no-admins
     - Botón deshabilitado con 🔒

- **Footer Informativo:**
  - Acerca de MISKY
  - Características del sistema

#### **includes/header.php**
- **Propósito:** Navegación principal y encabezado
- **Comportamiento:** Se incluye en TODAS las páginas
- **Estructura:**
  - Navbar con logo MISKY
  - Links a secciones principales
  - Menú dinámico según rol:
    ```php
    if (esVeterinario()) {
        // Muestra "Consultas Médicas"
        // Muestra "Agenda de Citas"
    }
    if (esAdmin()) {
        // Muestra "Roles"
    }
    // Siempre muestra: Mascotas, Historial, Citas, Recordatorios
    ```
  - Usuario actual con icono y color de rol
  - Botón Cerrar Sesión

- **Estilos:**
  - Fondo oscuro #1a1a1a
  - Links teal #4ec9b0 en hover
  - Dropdown responsive en móvil

#### **includes/footer.php**
- **Propósito:** Pie de página común
- **Contenido:** Copyright, año, nombre del sistema
- **Estilos:** Fondo oscuro consistente

---

### 🗄️ BASE DE DATOS

#### **database/instalar_base.sql**
- **Propósito:** Script principal de instalación
- **Crea:**
  - Base de datos `misky_vet`
  - Tabla `usuarios` (id, username, email, password, fecha_registro, rol ENUM)
  - Usuarios de prueba con passwords hasheados

#### **database/setup_roles.sql**
- **Propósito:** Sistema avanzado de roles
- **Estructura:**
  
  **Tabla roles:**
  ```sql
  - id: INT PK AUTO_INCREMENT
  - nombre: VARCHAR slug técnico
  - nombre_display: VARCHAR nombre visible
  - descripcion: TEXT
  - permisos: JSON con estructura de permisos
  - color: VARCHAR código hex
  - icono: VARCHAR emoji o texto
  - activo: BOOLEAN
  - es_sistema: BOOLEAN protección
  - created_at, updated_at: TIMESTAMP
  ```
  
  **Tabla auditoria_roles:**
  - Registro de cambios de rol
  - usuario_id, rol_anterior_id, rol_nuevo_id
  - realizado_por_id, fecha_cambio
  
  **Migracion:**
  - ALTER usuarios: cambia `rol ENUM` → `rol_id INT FK`
  - Migra datos existentes
  - Crea roles predefinidos: admin, veterinario, usuario

#### **database/crear_citas_recordatorios.sql**
- **Propósito:** Crear tablas de citas y recordatorios
- **Estructura:**

  **Tabla citas (21 campos):**
  ```sql
  - id, created_at, updated_at
  - mascota_id FK → mascotas(id)
  - usuario_id FK → usuarios(id) [dueño]
  - veterinario_id FK → usuarios(id) [vet asignado]
  - consulta_id FK → consultas_ia(id) [consulta resultante]
  - fecha_hora DATETIME
  - tipo_cita ENUM(consulta, vacunacion, control, emergencia, cirugia, estetica, otro)
  - estado ENUM(pendiente, confirmada, en_proceso, completada, cancelada, no_asistio)
  - duracion_minutos INT
  - motivo TEXT
  - observaciones TEXT
  - consultorio VARCHAR
  - recordatorio_enviado BOOLEAN
  - consulta_creada BOOLEAN
  - motivo_cancelacion TEXT
  ```
  
  **Tabla recordatorios (20 campos):**
  ```sql
  - id, created_at, updated_at
  - usuario_id FK → usuarios(id)
  - mascota_id FK → mascotas(id) [opcional]
  - cita_id FK → citas(id) [opcional]
  - consulta_id FK → consultas_ia(id) [opcional]
  - tipo ENUM(cita, vacuna, control, medicacion, desparasitacion, otro)
  - titulo VARCHAR
  - descripcion TEXT
  - fecha_recordatorio DATETIME
  - repetir ENUM(no_repetir, diario, semanal, mensual, anual)
  - prioridad ENUM(urgente, alta, media, baja)
  - estado ENUM(pendiente, enviado, visto, completado, cancelado)
  - notificar_con_antelacion_dias INT
  - enviado BOOLEAN
  - fecha_envio DATETIME
  - visto BOOLEAN
  - fecha_visto DATETIME
  - notas TEXT
  ```
  
  **Índices para performance:**
  - fecha_hora, estado, usuario_id, veterinario_id, mascota_id (citas)
  - fecha_recordatorio, estado, usuario_id, mascota_id (recordatorios)

#### **database/actualizar_consultas.sql**
- **Propósito:** Actualizaciones en tabla consultas_ia
- **Cambios:** Agregar campos, modificar tipos, etc.

---

### 🎨 ESTILOS CSS

#### **css/login.css**
- **Para:** login.php, register.php
- **Características:**
  - Fondo oscuro gradiente
  - Card central con sombra
  - Inputs con focus teal
  - Botones con gradiente teal
  - Animaciones suaves
  - Responsive

#### **css/mascotas.css**
- **Para:** Todos los módulos de mascotas, citas, recordatorios
- **Características:**
  - Grid de cards responsivos
  - Form-sections organizadas
  - Buttons con iconos
  - Modales de confirmación
  - Badges de estado con colores
  - Empty states ilustrados
  - Animaciones hover

#### **css/perfil.css**
- **Para:** mi_perfil.php, editar_perfil.php
- **Características:**
  - Card centrado de perfil
  - Avatar con borde
  - Info organizada en rows
  - Botones destacados
  - Tema oscuro

#### **css/historial.css**
- **Para:** consultas_medicas.php, gestionar_consulta.php, gestionar_citas.php
- **Características:**
  - Vista tipo dashboard
  - Filtros avanzados
  - Cards de consultas expandibles
  - Badges de prioridad
  - Estadísticas visuales
  - Forms de consulta con secciones
  - Código de colores por prioridad

---

### 🛠️ UTILIDADES

#### **crear_admin.php**
- **Propósito:** Script de utilidad para crear usuario admin
- **Uso:** Ejecutar una vez en navegador
- **Proceso:**
  1. Verifica si existe usuario 'admin'
  2. Si no existe, crea con password hasheado
  3. Asigna rol_id de administrador
  4. Muestra mensaje de confirmación
- **Seguridad:** Eliminar después de usar en producción

---

## 🔒 SEGURIDAD IMPLEMENTADA

1. **Autenticación:**
   - Passwords con `password_hash(PASSWORD_DEFAULT)`
   - Verificación con `password_verify()`
   - Sesiones PHP seguras

2. **SQL Injection:**
   - PDO con prepared statements en TODO el código
   - Nunca concatenación directa de SQL

3. **XSS:**
   - `htmlspecialchars()` en todas las salidas
   - Sanitización de inputs

4. **CSRF:**
   - Validación de sesión en todos los process.php
   - Verificación de origen de POST

5. **Authorization:**
   - Verificación de ownership (mis mascotas, mis citas)
   - Sistema de permisos con roles
   - Funciones helper (esAdmin, esVeterinario, tienePermiso)
   - Bloqueo de acciones no autorizadas

6. **File Upload:**
   - Validación de tipo MIME
   - Límite de tamaño (5MB)
   - Renombrado de archivos
   - Directorio específico (uploads/mascotas/)

---

## 📊 FLUJOS DE TRABAJO PRINCIPALES

### Flujo 1: Usuario Nuevo

```
1. Accede a register.php
2. Completa formulario → register_process.php
3. Sistema crea usuario con rol 'usuario'
4. Redirige a login.php
5. Inicia sesión → login_process.php crea sesión
6. Redirige a index.php
7. Ve cards disponibles para su rol
```

### Flujo 2: Registrar Mascota

```
1. Dashboard → Click "Mis Mascotas"
2. mis_mascotas.php → Click "➕ Nueva Mascota"
3. agregar_mascota.php → Completa 16 campos + foto
4. Submit → mascotas_process.php?action=crear
5. Procesa upload, INSERT en BD
6. Redirige a mis_mascotas.php
7. Ve su mascota en el grid
```

### Flujo 3: Solicitar Cita

```
1. Dashboard → Click "Mis Citas"
2. mis_citas.php → Click "➕ Nueva Cita"
3. agregar_cita.php → Selecciona mascota, fecha, motivo
4. Marca "crear recordatorio" (1 día antes)
5. Submit → citas_process.php?action=crear
6. Sistema crea cita + recordatorio automático
7. Redirige a mis_citas.php con mensaje éxito
8. Ve cita en estado "pendiente"
```

### Flujo 4: Veterinario Atiende Cita

```
1. Veterinario login
2. Dashboard → Click "Agenda de Citas"
3. gestionar_citas.php → Ve todas las citas
4. Filtra por "hoy" o "pendientes"
5. Cita sin veterinario → Asigna a sí mismo + consultorio
6. Click "✓ Confirmar" → Estado: confirmada
7. Llega el paciente → Click "▶ Iniciar" → Estado: en_proceso
8. Atiende al paciente
9. Click "📋 Crear Consulta" → gestionar_consulta.php?cita_id=X
10. Pre-llena datos de la cita
11. Completa diagnóstico, tratamiento, medicamentos
12. Submit → consulta_process.php
13. Sistema crea consulta + vincula a cita + marca cita completada
14. Redirige a consultas_medicas.php
```

### Flujo 5: Usuario Ve Recordatorio

```
1. Dashboard → Click "Recordatorios"
2. recordatorios.php → Ve recordatorio "Mañana tienes cita"
3. Click "👁️ Marcar Visto" → recordatorios_process.php?action=marcar_visto
4. Estado cambia a "visto"
5. Al día siguiente va a la cita
6. Después regresa a recordatorios.php
7. Click "✓ Completar"
8. Recordatorio se marca completado y se opaca
```

### Flujo 6: Admin Crea Rol Personalizado

```
1. Admin login
2. Dashboard → Click "Gestión de Roles"
3. roles.php → Click "➕ Crear Rol"
4. gestionar_rol.php → Completa:
   - nombre: "asistente"
   - nombre_display: "Asistente Veterinario"
   - color: #ff9800
   - icono: 🏥
   - Checkboxes: ver mascotas, ver citas, crear citas
5. Submit → rol_process.php?action=crear
6. Sistema codifica permisos a JSON e INSERT
7. Redirige a roles.php
8. Ve nuevo rol en el grid
9. Click "Asignar" → Selecciona usuario → rol_process.php?action=asignar
10. Usuario ahora tiene permisos del nuevo rol
```

---

## 🔗 INTEGRACIONES ENTRE MÓDULOS

| Módulo A | Módulo B | Integración |
|----------|----------|-------------|
| Usuarios | Mascotas | mascota.usuario_id → usuarios.id |
| Usuarios | Consultas | consulta.usuario_id → usuarios.id |
| Usuarios | Citas | cita.usuario_id → usuarios.id (dueño) |
| Usuarios | Roles | usuarios.rol_id → roles.id |
| Mascotas | Consultas | consulta.mascota_id → mascotas.id |
| Mascotas | Citas | cita.mascota_id → mascotas.id |
| Mascotas | Recordatorios | recordatorio.mascota_id → mascotas.id |
| Citas | Recordatorios | recordatorio.cita_id → citas.id |
| Citas | Consultas | cita.consulta_id → consultas_ia.id |
| Consultas | Recordatorios | recordatorio.consulta_id → consultas_ia.id |
| Roles | Usuarios | usuarios.rol_id → roles.id |

---

## 📝 CONVENCIONES DE CÓDIGO

### Nomenclatura de Archivos

- **Vista:** `nombre_sustantivo.php` (mis_mascotas.php, consultas_medicas.php)
- **Formulario crear:** `agregar_sustantivo.php` (agregar_mascota.php)
- **Formulario editar:** `editar_sustantivo.php` (editar_cita.php)
- **Formulario dual:** `gestionar_sustantivo.php` (gestionar_consulta.php)
- **Backend:** `sustantivo_process.php` (mascotas_process.php, citas_process.php)
- **API:** `get_sustantivo.php` (get_mascotas.php)

### Estructura de Formularios

```php
<form action="xxx_process.php" method="POST">
    <input type="hidden" name="action" value="crear|editar|eliminar">
    
    <div class="form-section">
        <h3 class="section-title">Sección</h3>
        
        <div class="form-group-custom">
            <label for="campo">Campo *</label>
            <input type="text" name="campo" id="campo" required>
        </div>
    </div>
    
    <div class="form-actions">
        <a href="volver.php" class="btn-cancel">Cancelar</a>
        <button type="submit" class="btn-submit">Guardar</button>
    </div>
</form>
```

### Estructura de Process

```php
<?php
session_start();

// Verificar sesión
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit();
}

// Verificar permisos (si aplica)
require_once 'includes/permisos.php';
if (!esVeterinario() && !esAdmin()) {
    $_SESSION['error'] = "Sin permisos";
    header("Location: index.php");
    exit();
}

// Conexión BD
$conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$action = $_POST['action'] ?? '';

try {
    if ($action === 'crear') {
        // Lógica crear
    } elseif ($action === 'editar') {
        // Lógica editar
    } elseif ($action === 'eliminar') {
        // Lógica eliminar
    }
    
    $_SESSION['success'] = "Operación exitosa";
    header("Location: vista.php");
    exit();
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    header("Location: formulario.php");
    exit();
}
?>
```

### Mensajes Flash

```php
// Establecer
$_SESSION['success'] = "✅ Operación exitosa";
$_SESSION['error'] = "❌ Error al procesar";

// Mostrar (en vista)
<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <?php 
        echo htmlspecialchars($_SESSION['success']); 
        unset($_SESSION['success']);
        ?>
    </div>
<?php endif; ?>
```

---

## 🚦 ESTADOS Y FLUJOS DE ESTADO

### Estados de Cita

```
pendiente → confirmada → en_proceso → completada
    ↓           ↓            ↓
cancelada   cancelada    cancelada
    
no_asistio (marcado por vet si no llegó)
```

### Estados de Recordatorio

```
pendiente → enviado → visto → completado
    ↓          ↓         ↓
cancelado  cancelado  cancelado
```

### Estados de Consulta

```
pendiente → en_proceso → completada
```

---

## 💡 TIPS DE DESARROLLO

1. **Siempre verificar sesión:**
   ```php
   if (!isset($_SESSION['logged_in'])) {
       header("Location: login.php");
       exit();
   }
   ```

2. **Usar includes/permisos.php:**
   ```php
   require_once 'includes/permisos.php';
   if (!esVeterinario()) { /* bloquear */ }
   ```

3. **Validar ownership:**
   ```php
   $stmt = $conn->prepare("SELECT id FROM mascotas WHERE id=:id AND usuario_id=:user_id");
   if (!$stmt->fetch()) { /* error */ }
   ```

4. **Sanitizar outputs:**
   ```php
   echo htmlspecialchars($data['nombre']);
   ```

5. **Prepared statements siempre:**
   ```php
   $stmt = $conn->prepare("SELECT * FROM tabla WHERE id = :id");
   $stmt->execute([':id' => $id]);
   ```

---


# #     G U � A   D E   I N S T A L A C I � N 
 
 # # #   P a s o   1 :   C o n f i g u r a r   B a s e   d e   D a t o s  
 