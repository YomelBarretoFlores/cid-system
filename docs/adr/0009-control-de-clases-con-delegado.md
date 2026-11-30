# ADR 0009: Control de clases con dos llamados y confirmación del delegado

- Estado: aceptado por el equipo (2026-10-31), a partir de la práctica del SGA descrita por el usuario. Las ventanas y las reglas abiertas figuran como supuestos en [`decisiones-pendientes.md`](../decisiones-pendientes.md) (#98 a #103).

## Contexto

En el SGA de la UNASAM el docente llama lista dos veces, al inicio y al final de la clase, y al final el estudiante delegado del curso valida esa asistencia con sus credenciales. El objetivo es que quede constancia de que el docente dictó la clase, no solo de qué estudiantes asistieron. El Anexo pide el llamado de asistencia durante las clases y el expediente de horas dictadas; el pago y los descuentos al docente son competencia de la DGF.

Hasta ahora el sistema guardaba un solo llamado por clase, que el docente podía registrar o corregir en cualquier momento del periodo. Eso prueba la asistencia de los estudiantes, pero no que la clase se dictó en su horario.

## Decisión

| Tema | Decisión |
|---|---|
| Dos llamados | Llamado de inicio desde 10 minutos antes del inicio hasta el fin de la clase (Presente o Ausente). Llamado de cierre desde 15 minutos antes del fin hasta 30 minutos después (Presente o Ausente), solo para quienes estuvieron presentes al inicio y solo después del primer llamado. Las ventanas son valores por defecto que el CILN cambia en «Parámetros del sistema» (`sis_parametros`, desde 2026-11-26) y se calculan en la hora de Lima |
| Asistencia efectiva | Ausente si el estudiante está ausente en el cierre (se retiró); si no, cuenta el estado del inicio |
| Tema de la sesión | El docente escribe el tema dictado; es obligatorio para tomar el llamado de cierre y en el registro posterior. La clase se enlaza con la semana del sílabo publicado que cubre su fecha, cuyo contenido se sugiere como tema. El delegado ve el tema al confirmar y puede observar la clase si no corresponde |
| Delegado | El docente designa al delegado del grupo entre sus estudiantes con matrícula activa (uno por grupo, se puede cambiar). Un delegado cuya matrícula deja de estar activa ya no es delegado |
| Confirmación | Al cerrar el segundo llamado la clase queda "por confirmar". El delegado responde desde su propio portal ("Sí, se dictó" o "No se dictó / observar", con comentario obligatorio), hasta 120 minutos después del fin y solo si estuvo presente en el cierre. Nadie escribe su contraseña en el equipo de otra persona ni se comparten credenciales |
| Estado calculado | "Sin confirmar" (venció el plazo sin respuesta) y "sin llamado de cierre" no se guardan: se calculan con la hora de la consulta, en PHP (`EstadoDeLaClase::de`) y en SQL para filtrar (`EstadoDeLaClase::filtrar`), con una prueba que exige que coincidan |
| Coordinación | Página "Control de clases" del panel, de solo lectura, con filtros por periodo, docente, grupo y estado. El expediente de horas muestra cuántas clases se confirmaron y cuántas no (observadas o sin confirmar) |

## Alternativas descartadas

- **El delegado escribe su contraseña en el equipo del docente**: reproduce el SGA, pero expone la credencial del estudiante a otra persona y no prueba nada que no pruebe su propia sesión.
- **Un código de un solo uso que el docente muestra en clase**: agrega un paso y no evita que el código se comparta fuera del aula.
- **Guardar "sin confirmar" con una tarea programada**: un estado guardado puede quedar desfasado si la tarea falla; calcularlo con la hora de la consulta siempre es exacto.

## Consecuencias

- Una clase pasada que no se registró en sus ventanas se registra después en un solo llamado y queda como "registro posterior"; nunca llega al delegado.
- Las clases guardadas antes de este cambio conservan su significado y se leen como "registro anterior" (registrada).
- Confirmadas y no confirmadas son informativas en el expediente de horas: no cambian las horas ni el monto. Los descuentos al docente por clases no dictadas se definirán más adelante y fuera del sistema, porque el Anexo deja la planilla a la DGF.
- Cambiar una ventana se hace en «Parámetros del sistema» (antes, editando `config/ciln.php`); las reglas, la página del docente, la del delegado y el filtro de coordinación leen los mismos valores.
- Nota (2026-11-17): el sílabo se retiró porque el CILN no lo usa. La clase ya no se enlaza con una semana del sílabo ni se sugiere su contenido: el docente escribe el tema dictado.

## Actualización (30/11/2026)

Se ajustan las reglas de los llamados para que sean justas con estudiantes y docentes y para evitar el registro masivo de asistencia a fin de mes. El texto de la decisión original no cambia; lo siguiente la modifica en los puntos indicados.

| Tema | Decisión | Reemplaza |
|---|---|---|
| Llamado de cierre con todos los estudiantes; vale el cierre | El llamado de cierre incluye a todos los estudiantes matriculados en la fecha de la clase. La asistencia final es la del cierre; si no hay cierre, la del inicio. Ausente al inicio y presente al cierre (llegó tarde) cuenta como presente; presente al inicio y ausente al cierre (se retiró) cuenta como falta | «Asistencia efectiva» y el cierre «solo para quienes estuvieron presentes al inicio» |
| Solo llamado de cierre | Si no se tomó el llamado de inicio y la ventana del cierre sigue abierta, el docente puede tomar solo el cierre, con todos los estudiantes; el delegado o el alterno lo confirma. La clase queda marcada como «sin llamado de inicio» | El cierre «solo después del primer llamado» |
| Alterno | El docente designa además un alterno (distinto del delegado, con matrícula activa). El alterno confirma solo cuando el delegado no estuvo presente en el llamado de cierre y el alterno sí; el sistema guarda quién confirmó | Confirmación «solo por el delegado» |
| Plazo del registro posterior | El registro posterior se permite hasta 48 horas después del fin de la clase, valor configurable en «Parámetros del sistema» (1 a 720 horas) que debe vencer después de que cierre el llamado de cierre. Con el plazo vigente, el registro posterior también completa una clase con solo llamado de inicio, sin delegado; lo que marca vale sobre el inicio | Registro posterior sin plazo y sin completar clases con solo inicio |
| Clases no dictadas | Una clase del horario sin registro y con el plazo vencido se muestra como «No dictada» al docente y a la coordinación. No suma horas y no cuenta en el porcentaje de asistencia del estudiante, que se calcula sobre las clases dictadas | Porcentaje sobre las clases programadas |

Motivos:

- **Equidad con el estudiante:** quien llega tarde no pierde la clase, y una clase que el docente no dictó no se convierte en falta del estudiante.
- **Equidad con el docente:** si el delegado falta al cierre, la clase no queda por confirmar; la confirma el alterno.
- **Orden en el registro:** el plazo de 48 horas evita que la asistencia de todo el mes se registre al final y acerca el registro a la fecha real de la clase.

Alternativas descartadas: dejar que valga el llamado de inicio cuando existe (penaliza al que llegó tarde y no distingue a quien se retiró antes); registro posterior sin plazo (permite el registro masivo a fin de mes); contar la clase no dictada como falta de todos los estudiantes (los perjudica por una causa ajena).
