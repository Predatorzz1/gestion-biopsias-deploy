<?php
declare(strict_types=1);
/** @var string $view */
?>
<div class="modal fade" id="modal-paciente" tabindex="-1" role="dialog" aria-labelledby="modalPacienteLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h4 class="modal-title" id="modalPacienteLabel">Ficha del Paciente</h4>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">&times;</button>
            </div>
            <form method="post" action="index.php?view=<?= e($view) ?>">
                <?= csrfField() ?>
                <div class="modal-body row">
                    <input type="hidden" name="id_paciente_edit" id="id_paciente_edit">

                    <div class="col-md-4 form-group">
                        <label for="rut_paciente">RUT (Sin puntos, con guion):</label>
                        <input type="text" name="rut" id="rut_paciente" class="form-control" required placeholder="12345678-9" maxlength="12">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="nombre_paciente">Nombres:</label>
                        <input type="text" name="nombre" id="nombre_paciente" class="form-control" required maxlength="100">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="apellido_paciente">Apellidos:</label>
                        <input type="text" name="apellido" id="apellido_paciente" class="form-control" required maxlength="100">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="fecha_nacimiento">Fecha de Nacimiento:</label>
                        <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="prevision">Previsión:</label>
                        <select name="prevision" id="prevision" class="form-control">
                            <?php foreach (listaPrevisiones() as $prev): ?>
                                <option value="<?= e($prev) ?>"><?= e($prev) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="telefono_paciente">Teléfono:</label>
                        <input type="text" name="telefono" id="telefono_paciente" class="form-control" placeholder="+569..." maxlength="20">
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="correo_paciente">Correo Electrónico:</label>
                        <input type="email" name="correo" id="correo_paciente" class="form-control" maxlength="100">
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="direccion_paciente">Dirección:</label>
                        <input type="text" name="direccion" id="direccion_paciente" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" name="save_paciente" id="btn_save_paciente" class="btn btn-primary">Guardar Paciente</button>
                </div>
            </form>
        </div>
    </div>
</div>
