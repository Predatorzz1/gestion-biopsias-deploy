<?php
declare(strict_types=1);
/** @var string $view */
?>
<div class="modal fade" id="modal-usuario" tabindex="-1" role="dialog" aria-labelledby="modalUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" action="index.php?view=<?= e($view) ?>">
                <?= csrfField() ?>
                <div class="modal-header bg-dark">
                    <h5 class="modal-title" id="modalUsuarioLabel">Datos de Usuario</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_usuario_edit" id="id_usuario_edit">

                    <div class="form-group">
                        <label for="username_new">Nombre de Usuario (Login):</label>
                        <input type="text" name="username_new" id="username_new" class="form-control" required maxlength="50" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="password_new">Contraseña:</label>
                        <input type="password" name="password_new" id="password_new" class="form-control" required autocomplete="new-password">
                        <small id="password_help" class="form-text text-muted d-none">
                            Deje en blanco si no desea cambiar la contraseña actual.
                        </small>
                    </div>

                    <div class="form-group mb-0">
                        <label for="rol_new">Rol de Sistema:</label>
                        <select name="rol_new" id="rol_new" class="form-control" required>
                            <option value="TEC">TEC (Médico / Operador)</option>
                            <option value="JEFE">JEFE (Administrador)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" name="save_usuario" class="btn btn-dark">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
