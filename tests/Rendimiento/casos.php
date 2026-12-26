<?php

declare(strict_types=1);

// What is measured. `propiedad` marks an interaction: the component that owns it receives `cambios` and `llamadas`.

$admin = 'admin@ciln.test';
$estudiante = 'vol00295@ciln.test';
$docente = 'vol90001@ciln.test';
$conexion = new PDO('pgsql:host=127.0.0.1;port='.getenv('DB_PORT').';dbname=ciln_rendimiento', 'ciln', getenv('CLAVE_LOCAL') ?: 'secret');
$id = fn (string $sql): int => (int) $conexion->query($sql)->fetchColumn();
$grupo = $id("select id from aca_grupos where codigo = 'V01-59'");
$acta = $id("select a.id from cer_actas a where grupo_codigo = 'V01-58'");
$persona = $id("select id from per_personas where correo = 'vol00295@ciln.test'");
$texto = fn (string $sql): string => (string) $conexion->query($sql)->fetchColumn();
$personaUlid = $texto("select ulid from per_personas where id = {$persona}");
$matricula = $texto("select ulid from mat_matriculas where persona_id = {$persona} order by id desc limit 1");
$documento = $id("select id from cer_documentos where persona_id = {$persona} and tipo = 'constancia_notas'");

$listado = fn (string $nombre, string $ruta, string $busqueda = 'Quispe Depaz'): array => [
    ['nombre' => "{$nombre}: abrir", 'rol' => $admin, 'ruta' => $ruta],
    ['nombre' => "{$nombre}: buscar", 'rol' => $admin, 'ruta' => $ruta, 'propiedad' => 'tableSearch', 'cambios' => ['tableSearch' => $busqueda], 'meta' => 200],
];
$reporte = fn (string $nombre, string $ruta): array => [
    ['nombre' => "{$nombre}: abrir", 'rol' => $admin, 'ruta' => $ruta, 'meta' => 2000],
    ['nombre' => "{$nombre}: página 2", 'rol' => $admin, 'ruta' => $ruta, 'propiedad' => 'data', 'llamadas' => [['gotoPage', [2]]], 'meta' => 500],
    ['nombre' => "{$nombre}: PDF", 'rol' => $admin, 'ruta' => $ruta, 'propiedad' => 'data', 'llamadas' => [['mountAction', ['descargarPdf']]], 'meta' => 5000],
];

