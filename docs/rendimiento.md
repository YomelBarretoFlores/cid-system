# Rendimiento del sistema

Cuánto demora cada pantalla con varios años de datos, qué conviene corregir y cómo repetir la medición.

## Cómo se mide

- **Base:** `ciln_rendimiento`, local y aparte. Tiene 10 500 estudiantes ficticios y 60 meses de historia: 42 000 matrículas, 52 000 pagos, 328 000 asistencias, 241 000 notas y 762 000 registros de auditoría.
- **Condiciones:** sin modo de depuración, con configuración, rutas y vistas en caché. Un proceso por pantalla, una pasada de calentamiento y tres medidas; se informa la mediana.
- **Alcance:** es el tiempo del sistema en una computadora de desarrollo, con un solo usuario. No incluye la red ni el navegador, y el servidor real puede ser más lento.

```bash
docker exec ciln-pgsql-1 createdb -U ciln ciln_rendimiento
export DB_PORT=5434 DB_DATABASE=ciln_rendimiento
php artisan migrate --force && php artisan db:seed --force
docker exec -i ciln-pgsql-1 psql -q -U ciln -d ciln_rendimiento < tests/Rendimiento/volumen.sql
tests/Rendimiento/medir.sh                      # todo
tests/Rendimiento/medir.sh --solo="pagos"       # una sección
tests/Rendimiento/medir.sh --explicar           # con el plan de las consultas lentas
```

El cargador solo acepta una base con ese nombre. Si una pantalla responde con error, la medición termina con falla en lugar de contarla como rápida. Las pantallas medidas están en `tests/Rendimiento/casos.php`.

## Metas

| Tipo | Meta |
|---|---|
| Pantallas y listados | 500 ms |
| Búsquedas | 200 ms |
| Reportes y tablero | 2 s |
| PDF y Excel largos | 5 s |

Además, el número de consultas no debe crecer con las filas o los grupos.

## Resultado (25/12/2026)

| Pantalla | Antes | Después | Consultas | Memoria |
|---|---|---|---|---|
| Rep. recaudación: PDF de tres meses (unas 2700 filas) | — | 7,8 s | — | 58 MB |
| Rep. recaudación: PDF | 4,7 s | 2,1 s | 47 → 47 | 264 → 49 MB |
| Rep. matriculados: PDF | 3,4 s | 2,0 s | 34 → 34 | 187 → 43 MB |
| Rep. asistencia: PDF | 3,7 s | 2,6 s | 695 → 55 | 180 → 43 MB |
| Docente: mis grupos | 710 ms | 153 ms | 899 → 45 | 5 → 5 MB |
| Pagos: buscar | 227 ms | 69 ms | 11 → 11 | 2 → 2 MB |
| Trámites: buscar | 190 ms | 36 ms | 9 → 9 | 1 → 1 MB |
| Matrículas: buscar | 106 ms | 35 ms | 17 → 17 | 2 → 2 MB |
| Personas: buscar | 91 ms | 22 ms | 9 → 9 | 1 → 1 MB |
| Control de clases: abrir | 491 ms | 69 ms | 31 → 37 | 28 → 2 MB |
| Rep. asistencia: abrir | 317 ms | 176 ms | 354 → 34 | 2 → 6 MB |
| Rep. notas: abrir | 179 ms | 51 ms | 188 → 25 | 2 → 2 MB |
| Rep. administrativo: abrir | 200 ms | 67 ms | 191 → 28 | 2 → 2 MB |
| Rep. estadístico: abrir | 184 ms | 46 ms | 189 → 26 | 2 → 2 MB |
| Rep. mensual: abrir | 181 ms | 45 ms | 189 → 26 | 2 → 2 MB |
| Rep. financiero: abrir | 231 ms | 98 ms | 194 → 31 | 6 → 5 MB |

Los demás casos medidos ya cumplían su meta y siguen igual.

| Causa | Corrección |
|---|---|
| El PDF se armaba entero en memoria | Las tablas largas se imprimen por tramos ([ADR 0005](adr/0005-dompdf-para-pdf.md)) |
| Una consulta por cada grupo | Una sola consulta para todos los grupos |
| Los códigos se comparaban sin tildes, lo más costoso de la búsqueda | Los códigos se comparan tal cual, sin distinguir mayúsculas |
| Ningún índice servía para buscar a una persona por nombre | Índice de trigramas (`pg_trgm`) y otro por documento |
| Control de clases leía todos los años | Abre con el periodo en curso y lee solo sus grupos |
| El navegador volvía a pedir estilos y fotos, sin comprimir | Caché de un año para los archivos cuya dirección cambia con su contenido, compresión y fotos WebP |

