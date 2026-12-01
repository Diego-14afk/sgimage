# Sistema de inventario de equipos de cómputo

## Qué es
Sistema web interno para controlar el inventario de equipos de cómputo de la
empresa (reemplaza un Excel). Proyecto final de "Implantación y Mantenimiento",
UNITEC. Autor: Diego. Idioma de la interfaz y del código de dominio: español.

## Stack
Laravel + Filament (panel en /admin) + MySQL. PHP 8.3 (Laragon, Windows).
Base de datos: `inventario`, usuario root. IMPORTANTE: el .env debe tener
DB_CONNECTION=mysql (Laravel trae SQLite por defecto y ya nos causó un error).

## Modelo de datos (ya migrado)
departamentos, empleados, equipos, componentes, asignaciones,
respaldos, migraciones_equipo, users (con campo `rol`: administrador | encargado).
- Modelos en app/Models. Asignacion usa tabla `asignaciones`;
  MigracionEquipo usa tabla `migraciones_equipo`.
- Equipo.estado: almacen | asignado | baja.

## Reglas de negocio (ERS)
- Número de serie único por equipo.
- No se puede asignar un equipo en estado baja.
- Solo una asignación activa por equipo (fecha_devolucion NULL = activa).
- Los equipos no se borran: baja lógica con estado baja, fecha_baja y motivo_baja.
- Una migración (cambio de equipo) exige un respaldo previo registrado.
- Solo el Administrador gestiona usuarios e importa datos desde Excel.
- Auditoría: se registra qué usuario y cuándo creó/modificó los equipos.
- Rendimiento objetivo: respuestas en menos de 3 s con 2,000 equipos.

## Convenciones
- Recursos de Filament en app/Filament/Resources/<Plural>/ (estructura
  Schemas/ y Tables/ separadas).
- El estado de un equipo NO se edita a mano: cambia solo con acciones
  (asignar, devolver, dar de baja).
- Quitar siempre el borrado físico en los recursos de equipos.
- Hacer commit en Git después de cada paso que funcione.

## Estado actual (actualizado 2026-11-30)
Hecho (cada punto con su commit y pruebas):
- Entorno, Laravel con MySQL, Filament, migraciones y modelos.
- Recursos Departamento, Empleado, Equipo (+ pestaña Componentes), con
  etiquetas en español; Equipo sin borrado y con estado de solo lectura.
- Roles: ambos entran al panel; Usuarios (UserPolicy) e Importar Excel
  solo para administrador. AdminSeeder deja a diego@correo.com como admin.
- Acciones de Equipo: Asignar (solo almacen), Devolver (solo asignado),
  Dar de baja (solo almacen; pide fecha y motivo).
- Respaldos y Migraciones de equipo (cambio de equipo con respaldo obligatorio).
- Historial: pestaña en Equipo (todos los movimientos con responsable) y
  pestaña Equipos en Empleado (actuales y anteriores).
- Importación desde Excel (página /admin/importar-excel).
- Búsqueda global (equipos y empleados) y dashboard (tarjetas por estado +
  últimas 10 asignaciones).
- Sesión de 30 min, comando de respaldo de BD, seeder de 2,000 equipos y
  rendimiento medido (cumple < 3 s).
- Pruebas automáticas: 79 pruebas en tests/Feature, todas pasan.

Pendiente:
- Manual de usuario.
- Despliegue.
- Crear la tarea semanal del respaldo en el Programador de tareas de Windows
  (instrucciones: ejecutar scripts\respaldo-semanal.bat cada semana).
- Opcional: mensajes de validación de Laravel en español (lang/es).

## Decisiones tomadas
Reglas y arquitectura:
- Las reglas de negocio viven en servicios (app/Services: AsignacionService,
  BajaService, MigracionEquipoService, ImportacionService,
  HistorialEquipoService) que lanzan ReglaNegocioException; las acciones de
  Filament solo los llaman y muestran la notificación. Cada operación va en
  DB::transaction con lockForUpdate.
- Una asignación activa por equipo se garantiza también en MySQL: columna
  virtual asignaciones.equipo_activo_id con índice único.
- El modelo Equipo bloquea el borrado físico y, si está en baja, cualquier
  cambio que no sea observaciones. Para dar de baja primero hay que devolver.
- Auditoría: equipos.created_by/updated_by; asignaciones.user_id (quién
  asignó) y devuelto_por (quién recibió); equipos.baja_por; user_id en
  respaldos y migraciones. Devoluciones y bajas anteriores al 2026-11-30
  muestran "No registrado" (no se inventó el dato).
- APP_TIMEZONE=America/Mexico_City (config/app.php lee la variable). Los
  registros creados antes del cambio guardaron la hora en UTC.

Migraciones de equipo:
- El equipo anterior puede ir a almacen o a baja (campo
  destino_equipo_anterior). El respaldo debe ser del mismo empleado y
  equipo, de fecha <= al cambio, y no usado en otra migración.

Importación desde Excel:
- Paquete OpenSpout (lectura por streaming), síncrono, sin colas.
- Hojas detectadas por sus encabezados; Empleados siempre antes que Equipos.
- Empleado que ya existe (por numero_empleado): se omite, no se modifica.
- Asignaciones importadas usan la fecha de la importación (no hay fecha en el Excel).
- Cada fila en su propia transacción; una fila mala se rechaza con su
  motivo y no detiene las demás. Marca y modelo también son obligatorios
  (la BD no los acepta vacíos).

Búsqueda y dashboard:
- Búsqueda global solo en Equipos y Empleados; Departamentos y Usuarios
  quedan fuera a propósito.
- Se quitó el widget informativo de Filament del dashboard.

Seguridad y operación:
- SESSION_LIFETIME=30 y login sin "Recordarme" (app/Filament/Auth/Login.php),
  porque la cookie de recordarme saltaría la expiración.
- Respaldo: php artisan bd:respaldar → storage/app/respaldos-bd/
  inventario_AAAA-MM-DD_HHMMSS.sql; conserva los 8 más recientes
  (RESPALDOS_CONSERVAR); MYSQLDUMP_PATH en .env apunta al mysqldump de Laragon.

Rendimiento:
- Con 2,000 equipos: página completa 1.0-1.8 s, búsqueda al escribir
  40-280 ms, SQL < 70 ms. No se agregaron índices: la búsqueda es
  LIKE '%texto%' (un índice B-tree no ayuda) y serie/activo ya son únicos.
  RendimientoTest vigila el límite de 3 s y las consultas N+1.
- Los 2,000 equipos de prueba se cargaron en la base aparte
  `inventario_rendimiento` (usuario rendimiento@prueba.test), nunca en
  `inventario`, porque los equipos no se pueden borrar.

Pruebas:
- PHPUnit contra la base MySQL `inventario_test` (phpunit.xml); TestCase
  se niega a correr si la base no es inventario_test, para proteger la real.

## Entorno en esta PC
- En Git Bash, `php` es 8.2; usar
  C:/laragon/bin/php/php-8.3.37-Win32-vs16-x64/php.exe.
- Composer: C:/laragon/bin/composer/composer.phar.
- No se suben a Git: la carpeta datos/ (Excel original; hay copia en
  tests/Fixtures) ni el archivo `inventario` (SQLite sobrante).

## Comandos útiles
php artisan serve · php artisan migrate · php artisan config:clear
php artisan make:filament-resource <Nombre> --generate
php artisan test · php artisan bd:respaldar
php artisan db:seed --class=AdminSeeder
php artisan db:seed --class=EquiposPruebaSeeder (solo en base de pruebas)