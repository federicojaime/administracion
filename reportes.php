<?php
require_once 'config/database.php';
verificarSesion();

// Valores por defecto
$fecha_desde = $_GET['fecha_desde'] ?? date('Y-m-01');
$fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');
$tipo_reporte = $_GET['tipo_reporte'] ?? 'resumen';

$datos_reporte = [];
$error_reporte = '';

if ($_GET && isset($_GET['generar'])) {
    try {
        if ($tipo_reporte == 'resumen') {
            // Reporte resumen con totales por tipo
            $stmt = $conexion->prepare("
                SELECT 
                    'Recetas Médicas' as tipo,
                    COUNT(*) as cantidad,
                    'fas fa-prescription-bottle' as icono,
                    '#1e3a8a' as color
                FROM rec_receta 
                WHERE DATE(fechaemision) BETWEEN ? AND ?
                
                UNION ALL
                
                SELECT 
                    'Indicaciones Médicas' as tipo,
                    COUNT(*) as cantidad,
                    'fas fa-notes-medical' as icono,
                    '#10b981' as color
                FROM indic_cabecera 
                WHERE DATE(fechaemision) BETWEEN ? AND ?
                
                UNION ALL
                
                SELECT 
                    'Estudios Médicos' as tipo,
                    COUNT(*) as cantidad,
                    'fas fa-x-ray' as icono,
                    '#f59e0b' as color
                FROM est_receta 
                WHERE DATE(fechaemision) BETWEEN ? AND ?
                
                UNION ALL
                
                SELECT 
                    'Certificados Médicos' as tipo,
                    COUNT(*) as cantidad,
                    'fas fa-certificate' as icono,
                    '#8b5cf6' as color
                FROM cert_cabecera 
                WHERE DATE(fechaemision) BETWEEN ? AND ?
            ");
            $stmt->execute([$fecha_desde, $fecha_hasta, $fecha_desde, $fecha_hasta, $fecha_desde, $fecha_hasta, $fecha_desde, $fecha_hasta]);
            $datos_reporte = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } elseif ($tipo_reporte == 'diario') {
            // Reporte diario - documentos por día (optimizado)
            $stmt = $conexion->prepare("
                SELECT 
                    DATE(fechaemision) as fecha,
                    SUM(CASE WHEN 'rec_receta' = tabla THEN 1 ELSE 0 END) as recetas,
                    SUM(CASE WHEN 'indic_cabecera' = tabla THEN 1 ELSE 0 END) as indicaciones,
                    SUM(CASE WHEN 'est_receta' = tabla THEN 1 ELSE 0 END) as estudios,
                    SUM(CASE WHEN 'cert_cabecera' = tabla THEN 1 ELSE 0 END) as certificados,
                    COUNT(*) as total
                FROM (
                    SELECT fechaemision, 'rec_receta' as tabla FROM rec_receta WHERE DATE(fechaemision) BETWEEN ? AND ?
                    UNION ALL
                    SELECT fechaemision, 'indic_cabecera' as tabla FROM indic_cabecera WHERE DATE(fechaemision) BETWEEN ? AND ?
                    UNION ALL
                    SELECT fechaemision, 'est_receta' as tabla FROM est_receta WHERE DATE(fechaemision) BETWEEN ? AND ?
                    UNION ALL
                    SELECT fechaemision, 'cert_cabecera' as tabla FROM cert_cabecera WHERE DATE(fechaemision) BETWEEN ? AND ?
                ) as documentos
                GROUP BY DATE(fechaemision)
                ORDER BY fecha DESC
                LIMIT 50
            ");
            $stmt->execute([$fecha_desde, $fecha_hasta, $fecha_desde, $fecha_hasta, $fecha_desde, $fecha_hasta, $fecha_desde, $fecha_hasta]);
            $datos_reporte = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
    } catch (PDOException $e) {
        $error_reporte = "Error al generar el reporte: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - AltaLuna Medical System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/altaluna-styles.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <?php include 'components/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <?php include 'components/topbar.php'; ?>

        <!-- Content Area -->
        <div class="content-area">
            <!-- Filtros de Reporte -->
            <div class="altaluna-card mb-4" style="background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue)); color: white;">
                <h4><i class="fas fa-filter me-2"></i>Generador de Reportes</h4>
                <p class="mb-4 opacity-75">Selecciona los parámetros para generar reportes históricos de documentos médicos</p>
                
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-3">
                        <label for="fecha_desde" class="form-label text-white">Fecha Desde</label>
                        <input type="date" 
                               class="form-control" 
                               id="fecha_desde" 
                               name="fecha_desde" 
                               value="<?php echo $fecha_desde; ?>" 
                               required>
                    </div>
                    <div class="col-md-3">
                        <label for="fecha_hasta" class="form-label text-white">Fecha Hasta</label>
                        <input type="date" 
                               class="form-control" 
                               id="fecha_hasta" 
                               name="fecha_hasta" 
                               value="<?php echo $fecha_hasta; ?>" 
                               required>
                    </div>
                    <div class="col-md-3">
                        <label for="tipo_reporte" class="form-label text-white">Tipo de Reporte</label>
                        <select class="form-select" id="tipo_reporte" name="tipo_reporte">
                            <option value="resumen" <?php echo $tipo_reporte == 'resumen' ? 'selected' : ''; ?>>Resumen por Tipo</option>
                            <option value="diario" <?php echo $tipo_reporte == 'diario' ? 'selected' : ''; ?>>Detalle Diario</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" name="generar" value="1" class="btn btn-light w-100">
                            <i class="fas fa-chart-line me-2"></i>Generar Reporte
                        </button>
                    </div>
                </form>
                
                <?php if (!empty($_GET)): ?>
                    <div class="mt-3">
                        <a href="reportes.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-times me-2"></i>Nuevo Reporte
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($error_reporte): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo $error_reporte; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($datos_reporte)): ?>
                <?php if ($tipo_reporte == 'resumen'): ?>
                    <!-- Reporte Resumen -->
                    <div class="altaluna-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5><i class="fas fa-chart-pie me-2"></i>Resumen por Tipo de Documento</h5>
                            <div class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo date('d/m/Y', strtotime($fecha_desde)); ?> - <?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>
                            </div>
                        </div>
                        
                        <div class="row g-4">
                            <?php 
                            $total_general = 0;
                            foreach ($datos_reporte as $item): 
                                $total_general += $item['cantidad'];
                            ?>
                                <div class="col-md-3">
                                    <div class="altaluna-card text-center" style="border-left: 4px solid <?php echo $item['color']; ?>;">
                                        <div class="mb-3">
                                            <i class="<?php echo $item['icono']; ?> fa-3x" style="color: <?php echo $item['color']; ?>; opacity: 0.8;"></i>
                                        </div>
                                        <h3 class="mb-2" style="color: <?php echo $item['color']; ?>;">
                                            <?php echo number_format($item['cantidad']); ?>
                                        </h3>
                                        <p class="text-muted mb-1"><?php echo $item['tipo']; ?></p>
                                        <small class="text-muted">
                                            <?php echo $total_general > 0 ? round(($item['cantidad'] / $total_general) * 100, 1) : 0; ?>% del total
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="alert alert-altaluna mt-4" role="alert">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Total General</strong>
                                </div>
                                <h5 class="mb-0"><?php echo number_format($total_general); ?> documentos</h5>
                            </div>
                        </div>
                    </div>

                <?php elseif ($tipo_reporte == 'diario'): ?>
                    <!-- Reporte Diario -->
                    <div class="altaluna-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5><i class="fas fa-calendar-day me-2"></i>Detalle Diario de Documentos</h5>
                            <div class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo date('d/m/Y', strtotime($fecha_desde)); ?> - <?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead style="background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue)); color: white;">
                                    <tr>
                                        <th>Fecha</th>
                                        <th class="text-center">
                                            <i class="fas fa-prescription-bottle me-1"></i>Recetas
                                        </th>
                                        <th class="text-center">
                                            <i class="fas fa-notes-medical me-1"></i>Indicaciones
                                        </th>
                                        <th class="text-center">
                                            <i class="fas fa-x-ray me-1"></i>Estudios
                                        </th>
                                        <th class="text-center">
                                            <i class="fas fa-certificate me-1"></i>Certificados
                                        </th>
                                        <th class="text-center">
                                            <strong>Total</strong>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_recetas = 0;
                                    $total_indicaciones = 0;
                                    $total_estudios = 0;
                                    $total_certificados = 0;
                                    $total_documentos = 0;
                                    
                                    foreach ($datos_reporte as $dia): 
                                        $total_recetas += $dia['recetas'];
                                        $total_indicaciones += $dia['indicaciones'];
                                        $total_estudios += $dia['estudios'];
                                        $total_certificados += $dia['certificados'];
                                        $total_documentos += $dia['total'];
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo date('d/m/Y', strtotime($dia['fecha'])); ?></strong>
                                                <br><small class="text-muted"><?php echo strftime('%A', strtotime($dia['fecha'])); ?></small>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge" style="background: var(--recetas-color); font-size: 0.9rem;">
                                                    <?php echo number_format($dia['recetas']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge" style="background: var(--indicaciones-color); font-size: 0.9rem;">
                                                    <?php echo number_format($dia['indicaciones']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge" style="background: var(--estudios-color); font-size: 0.9rem;">
                                                    <?php echo number_format($dia['estudios']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge" style="background: var(--certificados-color); font-size: 0.9rem;">
                                                    <?php echo number_format($dia['certificados']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <strong style="color: var(--primary-blue); font-size: 1.1rem;">
                                                    <?php echo number_format($dia['total']); ?>
                                                </strong>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot style="background: #f8fafc; border-top: 2px solid var(--primary-blue);">
                                    <tr>
                                        <th>TOTALES</th>
                                        <th class="text-center"><?php echo number_format($total_recetas); ?></th>
                                        <th class="text-center"><?php echo number_format($total_indicaciones); ?></th>
                                        <th class="text-center"><?php echo number_format($total_estudios); ?></th>
                                        <th class="text-center"><?php echo number_format($total_certificados); ?></th>
                                        <th class="text-center">
                                            <strong style="color: var(--primary-blue); font-size: 1.2rem;">
                                                <?php echo number_format($total_documentos); ?>
                                            </strong>
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Acciones de Exportación -->
                <div class="altaluna-card mt-4">
                    <h6><i class="fas fa-download me-2"></i>Exportar Reporte</h6>
                    <div class="row g-3 mt-2">
                        <div class="col-md-4">
                            <button class="btn btn-altaluna-outline w-100" onclick="exportarExcel()">
                                <i class="fas fa-file-excel me-2"></i>Exportar a Excel
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-altaluna-outline w-100" onclick="imprimirReporte()">
                                <i class="fas fa-print me-2"></i>Imprimir Reporte
                            </button>
                        </div>
                        <div class="col-md-4">
                            <a href="dashboard.php" class="btn btn-altaluna w-100">
                                <i class="fas fa-home me-2"></i>Volver al Dashboard
                            </a>
                        </div>
                    </div>
                </div>

            <?php elseif (isset($_GET['generar'])): ?>
                <div class="altaluna-card text-center py-5">
                    <i class="fas fa-search fa-4x text-muted mb-4"></i>
                    <h4 class="text-muted">No se encontraron datos</h4>
                    <p class="text-muted">No hay documentos médicos en el período seleccionado.<br>Intenta seleccionar un rango de fechas diferente.</p>
                    <a href="reportes.php" class="btn btn-altaluna mt-3">
                        <i class="fas fa-arrow-left me-2"></i>Generar Nuevo Reporte
                    </a>
                </div>
            <?php else: ?>
                <div class="altaluna-card text-center py-5">
                    <i class="fas fa-chart-bar fa-4x mb-4" style="color: var(--primary-blue); opacity: 0.3;"></i>
                    <h4>Generador de Reportes AltaLuna</h4>
                    <p class="text-muted mb-4">
                        Configura los filtros arriba y haz clic en "Generar Reporte"<br>
                        para obtener estadísticas detalladas de documentos médicos.
                    </p>
                    
                    <div class="row g-3 mt-4">
                        <div class="col-md-6">
                            <div class="p-3 border rounded">
                                <i class="fas fa-chart-pie fa-2x mb-2" style="color: var(--primary-blue);"></i>
                                <h6>Resumen por Tipo</h6>
                                <small class="text-muted">Vista general con totales por tipo de documento</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 border rounded">
                                <i class="fas fa-calendar-day fa-2x mb-2" style="color: var(--success-green);"></i>
                                <h6>Detalle Diario</h6>
                                <small class="text-muted">Análisis día por día con desglose completo</small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        // Validar fechas
        document.getElementById('fecha_hasta').addEventListener('change', function() {
            const fechaDesde = document.getElementById('fecha_desde').value;
            const fechaHasta = this.value;
            
            if (fechaDesde && fechaHasta && fechaHasta < fechaDesde) {
                alert('La fecha hasta no puede ser menor que la fecha desde');
                this.value = fechaDesde;
            }
        });
        
        document.getElementById('fecha_desde').addEventListener('change', function() {
            const fechaDesde = this.value;
            const fechaHasta = document.getElementById('fecha_hasta').value;
            
            if (fechaDesde && fechaHasta && fechaDesde > fechaHasta) {
                document.getElementById('fecha_hasta').value = fechaDesde;
            }
        });

        // Función para exportar a Excel
        function exportarExcel() {
            const tipoReporte = '<?php echo $tipo_reporte; ?>';
            const fechaDesde = '<?php echo $fecha_desde; ?>';
            const fechaHasta = '<?php echo $fecha_hasta; ?>';
            
            if (tipoReporte === 'resumen') {
                const data = [
                    ['Reporte de Resumen - AltaLuna Medical System'],
                    ['Período: ' + fechaDesde + ' a ' + fechaHasta],
                    ['Generado: ' + new Date().toLocaleString()],
                    [''],
                    ['Tipo de Documento', 'Cantidad', 'Porcentaje']
                ];
                
                <?php if (!empty($datos_reporte)): ?>
                <?php foreach ($datos_reporte as $item): ?>
                data.push(['<?php echo $item['tipo']; ?>', <?php echo $item['cantidad']; ?>, '<?php echo $total_general > 0 ? round(($item['cantidad'] / $total_general) * 100, 1) : 0; ?>%']);
                <?php endforeach; ?>
                data.push(['', '', '']);
                data.push(['TOTAL', <?php echo $total_general; ?>, '100%']);
                <?php endif; ?>
                
            } else {
                const data = [
                    ['Reporte Diario - AltaLuna Medical System'],
                    ['Período: ' + fechaDesde + ' a ' + fechaHasta],
                    ['Generado: ' + new Date().toLocaleString()],
                    [''],
                    ['Fecha', 'Recetas', 'Indicaciones', 'Estudios', 'Certificados', 'Total']
                ];
                
                <?php if (!empty($datos_reporte)): ?>
                <?php foreach ($datos_reporte as $dia): ?>
                data.push([
                    '<?php echo date("d/m/Y", strtotime($dia['fecha'])); ?>',
                    <?php echo $dia['recetas']; ?>,
                    <?php echo $dia['indicaciones']; ?>,
                    <?php echo $dia['estudios']; ?>,
                    <?php echo $dia['certificados']; ?>,
                    <?php echo $dia['total']; ?>
                ]);
                <?php endforeach; ?>
                <?php endif; ?>
            }

            const wb = XLSX.utils.book_new();
            const ws = XLSX.utils.aoa_to_sheet(data);
            XLSX.utils.book_append_sheet(wb, ws, 'Reporte');
            XLSX.writeFile(wb, `reporte_altaluna_${fechaDesde}_${fechaHasta}.xlsx`);
        }

        // Función para imprimir
        function imprimirReporte() {
            window.print();
        }

        // Configuración de impresión
        window.addEventListener('beforeprint', function() {
            document.querySelector('.sidebar').style.display = 'none';
            document.querySelector('.topbar').style.display = 'none';
        });

        window.addEventListener('afterprint', function() {
            document.querySelector('.sidebar').style.display = 'block';
            document.querySelector('.topbar').style.display = 'block';
        });
    </script>
</body>
</html>