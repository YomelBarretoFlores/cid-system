# Rendimiento y optimización

Objetivo: medir con volumen, corregir solo lo lento y dejar pruebas que lo cuiden. Rama `feat/rendimiento` (sobre `feat/examenes-programados`). Entrega: `ask-on-risk`. Pruebas: `TRUSTED_PROXIES= vendor/bin/pest --parallel --processes=5`.

## Specs
- **S1** Medir primero: base local aparte `ciln_rendimiento`, 10 000 personas y 5 años de historia, comando de medición y tabla «antes» en `docs/rendimiento.md`. Detenerse y mostrarla antes de cambiar el sistema.
- **S2** No cambian reglas, montos, notas ni resultados. Sin librerías nuevas ni Redis. Producción no se toca.
- **S3** Metas: pantallas y listados 500 ms, búsquedas 200 ms, reportes y tablero 2 s, PDF y Excel largos 5 s. Las consultas no crecen con las filas o grupos. Lo que ya cumple no se toca.
- **S4** Índices: búsqueda de persona por nombre (`pg_trgm`) y documento; listados solo donde `EXPLAIN` demuestre mejora. Migraciones reversibles.
- **S5** Matrícula: oferta y pagos una sola vez por carga; la actualización de 15 s refresca solo las vacantes. La validación final con bloqueo no se toca.
- **S6** Control de clases con periodo actual y paginación; reportes sin una consulta por grupo; recaudación filtrada en la consulta; paginar o buscar no regenera el reporte; exportar siempre recalcula y se muestra la hora.
- **S7** Tablero, PDF y Excel solo si S1 lo justifica.
- **S8** `.htaccess` con caché de `public/build` y compresión dentro de `IfModule`; fotos de portada en WebP conservando los originales.
- **S9** Pruebas de número de consultas por pantalla corregida, tabla «después» y registro de consultas de más de 500 ms sin valores.
- **S10** Servidor real: solo lectura y con autorización aparte.

## Tasks
- [x] T1 (S1) Cargador, medición y tabla «antes» · inline · `docs/rendimiento.md`
- [x] T2 (S4) Búsquedas e índices de persona · inline, revisión independiente (ítem 1)
- [-] T3 (S5) Matrícula · descartada: cumple su meta (S3)
- [x] T4 (S6) Control de clases y reportes · inline
- [x] T5 (S7) PDF por tramos (`c8709b30`); tablero y Excel cumplen
- [x] T6 (S8) Entrega al navegador · inline
- [x] T7 (S9) Cierre · inline
- [ ] T8 (S10) Servidor · bloqueada hasta autorización

## Log
- **L1** (2026-12-25) «Arma el plan completo sobre el rendimiento y optimización del sistema. Sigue las buenas prácticas, etc. Como dije, esto quiero porque me parece que hay secciones lentas y que se pueden mejorar, pero como digo "me parece", no estoy seguro. /plan». Plan aprobado por el usuario el mismo día.
- **2026-12-25 · T1** Volumen cargado en 44 s; 74 pantallas medidas (el escritorio del panel solo redirige al tablero y se quitó). Superan la meta: «Mis grupos» del docente (710 ms, 899 consultas) y buscar pagos (227 ms). Al límite: control de clases (491 ms), buscar trámites (190 ms). El PDF de recaudación del mes usa 264 MB y el del año agota 1 GB; con 256 MB no se genera el de matriculados (187 MB más la base). Una consulta repetida por grupo en los reportes de asistencia (x81) y en los que leen notas (x41). Matrícula (66 ms), tablero (68 ms) y el orden de los listados cumplen: T3, los índices de orden y el tablero salen del alcance según S3, salvo que el usuario decida otra cosa. Pendiente: decisión del usuario sobre el orden.
- **2026-12-25 · Revisión nativa** (riesgo alto, concedida): aprobada y reconocida; se corrigieron sus cinco observaciones sobre el medidor.
- **L2** (2026-12-25) «Sí, empieza.», a la propuesta: 1) PDF de recaudación, matriculados y asistencia sin agotar memoria; 2) «Mis grupos»; 3) búsqueda de pagos, trámites y documentos; 4) control de clases sin leer todos los años; 5) reportes sin consultas por grupo; 6) caché y compresión del navegador. Matrícula y tablero quedan como están. A GitHub, sin producción.
- **2026-12-25 · T2, T4–T7** Commits `c8709b30` (PDF), `080eb896` (grupos y reportes), `dbafd59c` (búsquedas), `1e87360e` (control de clases), `7d5dc9c1` (web), `ac55a08b` (consultas lentas). Suite 2995/2995. No se hizo: guardar el resultado de los reportes al paginar, filtrar recaudación en la consulta e índices de orden, porque ya cumplían (S3).
- **2026-12-25 · Revisión independiente** Resultados idénticos en 33 reportes y resúmenes, 55 búsquedas de persona y 14 filtros de clases no dictadas. Dos defectos corregidos: la búsqueda de documentos por nombre perdía letras como «ç» (se volvió a la anterior y se retiraron sus índices) y una fila con celdas unidas al inicio de un tramo desalineaba las columnas. Cambio visible menor: el filtro «Grupo» del control de clases va del periodo más reciente al más antiguo.
- **2026-12-25 · Revisión nativa** (riesgo medio, concedida): aprobada y reconocida. Se atendieron sus observaciones: tope de 3000 filas en el PDF de recaudación, tope de clases no dictadas solo sin filtros, búsqueda de códigos con el texto exacto, salida segura si un tramo no avanza y registro de consultas resumido. Suite 2998/2998.
