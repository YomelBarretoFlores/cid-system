-- Synthetic volume for the performance database: 10,500 students and 60 months of history on top of the demo seed.
-- Run it once, right after `migrate` and `db:seed`, only on a local database named ciln_rendimiento (docs/rendimiento.md).
\set ON_ERROR_STOP on
BEGIN;

DO $$ BEGIN
    IF current_database() <> 'ciln_rendimiento' THEN
        RAISE EXCEPTION 'This script only runs on ciln_rendimiento, not on %', current_database();
    END IF;
    IF EXISTS (SELECT 1 FROM users WHERE email LIKE 'vol%@ciln.test') THEN
        RAISE EXCEPTION 'The volume is already loaded';
    END IF;
END $$;

-- Row triggers would audit and check one row at a time; foreign keys and CHECK constraints stay on.
DO $$ DECLARE t text; BEGIN
    FOR t IN SELECT DISTINCT tgrelid::regclass::text FROM pg_trigger WHERE NOT tgisinternal LOOP
        EXECUTE format('ALTER TABLE %s DISABLE TRIGGER USER', t);
    END LOOP;
END $$;

CREATE FUNCTION pg_temp.azar(semilla text, n int) RETURNS int LANGUAGE sql IMMUTABLE AS
    $$ SELECT ((('x' || substr(md5(semilla), 1, 7))::bit(28)::int) % n) $$;
CREATE FUNCTION pg_temp.ulid(semilla text) RETURNS text LANGUAGE sql IMMUTABLE AS $$ SELECT '0' || substr(md5(semilla), 1, 25) $$;

-- Months: 0 is the oldest, 59 the current one and 60 the next one, open for enrollment.
CREATE TEMP TABLE v_mes AS
SELECT m, inicio, (inicio + interval '1 month - 1 day')::date AS fin
FROM (SELECT m, (date_trunc('month', now() AT TIME ZONE 'America/Lima') + (m - 59) * interval '1 month')::date AS inicio FROM generate_series(0, 60) m) x;

INSERT INTO aca_periodos (anio, numero, nombre, fecha_inicio, fecha_fin, matricula_inicio, matricula_fin, estado, tipo, created_at, updated_at)
SELECT extract(year FROM inicio), extract(month FROM inicio),
       (ARRAY['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Setiembre','Octubre','Noviembre','Diciembre'])[extract(month FROM inicio)::int] || ' ' || extract(year FROM inicio),
       inicio, fin, inicio - 14, inicio + 4, 'cerrado', 'mensual', inicio - 20, inicio - 20
FROM v_mes WHERE m < 59
ON CONFLICT (anio, numero, tipo) DO NOTHING;

CREATE TEMP TABLE v_periodo AS
SELECT v.m, p.id, p.nombre, p.fecha_inicio, p.fecha_fin, p.matricula_inicio, p.anio
FROM v_mes v JOIN aca_periodos p ON p.fecha_inicio = v.inicio AND p.tipo = 'mensual';
DO $$ BEGIN
    IF (SELECT count(*) FROM v_periodo) <> 61 THEN
        RAISE EXCEPTION 'The demo seed must be from this month: some of the 61 periods are missing';
    END IF;
END $$;

