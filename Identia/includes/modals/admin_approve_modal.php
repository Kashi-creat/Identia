<!-- Modal: Aprobar Solicitud -->
<div id="adminApproveModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>✅ Aprobar Solicitud</h2>
            <button class="modal-close" onclick="closeModal('adminApproveModal')">&times;</button>
        </div>
        
        <div class="modal-body">
            <input type="hidden" id="approve_request_id">
            
            <div class="alert alert-success">
                ✅ Estás a punto de aprobar esta solicitud. El empleado será notificado automáticamente por email y recibirá una notificación en el sistema.
            </div>
            
            <div class="form-group">
                <label for="approve_comment">Comentario o Instrucciones (Opcional)</label>
                <textarea id="approve_comment" 
                          class="form-control" 
                          rows="4"
                          placeholder="Agrega un comentario, instrucciones adicionales o confirmación de detalles para el empleado..."></textarea>
                <small class="form-text">
                    💡 Este comentario será visible para el empleado en el detalle de su solicitud
                </small>
            </div>
            
            <div class="alert alert-info" style="margin-top: 1rem;">
                <strong>ℹ️ Nota importante:</strong>
                <ul style="margin: 0.5rem 0 0 1.2rem; padding: 0;">
                    <li>Si es una solicitud de vacaciones, los días serán descontados automáticamente del balance del empleado</li>
                    <li>El empleado recibirá una notificación inmediata</li>
                    <li>Esta acción quedará registrada en el historial</li>
                </ul>
            </div>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('adminApproveModal')">
                Cancelar
            </button>
            <button type="button" class="btn btn-primary" id="approveBtn" onclick="submitApproval()">
                ✅ Confirmar Aprobación
            </button>
        </div>
    </div>
</div>

<style>
/* Estilos específicos para el modal de aprobación */
#adminApproveModal .alert ul {
    font-size: 0.9rem;
    line-height: 1.6;
}

#adminApproveModal .alert ul li {
    margin-bottom: 0.3rem;
}

#adminApproveModal .modal-content {
    max-width: 600px;
}
</style>