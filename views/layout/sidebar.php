<?php
declare(strict_types=1);
/** @var string $view */
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="?view=dashboard" class="brand-link">
        <i class="fas fa-microscope ml-3 mr-2 text-info"></i>
        <span class="brand-text font-weight-light">Sistema <b>Biopsias</b></span>
    </a>
    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                <li class="nav-item">
                    <a href="?view=dashboard" class="nav-link <?= $view === 'dashboard' ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?view=gestion" class="nav-link <?= $view === 'gestion' ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-edit"></i>
                        <p>Gestión</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?view=pacientes" class="nav-link <?= $view === 'pacientes' ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-users"></i>
                        <p>Pacientes</p>
                    </a>
                </li>

                <?php if (isJefe()): ?>
                    <li class="nav-item mt-2 border-top border-secondary pt-2">
                        <a href="?view=usuarios" class="nav-link <?= $view === 'usuarios' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-user-cog"></i>
                            <p>Gestión Usuarios</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="?view=auditoria" class="nav-link <?= $view === 'auditoria' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-history"></i>
                            <p>Auditoría</p>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</aside>