-- Students (p up to 10,500) and 35 teachers (p above 90,000).
CREATE TEMP TABLE v_persona AS
SELECT p,
    (ARRAY['Quispe','Huamán','Flores','Sánchez','Rodríguez','García','Rojas','Díaz','Torres','López','Gonzáles','Ramírez','Mendoza','Chávez','Espinoza','Vásquez','Castillo','Ramos','Núñez','Cruz','Fernández','Pérez','Gutiérrez','Martínez','Castro','Romero','Vega','Salazar','Silva','Morales','Ortiz','Aguilar','Medina','Reyes','Alvarado','Paredes','Guerrero','Cáceres','León','Maguiña'])[1 + pg_temp.azar('a' || p, 40)] AS paterno,
    (ARRAY['Depaz','Trejo','Cadillo','Osorio','Villanueva','Jamanca','Norabuena','Colonia','Tarazona','Milla','Henostroza','Robles','Solís','Granados','Cochachin','Mejía','Leyva','Obregón','Sotelo','Figueroa','Ángeles','Broncano','Macedo','Toledo','Rosales','Valverde','Tamara','Shuan','Caururo','Lliuya'])[1 + pg_temp.azar('b' || p, 30)] AS materno,
    (ARRAY['Ana','José','María','Luis','Rosa','Carlos','Lucía','Jorge','Elena','Miguel','Sofía','Pedro','Carmen','Andrés','Julia','Raúl','Diana','Hugo','Nélida','Iván'])[1 + pg_temp.azar('c' || p, 20)] || ' ' ||
    (ARRAY['Isabel','Antonio','Milagros','Alberto','Beatriz','Fernando','Patricia','Enrique','Verónica','César'])[1 + pg_temp.azar('d' || p, 10)] AS nombres,
    (ARRAY['estudiante_unasam','publico_general','egresado_unasam','docente_administrativo_unasam'])[1 + pg_temp.azar('e' || p, 4)] AS vinculo,
    current_timestamp - (pg_temp.azar('f' || p, 1700) || ' days')::interval AS alta
FROM (SELECT generate_series(1, 10500) p UNION ALL SELECT generate_series(90001, 90035)) x;

INSERT INTO users (name, email, email_verified_at, password, created_at, updated_at)
SELECT nombres || ' ' || paterno, 'vol' || lpad(p::text, 5, '0') || '@ciln.test', alta, (SELECT password FROM users ORDER BY id LIMIT 1), alta, alta FROM v_persona ORDER BY p;

INSERT INTO per_personas (ulid, user_id, tipo_documento, numero_documento, apellido_paterno, apellido_materno, nombres, fecha_nacimiento, correo, celular, tipo_vinculo, direccion, tratamiento_aceptado_en, habilitada_en, created_at, updated_at)
SELECT pg_temp.ulid('p' || p), u.id, 'dni', (20000000 + p * 37)::text, paterno, materno, nombres, '1985-01-01'::date + pg_temp.azar('g' || p, 8000), u.email, '9' || lpad(pg_temp.azar('h' || p, 100000000)::text, 8, '0'), vinculo, 'Jr. Ficticio ' || p, alta, alta, alta, alta
FROM v_persona JOIN users u ON u.email = 'vol' || lpad(p::text, 5, '0') || '@ciln.test' ORDER BY p
ON CONFLICT (tipo_documento, numero_documento) DO NOTHING;

ALTER TABLE v_persona ADD persona_id bigint, ADD documento text;
UPDATE v_persona v SET persona_id = p.id, documento = p.numero_documento FROM per_personas p WHERE p.ulid = pg_temp.ulid('p' || v.p);

INSERT INTO doc_docentes (ulid, persona_id, estado, condicion_laboral_id, grado_academico_id, created_at, updated_at)
SELECT pg_temp.ulid('d' || p), v.persona_id, 'activo', d.condicion_laboral_id, d.grado_academico_id, alta, alta
FROM v_persona v, (SELECT * FROM doc_docentes ORDER BY id LIMIT 1) d WHERE p > 90000 ORDER BY p;

-- 35 groups a month; each cohort of 20 students stays four months in one group slot.
CREATE TEMP TABLE v_grupo AS
SELECT per.m, s, per.id AS periodo_id, per.nombre AS periodo, per.fecha_inicio, per.fecha_fin, per.matricula_inicio,
    'V' || lpad(s::text, 2, '0') || '-' || per.m AS codigo, i.id AS idioma_id, i.nombre AS idioma, c.id AS ciclo_id, c.numero, c.nivel, c.nombre AS ciclo, c.horas_lectivas,
    least(per.m / 4, 14) AS bloque,
    CASE s % 3 WHEN 0 THEN ARRAY[1,3,5] WHEN 1 THEN ARRAY[2,4] ELSE ARRAY[6] END AS dias,
    make_time(7 + (s % 12), 0, 0) AS desde, make_time(7 + (s % 12), 0, 0) + CASE s % 3 WHEN 0 THEN interval '90 minutes' WHEN 1 THEN interval '2 hours' ELSE interval '4 hours' END AS hasta,
    d.id AS docente_id, dv.paterno || ' ' || dv.materno || ', ' || dv.nombres AS docente