return [
    ['nombre' => 'Portada pública', 'ruta' => '/'],
    ['nombre' => 'Estudiante: inicio', 'rol' => $estudiante, 'ruta' => '/estudiante'],
    ['nombre' => 'Estudiante: matricularse', 'rol' => $estudiante, 'ruta' => '/estudiante/matricula'],
    ['nombre' => 'Estudiante: actualización de 15 s', 'rol' => $estudiante, 'ruta' => '/estudiante/matricula', 'propiedad' => 'grupo', 'llamadas' => [['$refresh']]],
    ['nombre' => 'Estudiante: mis matrículas', 'rol' => $estudiante, 'ruta' => '/estudiante/matriculas'],
    ['nombre' => 'Estudiante: mis pagos', 'rol' => $estudiante, 'ruta' => '/estudiante/pagos'],
    ['nombre' => 'Estudiante: mis reportes', 'rol' => $estudiante, 'ruta' => '/estudiante/reportes'],
    ['nombre' => 'Estudiante: mis trámites', 'rol' => $estudiante, 'ruta' => '/estudiante/tramites'],
    ['nombre' => 'Estudiante: ficha PDF', 'rol' => $estudiante, 'ruta' => "/estudiante/matriculas/{$matricula}/ficha", 'meta' => 5000],
    ['nombre' => 'Docente: mis grupos', 'rol' => $docente, 'ruta' => '/docente'],
    ['nombre' => 'Docente: actas', 'rol' => $docente, 'ruta' => '/docente/actas'],
    ['nombre' => 'Docente: asistencia', 'rol' => $docente, 'ruta' => "/docente/grupos/{$grupo}/asistencia"],
    ['nombre' => 'Docente: notas', 'rol' => $docente, 'ruta' => "/docente/grupos/{$grupo}/notas"],
    ['nombre' => 'Panel: escritorio', 'rol' => $admin, 'ruta' => '/admin'],
    ...$listado('Personas', '/admin/personas'),
    ['nombre' => 'Personas: buscar por DNI', 'rol' => $admin, 'ruta' => '/admin/personas', 'propiedad' => 'tableSearch', 'cambios' => ['tableSearch' => '20199'], 'meta' => 200],
    ['nombre' => 'Personas: ver ficha', 'rol' => $admin, 'ruta' => "/admin/personas/{$personaUlid}"],
    ...$listado('Matrículas', '/admin/matriculas'),
    ...$listado('Pagos', '/admin/pagos'),
    ...$listado('Grupos', '/admin/grupos', 'V01'),
    ...$listado('Docentes', '/admin/docentes'),
    ...$listado('Actas', '/admin/actas-finales', 'V01'),
    ...$listado('Documentos', '/admin/documentos'),
    ...$listado('Trámites', '/admin/tramites'),
    ...$listado('Habilitaciones', '/admin/ciclos-habilitados'),
    ...$listado('Usuarios', '/admin/usuarios', 'Demo'),
    ['nombre' => 'Auditoría: abrir', 'rol' => $admin, 'ruta' => '/admin/auditoria'],
    ['nombre' => 'Auditoría: página 50', 'rol' => $admin, 'ruta' => '/admin/auditoria', 'propiedad' => 'tableSearch', 'llamadas' => [['gotoPage', [50]]]],
    ['nombre' => 'Actas pendientes', 'rol' => $admin, 'ruta' => '/admin/actas-pendientes'],
    ['nombre' => 'Acta final PDF', 'rol' => $admin, 'ruta' => "/panel/actas-finales/{$acta}/pdf", 'meta' => 5000],
    ['nombre' => 'Constancia de notas PDF', 'rol' => $admin, 'ruta' => "/panel/documentos/{$documento}/pdf", 'meta' => 5000],
    ['nombre' => 'Control de clases: abrir', 'rol' => $admin, 'ruta' => '/admin/control-de-clases', 'meta' => 500],
    ['nombre' => 'Expediente de horas', 'rol' => $admin, 'ruta' => '/admin/expediente-de-horas', 'meta' => 2000],
    ['nombre' => 'Tablero gerencial', 'rol' => $admin, 'ruta' => '/admin/tablero-gerencial', 'meta' => 2000],
    ...$reporte('Rep. asistencia', '/admin/reportes/reporte-de-asistencia'),
    ...$reporte('Rep. notas', '/admin/reportes/reporte-de-notas'),
    ...$reporte('Rep. matriculados', '/admin/reportes/reporte-de-matriculados'),
    ...$reporte('Rep. administrativo', '/admin/reportes/reporte-administrativo'),
    ...$reporte('Rep. estadístico', '/admin/reportes/reporte-estadistico'),
    ...$reporte('Rep. mensual', '/admin/reportes/reporte-mensual'),
    ...$reporte('Rep. financiero', '/admin/reportes/reporte-financiero'),
    ...$reporte('Rep. carga docente', '/admin/reportes/reporte-de-carga-docente'),
    ...$reporte('Rep. recaudación', '/admin/reportes/reporte-de-recaudacion'),
    ['nombre' => 'Rep. recaudación: año completo', 'rol' => $admin, 'ruta' => '/admin/reportes/reporte-de-recaudacion', 'propiedad' => 'data', 'cambios' => ['data.desde' => date('Y-m-d', strtotime('-1 year'))], 'meta' => 2000],
    ['nombre' => 'Rep. recaudación: PDF del año', 'rol' => $admin, 'ruta' => '/admin/reportes/reporte-de-recaudacion', 'propiedad' => 'data', 'cambios' => ['data.desde' => date('Y-m-d', strtotime('-1 year'))], 'llamadas' => [['mountAction', ['descargarPdf']]], 'meta' => 5000],
    ['nombre' => 'Rep. recaudación: CSV del mes', 'rol' => $admin, 'ruta' => '/admin/reportes/reporte-de-recaudacion', 'propiedad' => 'data', 'llamadas' => [['mountAction', ['descargarCsv']]], 'meta' => 5000],
    ['nombre' => 'Rep. matriculados: Excel', 'rol' => $admin, 'ruta' => '/admin/reportes/reporte-de-matriculados', 'propiedad' => 'data', 'llamadas' => [['mountAction', ['descargarExcel']]], 'meta' => 5000],
];
