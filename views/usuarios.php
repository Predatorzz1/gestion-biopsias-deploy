<?php
declare(strict_types=1);
/** @var array<int, array<string, mixed>> $usuarios */
?>
<div class="card card-outline card-dark">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mt-1"><i class="fas fa-users-cog mr-1"></i> Gestión de Accesos</h3>
        <div class="card-tools ml-auto">
            <button type="button" class="btn btn-primary btn-sm" onclick="editarUsuario()">
                <i class="fas fa-user-plus"></i> Nuevo Usuario
            </button>
        </div>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover text-nowrap mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Rol</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= (int) $u['id_usuario'] ?></td>
                        <td class="font-weight-bold"><?= e($u['username']) ?></td>
                        <td>
                            <span class="badge badge-<?= strtoupper((string) $u['rol']) === 'JEFE' ? 'primary' : 'info' ?>">
                                <?= e($u['rol']) ?>
                            </span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-info" onclick="editarUsuario(<?= e(json_encode($u, JSON_UNESCAPED_UNICODE)) ?>)" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ((int) $u['id_usuario'] !== (int) ($_SESSION['id'] ?? 0)): ?>
                                <form method="post" action="index.php?view=usuarios" class="d-inline" onsubmit="return confirm('¿Seguro que desea eliminar a este usuario?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                    <button type="submit" name="delete_usuario" class="btn btn-sm btn-danger" title="Eliminar">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