FROM v_periodo per CROSS JOIN generate_series(1, 35) s
JOIN aca_idiomas i ON i.codigo = CASE WHEN s <= 20 THEN 'ING' WHEN s <= 26 THEN 'POR' WHEN s <= 30 THEN 'FRA' WHEN s <= 33 THEN 'ITA' ELSE 'QUE' END
JOIN aca_ciclos c ON c.idioma_id = i.id AND c.numero = CASE WHEN per.m = 60 THEN ((s + 14) % 3 * 4 + 4) % 12 + 1 ELSE (s + per.m / 4) % 3 * 4 + per.m % 4 + 1 END
JOIN v_persona dv ON dv.p = 90000 + s JOIN doc_docentes d ON d.persona_id = dv.persona_id;

INSERT INTO aca_grupos (ulid, periodo_id, ciclo_id, codigo, modalidad, enlace_virtual, cupo_maximo, cupo_minimo, matriculados, estado, programa_id, created_at, updated_at)
SELECT pg_temp.ulid('g' || codigo), periodo_id, ciclo_id, codigo, 'virtual', 'https://aula.example.test/' || codigo, 25, 5, CASE WHEN m = 60 THEN 10 ELSE 20 END, CASE WHEN m < 59 THEN 'cerrado' ELSE 'abierto' END,
       (SELECT id FROM aca_programas WHERE codigo = 'JA'), matricula_inicio - 5, matricula_inicio - 5
FROM v_grupo ORDER BY m, s;
ALTER TABLE v_grupo ADD id bigint;
UPDATE v_grupo v SET id = g.id FROM aca_grupos g WHERE g.ulid = pg_temp.ulid('g' || v.codigo);

INSERT INTO aca_horarios (grupo_id, dia_semana, hora_inicio, hora_fin, created_at, updated_at)
SELECT id, dia, desde, hasta, matricula_inicio, matricula_inicio FROM v_grupo, unnest(dias) dia ORDER BY id, dia;
INSERT INTO doc_cargas_academicas (grupo_id, docente_id, asignado_por, created_at, updated_at)
SELECT id, docente_id, 1, matricula_inicio, matricula_inicio FROM v_grupo ORDER BY id;

CREATE TEMP TABLE v_matricula AS
SELECT row_number() OVER (ORDER BY g.m, g.s, asiento) AS n, g.id AS grupo_id, g.m, v.p, v.persona_id, v.vinculo, v.documento, v.paterno || ' ' || v.materno || ', ' || v.nombres AS nombre,
       least(g.matricula_inicio + pg_temp.azar('mi' || g.id || '-' || asiento, 15), current_date) + make_interval(hours => 14, mins => pg_temp.azar('mm' || g.id || '-' || asiento, 480)) AS fecha,
       g.m < 60 AND pg_temp.azar('r' || g.id || '-' || asiento, 25) = 0 AS retirada
FROM v_grupo g CROSS JOIN generate_series(1, 20) asiento JOIN v_persona v ON v.p = (g.s - 1) * 300 + g.bloque * 20 + asiento
WHERE g.m < 60 OR asiento <= 10;

-- One validated enrollment payment per enrollment, plus unused, pending and rejected ones.
CREATE TEMP TABLE v_pago AS
SELECT 'm' || n AS clave, persona_id, vinculo, 'MAT-01' AS concepto, NULL::text AS nivel, fecha, 'validado' AS estado FROM v_matricula
UNION ALL
SELECT 'l' || p, persona_id, vinculo, 'MAT-01', NULL, current_timestamp - interval '2 days', 'validado' FROM v_persona WHERE p <= 10500 AND (p - 1) % 300 >= 280 AND (p - 1) % 20 >= 10
UNION ALL
SELECT 't' || p, persona_id, vinculo, 'CON-NOT', 'basico', alta + interval '20 days', 'validado' FROM v_persona WHERE p <= 8000
UNION ALL
SELECT 'x' || p, persona_id, vinculo, 'MAT-01', NULL, current_timestamp - (p % 20 || ' days')::interval, CASE WHEN p % 3 = 0 THEN 'pendiente' ELSE 'rechazado' END FROM v_persona WHERE p BETWEEN 9000 AND 9900;

