#!/usr/bin/env python3
"""
Regenera sql/crehana.sql a partir del instrumento de gestion de incidencias (Excel).

Uso:
    python scripts/importar_excel.py [ruta_excel] [ruta_salida_sql]

Por defecto lee "../INSTRUMENTO DE GESTION DE INCIDENCIAS.xlsx" (carpeta padre del
proyecto) y escribe "sql/crehana.sql". Requiere openpyxl (pip install openpyxl).

El Excel es la fuente autoritativa. El script se detiene con un error si encuentra
inconsistencias (codigos distintos entre hojas, etiquetas que no existen en las
escalas, colores de la matriz que no coinciden con la tabla de consulta, etc.).
El nivel de prioridad NO se guarda: se calcula cruzando impacto y urgencia contra
matriz_niveles.
"""
import sys
from collections import defaultdict
from datetime import datetime
from pathlib import Path

try:
    import openpyxl
except ImportError:
    sys.exit("Falta openpyxl. Instalalo con: pip install openpyxl")

RAIZ = Path(__file__).resolve().parent.parent
EXCEL_DEFECTO = RAIZ.parent / "INSTRUMENTO DE GESTION DE INCIDENCIAS.xlsx"
SQL_DEFECTO = RAIZ / "sql" / "crehana.sql"

# Hashes generados con password_hash() de PHP (PASSWORD_DEFAULT / bcrypt).
# admin -> Crehana2026!   auditor -> Auditor2026!   (cambialas tras el primer ingreso)
USUARIOS = [
    ("admin", "Administrador", "admin",
     "$2y$12$q4F/nusbNb9UgQ1K1UMHw.A6pCa.lYZLIZCUv0LCAg8B3nmSfjFH6"),
    ("auditor", "Auditor de TI", "auditor",
     "$2y$12$CDLnauJpRGTlNdThKfPGXeGATkHLnnCmHJaSlobjrpPgbZjuuNHkm"),
]

FILAS_ESPERADAS = 37
ORDEN_NIVELES = ["Crítico", "Importante", "Apreciable", "Marginal"]


def error(msg):
    sys.exit(f"ERROR: {msg}")


def norm(texto):
    return " ".join(str(texto).split()).casefold()


def color(celda):
    if celda.fill is None or celda.fill.fill_type is None:
        return None
    rgb = celda.fill.fgColor.rgb
    if not isinstance(rgb, str) or len(rgb) < 6:
        return None
    return "#" + rgb[-6:].upper()


def color_texto(hex_fondo):
    r, g, b = (int(hex_fondo[i:i + 2], 16) / 255 for i in (1, 3, 5))
    lin = [c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4 for c in (r, g, b)]
    lum = 0.2126 * lin[0] + 0.7152 * lin[1] + 0.0722 * lin[2]
    return "#111111" if lum > 0.35 else "#FFFFFF"


def sql_val(v):
    if v is None:
        return "NULL"
    if isinstance(v, bool):
        return "1" if v else "0"
    if isinstance(v, (int, float)):
        return str(v)
    if isinstance(v, datetime):
        return "'" + v.strftime("%Y-%m-%d %H:%M:%S") + "'"
    s = str(v).replace("\\", "\\\\").replace("'", "''")
    return "'" + s + "'"


def filas(ws, columnas):
    datos = []
    for fila in ws.iter_rows(min_row=5, max_col=columnas, values_only=True):
        if fila[0] is None or str(fila[0]).strip() == "":
            continue
        datos.append(tuple(v.strip() if isinstance(v, str) else v for v in fila))
    return datos


