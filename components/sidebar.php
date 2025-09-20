<?php
// Definir la página actual para el menú activo
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// Contar documentos para badges (opcional - solo si quieres mostrar contadores)
$doc_counts = [];
try {
    $hoy = date('Y-m-d');
    
    // Contar recetas de hoy
    $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM rec_receta WHERE DATE(fechaemision) = ?");
    $stmt->execute([$hoy]);
    $doc_counts['recetas'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Contar indicaciones de hoy
    $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM indic_cabecera WHERE DATE(fechaemision) = ?");
    $stmt->execute([$hoy]);
    $doc_counts['indicaciones'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Contar estudios de hoy
    $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM est_receta WHERE DATE(fechaemision) = ?");
    $stmt->execute([$hoy]);
    $doc_counts['estudios'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Contar certificados de hoy
    $stmt = $conexion->prepare("SELECT COUNT(*) as total FROM cert_cabecera WHERE DATE(fechaemision) = ?");
    $stmt->execute([$hoy]);
    $doc_counts['certificados'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
} catch (PDOException $e) {
    $doc_counts = ['recetas' => 0, 'indicaciones' => 0, 'estudios' => 0, 'certificados' => 0];
}
?>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="logo-container">
            <h3 class="logo">
                <i class="fas fa-heartbeat me-2"></i>AltaLuna
            </h3>
            <p class="subtitle">Sistema Médico</p>
            <div class="system-status">
                <span class="status-indicator"></span>
                <small>Sistema Activo</small>
            </div>
        </div>
    </div>
    
    <div class="sidebar-menu-container">
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                    <?php if ($current_page == 'dashboard'): ?>
                        <span class="menu-badge">Principal</span>
                    <?php endif; ?>
                </a>
            </li>
            
            <li class="menu-divider">
                <span>Documentos Médicos</span>
            </li>
            
            <li>
                <a href="recetas.php" class="<?php echo $current_page == 'recetas' ? 'active' : ''; ?>">
                    <i class="fas fa-prescription-bottle"></i>
                    <span>Recetas</span>
                    <?php if ($doc_counts['recetas'] > 0): ?>
                        <span class="menu-counter" style="background: var(--recetas-color);">
                            <?php echo $doc_counts['recetas'] > 99 ? '99+' : $doc_counts['recetas']; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
            
            <li>
                <a href="indicaciones.php" class="<?php echo $current_page == 'indicaciones' ? 'active' : ''; ?>">
                    <i class="fas fa-notes-medical"></i>
                    <span>Indicaciones</span>
                    <?php if ($doc_counts['indicaciones'] > 0): ?>
                        <span class="menu-counter" style="background: var(--indicaciones-color);">
                            <?php echo $doc_counts['indicaciones'] > 99 ? '99+' : $doc_counts['indicaciones']; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
            
            <li>
                <a href="estudios.php" class="<?php echo $current_page == 'estudios' ? 'active' : ''; ?>">
                    <i class="fas fa-x-ray"></i>
                    <span>Estudios</span>
                    <?php if ($doc_counts['estudios'] > 0): ?>
                        <span class="menu-counter" style="background: var(--estudios-color);">
                            <?php echo $doc_counts['estudios'] > 99 ? '99+' : $doc_counts['estudios']; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
            
            <li>
                <a href="certificados.php" class="<?php echo $current_page == 'certificados' ? 'active' : ''; ?>">
                    <i class="fas fa-certificate"></i>
                    <span>Certificados</span>
                    <?php if ($doc_counts['certificados'] > 0): ?>
                        <span class="menu-counter" style="background: var(--certificados-color);">
                            <?php echo $doc_counts['certificados'] > 99 ? '99+' : $doc_counts['certificados']; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
            
            <li class="menu-divider">
                <span>Herramientas</span>
            </li>
            
            <li>
                <a href="reportes.php" class="<?php echo $current_page == 'reportes' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reportes</span>
                    <span class="menu-badge">Avanzado</span>
                </a>
            </li>
            
            <li>
                <a href="configuracion.php" class="<?php echo $current_page == 'configuracion' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>Configuración</span>
                </a>
            </li>
        </ul>
        
        <div class="sidebar-footer">
            <div class="user-profile">
                <div class="user-avatar-small">
                    <?php echo strtoupper(substr($_SESSION['admin_nombre'], 0, 1)); ?>
                </div>
                <div class="user-info-small">
                    <p class="user-name"><?php echo $_SESSION['admin_nombre']; ?></p>
                    <p class="user-role"><?php echo ucfirst($_SESSION['admin_rol']); ?></p>
                </div>
                <div class="user-actions">
                    <a href="logout.php" class="btn-logout" title="Cerrar sesión">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
            
            <div class="sidebar-stats">
                <div class="stat-item">
                    <span class="stat-value"><?php echo array_sum($doc_counts); ?></span>
                    <span class="stat-label">Docs. hoy</span>
                </div>
                <div class="stat-divider"></div>
                <div class="stat-item">
                    <span class="stat-value"><?php echo date('H:i'); ?></span>
                    <span class="stat-label">Hora</span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos adicionales para el sidebar mejorado */
.menu-divider {
    padding: 15px 20px 8px 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
    margin-top: 10px;
}

.menu-divider:first-child {
    border-top: none;
    margin-top: 0;
}

.menu-divider span {
    color: rgba(255,255,255,0.5);
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.menu-counter {
    margin-left: auto;
    background: rgba(255,255,255,0.2);
    color: white;
    font-size: 0.7rem;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 18px;
    text-align: center;
    line-height: 1.2;
}

.menu-badge {
    margin-left: auto;
    background: rgba(255,255,255,0.15);
    color: rgba(255,255,255,0.8);
    font-size: 0.65rem;
    font-weight: 500;
    padding: 2px 6px;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.system-status {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 8px;
    justify-content: center;
}

.status-indicator {
    width: 8px;
    height: 8px;
    background: var(--success-green);
    border-radius: 50%;
    animation: pulse 2s infinite;
}

.system-status small {
    color: rgba(255,255,255,0.7);
    font-size: 0.7rem;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

.user-actions {
    margin-left: auto;
}

.btn-logout {
    width: 28px;
    height: 28px;
    background: rgba(220, 38, 38, 0.2);
    border: 1px solid rgba(220, 38, 38, 0.3);
    border-radius: 6px;
    color: #fecaca;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    font-size: 0.8rem;
    transition: all 0.2s ease;
}

.btn-logout:hover {
    background: #dc2626;
    color: white;
    border-color: #dc2626;
    transform: scale(1.05);
}

.sidebar-stats {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 20px 10px 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
    margin-top: 15px;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
}

.stat-value {
    color: white;
    font-weight: 600;
    font-size: 0.9rem;
    line-height: 1;
}

.stat-label {
    color: rgba(255,255,255,0.6);
    font-size: 0.65rem;
    line-height: 1;
}

.stat-divider {
    width: 1px;
    height: 30px;
    background: rgba(255,255,255,0.1);
}

/* Responsive adjustments */
@media (max-width: 992px) {
    .sidebar {
        transform: translateX(-100%);
    }
    
    .sidebar.active {
        transform: translateX(0);
    }
}
</style>