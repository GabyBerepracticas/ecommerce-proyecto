# Ecommerce — Proyecto Unidad 4: Integración Continua y Despliegue

![Laravel CI](https://github.com/GabyBerepracticas/ecommerce-proyecto/actions/workflows/laravel.yml/badge.svg)

Aplicación web de comercio electrónico hecha con **Laravel 13** (PHP 8.3). Los clientes publican y compran productos de otros clientes, un gerente valida las ventas y un administrador gestiona usuarios y ve un dashboard general. El inicio de sesión usa **autenticación de dos factores (2FA)** con un código enviado por correo.

**Aplicación desplegada:** https://TU-APP.up.railway.app  *(reemplazar por la URL pública de Railway)*

## Integrantes del equipo

| Integrante | Usuario de GitHub | Aportación principal |
|------------------------------|--------------------------------------|----------------------------------------------------------------------------|
| Andrik Abilio Jonapa Mendez  | HubMaster23                          |Configuración inicial del pipeline                                          |
|                              |                                      |Agrega migraciones y seeders al pipeline                                    |
|                              |                                      |Agrega ejecución de pruebas automáticas al pipeline                         |
|                              |                                      |Pruebas automáticas login                                                   |
|                              |                                      |Pruebas de registro y productos en base de datos                            |
|                              |                                      |Prueba de acceso al dashboard con usuario autenticado                       |
|                              |                                      |Configuración despliegue cloud                                              |
|                              |                                      |Documenta las pruebas automáticas en el README                              |
|                              |                                      |Cambio visible para demostrar despliegue continuo                           |
|------------------------------|--------------------------------------|----------------------------------------------------------------------------|
| Karen Cristell Meza Muñoz    | KarenMezamezamunokarencristell-droid |Elimina Breeze no utilizado                                                 |
|                              |                                      |Agrega plantilla de variables de entorno para Railway                       |
|                              |                                      |Corrección variables entorno                                                |
|                              |                                      |Documentación README del proyecto                                           |
|                              |                                      |Agrega URL pública de Railway al README                                     |
|                              |                                      |Versión final estable                                                       |
|------------------------------|--------------------------------------|----------------------------------------------------------------------------|
## Funcionalidades

- Login manual con **2FA**: usuario y contraseña, y después un código numérico de 6 dígitos que expira en 5 minutos.
- Tres roles con **Policies**: Administrador, Gerente y Cliente.
- CRUD de productos (con varias imágenes en disco público) y de categorías.
- Compras con ticket de pago guardado en un **disco privado** y validación por un gerente.
- Correos con **Mailables** al validar una venta (al vendedor y al comprador).
- Dashboard del administrador con consultas Eloquent.
- Bitácoras de autenticación, productos y ventas.

## Tecnologías

Laravel 13 · PHP 8.3 · MySQL (producción) · SQLite (pruebas) · Tailwind CSS · Vite · GitHub Actions · Railway

## Instalación local

```bash
git clone https://github.com/GabyBerepracticas/ecommerce-proyecto.git
cd ecommerce-proyecto
composer install
cp .env.example .env
php artisan key:generate
# Configura la base de datos en .env (por defecto usa SQLite: crea database/database.sqlite)
php artisan migrate:fresh --seed
php artisan storage:link
npm install && npm run build
php artisan serve
```

### Usuarios de prueba (creados por los seeders)

| Rol | Usuario | Contraseña |
|---|---|---|
| Administrador | `admin` | `nimda` |
| Gerente | `msanchez`, `mhernandez` | `123` |
| Cliente (vendedor) | `cramirez`, `lgomez`, `jdiaz`, `atorres`, `lmorales`, `svargas` | `123` |
| Cliente (comprador) | `pmartinez`, `plopez`, `mmartinez`, `jsanchez`, `ecruz`, `dreyes`, `pmendoza`, `rflores`, `dortiz`, `hcastillo` | `123` |

## Pruebas automáticas

```bash
php artisan test
```

Casos principales (`tests/Feature/PruebasCiTest.php`): la página principal responde, la página de login responde, el dashboard exige autenticación, un login incorrecto muestra error, el registro y los productos se guardan en la base de datos y un usuario autenticado accede al dashboard. Además hay pruebas de 2FA, autorización por rol, bitácoras y validaciones.

## Integración Continua (CI)

El pipeline está en `.github/workflows/laravel.yml` y se ejecuta automáticamente en cada **push** (a `main`, `feature/**` y `fix/**`) y en cada **pull request hacia `main`**:

1. Clonar el repositorio
2. Instalar PHP 8.3
3. Instalar dependencias con Composer
4. Configurar el entorno (`.env`)
5. Configurar SQLite para pruebas
6. Ejecutar migraciones
7. Ejecutar seeders
8. Ejecutar las pruebas automáticas

## Despliegue continuo (CD) en Railway

Railway está conectado al repositorio de GitHub. Cada push a `main` dispara automáticamente el *build* y el despliegue; con la opción **Wait for CI** activada, Railway espera a que el pipeline de GitHub Actions termine correctamente antes de desplegar.

La configuración de despliegue está en `railway.json`: ejecuta las migraciones antes de iniciar (`preDeployCommand`), crea el enlace `storage` y levanta la aplicación.

### Variables de entorno en Railway

La plantilla completa está en `.env.railway.example` (sin secretos). Las principales:

| Variable | Descripción |
|---|---|
| `APP_KEY` | Llave de la aplicación (`php artisan key:generate --show`) |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | URL pública que asigna Railway (https) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Datos del servicio MySQL de Railway |
| `MAIL_*` | Servidor SMTP para el código 2FA y los avisos de venta |
| `ADMIN_CORREO` | Correo del usuario `admin` (recibe su código 2FA) |
| `RUN_SEED` | `true` solo en el primer despliegue para sembrar los datos |

## Flujo de trabajo del equipo

1. Cada integrante clona el repositorio y trabaja en su propia rama (`feature/nombre-de-la-tarea`).
2. Los commits son pequeños y con mensajes descriptivos (por ejemplo: `Pruebas automáticas login`).
3. Se abre un **pull request hacia `main`**; el pipeline de CI corre las pruebas.
4. Solo se hace *merge* cuando el pipeline pasa. El merge a `main` dispara el despliegue.
