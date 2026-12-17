<?php
// =====================================================
// SGAIR-08 - GENERACIÓN DE INFORME TÉCNICO PDF
// Obtiene la información directamente desde MySQL.
// =====================================================
require_once __DIR__ . '/../../config/database.php';

function obtenerRegistros(PDO $conexion, string $sql): array
{
    try {
        return $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Error al generar informe SGAIR-08: ' . $e->getMessage());
        return [];
    }
}

function totalRegistros(PDO $conexion, string $tabla): int
{
    $permitidas = ['activos', 'riesgos', 'controles', 'incidentes', 'usuarios', 'auditoria'];
    if (!in_array($tabla, $permitidas, true)) return 0;
    try { return (int)$conexion->query("SELECT COUNT(*) FROM `$tabla`")->fetchColumn(); }
    catch (PDOException $e) { error_log($e->getMessage()); return 0; }
}

$activos = obtenerRegistros($conexion, "
    SELECT a.id, a.nombre, c.nombre AS categoria, a.responsable,
           a.clasificacion, a.criticidad, a.estado
    FROM activos a LEFT JOIN categorias_activos c ON c.id = a.categoria_id
    ORDER BY a.id ASC
");

$riesgos = obtenerRegistros($conexion, "
    SELECT r.id, r.nombre, r.probabilidad, r.impacto, r.nivel,
           r.tratamiento, r.estado,
           GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ', ') AS activos
    FROM riesgos r
    LEFT JOIN activo_riesgo ar ON ar.riesgo_id = r.id
    LEFT JOIN activos a ON a.id = ar.activo_id
    GROUP BY r.id
    ORDER BY r.id ASC
");

$controles = obtenerRegistros($conexion, "
    SELECT c.id, c.codigo_nist, c.nombre, c.descripcion, c.estado,
           GROUP_CONCAT(DISTINCT r.nombre ORDER BY r.nombre SEPARATOR ', ') AS riesgos
    FROM controles c
    LEFT JOIN riesgo_control rc ON rc.control_id = c.id
    LEFT JOIN riesgos r ON r.id = rc.riesgo_id
    GROUP BY c.id
    ORDER BY c.id ASC
");

$incidentes = obtenerRegistros($conexion, "
    SELECT i.id, i.titulo, i.descripcion, i.severidad, i.estado,
           i.fecha_creacion, a.nombre AS activo, u.nombre AS responsable
    FROM incidentes i
    LEFT JOIN activos a ON a.id = i.activo_id
    LEFT JOIN usuarios u ON u.id = i.usuario_id
    ORDER BY i.fecha_creacion DESC, i.id DESC
");

$usuarios = obtenerRegistros($conexion, "
    SELECT u.id, u.nombre, u.correo, r.nombre AS rol, u.estado, u.fecha_creacion
    FROM usuarios u LEFT JOIN roles r ON r.id = u.rol_id
    ORDER BY u.id ASC
");

$auditoria = obtenerRegistros($conexion, "
    SELECT a.id, COALESCE(u.nombre, 'No identificado') AS usuario,
           a.accion, a.modulo, a.descripcion, a.fecha
    FROM auditoria a LEFT JOIN usuarios u ON u.id = a.usuario_id
    ORDER BY a.fecha DESC, a.id DESC
    LIMIT 500
");

$resumen = [
    'Activos' => totalRegistros($conexion, 'activos'),
    'Riesgos' => totalRegistros($conexion, 'riesgos'),
    'Controles' => totalRegistros($conexion, 'controles'),
    'Incidentes' => totalRegistros($conexion, 'incidentes'),
    'Usuarios' => totalRegistros($conexion, 'usuarios'),
    'Registros de auditoría' => totalRegistros($conexion, 'auditoria')
];

// -----------------------------------------------------
// Evidencias fotográficas: almacenamiento local seguro
// -----------------------------------------------------
$directorioEvidencias = __DIR__ . '/../../uploads/evidencias';
$archivoEvidencias = $directorioEvidencias . '/evidencias.json';
if (!is_dir($directorioEvidencias)) {
    mkdir($directorioEvidencias, 0755, true);
}
$evidencias = [];
if (is_file($archivoEvidencias)) {
    $contenidoEvidencias = json_decode((string)file_get_contents($archivoEvidencias), true);
    if (is_array($contenidoEvidencias)) $evidencias = $contenidoEvidencias;
}
$mensajeEvidencia = '';
$errorEvidencia = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subir_evidencia'])) {
    $tituloEvidencia = trim((string)($_POST['titulo_evidencia'] ?? ''));
    $descripcionEvidencia = trim((string)($_POST['descripcion_evidencia'] ?? ''));
    if ($tituloEvidencia === '') {
        $errorEvidencia = 'Debes indicar un título para la evidencia.';
    } elseif (!isset($_FILES['imagen_evidencia']) || $_FILES['imagen_evidencia']['error'] !== UPLOAD_ERR_OK) {
        $errorEvidencia = 'Selecciona una imagen válida para adjuntar.';
    } elseif ($_FILES['imagen_evidencia']['size'] > 5 * 1024 * 1024) {
        $errorEvidencia = 'La imagen supera el límite de 5 MB.';
    } else {
        $tmp = $_FILES['imagen_evidencia']['tmp_name'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        $extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensiones[$mime]) || @getimagesize($tmp) === false) {
            $errorEvidencia = 'Formato no permitido. Utiliza JPG, PNG o WEBP.';
        } else {
            $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $extensiones[$mime];
            if (move_uploaded_file($tmp, $directorioEvidencias . '/' . $nombreArchivo)) {
                $evidencias[] = [
                    'titulo' => mb_substr($tituloEvidencia, 0, 120),
                    'descripcion' => mb_substr($descripcionEvidencia, 0, 500),
                    'archivo' => $nombreArchivo,
                    'mime' => $mime,
                    'fecha' => date('d/m/Y H:i')
                ];
                file_put_contents($archivoEvidencias, json_encode($evidencias, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
                header('Location: index.php?evidencia=agregada');
                exit;
            } else {
                $errorEvidencia = 'No se pudo guardar la imagen. Revisa los permisos de la carpeta uploads.';
            }
        }
    }
}
if (isset($_GET['evidencia']) && $_GET['evidencia'] === 'agregada') {
    $mensajeEvidencia = 'Evidencia fotográfica agregada correctamente.';
}

$evidenciasPdf = [];
foreach ($evidencias as $evidencia) {
    $rutaImagen = $directorioEvidencias . '/' . basename((string)($evidencia['archivo'] ?? ''));
    if (is_file($rutaImagen) && filesize($rutaImagen) <= 5 * 1024 * 1024) {
        $evidenciasPdf[] = [
            'titulo' => $evidencia['titulo'] ?? 'Evidencia',
            'descripcion' => $evidencia['descripcion'] ?? '',
            'fecha' => $evidencia['fecha'] ?? '',
            'mime' => $evidencia['mime'] ?? 'image/jpeg',
            'data' => base64_encode((string)file_get_contents($rutaImagen))
        ];
    }
}


$datosInforme = [
    'titulo' => 'SGAIR-08 — Sistema de Gestión de Activos de Información y Riesgos',
    'subtitulo' => 'Informe técnico de gestión y seguridad de la información',
    'asignatura' => 'TI3062 — Evaluación 4 · Lista 08',
    'caso' => 'DCV Registros S.A. (caso de referencia académico)',
    'generado' => date('d/m/Y H:i:s'),
    'resumen' => $resumen,
    'activos' => $activos,
    'riesgos' => $riesgos,
    'controles' => $controles,
    'incidentes' => $incidentes,
    'usuarios' => $usuarios,
    'auditoria' => $auditoria
];


$pageTitle = 'Informe técnico PDF';
$currentPage = 'informes';
$extraCss = [];
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<main class="main-content">
    <section class="welcome">
        <div>
            <span class="eyebrow">DOCUMENTACIÓN DEL SISTEMA</span>
            <h2>Generación de informe técnico</h2>
            <p>El informe se construye con los registros disponibles actualmente en la base de datos.</p>
        </div>
        <div class="welcome-decoration"><i class="bi bi-file-earmark-pdf"></i></div>
    </section>

    <section class="section-heading">
        <div><h2>Contenido del informe</h2><p>Revisa los datos antes de generar el documento.</p></div>
        <span class="live-status"><span class="status-dot"></span> Datos consultados desde MySQL</span>
    </section>

    <section class="stats-grid">
        <?php foreach ($resumen as $etiqueta => $cantidad): ?>
            <article class="stat-card"><div class="stat-top"><span><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?></span><div class="stat-icon blue"><i class="bi bi-database"></i></div></div><strong><?= (int)$cantidad ?></strong><small>Registros disponibles</small></article>
        <?php endforeach; ?>
    </section>

    <section class="panel" style="margin-top:24px;padding:24px;">
        <h3>Secciones incluidas</h3>
        <ul style="line-height:2;margin:12px 0 20px;">
            <li>Identificación del proyecto y resumen de registros.</li>
            <li>Inventario de activos, clasificación y criticidad.</li>
            <li>Matriz de riesgos, evaluación y activos relacionados.</li>
            <li>Controles de seguridad, código NIST y riesgos asociados.</li>
            <li>Incidentes, severidad, estado y responsables.</li>
            <li>Usuarios y roles (sin contraseñas ni hashes).</li>
            <li>Registro de auditoría (hasta los últimos 500 eventos).</li>
            <li>Capturas automáticas de Dashboard y módulos principales.</li>
        </ul>
        <button type="button" class="btn-primary" id="generarPdf" style="border:0;cursor:pointer;padding:12px 20px;border-radius:8px;">
            <i class="bi bi-file-earmark-pdf"></i> Generar PDF
        </button>
        <p style="margin-top:12px;color:#64748b;font-size:13px;">Al generar el PDF, el sistema abrirá internamente cada módulo, capturará su pantalla y añadirá las imágenes como anexos. No necesitas subir fotografías manualmente.</p>
    </section>


</main>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
const informe = <?= json_encode($datosInforme, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
document.getElementById('generarPdf').addEventListener('click', async function () {
    const boton = this;
    const textoOriginal = boton.innerHTML;
    boton.disabled = true;
    boton.innerHTML = '<i class="bi bi-hourglass-split"></i> Capturando módulos y generando PDF...';
    try {
    if (!window.jspdf || !window.jspdf.jsPDF) {
        alert('No se pudo cargar el generador PDF. Comprueba tu conexión a Internet e inténtalo nuevamente.');
        return;
    }
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    const azul = [37, 99, 235];
    let y = 20;
    const margen = 14;
    const ancho = 269;
    const modulosCaptura = [
        { nombre: 'Dashboard', ruta: '../../index.php' },
        { nombre: 'Gestión de activos', ruta: '../activos/index.php' },
        { nombre: 'Gestión de riesgos', ruta: '../riesgos/index.php' },
        { nombre: 'Gestión de controles', ruta: '../controles/index.php' },
        { nombre: 'Gestión de incidentes', ruta: '../incidentes/index.php' },
        { nombre: 'Gestión de usuarios', ruta: '../usuarios/index.php' },
        { nombre: 'Auditoría del sistema', ruta: '../auditoria/index.php' }
    ];
    async function capturarModulo(modulo) {
        return new Promise((resolve, reject) => {
            const iframe = document.createElement('iframe');
            iframe.style.cssText = 'position:fixed;left:-12000px;top:0;width:1440px;height:1100px;border:0;background:#fff;';
            iframe.setAttribute('aria-hidden', 'true');
            const timeout = setTimeout(() => { iframe.remove(); reject(new Error('Tiempo agotado al capturar ' + modulo.nombre)); }, 25000);
            iframe.onload = async () => {
                try {
                    const win = iframe.contentWindow;
                    const body = iframe.contentDocument && iframe.contentDocument.body;
                    if (!body) throw new Error('No se pudo leer la pantalla de ' + modulo.nombre);
                    await new Promise(r => setTimeout(r, 900));
                    if (!window.html2canvas) throw new Error('No se cargó html2canvas');
                    const canvas = await window.html2canvas(body, {
                        backgroundColor: '#f4f6fa',
                        scale: 1,
                        useCORS: true,
                        logging: false,
                        windowWidth: 1440,
                        windowHeight: Math.max(900, body.scrollHeight),
                        height: Math.min(Math.max(body.scrollHeight, 900), 5000),
                        onclone: cloned => {
                            cloned.body.style.overflow = 'visible';
                        }
                    });
                    clearTimeout(timeout);
                    iframe.remove();
                    resolve(canvas.toDataURL('image/jpeg', 0.82));
                } catch (err) {
                    clearTimeout(timeout); iframe.remove(); reject(err);
                }
            };
            iframe.onerror = () => { clearTimeout(timeout); iframe.remove(); reject(new Error('No se pudo abrir ' + modulo.nombre)); };
            iframe.src = modulo.ruta;
            document.body.appendChild(iframe);
        });
    }
    const texto = (valor) => (valor === null || valor === undefined || valor === '') ? '—' : String(valor);
    function titulo(textoTitulo) {
        if (y > 180) { doc.addPage(); y = 18; }
        doc.setFont('helvetica', 'bold'); doc.setFontSize(13); doc.setTextColor(...azul);
        doc.text(textoTitulo, margen, y); y += 7;
    }
    function tabla(encabezados, filas) {
        doc.autoTable({ startY: y, head: [encabezados], body: filas.length ? filas : [['Sin registros disponibles']],
            theme: 'grid', margin: { left: margen, right: margen }, styles: { fontSize: 7, cellPadding: 2, overflow: 'linebreak' },
            headStyles: { fillColor: azul, textColor: 255 }, alternateRowStyles: { fillColor: [245, 247, 250] } });
        y = doc.lastAutoTable.finalY + 10;
    }
    doc.setFillColor(...azul); doc.rect(0, 0, 297, 42, 'F');
    doc.setTextColor(255); doc.setFont('helvetica', 'bold'); doc.setFontSize(22);
    doc.text('SGAIR-08', margen, 19);
    doc.setFontSize(12); doc.text('Informe técnico de gestión y seguridad de la información', margen, 29);
    doc.setFont('helvetica', 'normal'); doc.setFontSize(9);
    doc.text(informe.asignatura + ' | ' + informe.caso, margen, 36);
    y = 53; doc.setTextColor(40); doc.setFontSize(9);
    doc.text('Generado: ' + informe.generado, margen, y); y += 10;
    titulo('1. Resumen ejecutivo');
    const resumenEjecutivo = 'SGAIR-08 es una propuesta académica de gestión de activos de información y riesgos para el caso de referencia DCV Registros S.A. El sistema permite mantener inventario de activos, relacionar riesgos y controles, registrar incidentes, administrar usuarios y consultar eventos de auditoría. Este informe se genera con los registros disponibles en la base de datos al momento de su emisión.';
    doc.setFont('helvetica','normal'); doc.setFontSize(9); doc.setTextColor(55);
    const resumenLineas = doc.splitTextToSize(resumenEjecutivo, ancho);
    doc.text(resumenLineas, margen, y); y += resumenLineas.length * 4.5 + 7;

    titulo('2. Objetivo y alcance');
    const objetivo = 'Objetivo general: apoyar la identificación, clasificación y gestión de activos de información, riesgos y controles de seguridad mediante una aplicación centralizada.';
    const alcance = 'Alcance funcional: inventario y clasificación de activos; registro y asociación de riesgos; catálogo de controles con referencia NIST SP 800-53 Rev. 5; registro de incidentes; gestión de usuarios y roles; y consulta de auditoría. El alcance de infraestructura cloud y las medidas técnicas deben acreditarse con sus propias configuraciones y evidencias.';
    [objetivo, alcance].forEach(parrafo => {
        const lineas = doc.splitTextToSize(parrafo, ancho);
        doc.text(lineas, margen, y); y += lineas.length * 4.5 + 4;
    });

    titulo('3. Arquitectura cloud objetivo (diseño)');
    tabla(['Componente','Identificador','Dirección / segmento','Función prevista','Estado documental'], [
        ['Red virtual','VPC-08','10.08.0.0/16','Red aislada del proyecto','Diseño definido; despliegue por validar'],
        ['Subred pública','Pública-08','10.08.1.0/24','Alojar servidor web','Diseño definido; despliegue por validar'],
        ['Servidor web','web-08','EC2 en subred pública','Ejecutar aplicación PHP','Despliegue por validar'],
        ['Subred privada','Privada-08','10.08.2.0/24','Alojar base de datos','Diseño definido; despliegue por validar'],
        ['Servidor BD','bd-08','EC2 en subred privada','MySQL accesible desde web-08','Despliegue por validar']
    ]);
    doc.setFont('helvetica','normal'); doc.setFontSize(9); doc.setTextColor(55);
    const arquitecturaNota = 'Criterio de seguridad previsto: la instancia de base de datos no debe exponerse directamente a Internet; el acceso MySQL debe limitarse al servidor web mediante reglas de Security Group de mínimo privilegio. Esta descripción representa la arquitectura objetivo y no certifica que los recursos estén desplegados.';
    const arqLineas = doc.splitTextToSize(arquitecturaNota, ancho);
    doc.text(arqLineas, margen, y); y += arqLineas.length * 4.5 + 7;

    titulo('4. Lineamientos de seguridad y validación');
    tabla(['Área','Medida prevista','Evidencia necesaria','Estado en este informe'], [
        ['Identidad y acceso','Cuentas individuales, roles y mínimo privilegio','Pruebas de acceso por rol y configuración de cuentas','Por verificar'],
        ['Acceso remoto','SSH con claves ED25519; deshabilitar acceso root y contraseña','Configuración sshd y prueba de conexión','Por verificar'],
        ['Autenticación reforzada','MFA TOTP para cuentas administrativas','Captura de enrolamiento y prueba de segundo factor','Por verificar'],
        ['Cifrado en reposo','Volumen/archivo protegido con LUKS para respaldos','Estado de dispositivo cifrado y montaje','Por verificar'],
        ['Auditoría','Registro de eventos y revisión de logs','Registros auditd y eventos de aplicación','Parcial: módulo de auditoría disponible; operación por validar'],
        ['Continuidad','Respaldos periódicos y prueba de restauración','Log de respaldo y evidencia de restauración','Por verificar']
    ]);

    titulo('5. Resumen general de registros');
    tabla(['Indicador', 'Cantidad'], Object.entries(informe.resumen).map(([k,v]) => [k, String(v)]));
    titulo('6. Inventario de activos');
    tabla(['ID','Activo','Categoría','Responsable','Clasificación','Criticidad','Estado'], informe.activos.map(r => [r.id,r.nombre,r.categoria,r.responsable,r.clasificacion,r.criticidad,r.estado].map(texto)));
    titulo('7. Matriz de riesgos');
    tabla(['ID','Riesgo','Prob.','Impacto','Nivel','Tratamiento','Estado','Activos relacionados'], informe.riesgos.map(r => [r.id,r.nombre,r.probabilidad,r.impacto,r.nivel,r.tratamiento,r.estado,r.activos].map(texto)));
    titulo('8. Controles de seguridad y referencia NIST');
    tabla(['ID','Código NIST','Control','Descripción','Estado','Riesgos relacionados'], informe.controles.map(r => [r.id,r.codigo_nist,r.nombre,r.descripcion,r.estado,r.riesgos].map(texto)));
    titulo('9. Registro de incidentes');
    tabla(['ID','Incidente','Descripción','Activo','Responsable','Severidad','Estado','Fecha'], informe.incidentes.map(r => [r.id,r.titulo,r.descripcion,r.activo,r.responsable,r.severidad,r.estado,r.fecha_creacion].map(texto)));
    titulo('10. Usuarios y roles');
    tabla(['ID','Nombre','Correo','Rol','Estado','Fecha de creación'], informe.usuarios.map(r => [r.id,r.nombre,r.correo,r.rol,r.estado,r.fecha_creacion].map(texto)));
    titulo('11. Auditoría del sistema');
    tabla(['ID','Usuario','Acción','Módulo','Descripción','Fecha'], informe.auditoria.map(r => [r.id,r.usuario,r.accion,r.modulo,r.descripcion,r.fecha].map(texto)));
    if (y > 175) { doc.addPage(); y = 20; }
    titulo('12. Consideraciones, limitaciones y conclusiones');
    doc.setTextColor(60); doc.setFont('helvetica','normal'); doc.setFontSize(9);
    const nota = 'Este documento consolida los registros disponibles en SGAIR-08 y presenta la arquitectura cloud objetivo y los lineamientos de seguridad previstos. Los componentes marcados como por verificar no deben considerarse implementados. La evaluación final de seguridad requiere evidencias técnicas reales de AWS, sistema operativo, red, cifrado, autenticación, auditoría y restauración. Conclusión: la aplicación aporta una base para documentar activos, riesgos, controles e incidentes; el nivel de cumplimiento técnico debe determinarse después de ejecutar y registrar las pruebas correspondientes.';
    doc.text(doc.splitTextToSize(nota, ancho), margen, y);

    // Capturas automáticas de las pantallas principales del sistema.
    for (let i = 0; i < modulosCaptura.length; i++) {
        const modulo = modulosCaptura[i];
        boton.innerHTML = '<i class="bi bi-camera"></i> Capturando ' + (i + 1) + '/' + modulosCaptura.length + ': ' + modulo.nombre;
        try {
            const imagen = await capturarModulo(modulo);
            doc.addPage('a4', 'landscape');
            doc.setTextColor(...azul);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(15);
            doc.text('EVIDENCIA AUTOMÁTICA ' + (i + 1) + ' — ' + modulo.nombre, 14, 15);
            const props = doc.getImageProperties(imagen);
            const maxW = 269, maxH = 175;
            const escala = Math.min(maxW / props.width, maxH / props.height);
            const imgW = props.width * escala, imgH = props.height * escala;
            doc.addImage(imagen, 'JPEG', 14 + (maxW - imgW) / 2, 22, imgW, imgH);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(8);
            doc.setTextColor(100);
            doc.text('Captura generada automáticamente desde SGAIR-08 · ' + informe.generado, 14, 203);
        } catch (error) {
            console.error(error);
            doc.addPage('a4', 'landscape');
            doc.setTextColor(180, 30, 30);
            doc.setFontSize(12);
            doc.text('No se pudo capturar: ' + modulo.nombre, 14, 20);
            doc.setFontSize(9);
            doc.setTextColor(70);
            doc.text(String(error.message || error), 14, 29);
        }
    }

        const paginas = doc.getNumberOfPages();
    for (let p=1;p<=paginas;p++) { doc.setPage(p); doc.setFontSize(8); doc.setTextColor(120); doc.text('SGAIR-08 · TI3062 · Página '+p+' de '+paginas, 283, 202, {align:'right'}); }
    doc.save('SGAIR-08_Informe_Tecnico.pdf');
    } catch (error) {
        console.error(error);
        alert('No se pudo completar el informe: ' + (error.message || error));
    } finally {
        boton.disabled = false;
        boton.innerHTML = textoOriginal;
    }
});
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
