<!-- Modal: Rechazar Solicitud -->
<div id="adminRejectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>❌ Rechazar Solicitud</h2>
            <button class="modal-close" onclick="closeModal('adminRejectModal')">&times;</button>
        </div>
        
        <div class="modal-body">
            <input type="hidden" id="reject_request_id">
            
            <div class="alert alert-warning">
                ⚠️ Estás a punto de rechazar esta solicitud. Debes proporcionar un motivo.
            </div>
            
            <div class="form-group">
                <label for="reject_comment">Motivo del Rechazo *</label>
                <textarea id="reject_comment" 
                          class="form-control" 
                          rows="4"
                          required
                          placeholder="Explica el motivo del rechazo..."></textarea>
                <small class="form-text">Este motivo será visible para el empleado</small>
            </div>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('adminRejectModal')">
                Cancelar
            </button>
            <button type="button" class="btn btn-danger" id="rejectBtn" onclick="submitRejection()">
                ❌ Rechazar Solicitud
            </button>
        </div>
    </div>
</div>