# Crehana · Gestión de incidencias de TI

Dashboard PHP + MySQL para el trabajo académico de auditoría sobre Crehana.
Todos los datos son supuestos y salen del instrumento
`INSTRUMENTO DE GESTION DE INCIDENCIAS.xlsx` (carpeta padre del proyecto).

## Páginas

| Página             | Contenido                                                              |
|--------------------|------------------------------------------------------------------------|
| `index.php`        | Tablero: indicadores, tendencia mensual/trimestral, incidencias por riesgo y las últimas incidencias |
| `incidencias.php`  | Registro (hoja T1) con búsqueda y filtros por riesgo, nivel y año      |
| `priorizacion.php` | Impacto, urgencia y nivel calculado (hoja T2)                          |
| `gestion.php`      | Categoría, responsable, resolución y cierre (hoja T3) y tiempos por responsable |
| `matriz.php`       | Matriz PMBOK 5×5 con los colores del instrumento y la ubicación de cada riesgo |
| `riesgos.php`      | Los 6 riesgos (RE00-1 a RE00-6) con sus indicadores                    |
| `incidencia.php`   | Detalle y línea de tiempo de una incidencia                            |
| `exportar.php`     | Descarga en CSV (respeta los filtros activos)                          |

El color solo se usa para los niveles de prioridad: **rojo** = Crítico,
**amarillo** = Importante, **verde** = Apreciable o Marginal. El resto de la
interfaz es monocromo.

## Usuarios iniciales

| Usuario   | Contraseña     | Rol     |
|-----------|----------------|---------|
| `admin`   | `Crehana2026!` | admin   |
| `auditor` | `Auditor2026!` | auditor |

Cámbialas antes de publicar. Para eso genera un hash nuevo con
`php -r "echo password_hash('NuevaClave', PASSWORD_DEFAULT);"` y actualiza la
columna `password_hash` de la tabla `usuarios` desde phpMyAdmin.

## Estructura

```
config/      config.php (BASE_URL y url()), auth.php, db.php, datos.php,
             credenciales.ejemplo.php, credenciales.php (no se versiona)
includes/    layout.php, graficos.php, filtros.php
assets/      css/app.css, js/app.js
sql/         crehana.sql (esquema + datos)
scripts/     importar_excel.py (regenera el .sql desde el Excel)
```

`config/`, `includes/`, `sql/` y `scripts/` tienen su propio `.htaccess` que
bloquea el acceso desde el navegador.

## Base de datos

### Tablas

| Tabla            | Filas | Origen                                                          |
|------------------|------:|-----------------------------------------------------------------|
| `usuarios`       | 2     | admin y auditor, con la contraseña guardada como hash `password_hash` |
| `niveles`        | 4     | Leyenda de `Matriz_PMBOK` y relleno real de sus celdas          |
| `escalas`        | 10    | Etiquetas de impacto (C20:G20) y urgencia (B21:B25), valores 1-5 |
| `matriz_niveles` | 25    | Tabla de consulta C21:G25 (urgencia × impacto)                  |
| `riesgos`        | 6     | Derivados del código RE00-n y de los datos de sus incidencias   |
| `incidencias`    | 37    | Hojas T1, T2 y T3, unidas por el código                         |

El nivel de prioridad **no se guarda**. Se calcula cruzando impacto y urgencia
contra `matriz_niveles`, igual que la fórmula de la hoja T2.

### 1. Crear la base en InfinityFree

1. Entra al panel de control (vPanel) de tu cuenta de InfinityFree.
2. Abre **MySQL Databases**, escribe un nombre (por ejemplo `crehana`) y pulsa
   **Create Database**. El nombre final queda con prefijo: `if0_XXXXXXXX_crehana`.
3. En la misma pantalla anota estos datos:
   - **MySQL Host name**: `sqlXXX.infinityfree.com` (no es `localhost`)
   - **MySQL User name**: `if0_XXXXXXXX`
   - **MySQL Password**: la contraseña de tu cuenta de hosting (está en
     *Account Details* → *Show password*)

### 2. Importar el .sql

1. En **MySQL Databases** pulsa **Admin** junto a la base. Se abre phpMyAdmin
   con la base ya seleccionada.
2. Ve a la pestaña **Importar**, elige `sql/crehana.sql` y pulsa **Continuar**.
   El archivo no tiene `CREATE DATABASE` ni `USE`, así que se importa de una sola
   vez sobre la base seleccionada.
3. Comprueba que existan las 6 tablas con los conteos de la tabla anterior.

> Si reimportas, el script borra y vuelve a crear las tablas (`DROP TABLE IF EXISTS`).
> Cualquier cambio hecho a mano en la base se pierde.

### 3. Llenar `config/credenciales.php`

1. Copia `config/credenciales.ejemplo.php` como `config/credenciales.php`.
2. Completa los datos del paso 1:

   ```php
   return [
       'host'    => 'sqlXXX.infinityfree.com',
       'puerto'  => 3306,
       'base'    => 'if0_XXXXXXXX_crehana',
       'usuario' => 'if0_XXXXXXXX',
       'clave'   => 'tu_clave_de_hosting',
   ];
   ```

3. Sube todo el contenido de la carpeta del proyecto a `htdocs/` con el File
   Manager o por FTP, incluidos los `.htaccess`. `BASE_URL` se calcula solo, así
   que funciona en la raíz o en una subcarpeta.
4. Si la conexión falla, la página muestra «Base de datos no disponible» con un
   mensaje en español, sin el error técnico. El detalle queda en el log de PHP.

### Regenerar el .sql cuando cambie el Excel

```bash
pip install openpyxl
python scripts/importar_excel.py                       # usa ../INSTRUMENTO DE GESTION DE INCIDENCIAS.xlsx
python scripts/importar_excel.py ruta/al.xlsx sql/crehana.sql
```

El script valida el Excel antes de escribir el .sql, y se detiene con un mensaje
si encuentra algún problema:

- los códigos deben coincidir fila por fila en T1, T2 y T3;
- las etiquetas de impacto y urgencia deben existir en las escalas;
- los colores de la matriz visual deben corresponder a la tabla de consulta;
- cada riesgo debe tener un único impacto, urgencia, área, categoría y responsable.

Al terminar imprime cuántas filas tiene cada tabla. Después vuelve a importar el
archivo en phpMyAdmin.

### Columnas financieras

`riesgos` tiene las columnas `perdida_bruta`, `perdida_neta`, `frecuencia`,
`mitigacion` y `medida`. Quedan en `NULL` porque el instrumento Excel no trae
esas cifras. Se pueden llenar desde phpMyAdmin cuando estén las cifras del informe.

## Prueba local

```bash
php -S localhost:8000
```

Usa un `config/credenciales.php` que apunte a tu MySQL local (MAMP, XAMPP, etc.)
con `sql/crehana.sql` importado.
