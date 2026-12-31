<?php
declare(strict_types=1);
/** @var int $totalPac */
/** @var array{vencidas: int, peligro: int, alerta: int} $stats */
/** @var array<int, array<string, mixed>> $prioridad */
use App\BiopsiaService;
?>
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3><?= (int) $totalPac ?></h3>
                <p>Pacientes Totales</p>
            </div>
            <div class="icon"><i class="fas fa-users"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3><?= (int) $stats['alerta'] ?></h3>
                <p>En Alerta (6-10 días)</p>
            </div>
            <div class="icon"><i class="fas fa-exclamation"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-orange">
            <div class="inner">
                <h3><?= (int) $stats['peligro'] ?></h3>
                <p>En Peligro (&le; 5 días)</p>
            </div>
            <div class="icon"><i class="fas fa-radiation-alt"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3><?= (int) $stats['vencidas'] ?></h3>
                <p>Ya Vencidas</p>
            </div>
            <div class="icon"><i class="fas fa-skull-crossbones"></i></div>
        </div>
    </div>
</div>

<div class="card card-outline card-secondary">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title"><i class="fas fa-exclamation-triangle mr-1 text-warning"></i> Prioridad de Atención</h3>
        <span class="badge badge-secondary ml-auto"><?= count($prioridad) ?> pendientes</span>
    </div>
    <div class="card-body table-responsive p-0 table-scroll-dash">
        <table class="table table-striped table-head-fixed text-nowrap mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Paciente</th>
                    <th>Órgano</th>
                    <th>Vence en...</th>
                    <th>Estado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($prioridad)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted p-4">No hay biopsias pendientes en prioridad.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($prioridad as $d):
                        $days = (int) $d['dias_restantes'];
                        $sem = BiopsiaService::clasificarSemaforo($days);
                    ?>
                        <tr>
                            <td class="font-weight-bold">BIO-<?= (int) $d['id_biopsia'] ?></td>
                            <td>
                                <?= e(($d['nombre'] ?? '') . ' ' . ($d['apellido'] ?? '')) ?>
                                <small class="text-muted d-block"><?= e($d['rut'] ?? '') ?></small>
                            </td>
                            <td><?= e($d['organo']) ?></td>
                            <td class="font-weight-bold text-<?= e($sem['textClass']) ?>">
                                <?= $days < 0 ? 0 : $days ?> días
                            </td>
                            <td>
                                <span class="badge badge-<?= e($sem['badge']) ?>"><?= e($sem['texto']) ?></span>
                            </td>
                            <td>
                                <?php if (isJefe()): ?>
                                    <form action="enviar_alerta_manual.php" method="POST" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_biopsia" value="<?= (int) $d['id_biopsia'] ?>">
                                        <button type="submit" class="btn btn-warning btn-sm">
                                            <i class="fas fa-envelope"></i> Avisar
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small"><i class="fas fa-lock"></i> Solo Jefe</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
