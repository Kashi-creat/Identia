<!-- Modal: Solicitar Vacaciones -->
<div id="vacationModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>📅 Solicitar Vacaciones</h2>
            <button class="modal-close" onclick="closeModal('vacationModal')">&times;</button>
        </div>
        
        <form id="vacationForm" class="modal-form">
            <input type="hidden" name="action" value="request_vacation">
            
            <div class="form-group">
                <label for="vacation_start_date">Fecha de Inicio *</label>
                <input type="date" 
                       id="vacation_start_date" 
                       name="start_date" 
                       class="form-control" 
                       required
                       min="<?php echo date('Y-m-d'); ?>">
            </div>
            
            <div class="form-group">
                <label for="vacation_end_date">Fecha de Fin *</label>
                <input type="date" 
                       id="vacation_end_date" 
                       name="end_date" 
                       class="form-control" 
                       required
                       min="<?php echo date('Y-m-d'); ?>">
            </div>
            
            <div class="form-group">
                <label>Días solicitados: <span id="days_count" class="highlight">0</span></label>
                <label>Días disponibles: <span class="highlight"><?php echo $vacation_balance['available_days']; ?></span></label>
            </div>
            
            <div class="form-group">
                <label for="vacation_description">Motivo / Comentarios</label>
                <textarea id="vacation_description" 
                          name="description" 
                          class="form-control" 
                          rows="3"
                          placeholder="Opcional: Agrega detalles sobre tu solicitud..."></textarea>
            </div>
            
            <div class="alert alert-info">
                ℹ️ Tu solicitud será revisada por el departamento de Recursos Humanos. Recibirás una notificación cuando sea procesada.
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('vacationModal')">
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
// Calcular días automáticamente
document.getElementById('vacation_start_date')?.addEventListener('change', calculateDays);
document.getElementById('vacation_end_date')?.addEventListener('change', calculateDays);

function calculateDays() {
    const startDate = document.getElementById('vacation_start_date').value;
    const endDate = document.getElementById('vacation_end_date').value;
    
    if (startDate && endDate) {
        const start = new Date(startDate);
        const end = new Date(endDate);
        const diffTime = Math.abs(end - start);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
        
        document.getElementById('days_count').textContent = diffDays;
        
        // Validar que end sea mayor o igual a start
        if (end < start) {
            document.getElementById('vacation_end_date').setCustomValidity('La fecha de fin debe ser posterior a la fecha de inicio');
        } else {
            document.getElementById('vacation_end_date').setCustomValidity('');
        }
    }
}

// Manejar envío del formulario
document.getElementById('vacationForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    submitForm(this, 'vacationModal');
});
</script>