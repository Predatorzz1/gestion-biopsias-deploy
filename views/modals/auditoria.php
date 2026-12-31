<?php
declare(strict_types=1);
?>
<div class="modal fade" id="modal-auditoria-detalle" tabindex="-1" role="dialog" aria-labelledby="modalAuditoriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark">
                <h5 class="modal-title" id="modalAuditoriaLabel">
                    <i class="fas fa-history"></i> Detalle Histórico del Registro
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="card card-outline card-warning h-100">
                            <div class="card-header"><h3 class="card-title">Datos Antes del Movimiento</h3></div>
                            <div class="card-body bg-light audit-json-box" id="audit-antes"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card card-outline card-success h-100">
                            <div class="card-header"><h3 class="card-title">Datos Después del Movimiento</h3></div>
                            <div class="card-body bg-light audit-json-box" id="audit-despues"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