def leer_matriz(wb):
    ws = wb["Matriz_PMBOK"]
    # Tabla de consulta (rangos con nombre IMP_LISTA, URG_LISTA y NIVELES)
    imp = [ws.cell(20, c).value.strip() for c in range(3, 8)]          # C20:G20
    urg = [ws.cell(r, 2).value.strip() for r in range(21, 26)]         # B21:B25
    niveles = {}
    for ui, r in enumerate(range(21, 26), start=1):
        for ii, c in enumerate(range(3, 8), start=1):
            niveles[(ui, ii)] = ws.cell(r, c).value.strip()

    # Comprobar que los rangos con nombre apuntan donde esperamos
    esperados = {"IMP_LISTA": "$C$20:$G$20", "URG_LISTA": "$B$21:$B$25", "NIVELES": "$C$21:$G$25"}
    for nombre, rango in esperados.items():
        if nombre in wb.defined_names and rango not in wb.defined_names[nombre].attr_text:
            error(f"El rango {nombre} cambio de lugar: {wb.defined_names[nombre].attr_text}")

    # Matriz visual: filas 7..11 (urgencia en D), columnas E..I (impacto en fila 6)
    colores = defaultdict(set)
    for r in range(7, 12):
        u = ws.cell(r, 4).value
        for c in range(5, 10):
            i = ws.cell(6, c).value
            celda = ws.cell(r, c)
            if celda.value != u * i:
                error(f"Matriz visual {celda.coordinate}: se esperaba {u * i}, hay {celda.value}")
            colores[niveles[(u, i)]].add(color(celda))
    colores_nivel = {}
    for nivel, cs in colores.items():
        if len(cs) != 1 or None in cs:
            error(f"El nivel {nivel} tiene colores distintos en la matriz visual: {cs}")
        colores_nivel[nivel] = cs.pop()

    # Leyenda B14:E17 (color en B, nombre en C, descripcion en E)
    descripciones = {}
    for r in range(14, 18):
        nombre = ws.cell(r, 3).value.strip()
        descripciones[nombre] = ws.cell(r, 5).value.strip()
        c_ley = color(ws.cell(r, 2))
        if nombre in colores_nivel and c_ley != colores_nivel[nombre]:
            error(f"Color de leyenda de {nombre} ({c_ley}) distinto al de la matriz ({colores_nivel[nombre]})")
    if set(descripciones) != set(colores_nivel):
        error(f"Niveles de leyenda {set(descripciones)} distintos a los de la matriz {set(colores_nivel)}")
    return imp, urg, niveles, colores_nivel, descripciones


