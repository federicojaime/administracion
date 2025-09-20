<?php
require_once 'config/database.php';
verificarSesion();

// Obtener estadísticas del día actual
$hoy = date('Y-m-d');

try {
    // Recetas médicas generadas hoy
    $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM rec_receta WHERE DATE(fechaemision) = ?");
    $stmt->execute([$hoy]);
    $recetas_hoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Indicaciones médicas generadas hoy
    $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM indic_cabecera WHERE DATE(fechaemision) = ?");
    $stmt->execute([$hoy]);
    $indicaciones_hoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Estudios médicos generados hoy
    $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM est_receta WHERE DATE(fechaemision) = ?");
    $stmt->execute([$hoy]);
    $estudios_hoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Certificados médicos generados hoy
    $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM cert_cabecera WHERE DATE(fechaemision) = ?");
    $stmt->execute([$hoy]);
    $certificados_hoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Total documentos del día
    $total_documentos_hoy = $recetas_hoy + $indicaciones_hoy + $estudios_hoy + $certificados_hoy;

    // Estadísticas de la semana (solo totales, nada pesado)
    $fecha_semana = date('Y-m-d', strtotime('-6 days'));
    $stmt = $conexion->prepare("
        SELECT 
            (SELECT COUNT(*) FROM rec_receta WHERE DATE(fechaemision) BETWEEN ? AND ?) as recetas_semana,
            (SELECT COUNT(*) FROM indic_cabecera WHERE DATE(fechaemision) BETWEEN ? AND ?) as indicaciones_semana,
            (SELECT COUNT(*) FROM est_receta WHERE DATE(fechaemision) BETWEEN ? AND ?) as estudios_semana,
            (SELECT COUNT(*) FROM cert_cabecera WHERE DATE(fechaemision) BETWEEN ? AND ?) as certificados_semana
    ");
    $stmt->execute([$fecha_semana, $hoy, $fecha_semana, $hoy, $fecha_semana, $hoy, $fecha_semana, $hoy]);
    $stats_semana = $stmt->fetch(PDO::FETCH_ASSOC);

    // Estadísticas del mes
    $primer_dia_mes = date('Y-m-01');
    $stmt = $conexion->prepare("
        SELECT 
            (SELECT COUNT(*) FROM rec_receta WHERE DATE(fechaemision) BETWEEN ? AND ?) as recetas_mes,
            (SELECT COUNT(*) FROM indic_cabecera WHERE DATE(fechaemision) BETWEEN ? AND ?) as indicaciones_mes,
            (SELECT COUNT(*) FROM est_receta WHERE DATE(fechaemision) BETWEEN ? AND ?) as estudios_mes,
            (SELECT COUNT(*) FROM cert_cabecera WHERE DATE(fechaemision) BETWEEN ? AND ?) as certificados_mes
    ");
    $stmt->execute([$primer_dia_mes, $hoy, $primer_dia_mes, $hoy, $primer_dia_mes, $hoy, $primer_dia_mes, $hoy]);
    $stats_mes = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $recetas_hoy = 0;
    $indicaciones_hoy = 0;
    $estudios_hoy = 0;
    $certificados_hoy = 0;
    $total_documentos_hoy = 0;
    $stats_semana = ['recetas_semana' => 0, 'indicaciones_semana' => 0, 'estudios_semana' => 0, 'certificados_semana' => 0];
    $stats_mes = ['recetas_mes' => 0, 'indicaciones_mes' => 0, 'estudios_mes' => 0, 'certificados_mes' => 0];
    $error_stats = "Error al obtener estadísticas: " . $e->getMessage();
}

// Calcular promedios
$total_semana = array_sum($stats_semana);
$promedio_diario = $total_semana / 7;
$total_mes = array_sum($stats_mes);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AltaLuna Medical System</title>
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
            <!-- Header Card -->
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <h1><i class="fas fa-heartbeat me-3"></i>Sistema de Gestión Médica AltaLuna</h1>
                        <p><i class="fas fa-calendar-day me-2"></i>Panel de control centralizado para documentos médicos</p>
                    </div>
                    <div class="col-lg-4 text-end">
                        <div class="d-flex justify-content-end gap-3">
                            <a href="reportes.php" class="btn btn-light">
                                <i class="fas fa-chart-line me-2"></i>Ver Reportes
                            </a>
                            <button class="btn btn-light" onclick="location.reload()">
                                <i class="fas fa-sync-alt me-2"></i>Actualizar
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (isset($error_stats)): ?>
                <div class="alert alert-altaluna" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo $error_stats; ?>
                </div>
            <?php endif; ?>

            <!-- Estadísticas Principales del Día -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-recetas">
                        <i class="fas fa-prescription-bottle"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo number_format($recetas_hoy); ?></h3>
                        <p class="stat-label">Recetas Médicas</p>
                        <p class="stat-sublabel">Generadas hoy</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-indicaciones">
                        <i class="fas fa-notes-medical"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo number_format($indicaciones_hoy); ?></h3>
                        <p class="stat-label">Indicaciones Médicas</p>
                        <p class="stat-sublabel">Generadas hoy</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-estudios">
                        <i class="fas fa-x-ray"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo number_format($estudios_hoy); ?></h3>
                        <p class="stat-label">Estudios Médicos</p>
                        <p class="stat-sublabel">Generados hoy</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-certificados">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number"><?php echo number_format($certificados_hoy); ?></h3>
                        <p class="stat-label">Certificados Médicos</p>
                        <p class="stat-sublabel">Generados hoy</p>
                    </div>
                </div>
            </div>

            <!-- Resúmenes Estadísticos Simples -->
            <div class="row g-4 mb-4">
                <!-- Resumen de la Semana -->
                <div class="col-lg-4">
                    <div class="altaluna-card">
                        <h5><i class="fas fa-calendar-week me-2"></i>Resumen Últimos 7 Días</h5>
                        <div class="mt-3">
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span><i class="fas fa-prescription-bottle me-2" style="color: var(--recetas-color);"></i>Recetas:</span>
                                <strong style="color: var(--recetas-color);"><?php echo number_format($stats_semana['recetas_semana']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span><i class="fas fa-notes-medical me-2" style="color: var(--indicaciones-color);"></i>Indicaciones:</span>
                                <strong style="color: var(--indicaciones-color);"><?php echo number_format($stats_semana['indicaciones_semana']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span><i class="fas fa-x-ray me-2" style="color: var(--estudios-color);"></i>Estudios:</span>
                                <strong style="color: var(--estudios-color);"><?php echo number_format($stats_semana['estudios_semana']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span><i class="fas fa-certificate me-2" style="color: var(--certificados-color);"></i>Certificados:</span>
                                <strong style="color: var(--certificados-color);"><?php echo number_format($stats_semana['certificados_semana']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 mt-3">
                                <span><strong>Total Semana:</strong></span>
                                <strong style="color: var(--primary-blue); font-size: 1.2rem;"><?php echo number_format($total_semana); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resumen del Mes -->
                <div class="col-lg-4">
                    <div class="altaluna-card">
                        <h5><i class="fas fa-calendar-month me-2"></i>Resumen del Mes</h5>
                        <div class="mt-3">
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span><i class="fas fa-prescription-bottle me-2" style="color: var(--recetas-color);"></i>Recetas:</span>
                                <strong style="color: var(--recetas-color);"><?php echo number_format($stats_mes['recetas_mes']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span><i class="fas fa-notes-medical me-2" style="color: var(--indicaciones-color);"></i>Indicaciones:</span>
                                <strong style="color: var(--indicaciones-color);"><?php echo number_format($stats_mes['indicaciones_mes']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span><i class="fas fa-x-ray me-2" style="color: var(--estudios-color);"></i>Estudios:</span>
                                <strong style="color: var(--estudios-color);"><?php echo number_format($stats_mes['estudios_mes']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span><i class="fas fa-certificate me-2" style="color: var(--certificados-color);"></i>Certificados:</span>
                                <strong style="color: var(--certificados-color);"><?php echo number_format($stats_mes['certificados_mes']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 mt-3">
                                <span><strong>Total Mes:</strong></span>
                                <strong style="color: var(--primary-blue); font-size: 1.2rem;"><?php echo number_format($total_mes); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Métricas Generales -->
                <div class="col-lg-4">
                    <div class="altaluna-card">
                        <h5><i class="fas fa-tachometer-alt me-2"></i>Métricas Generales</h5>
                        
                        <div class="alert alert-altaluna mt-3" role="alert">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-check-circle me-2"></i>
                                    <strong>Sistema Operativo</strong>
                                </div>
                                <span class="badge" style="background: var(--success-green);">Activo</span>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span>Documentos hoy:</span>
                            <strong style="color: var(--primary-blue);"><?php echo number_format($total_documentos_hoy); ?></strong>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span>Promedio diario:</span>
                            <strong style="color: var(--success-green);"><?php echo number_format($promedio_diario, 1); ?></strong>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center py-2 mb-3">
                            <span>Última actualización:</span>
                            <small class="text-muted"><?php echo date('H:i:s'); ?></small>
                        </div>

                        <div class="d-grid">
                            <a href="reportes.php" class="btn btn-altaluna">
                                <i class="fas fa-chart-bar me-2"></i>Ver Reportes Detallados
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Barras de Progreso Visual (Simple) -->
            <div class="row g-4 mb-4">
                <div class="col-12">
                    <div class="altaluna-card">
                        <h5><i class="fas fa-chart-bar me-2"></i>Distribución de Documentos (Hoy)</h5>
                        <div class="mt-4">
                            <?php if ($total_documentos_hoy > 0): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><i class="fas fa-prescription-bottle me-2" style="color: var(--recetas-color);"></i>Recetas</span>
                                        <span><?php echo number_format($recetas_hoy); ?> (<?php echo round(($recetas_hoy / $total_documentos_hoy) * 100, 1); ?>%)</span>
                                    </div>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar" style="width: <?php echo ($recetas_hoy / $total_documentos_hoy) * 100; ?>%; background: var(--recetas-color);"></div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><i class="fas fa-notes-medical me-2" style="color: var(--indicaciones-color);"></i>Indicaciones</span>
                                        <span><?php echo number_format($indicaciones_hoy); ?> (<?php echo round(($indicaciones_hoy / $total_documentos_hoy) * 100, 1); ?>%)</span>
                                    </div>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar" style="width: <?php echo ($indicaciones_hoy / $total_documentos_hoy) * 100; ?>%; background: var(--indicaciones-color);"></div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><i class="fas fa-x-ray me-2" style="color: var(--estudios-color);"></i>Estudios</span>
                                        <span><?php echo number_format($estudios_hoy); ?> (<?php echo round(($estudios_hoy / $total_documentos_hoy) * 100, 1); ?>%)</span>
                                    </div>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar" style="width: <?php echo ($estudios_hoy / $total_documentos_hoy) * 100; ?>%; background: var(--estudios-color);"></div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><i class="fas fa-certificate me-2" style="color: var(--certificados-color);"></i>Certificados</span>
                                        <span><?php echo number_format($certificados_hoy); ?> (<?php echo round(($certificados_hoy / $total_documentos_hoy) * 100, 1); ?>%)</span>
                                    </div>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar" style="width: <?php echo ($certificados_hoy / $total_documentos_hoy) * 100; ?>%; background: var(--certificados-color);"></div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle fa-3x mb-3"></i>
                                    <p>No se generaron documentos hoy</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información del Usuario y Accesos Rápidos -->
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="altaluna-card">
                        <h6><i class="fas fa-user-shield me-2"></i>Información de Sesión</h6>
                        <div class="mt-3">
                            <div class="d-flex justify-content-between py-2">
                                <span>Usuario:</span>
                                <strong><?php echo $_SESSION['admin_usuario']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between py-2">
                                <span>Rol:</span>
                                <span class="badge badge-altaluna"><?php echo ucfirst($_SESSION['admin_rol']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between py-2">
                                <span>Estado:</span>
                                <span class="badge" style="background: var(--success-green);">Conectado</span>
                            </div>
                            <div class="d-flex justify-content-between py-2">
                                <span>Última actualización:</span>
                                <small class="text-muted"><?php echo date('d/m/Y H:i'); ?></small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="altaluna-card">
                        <h6><i class="fas fa-rocket me-2"></i>Accesos Rápidos</h6>
                        <div class="row g-3 mt-2">
                            <div class="col-md-3">
                                <a href="recetas.php" class="btn btn-altaluna-outline w-100" style="min-height: 80px;">
                                    <i class="fas fa-prescription-bottle d-block mb-2"></i>
                                    <small>Recetas</small>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="indicaciones.php" class="btn btn-altaluna-outline w-100" style="min-height: 80px;">
                                    <i class="fas fa-notes-medical d-block mb-2"></i>
                                    <small>Indicaciones</small>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="estudios.php" class="btn btn-altaluna-outline w-100" style="min-height: 80px;">
                                    <i class="fas fa-x-ray d-block mb-2"></i>
                                    <small>Estudios</small>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="certificados.php" class="btn btn-altaluna-outline w-100" style="min-height: 80px;">
                                    <i class="fas fa-certificate d-block mb-2"></i>
                                    <small>Certificados</small>
                                </a>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="row g-2">
                            <div class="col-md-6">
                                <a href="reportes.php" class="btn btn-altaluna w-100">
                                    <i class="fas fa-chart-line me-2"></i>Reportes Avanzados
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="configuracion.php" class="btn btn-altaluna-outline w-100">
                                    <i class="fas fa-cog me-2"></i>Configuración
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts mínimos -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script súper simple, sin Chart.js
        document.addEventListener('DOMContentLoaded', function() {
            // Animación suave para las tarjetas de estadísticas
            const tarjetas = document.querySelectorAll('.stat-card');
            tarjetas.forEach((tarjeta, index) => {
                tarjeta.style.opacity = '0';
                tarjeta.style.transform = 'translateY(20px)';
                tarjeta.style.transition = 'all 0.6s ease';
                
                setTimeout(() => {
                    tarjeta.style.opacity = '1';
                    tarjeta.style.transform = 'translateY(0)';
                }, index * 150);
            });

            // Animación para las barras de progreso
            setTimeout(() => {
                const barras = document.querySelectorAll('.progress-bar');
                barras.forEach(barra => {
                    barra.style.transition = 'width 1.5s ease-in-out';
                });
            }, 500);

            console.log('Dashboard AltaLuna - Versión Simple cargado correctamente');
        });

        // Función simple para actualizar la hora
        function actualizarHora() {
            const horaActual = new Date().toLocaleTimeString('es-ES');
            const elementos = document.querySelectorAll('.hora-actual');
            elementos.forEach(el => el.textContent = horaActual);
        }

        // Actualizar cada minuto
        setInterval(actualizarHora, 60000);
    </script>
</body>
</html>