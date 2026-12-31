<?php
declare(strict_types=1);
/** @var string $view */
/** @var array<int, array<string, mixed>> $pacientesSelect */
?>
<div class="modal fade" id="modal-biopsia" tabindex="-1" role="dialog" aria-labelledby="modalBiopsiaLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="index.php?view=<?= e($view) ?>">
                <?= csrfField() ?>
                <div class="modal-header bg-primary">
                    <h5 class="modal-title" id="modalBiopsiaLabel">Datos Biopsia</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_biopsia_edit" id="id_biopsia_edit">

                    <div class="form-group">
                        <label for="id_paciente">Paciente:</label>
                        <select name="id_paciente" id="id_paciente" class="form-control" required>
                            <?php foreach ($pacientesSelect as $p): ?>
                                <option value="<?= (int) $p['id_paciente'] ?>"><?= e($p['rut'] . ' - ' . $p['apellido']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="organo">Órgano:</label>
                        <select name="organo" id="organo" class="form-control" required>
                            <?php foreach (listaOrganos() as $org): ?>
                                <option value="<?= e($org) ?>"><?= e($org) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="fecha_ingreso">Fecha Ingreso:</label>
                        <input type="date" name="fecha_ingreso" id="fecha_ingreso" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="observaciones">Observaciones:</label>
                        <textarea name="observaciones" id="observaciones" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="form-group mb-0">
                        <label for="estado">Estado del Trámite:</label>
                        <select name="estado" id="estado" class="form-control">
                            <option value="Pendiente">Pendiente (En proceso)</option>
                            <option value="Concluida">Concluida (Finalizada)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" name="save_biopsia" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