INSERT INTO pag_pagos (ulid, persona_id, concepto_id, tarifa_id, monto, numero_operacion, fecha_pago, recibo_path, estado, registrado_por, validado_por, validado_en, motivo_rechazo, exige_boleta_original, boleta_original_verificada_por, boleta_original_verificada_en, medio_pago_id, created_at, updated_at)
SELECT pg_temp.ulid('$' || v.clave), v.persona_id, c.id, t.id, t.monto, upper('V' || v.clave), v.fecha::date, 'recibos/' || md5(v.clave) || '.pdf', v.estado, 2,
       CASE WHEN v.estado <> 'pendiente' THEN 1 END, CASE WHEN v.estado <> 'pendiente' THEN v.fecha + interval '3 hours' END, CASE WHEN v.estado = 'rechazado' THEN 'El número de operación no coincide.' END,
       true, CASE WHEN v.estado = 'validado' THEN 1 END, CASE WHEN v.estado = 'validado' THEN v.fecha + interval '3 hours' END, (SELECT medio_pago_id FROM pag_pagos ORDER BY id LIMIT 1), v.fecha, v.fecha
FROM v_pago v JOIN pag_conceptos c ON c.codigo = v.concepto
JOIN LATERAL (SELECT id, monto FROM pag_tarifas WHERE concepto_id = c.id AND tipo_vinculo = v.vinculo AND nivel IS NOT DISTINCT FROM v.nivel ORDER BY id LIMIT 1) t ON true
ORDER BY v.fecha;

INSERT INTO mat_matriculas (ulid, persona_id, grupo_id, condicion, estado, matriculado_en, retirado_en, pago_id, created_at, updated_at)
SELECT pg_temp.ulid('m' || v.n), v.persona_id, v.grupo_id, 'regular', CASE WHEN retirada THEN 'retirada' ELSE 'activa' END, fecha, CASE WHEN retirada THEN fecha + interval '12 days' END, p.id, fecha, fecha
FROM v_matricula v JOIN pag_pagos p ON p.ulid = pg_temp.ulid('$m' || v.n) ORDER BY v.n;
ALTER TABLE v_matricula ADD id bigint;
UPDATE v_matricula v SET id = m.id FROM mat_matriculas m WHERE m.ulid = pg_temp.ulid('m' || v.n);
UPDATE aca_grupos g SET matriculados = x.total FROM (SELECT grupo_id, count(*) FILTER (WHERE NOT retirada) AS total FROM v_matricula GROUP BY 1) x WHERE x.grupo_id = g.id;

INSERT INTO mat_movimientos (matricula_id, tipo, grupo_origen_id, motivo, autorizado_por, efectuado_en, created_at, updated_at)
SELECT id, 'retiro', grupo_id, 'Retiro por motivos de trabajo.', 1, fecha + interval '12 days', fecha + interval '12 days', fecha + interval '12 days' FROM v_matricula WHERE retirada;

-- Each student may enroll in the cycle after the last one taken.
INSERT INTO mat_habilitaciones (persona_id, idioma_id, ciclo_id, origen, actualizado_por, created_at, updated_at)
SELECT v.persona_id, g.idioma_id, c.id, 'aprobacion', 1, g.fecha_fin, g.fecha_fin
FROM (SELECT DISTINCT ON (persona_id) * FROM v_matricula WHERE m < 60 ORDER BY persona_id, m DESC) v JOIN v_grupo g ON g.id = v.grupo_id
JOIN aca_ciclos c ON c.idioma_id = g.idioma_id AND c.numero = g.numero % 12 + 1;

-- Classes on the scheduled days up to today; one in twenty was never recorded.
INSERT INTO doc_clases_dictadas (grupo_id, fecha, hora_inicio, hora_fin, docente_id, registrado_por, registro_posterior, tema, created_at, updated_at)
SELECT g.id, dia::date, g.desde, g.hasta, g.docente_id, 5, true, 'Unidad ' || extract(week FROM dia) || ': vocabulario y conversación.', dia + interval '1 day', dia + interval '1 day'
FROM v_grupo g CROSS JOIN LATERAL generate_series(g.fecha_inicio, least(g.fecha_fin, current_date - 1), interval '1 day') dia
WHERE extract(isodow FROM dia)::int = ANY (g.dias) AND pg_temp.azar('cl' || g.id || dia, 20) > 0 ORDER BY dia, g.id;

