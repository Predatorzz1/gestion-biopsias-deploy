<?php
declare(strict_types=1);
?>
<nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Alternar menú">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>
    <ul class="navbar-nav ml-auto align-items-center">
        <li class="nav-item">
            <span class="nav-link text-muted">
                Usuario: <b><?= e($_SESSION['user'] ?? '') ?></b>
                <span class="badge badge-<?= isJefe() ? 'primary' : 'info' ?> ml-1"><?= e($_SESSION['rol'] ?? '') ?></span>
            </span>
        </li>
        <li class="nav-item">
            <a class="nav-link text-danger" href="?logout=1">
                <i class="fas fa-sign-out-alt"></i> Salir
            </a>
        </li>
    </ul>
</nav>
