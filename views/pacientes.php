<?php
declare(strict_types=1);
/** @var string $busqueda */
/** @var array<int, array<string, mixed>> $pacientes */
?>
<div class="card card-sm">
    <div class="card-body p-3">
        <form method="get" action="index.php" class="row align-items-center">
            <input type="hidden" name="view" value="pacientes">
            <div class="col-md-8 mb-2 mb-md-0">
                <input type="text" name="q" class="form-control" placeholder="Buscar por ID Paciente, RUT, Nombre o Apellido..." value="<?= e($busqueda) ?>">
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <button type="submit" class="btn btn-default btn-block">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>
            <div class="col-md-2 text-md-right">
                <button type="button" class="btn btn-primary btn-block" onclick="editarPaciente()">Nuevo Paciente</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-outline card-info">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold text-info">
            <i class="fas fa-address-book"></i> Directorio Clínico de Pacientes
        </h3>
        <span class="badge badge-info ml-auto"><?= count($pacientes) ?></span>
    </div>
    <div class="card-body table-responsive p-0 table-scroll-large">
        <table class="table table-hover table-head-fixed text-nowrap mb-0">
            <thead>
                <tr>
                    <th>RUT</th>
                    <th>Nombre Completo</th>
                    <th>Previsión</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pacientes)): ?>
                    <tr>
                        <td colspan="6" class="text-muted text-center p-3">No se encontraron pacientes.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pacientes as $p): ?>
                        <tr>
                            <td class="font-weight-bold"><?= e($p['rut']) ?></td>
                            <td><?= e($p['nombre'] . ' ' . $p['apellido']) ?></td>
                            <td><span class="badge badge-secondary"><?= e($p['prevision'] ?? 'FONASA') ?></span></td>
                            <td><?= !empty($p['telefono']) ? e($p['telefono']) : '<span class="text-muted">N/A</span>' ?></td>
                            <td><?= !empty($p['correo']) ? e($p['correo']) : '<span class="text-muted">N/A</span>' ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-info" onclick="editarPaciente(<?= e(json_encode($p, JSON_UNESCAPED_UNICODE)) ?>)" title="Editar Ficha">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