INSERT INTO doc_asistencias (clase_id, matricula_id, estado, created_at, updated_at)
SELECT c.id, v.id, CASE WHEN pg_temp.azar('as' || c.id || '-' || v.id, 100) < 88 THEN 'presente' ELSE 'falta' END, c.created_at, c.created_at
FROM doc_clases_dictadas c JOIN v_matricula v ON v.grupo_id = c.grupo_id AND NOT v.retirada ORDER BY c.id, v.id;

CREATE TEMP TABLE v_componente AS SELECT c.id, c.orden FROM aca_componentes_evaluacion c JOIN cer_actas a ON a.esquema_id = c.esquema_id AND a.id = (SELECT min(id) FROM cer_actas) WHERE c.tipo = 'ingresada';
INSERT INTO doc_notas_parciales (grupo_id, matricula_id, componente_id, nota, registrado_por, created_at, updated_at)
SELECT v.grupo_id, v.id, c.id, 8 + pg_temp.azar('n' || v.p || '-' || c.id || '-' || v.m, 13), 5, g.fecha_fin, g.fecha_fin
FROM v_matricula v JOIN v_grupo g ON g.id = v.grupo_id CROSS JOIN v_componente c WHERE NOT v.retirada AND (v.m < 59 OR (v.m = 59 AND c.orden <= 5)) ORDER BY v.id, c.id;

INSERT INTO cer_actas (grupo_id, periodo_id, estado, grupo_codigo, idioma, nivel, ciclo_numero, ciclo_nombre, horas_lectivas, periodo, docente_id, docente_nombre, esquema_id, esquema_nombre, nota_maxima, nota_minima_aprobatoria, componentes, validada_por, validada_en, firmas, created_at, updated_at)
SELECT g.id, g.periodo_id, 'cerrada', g.codigo, g.idioma, g.nivel, g.numero, g.ciclo, g.horas_lectivas, g.periodo, g.docente_id, g.docente, a.esquema_id, a.esquema_nombre, a.nota_maxima, a.nota_minima_aprobatoria, a.componentes, 5, g.fecha_fin + interval '2 days', '[]', g.fecha_fin, g.fecha_fin
FROM v_grupo g, (SELECT * FROM cer_actas ORDER BY id LIMIT 1) a WHERE g.m < 59 ORDER BY g.m, g.s;

INSERT INTO cer_notas_finales (acta_id, matricula_id, persona_id, estudiante_nombre, estudiante_documento, notas, promedio, estado_final, created_at, updated_at)
SELECT a.id, v.id, v.persona_id, v.nombre, 'DNI ' || v.documento, n.notas, n.promedio, CASE WHEN n.promedio >= 11 THEN 'aprobado' ELSE 'desaprobado' END, a.created_at, a.created_at
FROM v_matricula v JOIN cer_actas a ON a.grupo_id = v.grupo_id
JOIN (SELECT matricula_id, jsonb_object_agg(componente_id, nota::text) AS notas, round(avg(nota)) AS promedio FROM doc_notas_parciales GROUP BY 1) n ON n.matricula_id = v.id ORDER BY a.id, v.id;

