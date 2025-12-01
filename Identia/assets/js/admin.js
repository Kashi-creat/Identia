/**
 * Admin Dashboard JavaScript
 * Identia HR System
 */

// ===== VER DETALLE DE SOLICITUD =====
async function viewRequestDetail(requestId) {
    openModal('adminRequestDetailModal');
    
    const content = document.getElementById('adminRequestDetailContent');
    content.innerHTML = `
        <div class="loading-spinner">
            <div class="spinner"></div>
            <p>Cargando información...</p>
        </div>
    `;
    
    try {
        const response = await fetch(`api/get_admin_request_detail.php?id=${requestId}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            const request = data.request;
            
            const statusClass = {
                'pendiente': 'badge-warning',
                'aprobado': 'badge-success',
                'rechazado': 'badge-danger'
            };
            
            const statusLabel = {
                'pendiente': 'Pendiente',
                'aprobado': 'Aprobado',
                'rechazado': 'Rechazado'
            };
            
            const typeLabel = {
                'vacaciones': '📅 Vacaciones',
                'permiso_ausencia': '🏥 Permiso de Ausencia',
                'cambio_datos': '✏️ Cambio de Datos',
                'otro': '📋 Otra Solicitud'
            };
            
            content.innerHTML = `
                <div class="request-detail">
                    <div class="form-group">
                        <label>Empleado</label>
                        <p><strong>${escapeHtml(request.employee_name)}</strong></p>
                        <p style="font-size: 0.9rem; color: var(--texto-secundario);">
                            ${escapeHtml(request.department || 'Sin departamento')} - 
                            ${escapeHtml(request.position || 'Sin puesto')}
                        </p>
                    </div>
                    
                    <div class="form-group">
                        <label>Email / Usuario</label>
                        <p>${escapeHtml(request.email)} / ${escapeHtml(request.username)}</p>
                    </div>
                    
                    ${request.phone ? `
                        <div class="form-group">
                            <label>Teléfono</label>
                            <p>${escapeHtml(request.phone)}</p>
                        </div>
                    ` : ''}
                    
                    <hr style="border: 1px solid rgba(59, 130, 246, 0.1); margin: 1.5rem 0;">
                    
                    <div class="form-group">
                        <label>Tipo de Solicitud</label>
                        <p>${typeLabel[request.type] || request.type}</p>
                    </div>
                    
                    <div class="form-group">
                        <label>Estado</label>
                        <span class="badge ${statusClass[request.status]}">
                            ${statusLabel[request.status]}
                        </span>
                    </div>
                    
                    ${request.start_date ? `
                        <div class="form-group">
                            <label>Fecha de Inicio</label>
                            <p>${formatDate(request.start_date)}</p>
                        </div>
                    ` : ''}
                    
                    ${request.end_date ? `
                        <div class="form-group">
                            <label>Fecha de Fin</label>
                            <p>${formatDate(request.end_date)}</p>
                            ${request.start_date ? `
                                <small style="color: var(--texto-secundario);">
                                    Total: ${calculateDays(request.start_date, request.end_date)} días
                                </small>
                            ` : ''}
                        </div>
                    ` : ''}
                    
                    <div class="form-group">
                        <label>Descripción</label>
                        <p style="white-space: pre-wrap;">${escapeHtml(request.description)}</p>
                    </div>
                    
                    ${request.admin_comment ? `
                        <div class="form-group">
                            <label>Comentario del Administrador</label>
                            <div class="alert alert-info">
                                ${escapeHtml(request.admin_comment)}
                            </div>
                        </div>
                    ` : ''}
                    
                    <div class="form-group">
                        <label>Fecha de Solicitud</label>
                        <p>${formatDateTime(request.created_at)}</p>
                    </div>
                    
                    ${request.updated_at !== request.created_at ? `
                        <div class="form-group">
                            <label>Última Actualización</label>
                            <p>${formatDateTime(request.updated_at)}</p>
                        </div>
                    ` : ''}
                </div>
                
                ${request.status === 'pendiente' ? `
                    <div class="modal-footer" style="margin-top: 2rem;">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('adminRequestDetailModal')">
                            Cerrar
                        </button>
                        <button type="button" class="btn btn-danger" onclick="closeModal('adminRequestDetailModal'); rejectRequestModal(${request.id});">
                            ❌ Rechazar
                        </button>
                        <button type="button" class="btn btn-primary" onclick="closeModal('adminRequestDetailModal'); approveRequestModal(${request.id});">
                            ✅ Aprobar
                        </button>
                    </div>
                ` : ''}
            `;
        } else {
            content.innerHTML = `
                <div class="alert alert-danger">
                    ${data.message || 'Error al cargar la solicitud'}
                </div>
            `;
        }
    } catch (error) {
        console.error('Error:', error);
        content.innerHTML = `
            <div class="alert alert-danger">
                Error al cargar los detalles. Por favor intenta nuevamente.
            </div>
        `;
    }
}

// ===== APROBAR SOLICITUD =====
function approveRequestModal(requestId) {
    openModal('adminApproveModal');
    document.getElementById('approve_request_id').value = requestId;
    document.getElementById('approve_comment').value = '';
}

async function submitApproval() {
    const requestId = document.getElementById('approve_request_id').value;
    const btn = document.getElementById('approveBtn');
    
    try {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner" style="width: 20px; height: 20px; display: inline-block;"></span> Procesando...';
        
        const formData = new FormData();
        formData.append('action', 'approve_request');
        formData.append('request_id', requestId);
        
        const response = await fetch(window.location.href, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });
        
        const result = await response.json();
        
        btn.disabled = false;
        btn.innerHTML = '✅ Aprobar Solicitud';
        
        if (result.success) {
            showNotification(result.message, 'success');
            closeModal('adminApproveModal');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            showNotification(result.message, 'danger');
        }
        
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error al procesar la aprobación', 'danger');
        btn.disabled = false;
        btn.innerHTML = '✅ Aprobar Solicitud';
    }
}

// ===== RECHAZAR SOLICITUD =====
function rejectRequestModal(requestId) {
    openModal('adminRejectModal');
    document.getElementById('reject_request_id').value = requestId;
    document.getElementById('reject_comment').value = '';
}

async function submitRejection() {
    const requestId = document.getElementById('reject_request_id').value;
    const comment = document.getElementById('reject_comment').value;
    const btn = document.getElementById('rejectBtn');
    
    if (!comment.trim()) {
        showNotification('Debes proporcionar un motivo de rechazo', 'warning');
        return;
    }
    
    try {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner" style="width: 20px; height: 20px; display: inline-block;"></span> Procesando...';
        
        const formData = new FormData();
        formData.append('action', 'reject_request');
        formData.append('request_id', requestId);
        formData.append('comment', comment);
        
        const response = await fetch(window.location.href, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });
        
        const result = await response.json();
        
        btn.disabled = false;
        btn.innerHTML = '❌ Rechazar Solicitud';
        
        if (result.success) {
            showNotification(result.message, 'success');
            closeModal('adminRejectModal');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            showNotification(result.message, 'danger');
        }
        
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error al procesar el rechazo', 'danger');
        btn.disabled = false;
        btn.innerHTML = '❌ Rechazar Solicitud';
    }
}

// ===== UTILITY FUNCTIONS =====
function calculateDays(startDate, endDate) {
    const start = new Date(startDate);
    const end = new Date(endDate);
    const diffTime = Math.abs(end - start);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
    return diffDays;
}

console.log('Admin JS loaded successfully');