def main():
    ruta_excel = Path(sys.argv[1]) if len(sys.argv) > 1 else EXCEL_DEFECTO
    ruta_sql = Path(sys.argv[2]) if len(sys.argv) > 2 else SQL_DEFECTO
    if not ruta_excel.exists():
        error(f"No encuentro el Excel: {ruta_excel}")

    wb = openpyxl.load_workbook(ruta_excel)  # formulas sin evaluar: no se usan
    for hoja in ["Matriz_PMBOK", "T1_Registro_de_incidencias", "T2_Priorizacion", "T3_Gestion_de_incidencias"]:
        if hoja not in wb.sheetnames:
            error(f"Falta la hoja {hoja}")

    imp, urg, niveles, colores_nivel, descripciones = leer_matriz(wb)
    imp_valor = {norm(e): n for n, e in enumerate(imp, start=1)}
    urg_valor = {norm(e): n for n, e in enumerate(urg, start=1)}

    t1 = filas(wb["T1_Registro_de_incidencias"], 5)
    t2 = filas(wb["T2_Priorizacion"], 4)          # la columna E (nivel) es formula: se ignora
    t3 = filas(wb["T3_Gestion_de_incidencias"], 10)

    for nombre, hoja in (("T1", t1), ("T2", t2), ("T3", t3)):
        if len(hoja) != FILAS_ESPERADAS:
            print(f"AVISO: {nombre} tiene {len(hoja)} filas (se esperaban {FILAS_ESPERADAS})")
    if not ([f[0] for f in t1] == [f[0] for f in t2] == [f[0] for f in t3]):
        error("Los codigos de T1, T2 y T3 no coinciden fila por fila")
    codigos = [f[0] for f in t1]
    if len(set(codigos)) != len(codigos):
        error("Hay codigos de incidencia repetidos")
    for a, c in zip(t1, t3):
        if a[:5] != c[:5]:
            error(f"{a[0]}: las columnas comunes de T1 y T3 no coinciden")

    incidencias = []
    riesgos = defaultdict(list)
    for a, b, c in zip(t1, t2, t3):
        codigo = a[0]
        partes = codigo.split("-")
        if len(partes) != 3:
            error(f"Codigo con formato inesperado: {codigo}")
        riesgo = f"{partes[0]}-{partes[1]}"
        try:
            vi = imp_valor[norm(b[2])]
            vu = urg_valor[norm(b[3])]
        except KeyError as e:
            error(f"{codigo}: etiqueta de escala desconocida {e}")
        f_inc, f_res, f_cie = c[3], c[7], c[9]
        for f in (f_inc, f_res, f_cie):
            if f is not None and not isinstance(f, datetime):
                error(f"{codigo}: fecha invalida {f!r}")
        if f_res and f_res < f_inc or f_cie and f_res and f_cie < f_res:
            error(f"{codigo}: fechas fuera de orden")
        duracion = int((f_cie - f_inc).total_seconds() // 60) if f_cie else None
        incidencias.append({
            "codigo": codigo, "riesgo_codigo": riesgo, "usuario_reporta": a[1], "area": a[2],
            "fecha_incidencia": f_inc, "sintomas": a[4], "incidencia": b[1],
            "impacto": vi, "urgencia": vu, "categoria": c[5], "responsable": c[6],
            "fecha_resolucion": f_res, "actividad_resolucion": c[8], "fecha_cierre": f_cie,
            "duracion": duracion,
        })
        riesgos[riesgo].append(incidencias[-1])

    # Los atributos del riesgo salen de sus incidencias y deben ser unicos
    filas_riesgo = []
    for cod in sorted(riesgos, key=lambda k: [int(x) if x.isdigit() else x for x in k.split("-")]):
        attrs = {}
        for campo in ("categoria", "area", "responsable", "impacto", "urgencia"):
            valores = {i[campo] for i in riesgos[cod]}
            if len(valores) != 1:
                error(f"{cod}: el campo {campo} varia entre sus incidencias: {valores}")
            attrs[campo] = valores.pop()
        filas_riesgo.append((cod, attrs))

    # ---------- SQL ----------
    L = []
    w = L.append
    w("-- Sistema de gestion de incidencias de TI - Crehana (trabajo academico, datos supuestos)")
    w(f"-- Generado por scripts/importar_excel.py desde: {ruta_excel.name}")
    w(f"-- Fecha de generacion: {datetime.now():%Y-%m-%d %H:%M}")
    w("-- Importar desde phpMyAdmin con la base ya seleccionada (no crea la base ni usa USE).")
    w("")
    w("SET NAMES utf8mb4;")
    w("SET FOREIGN_KEY_CHECKS = 0;")
    w("")
    for t in ("incidencias", "matriz_niveles", "escalas", "niveles", "riesgos", "usuarios"):
        w(f"DROP TABLE IF EXISTS `{t}`;")
    w("")
    opts = "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    w(f"""CREATE TABLE `usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario` VARCHAR(50) NOT NULL,
  `nombre` VARCHAR(100) NOT NULL,
  `rol` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_usuario` (`usuario`)
) {opts};

CREATE TABLE `niveles` (
  `nivel` VARCHAR(20) NOT NULL,
  `orden` TINYINT UNSIGNED NOT NULL,
  `color_fondo` CHAR(7) NOT NULL,
  `color_texto` CHAR(7) NOT NULL,
  `descripcion` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`nivel`)
) {opts};

CREATE TABLE `escalas` (
  `tipo` VARCHAR(10) NOT NULL,
  `valor` TINYINT UNSIGNED NOT NULL,
  `etiqueta` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`tipo`, `valor`),
  UNIQUE KEY `uq_escalas_etiqueta` (`tipo`, `etiqueta`)
) {opts};

CREATE TABLE `matriz_niveles` (
  `urgencia_valor` TINYINT UNSIGNED NOT NULL,
  `impacto_valor` TINYINT UNSIGNED NOT NULL,
  `nivel` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`urgencia_valor`, `impacto_valor`),
  KEY `idx_matriz_nivel` (`nivel`),
  CONSTRAINT `fk_matriz_nivel` FOREIGN KEY (`nivel`) REFERENCES `niveles` (`nivel`)
    ON UPDATE CASCADE
) {opts};

CREATE TABLE `riesgos` (
  `codigo` VARCHAR(10) NOT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `area` VARCHAR(150) NOT NULL,
  `responsable` VARCHAR(100) NOT NULL,
  `impacto` TINYINT UNSIGNED NOT NULL,
  `urgencia` TINYINT UNSIGNED NOT NULL,
  `perdida_bruta` DECIMAL(12,2) NULL DEFAULT NULL,
  `perdida_neta` DECIMAL(12,2) NULL DEFAULT NULL,
  `frecuencia` DECIMAL(6,2) NULL DEFAULT NULL,
  `mitigacion` DECIMAL(12,2) NULL DEFAULT NULL,
  `medida` TEXT NULL,
  PRIMARY KEY (`codigo`)
) {opts};

CREATE TABLE `incidencias` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(15) NOT NULL,
  `riesgo_codigo` VARCHAR(10) NOT NULL,
  `usuario_reporta` VARCHAR(100) NOT NULL,
  `area` VARCHAR(150) NOT NULL,
  `fecha_incidencia` DATETIME NOT NULL,
  `sintomas` TEXT NOT NULL,
  `incidencia` VARCHAR(200) NOT NULL,
  `impacto` TINYINT UNSIGNED NOT NULL,
  `urgencia` TINYINT UNSIGNED NOT NULL,
  `categoria` VARCHAR(100) NOT NULL,
  `responsable` VARCHAR(100) NOT NULL,
  `fecha_resolucion` DATETIME NULL DEFAULT NULL,
  `actividad_resolucion` TEXT NULL,
  `fecha_cierre` DATETIME NULL DEFAULT NULL,
  `duracion` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Minutos entre la incidencia y el cierre',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_incidencias_codigo` (`codigo`),
  KEY `idx_incidencias_fecha` (`fecha_incidencia`),
  KEY `idx_incidencias_riesgo` (`riesgo_codigo`),
  CONSTRAINT `fk_incidencias_riesgo` FOREIGN KEY (`riesgo_codigo`) REFERENCES `riesgos` (`codigo`)
    ON UPDATE CASCADE
) {opts};
""")

    def insert(tabla, columnas, registros):
        w(f"INSERT INTO `{tabla}` ({', '.join('`' + c + '`' for c in columnas)}) VALUES")
        w(",\n".join("  (" + ", ".join(sql_val(v) for v in reg) + ")" for reg in registros) + ";")
        w("")

    insert("usuarios", ["usuario", "nombre", "rol", "password_hash", "activo"],
           [(u, n, r, h, 1) for u, n, r, h in USUARIOS])
    insert("niveles", ["nivel", "orden", "color_fondo", "color_texto", "descripcion"],
           [(n, ORDEN_NIVELES.index(n) + 1 if n in ORDEN_NIVELES else 9,
             colores_nivel[n], color_texto(colores_nivel[n]), descripciones[n])
            for n in sorted(colores_nivel, key=lambda x: ORDEN_NIVELES.index(x) if x in ORDEN_NIVELES else 9)])
    insert("escalas", ["tipo", "valor", "etiqueta"],
           [("impacto", n, e) for n, e in enumerate(imp, 1)] + [("urgencia", n, e) for n, e in enumerate(urg, 1)])
    insert("matriz_niveles", ["urgencia_valor", "impacto_valor", "nivel"],
           [(u, i, niveles[(u, i)]) for (u, i) in sorted(niveles)])
    insert("riesgos", ["codigo", "nombre", "area", "responsable", "impacto", "urgencia"],
           [(cod, a["categoria"], a["area"], a["responsable"], a["impacto"], a["urgencia"]) for cod, a in filas_riesgo])
    cols = ["codigo", "riesgo_codigo", "usuario_reporta", "area", "fecha_incidencia", "sintomas", "incidencia",
            "impacto", "urgencia", "categoria", "responsable", "fecha_resolucion", "actividad_resolucion",
            "fecha_cierre", "duracion"]
    insert("incidencias", cols, [tuple(i[c] for c in cols) for i in incidencias])
    w("SET FOREIGN_KEY_CHECKS = 1;")

    ruta_sql.parent.mkdir(parents=True, exist_ok=True)
    ruta_sql.write_text("\n".join(L) + "\n", encoding="utf-8", newline="\n")

    conteo = defaultdict(int)
    for i in incidencias:
        conteo[niveles[(i["urgencia"], i["impacto"])]] += 1
    print(f"SQL generado: {ruta_sql}")
    print(f"  usuarios={len(USUARIOS)} niveles={len(colores_nivel)} escalas={len(imp) + len(urg)} "
          f"matriz_niveles={len(niveles)} riesgos={len(filas_riesgo)} incidencias={len(incidencias)}")
    print("  por nivel: " + ", ".join(f"{n}={conteo[n]}" for n in ORDEN_NIVELES if conteo[n]))


if __name__ == "__main__":
    main()
