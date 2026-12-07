# Crehana · Gestión de incidencias de TI

Dashboard web en **PHP + MySQL** para el trabajo académico de auditoría de TI
sobre Crehana. Muestra el registro, la priorización y la gestión de incidencias
del instrumento `INSTRUMENTO DE GESTION DE INCIDENCIAS.xlsx`, junto con la
matriz de riesgos PMBOK 5×5.

> Trabajo académico: todos los datos son supuestos.

## Características

- **Tablero** con indicadores, tendencia mensual y trimestral, incidencias por
  riesgo y las últimas incidencias registradas.
- **Registro, priorización y gestión** de las 37 incidencias (hojas T1, T2 y T3
  del Excel), con búsqueda y filtros por riesgo, nivel y año.
- **Matriz PMBOK 5×5** (impacto × urgencia) con los colores del instrumento y la
  ubicación de cada riesgo.
- **Detalle por incidencia** con su línea de tiempo.
- **Exportación a CSV** que respeta los filtros activos y abre bien en Excel.
- **Inicio de sesión** con roles `admin` y `auditor`.
- Gráficos hechos en HTML/CSS puro, sin librerías externas.

El nivel de prioridad no se guarda en la base: se calcula cruzando impacto y
urgencia contra la tabla `matriz_niveles`, igual que la fórmula de la hoja T2.

## Tecnologías

| Capa          | Uso                                                        |
|---------------|------------------------------------------------------------|
| Backend       | PHP 7.4 o superior, PDO con consultas preparadas           |
| Base de datos | MySQL / MariaDB (InnoDB, `utf8mb4`)                        |
| Frontend      | HTML, CSS y JavaScript sin frameworks; fuentes Inter y JetBrains Mono |
| Datos         | Python 3 + `openpyxl` para generar el `.sql` desde el Excel |
| Hosting       | Pensado para InfinityFree (Apache), funciona en cualquier servidor PHP |

## Inicio rápido (local)

1. Crea una base de datos MySQL vacía e importa `sql/crehana.sql`
   (phpMyAdmin o `mysql -u root -p crehana < sql/crehana.sql`).
2. Copia `config/credenciales.ejemplo.php` como `config/credenciales.php` y
   complétalo:

   ```php
   return [
       'host'    => '127.0.0.1',
       'puerto'  => 3306,
       'base'    => 'crehana',
       'usuario' => 'root',
       'clave'   => '',
   ];
   ```

3. Levanta el servidor desde la carpeta del proyecto:

   ```bash
   php -S localhost:8000
   ```

4. Abre <http://localhost:8000> e ingresa con uno de los usuarios iniciales.

`BASE_URL` se calcula automáticamente, así que el proyecto funciona en la raíz
del dominio o dentro de una subcarpeta (MAMP, XAMPP, `htdocs/`).

### Usuarios iniciales

| Usuario   | Contraseña     | Rol     |
|-----------|----------------|---------|
| `admin`   | `Crehana2026!` | admin   |
| `auditor` | `Auditor2026!` | auditor |

Cámbialas antes de publicar: genera un hash con
`php -r "echo password_hash('NuevaClave', PASSWORD_DEFAULT);"` y actualiza la
columna `password_hash` de la tabla `usuarios`.

## Páginas

| Página             | Contenido                                                      |
|--------------------|----------------------------------------------------------------|
| `index.php`        | Tablero general                                                |
| `incidencias.php`  | Registro de incidencias (hoja T1)                              |
| `priorizacion.php` | Impacto, urgencia y nivel calculado (hoja T2)                  |
| `gestion.php`      | Categoría, responsable, resolución y cierre (hoja T3)          |
| `matriz.php`       | Matriz PMBOK 5×5                                               |
| `riesgos.php`      | Los 6 riesgos (RE00-1 a RE00-6) con sus indicadores            |
| `incidencia.php`   | Detalle y línea de tiempo de una incidencia                    |
| `exportar.php`     | Descarga en CSV                                                |
| `login.php` / `logout.php` | Inicio y cierre de sesión                              |

