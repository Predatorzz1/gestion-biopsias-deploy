<?php
declare(strict_types=1);
/** @var string $busqueda */
/** @var array<int, array<string, mixed>> $auditoriaBiopsias */
/** @var array<int, array<string, mixed>> $auditoriaPacientes */
/** @var array<int, array<string, mixed>> $auditoriaUsuarios */
?>
<div class="card card-sm">
    <div class="card-body p-3">
        <form method="get" action="index.php" class="row align-items-center">
            <input type="hidden" name="view" value="auditoria">
            <div class="col-md-10 mb-2 mb-md-0">
                <input type="text" name="q" class="form-control" placeholder="Buscar por ID, Acción (INSERT/UPDATE/DELETE) o Usuario..." value="<?= e($busqueda) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-default btn-block">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card card-outline card-danger">
    <div class="card-header p-0 pt-1 border-bottom-0">
        <ul class="nav nav-tabs" id="audit-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="tab-biopsias-tab" data-toggle="pill" href="#tab-biopsias" role="tab" aria-controls="tab-biopsias" aria-selected="true">
                    <i class="fas fa-microscope"></i> Auditoría Biopsias
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-pacientes-tab" data-toggle="pill" href="#tab-pacientes" role="tab" aria-controls="tab-pacientes" aria-selected="false">
                    <i class="fas fa-users"></i> Auditoría Pacientes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-usuarios-tab" data-toggle="pill" href="#tab-usuarios" role="tab" aria-controls="tab-usuarios" aria-selected="false">
                    <i class="fas fa-user-shield"></i> Auditoría Usuarios
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content" id="audit-tabs-content">
            <!-- Tab Biopsias -->
            <div class="tab-pane fade show active" id="tab-biopsias" role="tabpanel" aria-labelledby="tab-biopsias-tab">
                <div class="table-responsive">
                    <table class="table table-sm table-hover text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>ID Audit</th>
                                <th>ID Biopsia</th>
                                <th>Acción</th>
                                <th>Usuario</th>
                                <th>Fecha y Hora</th>
                                <th>Est. Anterior</th>
                                <th>Est. Nuevo</th>
                                <th>Detalles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($auditoriaBiopsias)): ?>
                                <tr><td colspan="8" class="text-center text-muted">Sin registros</td></tr>
                            <?php else: ?>
                                <?php foreach ($auditoriaBiopsias as $ab):
                                    $badgeAcc = $ab['accion'] === 'DELETE' ? 'danger' : ($ab['accion'] === 'UPDATE' ? 'warning' : 'success');
                                ?>
                                    <tr>
                                        <td><?= (int) $ab['id_auditoria'] ?></td>
                                        <td class="font-weight-bold">BIO-<?= (int) $ab['id_biopsia'] ?></td>
                                        <td><span class="badge badge-<?= e($badgeAcc) ?>"><?= e($ab['accion']) ?></span></td>
                                        <td><?= e($ab['usuario']) ?></td>
                                        <td><?= e(formatDateTimeDMY($ab['fecha'] ?? null)) ?></td>
                                        <td class="text-muted"><?= e($ab['estado_anterior'] ?? '-') ?></td>
                                        <td class="text-primary"><?= e($ab['estado_nuevo'] ?? '-') ?></td>
                                        <td>
                                            <button type="button" class="btn btn-xs btn-secondary"
                                                data-antes="<?= e($ab['datos_anteriores'] ?? '{}') ?>"
                                                data-despues="<?= e($ab['datos_nuevos'] ?? '{}') ?>"
                                                onclick="verModalAuditoria(this)">
                                                <i class="fas fa-eye"></i> Ver Cambios
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Pacientes -->
            <div class="tab-pane fade" id="tab-pacientes" role="tabpanel" aria-labelledby="tab-pacientes-tab">
                <div class="table-responsive">
                    <table class="table table-sm table-hover text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>ID Audit</th>
                                <th>ID Paciente</th>
                                <th>Acción</th>
                                <th>Usuario</th>
                                <th>Fecha y Hora</th>
                                <th>Detalles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($auditoriaPacientes)): ?>
                                <tr><td colspan="6" class="text-center text-muted">Sin registros</td></tr>
                            <?php else: ?>
                                <?php foreach ($auditoriaPacientes as $ap):
                                    $badgeAcc = $ap['accion'] === 'DELETE' ? 'danger' : ($ap['accion'] === 'UPDATE' ? 'warning' : 'success');
                                ?>
                                    <tr>
                                        <td><?= (int) $ap['id_auditoria'] ?></td>
                                        <td class="font-weight-bold">PAC-<?= (int) $ap['id_paciente'] ?></td>
                                        <td><span class="badge badge-<?= e($badgeAcc) ?>"><?= e($ap['accion']) ?></span></td>
                                        <td><?= e($ap['usuario']) ?></td>
                                        <td><?= e(formatDateTimeDMY($ap['fecha'] ?? null)) ?></td>
                                        <td>
                                            <button type="button" class="btn btn-xs btn-secondary"
                                                data-antes="<?= e($ap['datos_anteriores'] ?? '{}') ?>"
                                                data-despues="<?= e($ap['datos_nuevos'] ?? '{}') ?>"
                                                onclick="verModalAuditoria(this)">
                                                <i class="fas fa-eye"></i> Ver Cambios
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Usuarios -->
            <div class="tab-pane fade" id="tab-usuarios" role="tabpanel" aria-labelledby="tab-usuarios-tab">
                <div class="table-responsive">
                    <table class="table table-sm table-hover text-nowrap">
                        <thead class="bg-light">
                            <tr>
                                <th>ID Audit</th>
                                <th>ID Usuario</th>
                                <th>Acción</th>
                                <th>Usuario</th>
                                <th>Fecha y Hora</th>
                                <th>Detalles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($auditoriaUsuarios)): ?>
                                <tr><td colspan="6" class="text-center text-muted">Sin registros</td></tr>
                            <?php else: ?>
                                <?php foreach ($auditoriaUsuarios as $au):
                                    $badgeAcc = $au['accion'] === 'DELETE' ? 'danger' : ($au['accion'] === 'UPDATE' ? 'warning' : 'success');
                                ?>
                                    <tr>
                                        <td><?= (int) $au['id_auditoria'] ?></td>
                                        <td class="font-weight-bold">USR-<?= (int) $au['id_usuario'] ?></td>
                                        <td><span class="badge badge-<?= e($badgeAcc) ?>"><?= e($au['accion']) ?></span></td>
                                        <td><?= e($au['usuario']) ?></td>
                                        <td><?= e(formatDateTimeDMY($au['fecha'] ?? null)) ?></td>
                                        <td>
                                            <button type="button" class="btn btn-xs btn-secondary"
                                                data-antes="<?= e($au['datos_anteriores'] ?? '{}') ?>"
                                                data-despues="<?= e($au['datos_nuevos'] ?? '{}') ?>"
                                                onclick="verModalAuditoria(this)">
                                                <i class="fas fa-eye"></i> Ver Cambios
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