**Límite del PDF de recaudación.** Admite hasta 3000 operaciones, unos ocho segundos de trabajo. Antes, el de un año agotaba más de 1 GB y no llegaba a generarse. Si se supera el límite, el sistema pide un rango menor o el CSV, que no tiene ese tope.

**Sin cambios, por cumplir su meta:** matrícula del estudiante, tablero gerencial, orden de los listados, búsqueda de documentos y paginación de los reportes. La matrícula se midió con un solo usuario; el comportamiento con muchos a la vez requiere la prueba de carga autorizada por la DSTI.

Las consultas de más de medio segundo quedan en el registro del sistema como «Consulta lenta.», sin los valores buscados.

## Medición inicial (25/12/2026, versión `4a389d14`)

De más cerca de su meta, o por encima, a más holgado. «Repetida» es cuántas veces se ejecuta la misma consulta en una sola carga.

| Pantalla | Mediana | Peor caso | Meta | Consultas | Repetida | Memoria |
|---|---|---|---|---|---|---|
| Rep. recaudación: PDF del año | no termina | — | 5,0 s | — | — | más de 1 GB |
| Docente: mis grupos | 710 ms | 756 ms | 500 ms | 899 | 122 | 5 MB |
| Pagos: buscar | 227 ms | 230 ms | 200 ms | 11 | 2 | 2 MB |
| Control de clases: abrir | 491 ms | 499 ms | 500 ms | 31 | 2 | 28 MB |
| Trámites: buscar | 190 ms | 191 ms | 200 ms | 9 | 2 | 1 MB |
| Rep. recaudación: PDF | 4,7 s | 4,9 s | 5,0 s | 47 | 2 | 264 MB |
| Documentos: buscar | 162 ms | 162 ms | 200 ms | 7 | 2 | 1 MB |
| Rep. asistencia: PDF | 3,7 s | 3,7 s | 5,0 s | 695 | 162 | 180 MB |
| Rep. matriculados: PDF | 3,4 s | 3,5 s | 5,0 s | 34 | 3 | 187 MB |
| Usuarios: buscar | 129 ms | 131 ms | 200 ms | 8 | 2 | 1 MB |
| Rep. asistencia: página 2 | 311 ms | 333 ms | 500 ms | 351 | 81 | 2 MB |
| Matrículas: buscar | 106 ms | 109 ms | 200 ms | 17 | 2 | 2 MB |
| Habilitaciones: buscar | 95 ms | 96 ms | 200 ms | 12 | 2 | 1 MB |
| Personas: buscar | 91 ms | 92 ms | 200 ms | 9 | 2 | 1 MB |
| Rep. financiero: página 2 | 219 ms | 222 ms | 500 ms | 191 | 41 | 5 MB |
| Rep. financiero: PDF | 2,1 s | 2,1 s | 5,0 s | 377 | 82 | 87 MB |
| Rep. recaudación: año completo | 814 ms | 828 ms | 2,0 s | 27 | 2 | 63 MB |
| Rep. administrativo: página 2 | 186 ms | 187 ms | 500 ms | 188 | 41 | 1 MB |
| Rep. mensual: página 2 | 172 ms | 173 ms | 500 ms | 186 | 41 | 1 MB |
| Rep. estadístico: página 2 | 171 ms | 172 ms | 500 ms | 186 | 41 | 1 MB |
| Rep. notas: página 2 | 170 ms | 171 ms | 500 ms | 185 | 41 | 1 MB |
| Personas: buscar por DNI | 64 ms | 65 ms | 200 ms | 9 | 2 | 1 MB |
| Docentes: buscar | 54 ms | 55 ms | 200 ms | 6 | 2 | 1 MB |
| Actas: buscar | 48 ms | 48 ms | 200 ms | 7 | 2 | 1 MB |
| Rep. matriculados: página 2 | 109 ms | 112 ms | 500 ms | 20 | 2 | 5 MB |
| Rep. recaudación: página 2 | 108 ms | 110 ms | 500 ms | 27 | 2 | 7 MB |
| Grupos: buscar | 43 ms | 44 ms | 200 ms | 17 | 2 | 2 MB |
| Docente: asistencia | 89 ms | 90 ms | 500 ms | 123 | 14 | 1 MB |
| Estudiante: mis reportes | 82 ms | 93 ms | 500 ms | 104 | 6 | 1 MB |
| Rep. asistencia: abrir | 317 ms | 319 ms | 2,0 s | 354 | 81 | 2 MB |
| Estudiante: inicio | 72 ms | 77 ms | 500 ms | 87 | 5 | 1 MB |
| Estudiante: matricularse | 66 ms | 68 ms | 500 ms | 85 | 3 | 1 MB |
| Rep. administrativo: PDF | 613 ms | 620 ms | 5,0 s | 371 | 82 | 24 MB |
| Docente: notas | 58 ms | 60 ms | 500 ms | 67 | 6 | 1 MB |
| Rep. financiero: abrir | 231 ms | 233 ms | 2,0 s | 194 | 41 | 6 MB |
| Rep. estadístico: PDF | 561 ms | 566 ms | 5,0 s | 367 | 82 | 25 MB |
| Grupos: abrir | 52 ms | 59 ms | 500 ms | 20 | 1 | 3 MB |
| Estudiante: actualización de 15 s | 51 ms | 51 ms | 500 ms | 65 | 3 | 0 MB |
| Rep. notas: PDF | 507 ms | 529 ms | 5,0 s | 364 | 82 | 18 MB |
| Matrículas: abrir | 50 ms | 54 ms | 500 ms | 20 | 1 | 2 MB |
| Auditoría: abrir | 50 ms | 51 ms | 500 ms | 10 | 1 | 3 MB |
| Rep. administrativo: abrir | 200 ms | 204 ms | 2,0 s | 191 | 41 | 2 MB |
| Pagos: abrir | 49 ms | 51 ms | 500 ms | 13 | 1 | 2 MB |
| Rep. estadístico: abrir | 184 ms | 187 ms | 2,0 s | 189 | 41 | 2 MB |
| Rep. mensual: abrir | 181 ms | 184 ms | 2,0 s | 189 | 41 | 2 MB |
| Rep. notas: abrir | 179 ms | 188 ms | 2,0 s | 188 | 41 | 2 MB |
| Rep. mensual: PDF | 447 ms | 462 ms | 5,0 s | 367 | 82 | 20 MB |
| Personas: ver ficha | 43 ms | 43 ms | 500 ms | 17 | 6 | 2 MB |
| Docentes: abrir | 42 ms | 43 ms | 500 ms | 16 | 1 | 2 MB |
| Portada pública | 41 ms | 41 ms | 500 ms | 23 | 2 | 2 MB |
| Docente: actas | 41 ms | 43 ms | 500 ms | 22 | 4 | 3 MB |
| Auditoría: página 50 | 41 ms | 42 ms | 500 ms | 8 | 2 | 2 MB |
| Personas: abrir | 38 ms | 38 ms | 500 ms | 11 | 1 | 2 MB |
| Actas pendientes | 38 ms | 44 ms | 500 ms | 16 | 2 | 1 MB |
| Estudiante: mis trámites | 36 ms | 37 ms | 500 ms | 39 | 3 | 1 MB |
| Documentos: abrir | 36 ms | 39 ms | 500 ms | 9 | 1 | 2 MB |
| Estudiante: mis matrículas | 35 ms | 35 ms | 500 ms | 39 | 3 | 1 MB |
| Actas: abrir | 35 ms | 36 ms | 500 ms | 9 | 1 | 2 MB |
| Trámites: abrir | 34 ms | 35 ms | 500 ms | 11 | 1 | 2 MB |
| Rep. carga docente: página 2 | 34 ms | 36 ms | 500 ms | 21 | 2 | 1 MB |
| Estudiante: mis pagos | 33 ms | 34 ms | 500 ms | 33 | 3 | 1 MB |
| Habilitaciones: abrir | 33 ms | 35 ms | 500 ms | 14 | 1 | 2 MB |
| Rep. matriculados: abrir | 125 ms | 125 ms | 2,0 s | 23 | 2 | 5 MB |
| Rep. matriculados: Excel | 311 ms | 312 ms | 5,0 s | 34 | 3 | 22 MB |
| Rep. recaudación: abrir | 123 ms | 126 ms | 2,0 s | 29 | 1 | 8 MB |
| Usuarios: abrir | 29 ms | 29 ms | 500 ms | 10 | 1 | 1 MB |
| Rep. carga docente: PDF | 263 ms | 270 ms | 5,0 s | 36 | 3 | 18 MB |
| Acta final PDF | 235 ms | 238 ms | 5,0 s | 8 | 1 | 29 MB |
| Rep. recaudación: CSV del mes | 201 ms | 207 ms | 5,0 s | 47 | 2 | 8 MB |
| Expediente de horas | 79 ms | 80 ms | 2,0 s | 22 | 1 | 2 MB |
| Estudiante: ficha PDF | 170 ms | 175 ms | 5,0 s | 37 | 2 | 17 MB |
| Tablero gerencial | 68 ms | 70 ms | 2,0 s | 32 | 7 | 2 MB |
| Constancia de notas PDF | 148 ms | 148 ms | 5,0 s | 7 | 1 | 22 MB |
| Rep. carga docente: abrir | 49 ms | 53 ms | 2,0 s | 24 | 2 | 2 MB |
