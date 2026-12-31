<?php
declare(strict_types=1);
/** @var string $busqueda */
/** @var array<int, array<string, mixed>> $biopsiasPendientes */
/** @var array<int, array<string, mixed>> $biopsiasConcluidas */
?>
<div class="card card-sm">
    <div class="card-body p-3">
        <form method="get" action="index.php" class="row align-items-center">
            <input type="hidden" name="view" value="gestion">
            <div class="col-md-6 mb-2 mb-md-0">
                <input type="text" name="q" class="form-control" placeholder="Buscar por ID Biopsia, ID Paciente, RUT u Órgano..." value="<?= e($busqueda) ?>">
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <button type="submit" class="btn btn-default btn-block">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>
            <div class="col-md-4 text-md-right action-buttons-mobile">
                <button type="button" class="btn btn-secondary" onclick="editarPaciente()">Nuevo Paciente</button>
                <button type="button" class="btn btn-primary" onclick="editarBiopsia()">Nueva Biopsia</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold text-primary">
            <i class="fas fa-clock"></i> Biopsias en Curso (Pendientes)
        </h3>
        <span class="badge badge-primary ml-auto"><?= count($biopsiasPendientes) ?></span>
    </div>
    <div class="card-body table-responsive p-0 table-scroll-medium">
        <table class="table table-hover table-head-fixed text-nowrap mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Paciente</th>
                    <th>Órgano</th>
                    <th>Ingreso</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($biopsiasPendientes)): ?>
                    <tr>
                        <td colspan="5" class="text-muted text-center p-3">No hay biopsias pendientes que coincidan con el filtro.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($biopsiasPendientes as $r): ?>
                        <tr>
                            <td class="font-weight-bold">BIO-<?= (int) $r['id_biopsia'] ?></td>
                            <td>
                                <?= e($r['nombre'] . ' ' . $r['apellido']) ?>
                                <small class="text-muted d-block"><?= e($r['rut']) ?></small>
                            </td>
                            <td><?= e($r['organo']) ?></td>
                            <td><?= e(formatDateDMY($r['fecha_ingreso'] ?? null)) ?></td>
                            <td>
                                <form method="post" action="index.php?view=gestion" class="d-inline" onsubmit="return confirm('¿Marcar esta biopsia como concluida?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id_biopsia" value="<?= (int) $r['id_biopsia'] ?>">
                                    <button type="submit" name="conclude_biopsia" class="btn btn-sm btn-success" title="Finalizar Trámite">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>

                                <button type="button" class="btn btn-sm btn-info" onclick="editarBiopsia(<?= e(json_encode($r, JSON_UNESCAPED_UNICODE)) ?>)" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>

                                <?php if (isJefe()): ?>
                                    <form method="post" action="index.php?view=gestion" class="d-inline" onsubmit="return confirm('¿Seguro que desea eliminar esta biopsia permanentemente?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_biopsia" value="<?= (int) $r['id_biopsia'] ?>">
                                        <button type="submit" name="delete_biopsia" class="btn btn-sm btn-danger" title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card card-outline card-success mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold text-success">
            <i class="fas fa-check-circle"></i> Historial de Biopsias Concluidas
        </h3>
        <span class="badge badge-success ml-auto"><?= count($biopsiasConcluidas) ?></span>
    </div>
    <div class="card-body table-responsive p-0 table-scroll-medium">
        <table class="table table-hover table-head-fixed text-nowrap mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Paciente</th>
                    <th>Órgano</th>
                    <th>Ingreso</th>
                    <th>Fecha Término</th>
                    <th>Estado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($biopsiasConcluidas)): ?>
                    <tr>
                        <td colspan="7" class="text-muted text-center p-3">No hay biopsias finalizadas en el historial.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($biopsiasConcluidas as $c): ?>
                        <tr>
                            <td class="font-weight-bold">BIO-<?= (int) $c['id_biopsia'] ?></td>
                            <td>
                                <?= e($c['nombre'] . ' ' . $c['apellido']) ?>
                                <small class="text-muted d-block"><?= e($c['rut']) ?></small>
                            </td>
                            <td><?= e($c['organo']) ?></td>
                            <td><?= e(formatDateDMY($c['fecha_ingreso'] ?? null)) ?></td>
                            <td class="text-success font-weight-bold">
                                <?= e(formatDateDMY($c['fecha_salida'] ?? null, 'Sin fecha registrada')) ?>
                            </td>
                            <td><span class="badge badge-success">Concluida</span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-info" onclick="editarBiopsia(<?= e(json_encode($c, JSON_UNESCAPED_UNICODE)) ?>)" title="Editar">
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
