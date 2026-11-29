# Form and wording improvements found while testing from a clean database

Objective: fix the four defects the user found while following the setup guide, and the same kinds of defect elsewhere in the panel. Branch `feat/mejoras-de-formularios` (on top of `feat/docentes-locadores`). Delivery: one commit per task (`ask-on-risk`). Runner: Pest on PostgreSQL 18 (`php artisan test --compact`, `composer check`).

## Specs

- S1. New account email: a newly created staff user (and a portal account created at the office) receives "Restablece tu contraseña del CILN"; for a new account it should say something like "Crea tu contraseña".
- S2. Fee modal: Nivel and Programa mean "all" when empty, but the dropdown shows no "Todos los niveles" option ("Tienes razón en que confunde no ver «Todos los niveles» entre las opciones de la lista").
- S3. Evaluation system in force: the edit form lets the user change columns and grades, then rejects the save with «El sistema «Inglés Básico JA regular» ya está vigente; para cambiar componentes o notas, cierra su vigencia y crea uno nuevo.» The locked fields should be shown locked from the start.
- S4. Evaluation systems cannot be deleted ("no hay para eliminar, por qué?"); allow deleting one that was never used by a group or an acta.
- S5. "Sí, haz esas mejoras, y además, revisa que no haya esos mismos errores y se pueda mejorar en otras secciones."

## Tasks

- [x] T1 · S1 · New-account email wording · inline · RED observed (2 tests)
- [x] T2 · S2 · Explicit "all" option in the fee modal · inline · RED observed
- [x] T3 · S3 · Locked fields on an evaluation system in force (also explicit «Todos»/«No» options in its selects, audit item 7 and 17) · inline · RED observed
- [x] T4 · S4 · Delete an evaluation system never used · inline · RED observed
- [x] T5 · S5 · Same defects in other sections (audit by a read-only explorer, then fixes) · inline · f5057375, 875a47af, dfd197f3, 624724e5, 9d488583
- [x] T6 · all · Manual and close · inline · personal 1.11, estudiante 1.5

## Log

- L1 (2026-11-29) Request: "Sí, haz esas mejoras, y además, revisa que no haya esos mismos errores y se pueda mejorar en otras secciones." It answers the list: 1. asunto del correo de un usuario nuevo «Crea tu contraseña»; 2. opción explícita «Todos los niveles» y «Todos los programas» en las tarifas; 3. mostrar bloqueados los campos que no se pueden cambiar en un sistema de evaluación vigente; 4. permitir eliminar un sistema de evaluación que nunca se usó.
- L2 Route: T5 audit delegated to one read-only explorer (mapping trigger: every Filament resource and notification); fixes inline.
- L3 Audit (explorer) found 19 items. Fixed: wording of resend/console/portal-account emails (creation email), password-saved message, first trámite email «Recibimos tu trámite»; explicit options in the evaluation-system selects and its «No» cycle option; whole evaluation system locked in force; Validar hidden for the registrant; default switches locked on programa, tipo de documento, tipo de vínculo; Desactivar hidden on own account; Eliminar hidden on a role in use; hourly-cost form min date and hidden end date when replacing; group capacity limits on the form; procedure-type helpers for «empty means all»; delete a signer not yet in office.
- L4 Not done (reported to the user): delete a planned period without groups (other tables may reference periods, unverified), delete a future year denomination (editable instead), aula capacity minimum, report filters (empty = all is the usual convention), inactive concept/program kept in a procedure type form (unverified).
- L5 Pre-existing flaky test fixed: EsquemaDelGrupoTest built the next cycle from a random number that could be 12 (5f1a16bf).
- L6 Native review: slice feat/docentes-locadores..HEAD (3 lenses) approved and acknowledged (review-e55a6f39ba92641c); full range main..HEAD including 366a6ed6 (4 lenses) approved and acknowledged (review-374eea2d413e4a87). No findings.
