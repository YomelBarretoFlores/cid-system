# Portal del estudiante con la estructura del SGA

Objective: rework the content of every student portal screen after the UNASAM SGA student portal; the sidebar stays.
Branch: `feat/portal-estudiante-sga` (from `feat/asistencia-docente`). Delivery: ask-on-risk. Tests: Pest 5 on PostgreSQL (`php artisan test --compact`), `composer check`.

## Specs

- S1 Reference: "Quiero que revises el SGA, ya inicié sesión https://sga.unasam.edu.pe/alumno/221.0406.021, copia casi la misma estructura, o lo que creas conveniente". The SGA screens reviewed: Perfil, Reportes (Todos), Asistencia (inasistencias), Horarios, Matrícula. Its personal data never goes into the repo.
- S2 Icons: "me gusta los íconos con sus fondos como de asistencia, horario, etc." Each document or report access shows a solid colour circle with a white icon, the title, and the detail as a small grey pill, each access with its own colour (teal, navy, purple, coral, orange, lime, pink), in light and dark themes.
- S3 Sidebar unchanged: "El sidebar de nuestro panel de estudiante está bien, lo que no me gusta es el contenido de cada pantalla".
- S4 Perfil like the SGA profile: avatar, full name, document; personal data as an icon list; state pills; the enrolment status box (centred headline, ficha and payments buttons, payment summary box, validation box); right column with Documentos (S2 icons) and Enlaces rápidos (coloured dots).
- S5 Reportes «Todos» like the SGA: info box, period select, the three columns of S2 accesses, and the Perfil / Editar datos boxes.
- S6 Asistencia like the SGA consolidated attendance: legend and definitions, then per course a table with weeks and sessions, a P (blue) / A (red) circle per session, «—» for classes still to come and ND for classes not taught, and the Clases efectivas (P, %, A, %) and Clases lectivas (P, %, A, %) totals. Resolves the pending item: an absence must be clearly different from a class to come.
- S7 Matrícula like the SGA enrolment page: status headline, requirement checklist with state icons, and side tiles with icons (period, cycle, payments, vacancies).
- S8 The remaining screens (Mis matrículas, Registro de pagos, Trámites, Clasificación, Modificar datos, Subir fotografía, Preferencias, Horario, Confirmar clases) follow the same SGA page pattern: breadcrumb, title, short description, plain tables with bold headers, pills for states, outlined buttons.
- S10 Trámites and Registro de pagos: "para los trámites se puede mejorar, pagos igual. Quiero que tomes referencias de cómo lo hacen otros sistemas populares, o en la web el cómo se hace para los trámites digitales y pagos. Me refiero a lo visual, creo que la lógica ya lo tenemos bien." Reference patterns (GOV.UK Design System, gob.pe, payment apps): a procedure catalogue with cost, time and requirements per procedure; a request list with the file number up front, a status chip and a step tracker; a detail with a movement timeline; a payment summary (paid, pending), receipts with the amount prominent and the channel shown, and a guided register flow with a confirmation panel. Presentation only.
- S9 "quiero que sea parecido, porque se ve bien el SGA". Assumption: behaviour, routes and permissions stay as they are; only presentation changes, plus the session-by-session attendance data S6 needs.

## Tasks

| ID | Specs | Route | Status | Commit |
|----|-------|-------|--------|--------|
| T1 | S2, S5 | inline | done | f793c1df |
| T2 | S4 | inline | done | f793c1df |
| T3 | S6 | inline | done | f793c1df (RED observed for the page tests; the data tests were written first but run only after the code) |
| T4 | S7 | inline | done | 67563a25 |
| T5 | S8 | inline | partial: Mis matrículas, Clasificación, Modificar datos, Foto, Preferencias, Horario and Confirmar clases already follow the SGA page pattern (breadcrumb, title, plain tables, pills); they get the new shared icons and tokens, no further rework | — |
| T7 | S10 | inline | done | 0ce5a5d9 |
| T6 | S9 docs (manual del estudiante 1.7) | inline | done | be9c2485 |

Route evidence: one presentation feature with sequential, dependent screens sharing components; no writer trigger.

## Log

- L1 (2026-11-30) User: "Bien, no seguiré con los pasos por el momento. Ahora lo que haremos es mejorar el panel de estudiante. Quiero que revises el SGA, ya inicié sesión https://sga.unasam.edu.pe/alumno/221.0406.021, copia casi la misma estructura, o lo que creas conveniente, por ejemplo me gusta los íconos con sus fondos como de asistencia, horario, etc. El sidebar de nuestro panel de estudiante está bien, lo que no me gusta es el contenido de cada pantalla, para eso te paso mi SGA de estudiante para que te guíes, quiero que sea parecido, porque se ve bien el SGA."
- L2 Evidence: `acceso-documento` ignores its `color` prop (every icon renders `bg-acento-claro`). The attendance data only lists taught classes plus counts, so S6 needs every scheduled session with its date.
- L3 (2026-11-30) User logged in locally as a student (Mendoza Torres) for browser checks.
- L4 (2026-11-30) User: "Sí, además, para los trámites se puede mejorar, pagos igual. Quiero que tomes referencias de cómo lo hacen otros sistemas populares, o en la web el cómo se hace para los trámites digitales y pagos. Me refiero a lo visual, creo que la lógica ya lo tenemos bien." Added S10 / T7.
- L5 Evidence: browser check on localhost as the student account (Perfil, Reportes, Asistencia, Avance de notas, Trámites, Registro de pagos, Matrícula). Focused suites green: Matricula 350, Tramites 238 + Pagos + Feature/Portal 698, Docencia attendance 7. References for S10: GOV.UK confirmation page / panel pattern (https://design-system.service.gov.uk/patterns/confirmation-pages), gob.pe mesa de partes digital (tracking by file number).
- L6 (2026-11-30) User: matrícula page showed «No puedes matricularte» with an active enrollment; fixed in be269784 (also account menu without duplicated Perfil/Preferencias, e-mail on one line). User: "agrega al panel de docente" profile (196ebee9); "Sí, aplica así": student portal link only for a teacher with student activity (b0c469b8, manual docente 1.9). SGA-style preferences dropped by the user ("Dejemos de lado las preferencias del tipo SGA").
- L7 (2026-11-30) User: "actualices todo y subas si ya todo está correcto y funcional". Closing the feature; publish by fast-forwarding main after composer check.