## Estructura

```
dashboard/
├── index.php, incidencias.php, ...   Páginas
├── assets/
│   ├── css/app.css                  Estilos
│   └── js/app.js                    Menú móvil, atajo "/" y filtro de tablas
├── config/
│   ├── config.php                   BASE_URL, url(), e() y utilidades
│   ├── auth.php                     Sesión, CSRF y login
│   ├── db.php                       Conexión PDO
│   ├── datos.php                    Capa de datos (consultas y cálculos)
│   ├── credenciales.ejemplo.php     Plantilla de credenciales
│   └── credenciales.php             Credenciales reales (no se versiona)
├── includes/
│   ├── layout.php                   Cabecera, menú y pie
│   ├── graficos.php                 Gráficos en HTML/CSS
│   └── filtros.php                  Búsqueda y filtros
├── sql/crehana.sql                  Esquema y datos
└── scripts/importar_excel.py        Regenera el .sql desde el Excel
```

## Base de datos

| Tabla            | Filas | Contenido                                           |
|------------------|------:|-----------------------------------------------------|
| `usuarios`       | 2     | Usuarios con contraseña en hash (`password_hash`)   |
| `niveles`        | 4     | Crítico, Importante, Apreciable y Marginal, con sus colores |
| `escalas`        | 10    | Etiquetas de impacto y urgencia (valores 1-5)       |
| `matriz_niveles` | 25    | Cruce urgencia × impacto                            |
| `riesgos`        | 6     | Riesgos RE00-1 a RE00-6                             |
| `incidencias`    | 37    | Hojas T1, T2 y T3 unidas por código                 |

Las columnas financieras de `riesgos` (`perdida_bruta`, `perdida_neta`,
`frecuencia`, `mitigacion`, `medida`) quedan en `NULL` porque el Excel no trae
esas cifras.

### Regenerar el .sql desde el Excel

```bash
pip install openpyxl
python scripts/importar_excel.py                         # usa ../INSTRUMENTO DE GESTION DE INCIDENCIAS.xlsx
python scripts/importar_excel.py ruta/al.xlsx sql/crehana.sql
```

El script valida el Excel (códigos coincidentes entre hojas, etiquetas válidas,
colores de la matriz coherentes, datos únicos por riesgo) y se detiene con un
mensaje si algo no cuadra. Luego vuelve a importar el `.sql`; esto borra y
recrea las tablas.

## Seguridad

- Contraseñas con `password_hash` / `password_verify` y rehash automático.
- Token CSRF en el formulario de ingreso y regeneración del ID de sesión.
- Bloqueo de 5 minutos tras 5 intentos fallidos de ingreso.
- Cookie de sesión `HttpOnly`, `SameSite=Lax` y `Secure` cuando hay HTTPS.
- Consultas preparadas con PDO y salida escapada con `htmlspecialchars`.
- `.htaccess` que bloquea `config/`, `includes/`, `sql/`, `scripts/` y los
  archivos `.sql`, `.py` y `.md`, además del listado de carpetas.
- Los errores de conexión muestran un mensaje en español sin detalles técnicos;
  el detalle queda en el log de PHP.

## Despliegue en InfinityFree

La guía paso a paso (crear la base, importar en phpMyAdmin, llenar
`credenciales.php` y subir a `htdocs/`) está en [`LEEME.md`](LEEME.md).

Resumen: crea la base en **MySQL Databases** del vPanel, impórtala desde
phpMyAdmin, completa `config/credenciales.php` con el host `sqlXXX.infinityfree.com`
(no `localhost`), el usuario `if0_XXXXXXXX` y la clave de la cuenta de hosting, y
sube todo el proyecto a `htdocs/` incluyendo los `.htaccess`.
