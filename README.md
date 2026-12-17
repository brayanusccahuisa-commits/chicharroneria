# Chicharronería

Sistema local para operar una chicharronería, desarrollado con Laravel 12. Incluye punto de venta, catálogo de productos, control de existencias e historial de ventas.

## Funciones

- Agregar productos con categoría, precio y existencias.
- Actualizar existencias y pausar o reactivar productos.
- Registrar ventas con pago en efectivo, tarjeta o transferencia.
- Descontar existencias automáticamente al completar una venta.
- Consultar las ventas del día, alertas de bajo inventario e historial reciente.

## Requisitos

- PHP 8.2 o superior y Composer.
- Node.js LTS y npm.
- MySQL 8 o MariaDB, con la extensión PHP `pdo_mysql` habilitada.

## Instalación

Clona el repositorio y entra en su carpeta:

```powershell
git clone <URL_DEL_REPOSITORIO>
cd chicharroneria
```

Instala dependencias y prepara el entorno local:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm.cmd install
```

La plantilla `.env.example` viene configurada para MySQL local. Crea la base de datos `chicharroneria` desde MySQL Workbench o desde la consola:

```sql
CREATE DATABASE chicharroneria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Revisa `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env` para que coincidan con tu servidor MySQL. No compartas ni subas ese archivo.

Ejecuta las migraciones y compila el frontend:

```powershell
php artisan migrate
npm.cmd run build
```

Inicia Laravel:

```powershell
php artisan serve
```

Abre <http://127.0.0.1:8000>. Durante el desarrollo puedes ejecutar `npm.cmd run dev` en otra terminal para actualizar los estilos y scripts al cambiar archivos.

## Uso del sistema

1. En **Productos e inventario**, registra cada producto con su categoría, precio y existencias iniciales.
2. En **Punto de venta**, indica la cantidad de cada producto y selecciona la forma de pago. El total se calcula automáticamente.
3. Pulsa **Registrar venta**. El sistema valida el inventario, guarda la venta y descuenta las unidades vendidas.
4. Actualiza las existencias desde el catálogo cuando recibas producto. Los artículos con cinco unidades o menos aparecen en el indicador **Por reponer**.
5. Consulta las últimas ocho ventas en **Ventas recientes**.

## Pruebas

```powershell
php artisan test
```

Las pruebas fuerzan SQLite en memoria para no modificar la base MySQL configurada en `.env`.

## Estructura

- `app/Http/Controllers/RestaurantController.php`: operaciones del catálogo, inventario y ventas.
- `app/Models/`: productos, ventas y detalle de ventas.
- `database/migrations/`: esquema de Laravel y tablas del negocio.
- `resources/views/dashboard.blade.php`: interfaz de caja e inventario.
- `routes/web.php`: rutas web de la aplicación.
- `tests/Feature/`: pruebas de los flujos principales.

## Seguridad y publicación

La aplicación todavía no incluye inicio de sesión ni roles. Úsala solo en un entorno local o protegido; no la expongas a Internet ni la consideres lista para producción hasta implementar autenticación, permisos y copias de seguridad.

No publiques `.env`, credenciales ni datos de clientes. Los respaldos de `database/backups/` están excluidos de Git. La licencia del código propio debe definirse antes de distribuir el repositorio.