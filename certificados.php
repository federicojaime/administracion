<?php
require_once 'config/database.php';
verificarSesion();

// Parámetros de búsqueda y paginación
$search = isset($_GET['search']) ? limpiarDato($_GET['search']) : '';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : date('Y-m-01');
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : date('Y-m-d');
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$records_per_page = 25;
$offset = ($page - 1) * $records_per_page;

$certificados = [];
$total_records = 0;
$error_message = '';

try {
    // Construir la consulta base
    $where_conditions = ["DATE(ce.fechaemision) BETWEEN ? AND ?"];
    $params = [$fecha_desde, $fecha_hasta];
    
    // Agregar búsqueda si existe
    if (!empty($search)) {
        $where_conditions[] = "(ce.idestudio LIKE ? OR p.apellido LIKE ? OR p.nombre LIKE ? OR CONCAT(c.apellido, ' ', c.nombre) LIKE ?)";
        $search_param = "%$search%";
        $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    // Contar total de registros
    $count_sql = "SELECT COUNT(*) as total 
                  FROM cert_cabecera ce
                  LEFT JOIN rec_paciente p ON ce.idpaciente = p.id
                  LEFT JOIN cuips c ON ce.matricprescr = c.matricula
                  $where_clause";
    $stmt = $conexion->prepare($count_sql);
    $stmt->execute($params);
    $total_records = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Obtener registros paginados
    $sql = "SELECT 
                ce.idestudio as id,
                CONCAT(p.apellido, ', ', p.nombre) as paciente,
                CONCAT(c.apellido, ', ', c.nombre) as medico,
                ce.fechaemision,
                ce.fechaemision as created_at,
                p.dni as dni_paciente,
                c.matricula as matricula_medico
            FROM cert_cabecera ce
            LEFT JOIN rec_paciente p ON ce.idpaciente = p.id
            LEFT JOIN cuips c ON ce.matricprescr = c.matricula
            $where_clause 
            ORDER BY ce.fechaemision DESC
            LIMIT $records_per_page OFFSET $offset";
    
    $stmt = $conexion->prepare($sql);
    $stmt->execute($params);
    $certificados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = "Error al cargar los certificados: " . $e->getMessage();
}

// Calcular paginación
$total_pages = ceil($total_records / $records_per_page);
$start_record = ($page - 1) * $records_per_page + 1;
$end_record = min($page * $records_per_page, $total_records);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificados Médicos - AltaLuna Medical System</title>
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
            
            <!-- Filtros de Búsqueda -->
            <div class="altaluna-card mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5><i class="fas fa-search me-2"></i>Búsqueda de Certificados</h5>
                    <span class="badge" style="background: var(--certificados-color);"><?php echo number_format($total_records); ?> registros encontrados</span>
                </div>
                
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Buscar</label>
                        <input type="text" 
                               class="form-control" 
                               id="search" 
                               name="search" 
                               value="<?php echo htmlspecialchars($search); ?>"
                               placeholder="ID, paciente o médico...">
                    </div>
                    <div class="col-md-3">
                        <label for="fecha_desde" class="form-label">Desde</label>
                        <input type="date" class="form-control" id="fecha_desde" name="fecha_desde" value="<?php echo $fecha_desde; ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="fecha_hasta" class="form-label">Hasta</label>
                        <input type="date" class="form-control" id="fecha_hasta" name="fecha_hasta" value="<?php echo $fecha_hasta; ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-altaluna w-100">
                            <i class="fas fa-search me-2"></i>Buscar
                        </button>
                    </div>
                </form>
                
                <?php if (!empty($search) || $fecha_desde !== date('Y-m-01') || $fecha_hasta !== date('Y-m-d')): ?>
                    <div class="mt-3">
                        <a href="certificados.php" class="btn btn-altaluna-outline btn-sm">
                            <i class="fas fa-times me-2"></i>Limpiar Filtros
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <!-- Resultados -->
            <div class="altaluna-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5><i class="fas fa-certificate me-2"></i>Certificados Médicos</h5>
                    <small class="text-muted">
                        Mostrando <?php echo $start_record; ?> - <?php echo $end_record; ?> de <?php echo number_format($total_records); ?>
                    </small>
                </div>

                <?php if (empty($certificados)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No se encontraron certificados</h5>
                        <p class="text-muted">Intenta ajustar los filtros de búsqueda</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead style="background: linear-gradient(135deg, var(--certificados-color), #9333ea); color: white;">
                                <tr>
                                    <th>ID</th>
                                    <th>Paciente</th>
                                    <th>DNI</th>
                                    <th>Médico</th>
                                    <th>Matrícula</th>
                                    <th>Fecha Emisión</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($certificados as $certificado): ?>
                                    <tr>
                                        <td>
                                            <span class="badge" style="background: var(--certificados-color);">
                                                #<?php echo $certificado['id']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($certificado['paciente'] ?? 'Sin datos'); ?></strong>
                                        </td>
                                        <td>
                                            <span class="text-muted"><?php echo number_format($certificado['dni_paciente'] ?? 0); ?></span>
                                        </td>
                                        <td>
                                            <span class="text-muted"><?php echo htmlspecialchars($certificado['medico'] ?? 'Sin datos'); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge badge-altaluna"><?php echo $certificado['matricula_medico'] ?? 'N/A'; ?></span>
                                        </td>
                                        <td>
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('d/m/Y H:i', strtotime($certificado['fechaemision'])); ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="ver_certificado.php?id=<?php echo $certificado['id']; ?>" 
                                                   class="btn btn-sm btn-altaluna-outline" 
                                                   title="Ver detalle">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="print_certificado.php?id=<?php echo $certificado['id']; ?>" 
                                                   class="btn btn-sm btn-altaluna-outline" 
                                                   title="Imprimir"
                                                   target="_blank">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación -->
                    <?php if ($total_pages > 1): ?>
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div>
                                <small class="text-muted">
                                    Página <?php echo $page; ?> de <?php echo $total_pages; ?>
                                </small>
                            </div>
                            <nav>
                                <ul class="pagination pagination-sm mb-0">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                                <i class="fas fa-chevron-left"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++):
                                    ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                                <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Estadísticas Rápidas -->
            <div class="row g-3 mt-4">
                <div class="col-md-3">
                    <div class="altaluna-card text-center">
                        <i class="fas fa-certificate fa-2x mb-2" style="color: var(--certificados-color);"></i>
                        <h5><?php echo number_format($total_records); ?></h5>
                        <small class="text-muted">Total en período</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="altaluna-card text-center">
                        <i class="fas fa-calendar-day fa-2x mb-2" style="color: var(--success-green);"></i>
                        <h5><?php echo number_format($total_records / max(1, (strtotime($fecha_hasta) - strtotime($fecha_desde)) / 86400 + 1), 1); ?></h5>
                        <small class="text-muted">Promedio diario</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="altaluna-card text-center">
                        <i class="fas fa-clock fa-2x mb-2" style="color: var(--warning-orange);"></i>
                        <h5><?php echo date('H:i'); ?></h5>
                        <small class="text-muted">Última consulta</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="altaluna-card text-center">
                        <a href="dashboard.php" class="btn btn-altaluna w-100">
                            <i class="fas fa-home me-2"></i>Volver al Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Validación de fechas
            const fechaDesde = document.getElementById('fecha_desde');
            const fechaHasta = document.getElementById('fecha_hasta');
            
            fechaHasta.addEventListener('change', function() {
                if (fechaDesde.value && fechaHasta.value && fechaHasta.value < fechaDesde.value) {
                    alert('La fecha hasta no puede ser menor que la fecha desde');
                    fechaHasta.value = fechaDesde.value;
                }
            });
            
            fechaDesde.addEventListener('change', function() {
                if (fechaDesde.value && fechaHasta.value && fechaDesde.value > fechaHasta.value) {
                    fechaHasta.value = fechaDesde.value;
                }
            });
        });
    </script>
</body>
</html>