-- Grade records for 8,000 students and level certificates for 2,000, with their finished procedures.
CREATE TEMP TABLE v_documento AS
SELECT v.p, v.persona_id, v.paterno || ' ' || v.materno || ', ' || v.nombres AS nombre, v.documento, u.idioma, u.nivel, t.tipo, v.alta + interval '25 days' AS fecha
FROM v_persona v JOIN LATERAL (SELECT g.idioma, g.nivel FROM v_matricula m JOIN v_grupo g ON g.id = m.grupo_id WHERE m.persona_id = v.persona_id LIMIT 1) u ON true
JOIN (VALUES ('constancia_notas', 8000), ('certificado_nivel', 2000)) t (tipo, tope) ON v.p <= t.tope;
INSERT INTO cer_documentos (codigo, tipo, persona_id, estudiante_nombre, estudiante_documento, idioma, nivel, horas_lectivas, nota_final, detalle, emitido_por, emitido_en, anio_numero, numero, created_at, updated_at)
SELECT 'CILN-' || upper(substr(md5(v.tipo || v.p), 1, 10)), v.tipo, v.persona_id, v.nombre, 'DNI ' || v.documento, v.idioma, v.nivel, CASE WHEN v.tipo = 'certificado_nivel' THEN 240 END, CASE WHEN v.tipo = 'certificado_nivel' THEN 14 END, d.detalle, 1, v.fecha, extract(year FROM v.fecha), 1000 + row_number() OVER (PARTITION BY v.tipo ORDER BY v.fecha), v.fecha, v.fecha
FROM v_documento v JOIN LATERAL (SELECT detalle FROM cer_documentos WHERE tipo = v.tipo ORDER BY id LIMIT 1) d ON true ORDER BY v.fecha;

INSERT INTO tra_tramites (codigo, persona_id, tipo_tramite_id, tipo_nombre, accion_final, tipo_concepto, concepto_id, etapas, etapa_actual, estado, datos, pago_id, documento_id, finalizado_en, created_at, updated_at)
SELECT 'TR-V-' || lpad(v.p::text, 6, '0'), v.persona_id, t.tipo_tramite_id, t.tipo_nombre, t.accion_final, t.tipo_concepto, t.concepto_id, t.etapas,
       CASE WHEN v.p <= 7600 THEN jsonb_array_length(t.etapas) - 1 ELSE 1 END, CASE WHEN v.p <= 7600 THEN 'finalizado' ELSE 'en_proceso' END,
       jsonb_build_object('nivel', v.nivel, 'idioma', v.idioma), pg.id, CASE WHEN v.p <= 7600 THEN d.id END, CASE WHEN v.p <= 7600 THEN v.fecha END, v.fecha - interval '5 days', v.fecha
FROM v_documento v JOIN cer_documentos d ON d.codigo = 'CILN-' || upper(substr(md5(v.tipo || v.p), 1, 10)) JOIN pag_pagos pg ON pg.ulid = pg_temp.ulid('$t' || v.p),
     (SELECT * FROM tra_tramites WHERE accion_final = 'constancia_notas' ORDER BY id LIMIT 1) t
WHERE v.tipo = 'constancia_notas' ORDER BY v.fecha;
INSERT INTO tra_movimientos (tramite_id, estado, etapa, etapa_nombre, actor_id, created_at)
SELECT t.id, CASE WHEN e = t.etapa_actual THEN t.estado WHEN e = 0 THEN 'pendiente_pago' ELSE 'en_proceso' END, e, t.etapas -> e ->> 'nombre', 1, t.created_at + e * interval '1 day'
FROM tra_tramites t CROSS JOIN LATERAL generate_series(0, t.etapa_actual) e WHERE t.codigo LIKE 'TR-V-%' ORDER BY t.id, e;

-- The audit rows the disabled triggers would have written.
DO $$ DECLARE t text; BEGIN
    FOREACH t IN ARRAY ARRAY['per_personas','aca_grupos','aca_horarios','doc_cargas_academicas','pag_pagos','mat_matriculas','doc_clases_dictadas','doc_asistencias','doc_notas_parciales','cer_actas','cer_notas_finales','cer_documentos','tra_tramites'] LOOP
        EXECUTE format('INSERT INTO aud_registros (tabla, registro_id, operacion, datos_nuevos, usuario_id, ip, ocurrido_en) SELECT %L, id, ''INSERT'', to_jsonb(x), 1 + (id %% 2), ''127.0.0.1'', coalesce(created_at, now()) FROM %I x ORDER BY created_at', t, t);
    END LOOP;
END $$;

DO $$ DECLARE t text; BEGIN
    FOR t IN SELECT DISTINCT tgrelid::regclass::text FROM pg_trigger WHERE NOT tgisinternal LOOP
        EXECUTE format('ALTER TABLE %s ENABLE TRIGGER USER', t);
    END LOOP;
END $$;
COMMIT;
VACUUM ANALYZE;
