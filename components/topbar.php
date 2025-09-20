<?php
// Títulos de páginas
$page_titles = [
    'dashboard' => 'Dashboard Principal',
    'recetas' => 'Gestión de Recetas Médicas',
    'indicaciones' => 'Gestión de Indicaciones',
    'estudios' => 'Gestión de Estudios Médicos',
    'certificados' => 'Gestión de Certificados',
    'reportes' => 'Reportes y Estadísticas',
    'configuracion' => 'Configuración del Sistema'
];

$current_page = basename($_SERVER['PHP_SELF'], '.php');
$page_title = $page_titles[$current_page] ?? 'Panel Administrativo';

// Iconos por página
$page_icons = [
    'dashboard' => 'fas fa-tachometer-alt',
    'recetas' => 'fas fa-prescription-bottle',
    'indicaciones' => 'fas fa-notes-medical',
    'estudios' => 'fas fa-x-ray',
    'certificados' => 'fas fa-certificate',
    'reportes' => 'fas fa-chart-bar',
    'configuracion' => 'fas fa-cog'
];

$page_icon = $page_icons[$current_page] ?? 'fas fa-home';
?>

<div class="topbar">
    <div class="topbar-left">
        <h4 class="page-title">
            <i class="<?php echo $page_icon; ?> me-2"></i><?php echo $page_title; ?>
        </h4>
        <p class="page-subtitle">
            <i class="fas fa-calendar-day me-2"></i><?php echo date('d/m/Y - H:i'); ?>
        </p>
    </div>

    <div class="topbar-right">
        <div class="topbar-actions">
            <button class="btn btn-topbar" onclick="location.reload()" title="Actualizar">
                <i class="fas fa-sync-alt"></i>
            </button>

            <a href="reportes.php" class="btn btn-topbar me-3" title="Ver Reportes">
                <i class="fas fa-chart-line"></i>
            </a>


            <div class="dropdown">
                <button class="btn btn-topbar dropdown-toggle d-flex align-items-center px-3"
                    type="button" id="userDropdown" data-bs-toggle="dropdown"
                    style="min-width: 150px;">
                    <div class="user-avatar-topbar me-2">
                        <?php echo strtoupper(substr($_SESSION['admin_nombre'], 0, 1)); ?>
                    </div>
                    <span class="user-name-topbar"><?php echo $_SESSION['admin_nombre']; ?></span>
                </button>

                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <h6 class="dropdown-header">Mi Cuenta</h6>
                    </li>
                    <li><a class="dropdown-item" href="perfil.php"><i class="fas fa-user me-2"></i>Perfil</a></li>
                    <li><a class="dropdown-item" href="configuracion.php"><i class="fas fa-cog me-2"></i>Configuración</a></li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
    /* Topbar específico - debe ir DENTRO del main-content */
    .topbar {
        background: white;
        padding: 20px 30px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #e2e8f0;
        margin: 0;
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .topbar-left {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .page-title {
        color: var(--primary-blue);
        font-size: 1.3rem;
        font-weight: 600;
        margin: 0;
        display: flex;
        align-items: center;
    }

    .page-subtitle {
        color: #64748b;
        font-size: 0.9rem;
        margin: 0;
        display: flex;
        align-items: center;
    }

    .topbar-right {
        display: flex;
        align-items: center;
    }

    .topbar-actions {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .btn-topbar {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        color: var(--primary-blue);
        padding: 8px 12px;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 40px;
        height: 40px;
    }

    .btn-topbar:hover {
        background: var(--light-blue);
        color: var(--primary-blue);
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(30, 58, 138, 0.15);
    }

    .user-avatar-topbar {
        width: 32px;
        height: 32px;
        background: var(--primary-blue);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 0.85rem;
    }

    .user-name-topbar {
        color: var(--primary-blue);
        font-weight: 500;
        font-size: 0.9rem;
    }

    .dropdown-toggle::after {
        margin-left: 8px;
    }

    .dropdown-menu {
        border: none;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        margin-top: 8px;
    }

    .dropdown-header {
        color: var(--primary-blue);
        font-weight: 600;
        font-size: 0.85rem;
    }

    .dropdown-item {
        color: #64748b;
        transition: all 0.2s ease;
    }

    .dropdown-item:hover {
        background: var(--light-blue);
        color: var(--primary-blue);
    }

    .dropdown-item.text-danger:hover {
        background: #fee2e2;
        color: #dc2626;
    }

    /* Media queries para responsive */
    @media (max-width: 768px) {
        .topbar {
            padding: 15px 20px;
        }

        .page-title {
            font-size: 1.1rem;
        }

        .user-name-topbar {
            display: none;
        }

        .topbar-actions {
            gap: 8px;
        }
    }
</style>