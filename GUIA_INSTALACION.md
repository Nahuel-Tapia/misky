# 🚀 GUÍA DE INSTALACIÓN - MISKY

## Requisitos Previos

- XAMPP instalado (Apache + MySQL + PHP)
- Navegador web moderno
- Editor de texto (opcional, para configuración)

---

## 📋 PASOS DE INSTALACIÓN

### Paso 1: Configurar Base de Datos

1. **Iniciar XAMPP:**
   - Abrir XAMPP Control Panel
   - Iniciar Apache
   - Iniciar MySQL

2. **Abrir phpMyAdmin:**
   - Navegar a: `http://localhost/phpmyadmin`

3. **Ejecutar Scripts SQL en orden:**

   **Script 1:** `database/instalar_base.sql`
   - Crea la base de datos `misky_vet`
   - Crea tabla `usuarios`
   - Crea tabla `mascotas`
   - Crea tabla `consultas_ia`
   - Inserta usuarios de prueba
   
   **Script 2:** `database/setup_roles.sql`
   - Crea tabla `roles`
   - Crea tabla `auditoria_roles`
   - Migra columna `rol` a `rol_id` (FK)
   - Crea roles predefinidos (admin, veterinario, usuario)
   
   **Script 3:** `database/crear_citas_recordatorios.sql`
   - Crea tabla `citas`
   - Crea tabla `recordatorios`
   - Crea índices para performance

4. **Verificar:**
   ```sql
   USE misky_vet;
   SHOW TABLES;
   -- Debe mostrar: usuarios, mascotas, consultas_ia, roles, auditoria_roles, citas, recordatorios
   ```

---

### Paso 2: Copiar Archivos al Servidor

**Opción A: Copiar manualmente**
```
Origen: C:\Users\[TU_USUARIO]\Documents\...\crudpoo_Bootstrap\
Destino: C:\xampp\htdocs\misky\
```

**Opción B: PowerShell (desde carpeta del proyecto)**
```powershell
Copy-Item -Path "." -Destination "C:\xampp\htdocs\misky\" -Recurse -Force
```

---

### Paso 3: Verificar Configuración de BD

Editar si es necesario en **TODOS** los archivos *_process.php:

```php
// Configuración estándar de XAMPP
$host = "localhost";
$dbname = "misky_vet";
$username = "root";
$password = "";  // Dejar vacío si no configuraste password en XAMPP
```

Archivos afectados:
- login_process.php
- register_process.php
- actualizar_perfil.php
- mascotas_process.php
- consulta_process.php
- rol_process.php
- citas_process.php
- recordatorios_process.php
- (y otros process.php)

---

### Paso 4: Acceder al Sistema

1. **Abrir navegador**
2. **Navegar a:** `http://localhost/misky/login.php`
3. **Iniciar sesión con usuario de prueba:**
   - Usuario: `admin`
   - Password: `admin123`

---

### Paso 5: Verificar Instalación

✅ **Checklist de verificación:**

- [ ] Login funciona correctamente
- [ ] Dashboard (index.php) muestra 6-8 cards según rol
- [ ] Puedes agregar una mascota
- [ ] Puedes solicitar una cita
- [ ] Puedes ver recordatorios
- [ ] Veterinarios ven "Consultas Médicas" y "Agenda de Citas"
- [ ] Admins ven "Gestión de Roles"
- [ ] Imágenes de mascotas se suben a uploads/mascotas/

---

## 👥 USUARIOS DE PRUEBA INCLUIDOS

| Usuario | Password | Rol | Descripción |
|---------|----------|-----|-------------|
| **admin** | admin123 | Administrador | Acceso completo al sistema |
| **veterinario** | vet123 | Veterinario | Gestión médica + agenda |
| **usuario** | user123 | Usuario Regular | Mascotas + citas propias |

---

## 🛠️ CREAR USUARIO ADMIN ADICIONAL (Opcional)

Si necesitas crear otro usuario administrador:

1. **Navegar a:** `http://localhost/misky/crear_admin.php`
2. El script creará usuario `admin` si no existe
3. **IMPORTANTE:** Eliminar el archivo `crear_admin.php` después de usar (seguridad)

Alternativa manual en phpMyAdmin:
```sql
INSERT INTO usuarios (username, email, password, rol_id) VALUES
('nuevo_admin', 'admin@misky.com', '$2y$10$abcd...', 1);
-- Nota: Generar hash con password_hash() en PHP
```

---

## 📁 ESTRUCTURA DE CARPETAS NECESARIA

```
C:\xampp\htdocs\misky\
│
├── css/                    ✅ Estilos
├── database/               ✅ Scripts SQL
├── images/                 ✅ Imágenes del sistema
├── includes/               ✅ Header, footer, permisos
├── uploads/
│   └── mascotas/           ⚠️ Crear si no existe, permisos escritura
│
└── [archivos PHP]          ✅ Todos los .php del proyecto
```

**Importante:** Crear carpeta `uploads/mascotas/` con permisos de escritura si no se copia automáticamente.

---

## 🔧 SOLUCIÓN DE PROBLEMAS COMUNES

### Error: "Access denied for user 'root'@'localhost'"

**Causa:** Password de MySQL no coincide

**Solución:**
1. Verificar password en XAMPP → MySQL → Config → my.ini
2. Actualizar en todos los *_process.php:
   ```php
   $password = "tu_password_mysql";
   ```

---

### Error: "Table 'misky_vet.usuarios' doesn't exist"

**Causa:** No se ejecutaron los scripts SQL

