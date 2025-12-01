<!-- Modal: Detalle de Solicitud -->
<div id="requestDetailModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>👁️ Detalle de Solicitud</h2>
            <button class="modal-close" onclick="closeModal('requestDetailModal')">&times;</button>
        </div>
        
        <div id="requestDetailContent" class="modal-body">
            <div class="loading-spinner">
                <div class="spinner"></div>
                <p>Cargando información...</p>
            </div>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('requestDetailModal')">
                Cerrar
            </button>
        </div>
    </div>
</div>