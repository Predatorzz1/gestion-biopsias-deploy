<?php
declare(strict_types=1);
/** @var string $error */
$showDemoCredentials = envBool('APP_SHOW_DEMO_CREDENTIALS', false);
$demoAdminUser = (string) env('SEED_ADMIN_USER', 'admin');
$demoAdminPass = env('SEED_ADMIN_PASS');
$demoMedicoUser = (string) env('SEED_MEDICO_USER', 'medico');
$demoMedicoPass = env('SEED_MEDICO_PASS');
$hasDemoPasswords = is_string($demoAdminPass) && $demoAdminPass !== ''
    && is_string($demoMedicoPass) && $demoMedicoPass !== '';
?>
<div class="login-box">
    <div class="card card-outline card-primary shadow">
        <div class="card-header text-center">
            <h1 class="mb-0"><b>Hosp</b>Talca</h1>
            <small class="text-muted">Control y Alertas GES de Biopsias</small>
        </div>
        <div class="card-body">
            <p class="login-box-msg">Inicie sesión para gestionar</p>

            <?php if (!empty($error)): ?>
                <p class="text-danger text-center font-weight-bold"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post" action="index.php" autocomplete="on">
                <?= csrfField() ?>
                <div class="input-group mb-3">
                    <input type="text" name="username" class="form-control" placeholder="Usuario" required autofocus autocomplete="username">
                    <div class="input-group-append">
                        <div class="input-group-text"><span class="fas fa-user"></span></div>
                    </div>
                </div>
                <div class="input-group mb-3">
                    <input type="password" name="password" class="form-control" placeholder="Contraseña" required autocomplete="current-password">
                    <div class="input-group-append">
                        <div class="input-group-text"><span class="fas fa-lock"></span></div>
                    </div>
                </div>
                <button type="submit" name="login" class="btn btn-primary btn-block">
                    <i class="fas fa-sign-in-alt mr-1"></i> Ingresar
                </button>
            </form>

            <?php if ($showDemoCredentials): ?>
                <div class="mt-3 pt-3 border-top small text-muted demo-credentials-box">
                    <div class="font-weight-bold text-dark mb-1">
                        <i class="fas fa-info-circle text-primary"></i> Accesos de demostración:
                    </div>
                    <?php if ($hasDemoPasswords): ?>
                        <div class="d-flex justify-content-between">
                            <span><b>Jefe:</b> <code><?= e($demoAdminUser) ?></code> / <code><?= e($demoAdminPass) ?></code></span>
                            <span><b>Técnico:</b> <code><?= e($demoMedicoUser) ?></code> / <code><?= e($demoMedicoPass) ?></code></span>
                        </div>
                    <?php else: ?>
                        <p class="mb-0">
                            Las credenciales iniciales se generan al ejecutar <code>php database/seed.php</code>.
                            Revise los logs del contenedor o defina <code>SEED_ADMIN_PASS</code> y <code>SEED_MEDICO_PASS</code>.
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
