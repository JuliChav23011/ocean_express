# Ocean Express — Sistema Contable, Costos y Evaluación Económica

Aplicación web desarrollada en **Laravel** y **PostgreSQL** sobre arquitectura **Docker** para la gestión contable integral, control de costos por órdenes de servicio y evaluación financiera de **Ocean Express & Ocean Blue Store** (Usulután, El Salvador).

---

## Características Principales

### 1. Módulo de Contabilidad General
* **Catálogo de Cuentas Jerárquico:** Estructurado por niveles (Activo, Pasivo, Patrimonio, Ingresos, Costos y Gastos) con control de naturaleza deudora/acreedora y restricción de movimientos únicamente en cuentas de detalle.
* **Períodos Contables:** Gestión independiente por mes operativo (apertura, consulta y cierre contable), manteniendo intacta la integridad histórica de cada período (ej. **Septiembre 2026** y **Noviembre 2026**).
* **Libro Diario y Partidas Contables:** Registro de asientos de apertura, operación normal y ajustes de fin de mes bajo validación estricta de partida doble (`Debe = Haber`), con estados `borrador`, `contabilizado` y `anulado`.
* **Evidencia Documental:** Vinculación y carga manual de respaldos (facturas DTE, bitácoras, autorizaciones, recibos en PDF, imagen o Excel) directamente en cada asiento contable para trazabilidad y auditoría.
* **Libros y Estados Financieros:** Generación automática de Libro Mayor, Balance de Comprobación, Estado de Resultados y Balance General filtrados por período.

### 2. Sistema de Costos por Órdenes de Servicio
* **Gestión de Órdenes (`OS`):** Registro de encomiendas internacionales (EE. UU. – El Salvador), entregas locales y ventas en tienda, con cálculo de ingresos netos e IVA.
* **Control de Costos Directos e Indirectos:** Asignación de costos por orden clasificados por categoría (`transporte_externo`, `combustible`, `mano_obra`, `otros`).
* **Integración Contable Automática:** Contabilización directa de órdenes de servicio y sus costos asociados hacia el Libro Diario del período correspondiente.

### 3. Ingeniería Económica
* Herramientas de análisis financiero y evaluación económica para la toma de decisiones operativas y proyección de rentabilidad del negocio.

---

## Stack Tecnológico

* **Backend:** PHP 8.x / Laravel
* **Base de Datos:** PostgreSQL
* **Frontend:** Blade Templates, Bootstrap 5, Bootstrap Icons, JavaScript
* **Infraestructura:** Docker & Docker Compose (`proyecto_laravel`, `db`)

---

## Instalación y Despliegue (Entorno Docker)

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/JuliChav23011/ocean_express.git
   cd ocean-project
   ```

2. **Configurar variables de entorno:**
   ```bash
   cp .env.example .env
   ```
   *(Verificar que los parámetros `DB_CONNECTION=pgsql`, `DB_HOST=db`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` coincidan con `docker-compose.yml`).*

3. **Levantar los contenedores de Docker:**
   ```bash
   docker compose up -d
   ```

4. **Instalar dependencias y generar clave de aplicación:**
   ```bash
   docker exec -it -w /var/www/html/ocean-project proyecto_laravel composer install
   docker exec -it -w /var/www/html/ocean-project proyecto_laravel php artisan key:generate
   ```

5. **Ejecutar migraciones y seeders iniciales:**
   ```bash
   docker exec -it -w /var/www/html/ocean-project proyecto_laravel php artisan migrate --seed
   ```

---

## Estructura de Datos Precargados (`Seeders`)

El archivo `DatabaseSeeder.php` orquesta la carga inicial de la empresa **Ocean Express** (`NIT: 1123-220994-101-5`):

* **`OceanExpressSeeder`:** Crea la empresa, el catálogo completo de cuentas contables y el período **Septiembre 2026** con sus 4 partidas oficiales (`P-001` a `P-004`). No precarga evidencias por defecto para garantizar que todo respaldo documental sea adjuntado manualmente.
* **`CostosNoviembreSeeder`:** Crea el período **Noviembre 2026** e integra las 10 órdenes de servicio reales documentadas en bitácoras (`OS-2026-101` a `OS-2026-110`), junto con sus costos directos y asientos contables vinculados.

*(Para ejecutar únicamente los datos de Noviembre 2026 sin reiniciar toda la base de datos):*
```bash
docker exec -it -w /var/www/html/ocean-project proyecto_laravel php artisan db:seed --class=CostosNoviembreSeeder
```

---

## Flujo Básico de Operación Contable

1. **Selección de Período:** Ingresar a **Contabilidad → Períodos** y verificar que el mes de trabajo se encuentre en estado `abierto`.
2. **Registro de Órdenes y Costos:** En **Sistema de Costos**, crear la orden de servicio, registrar sus costos directos/indirectos y contabilizar para generar automáticamente el asiento en el Libro Diario.
3. **Asientos Manuales y Ajustes:** En **Contabilidad → Asientos → Nuevo Asiento**, seleccionar el período, verificar que la fecha corresponda al mes elegido, ingresar líneas de cargo/abono hasta que `Dif: 0.00` y pulsar **Guardar y Contabilizar**.
4. **Respaldo Documental:** Abrir el detalle de cualquier partida contabilizada y utilizar el panel **Evidencia Documental** para registrar y adjuntar el archivo de soporte.
5. **Consulta de Reportes:** Revisar **Libros Contables** y **Estados Financieros** seleccionando el período deseado en el filtro superior.