**Solución:**
1. Ir a phpMyAdmin
2. Ejecutar `database/instalar_base.sql`
3. Refrescar página

---

### Error: "Column 'rol' not found"

**Causa:** No se ejecutó el script de migración de roles

**Solución:**
1. Ejecutar `database/setup_roles.sql`
2. Este script migra de `rol` ENUM a `rol_id` INT FK

---

### Error: "Failed to open stream: No such file or directory"

**Causa:** Ruta de archivos incorrecta

**Solución:**
1. Verificar que estés en `http://localhost/misky/` (no otra ruta)
2. Verificar que todos los archivos estén en `C:\xampp\htdocs\misky\`

---

### Imágenes de mascotas no se suben

**Causa:** Carpeta uploads/mascotas/ no existe o sin permisos

**Solución:**
```bash
# Crear carpeta
mkdir C:\xampp\htdocs\misky\uploads\mascotas

# En Linux/Mac, dar permisos:
chmod 777 uploads/mascotas
```

---

### La navegación no muestra opciones según rol

**Causa:** No se ejecutó setup_roles.sql o archivo permisos.php no se encuentra

**Solución:**
1. Verificar que existe `includes/permisos.php`
2. Ejecutar `database/setup_roles.sql`
3. Verificar que `includes/header.php` tenga:
   ```php
   require_once 'includes/permisos.php';
   ```

---

## 🎯 PRUEBAS POST-INSTALACIÓN

### Prueba 1: Sistema de Autenticación
1. Logout si estás logueado
2. Intentar acceder a `index.php` directamente
3. Debe redirigir a `login.php` ✅
4. Login con usuario incorrecto
5. Debe mostrar error ✅
6. Login con `admin` / `admin123`
7. Debe redirigir a dashboard ✅

### Prueba 2: CRUD de Mascotas
1. Dashboard → Mis Mascotas
2. Click ➕ Nueva Mascota
3. Llenar todos los campos + subir foto
4. Guardar
5. Debe aparecer en el listado ✅
6. Click en Ver Detalle
7. Verificar todos los datos ✅
8. Click Editar
9. Cambiar nombre
10. Guardar
11. Verificar cambio ✅

### Prueba 3: Sistema de Citas
1. Dashboard → Mis Citas
2. Click ➕ Nueva Cita
3. Seleccionar mascota creada
4. Elegir fecha futura
5. Marcar "crear recordatorio"
6. Guardar
7. Cita aparece en listado como "Pendiente" ✅
8. Ir a Recordatorios
9. Debe aparecer recordatorio automático ✅

### Prueba 4: Roles y Permisos (como Admin)
1. Dashboard → Gestión de Roles
2. Verificar 3 roles: admin, veterinario, usuario ✅
3. Click ➕ Crear Rol
4. Crear rol "Asistente"
5. Dar permisos: ver mascotas, ver citas
6. Guardar
7. Debe aparecer en listado ✅

### Prueba 5: Agenda (como Veterinario)
1. Logout
2. Login con `veterinario` / `vet123`
3. Dashboard → debe ver "Agenda de Citas" ✅
4. Click en Agenda
5. Debe ver todas las citas del sistema ✅
6. Asignar veterinario a cita pendiente
7. Estado cambia a "Confirmada" ✅

---

## 📊 VERIFICACIÓN DE BASE DE DATOS

Ejecutar en phpMyAdmin para verificar datos:

```sql
-- Ver usuarios
SELECT u.id, u.username, r.nombre_display as rol 
FROM usuarios u 
LEFT JOIN roles r ON u.rol_id = r.id;

-- Ver roles con permisos
SELECT nombre, nombre_display, permisos, color, icono 
FROM roles;

-- Contar mascotas por usuario
SELECT u.username, COUNT(m.id) as total_mascotas
FROM usuarios u
LEFT JOIN mascotas m ON u.id = m.usuario_id
GROUP BY u.id;

-- Ver citas con recordatorios
SELECT 
    c.id as cita_id,
    c.fecha_hora,
    c.estado as estado_cita,
    r.titulo as recordatorio,
    r.estado as estado_recordatorio
FROM citas c
LEFT JOIN recordatorios r ON c.id = r.cita_id;
```

---

## ✅ INSTALACIÓN COMPLETA

Si todos los pasos anteriores funcionan correctamente:

🎉 **¡FELICITACIONES! El sistema MISKY está completamente instalado y funcional.**

Ahora puedes:
- Registrar usuarios
- Gestionar mascotas
- Crear consultas médicas
- Programar citas
- Configurar recordatorios
- Administrar roles y permisos

---

## 📞 AYUDA ADICIONAL

Si tienes problemas:

1. **Revisar logs de error:**
   - Apache: `C:\xampp\apache\logs\error.log`
   - MySQL: `C:\xampp\mysql\data\[nombre_pc].err`

2. **Verificar extensiones PHP activas:**
   - En `php.ini` debe estar habilitado:
     ```ini
     extension=pdo_mysql
     extension=mysqli
     extension=gd
     ```

3. **Modo debug en PHP:**
   - Agregar al inicio de archivos problemáticos:
     ```php
     ini_set('display_errors', 1);
     error_reporting(E_ALL);
     ```

4. **Console del navegador:**
   - F12 → Console
   - Verificar errores JavaScript

---

**Sistema:** MISKY - Gestión Veterinaria
**Versión:** 1.0.0
**Fecha:** Noviembre 2025
**Estado:** Producción Ready ✅
