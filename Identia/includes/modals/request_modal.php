<!-- Modal: Nueva Solicitud -->
<div id="requestModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>📝 Nueva Solicitud</h2>
            <button class="modal-close" onclick="closeModal('requestModal')">&times;</button>
        </div>
        
        <form id="requestForm" class="modal-form">
            <input type="hidden" name="action" value="create_request">
            
            <div class="form-group">
                <label for="request_type">Tipo de Solicitud *</label>
                <select id="request_type" name="type" class="form-control" required onchange="toggleDateFields(this.value)">
                    <option value="">Seleccionar tipo...</option>
                    <option value="vacaciones">📅 Vacaciones</option>
                    <option value="permiso_ausencia">🏥 Permiso de Ausencia</option>
                    <option value="cambio_datos">✏️ Cambio de Datos Personales</option>
                    <option value="otro">📋 Otra Solicitud</option>
                </select>
            </div>
            
            <div id="dateFields" style="display: none;">
                <div class="form-group">
                    <label for="request_start_date">Fecha de Inicio</label>
                    <input type="date" 
                           id="request_start_date" 
                           name="start_date" 
                           class="form-control"
                           min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="request_end_date">Fecha de Fin</label>
                    <input type="date" 
                           id="request_end_date" 
                           name="end_date" 
                           class="form-control"
                           min="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="request_description">Descripción / Motivo *</label>
                <textarea id="request_description" 
                          name="description" 
                          class="form-control" 
                          rows="5"
                          required
                          placeholder="Describe detalladamente tu solicitud..."></textarea>
                <small class="form-text">Proporciona toda la información relevante para que tu solicitud sea procesada correctamente.</small>
            </div>
            
            <div class="alert alert-warning">
                ⚠️ <strong>Nota:</strong> Para solicitudes de vacaciones, te recomendamos usar el botón específico de "Solicitar Vacaciones" para un proceso más rápido.
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('requestModal')">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-primary">
                    ✓ Enviar Solicitud
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Mostrar/ocultar campos de fecha según el tipo
function toggleDateFields(type) {
    const dateFields = document.getElementById('dateFields');
    const startDate = document.getElementById('request_start_date');
    const endDate = document.getElementById('request_end_date');
    
    if (type === 'vacaciones' || type === 'permiso_ausencia') {
        dateFields.style.display = 'block';
        startDate.required = true;
        endDate.required = type === 'vacaciones';
    } else {
        dateFields.style.display = 'none';
        startDate.required = false;
        endDate.required = false;
        startDate.value = '';
        endDate.value = '';
    }
}

// Manejar envío del formulario
document.getElementById('requestForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    submitForm(this, 'requestModal');
});
</script>