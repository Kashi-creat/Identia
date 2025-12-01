/**
 * Dashboard JavaScript
 * Identia HR System
 */

// ===== MODAL FUNCTIONS =====
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = 'auto';
        
        // Limpiar formulario si existe
        const form = modal.querySelector('form');
        if (form) {
            form.reset();
        }
    }
}

// Cerrar modal al hacer clic fuera
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        closeModal(e.target.id);
    }
});

// Cerrar modal con tecla ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.show');
        modals.forEach(modal => closeModal(modal.id));
    }
});

// ===== FORM SUBMISSION =====
async function submitForm(form, modalId) {
    try {
        // Mostrar indicador de carga
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner" style="width: 20px; height: 20px; display: inline-block;"></span> Enviando...';
        
        // Obtener datos del formulario
        const formData = new FormData(form);
        
        // Enviar petición AJAX
        const response = await fetch('empleado_dashboard.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });
        
        const result = await response.json();
        
        // Restaurar botón
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        // Mostrar mensaje
        if (result.success) {
            showNotification(result.message, 'success');
            closeModal(modalId);
            
            // Recargar página después de un momento
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showNotification(result.message, 'danger');
        }
        
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error al procesar la solicitud. Por favor intenta nuevamente.', 'danger');
        
        // Restaurar botón en caso de error
        const submitBtn = form.querySelector('button[type="submit"]');
        submitBtn.disabled = false;
    }
}

// ===== NOTIFICATIONS =====
function showNotification(message, type = 'info') {
    // Crear elemento de notificación
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.style.position = 'fixed';
    notification.style.top = '2rem';
    notification.style.right = '2rem';
    notification.style.zIndex = '10000';
    notification.style.minWidth = '300px';
    notification.style.maxWidth = '500px';
    notification.innerHTML = message;
    
    // Agregar al body
    document.body.appendChild(notification);
    
    // Animar entrada
    setTimeout(() => {
        notification.style.animation = 'slideIn 0.3s ease';
    }, 10);
    
    // Remover después de 5 segundos
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 5000);
}

// Agregar animación de salida al CSS dinámicamente
const style = document.createElement('style');
style.textContent = `
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// ===== MENU TOGGLE =====
function toggleMenu() {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.querySelector('.menu-toggle');
    const overlay = document.getElementById('sidebarOverlay');
    
    sidebar.classList.toggle('active');
    menuToggle.classList.toggle('active');
    
    if (overlay) {
        overlay.classList.toggle('active');
    }
    
    // Cambiar ícono
    const menuIcon = menuToggle.querySelector('.menu-icon');
    if (menuIcon) {
        menuIcon.textContent = sidebar.classList.contains('active') ? '✕' : '☰';
    }
}

// Cerrar menú al hacer clic en el overlay
document.addEventListener('click', function(e) {
    if (e.target.id === 'sidebarOverlay') {
        const sidebar = document.getElementById('sidebar');
        const menuToggle = document.querySelector('.menu-toggle');
        const overlay = document.getElementById('sidebarOverlay');
        
        sidebar.classList.remove('active');
        menuToggle.classList.remove('active');
        overlay.classList.remove('active');
        
        // Restaurar ícono
        const menuIcon = menuToggle.querySelector('.menu-icon');
        if (menuIcon) menuIcon.textContent = '☰';
    }
});

// Cerrar menú al hacer clic fuera (mobile)
document.querySelector('.main-content')?.addEventListener('click', () => {
    if (window.innerWidth <= 768) {
        const sidebar = document.getElementById('sidebar');
        const menuToggle = document.querySelector('.menu-toggle');
        const overlay = document.getElementById('sidebarOverlay');
        
        sidebar.classList.remove('active');
        menuToggle.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
        
        // Restaurar ícono
        const menuIcon = menuToggle.querySelector('.menu-icon');
        if (menuIcon) menuIcon.textContent = '☰';
    }
});

// ===== VIEW REQUEST DETAIL =====
async function viewRequest(requestId) {
    openModal('requestDetailModal');
    
    const content = document.getElementById('requestDetailContent');
    content.innerHTML = `
        <div class="loading-spinner">
            <div class="spinner"></div>
            <p>Cargando información...</p>
        </div>
    `;
    
    try {
        const response = await fetch(`get_request_detail.php?id=${requestId}`, {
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
                        </div>
                    ` : ''}
                    
                    <div class="form-group">
                        <label>Descripción</label>
                        <p>${escapeHtml(request.description)}</p>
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

// ===== UTILITY FUNCTIONS =====
function formatDate(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('es-AR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

function formatDateTime(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('es-AR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ===== AUTO-DISMISS ALERTS =====
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert:not(.alert-info):not(.alert-warning)');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.3s, transform 0.3s';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});

// ===== FORM VALIDATION =====
document.addEventListener('DOMContentLoaded', function() {
    // Validación de fechas en formulario de vacaciones
    const startDate = document.getElementById('vacation_start_date');
    const endDate = document.getElementById('vacation_end_date');
    
    if (startDate && endDate) {
        startDate.addEventListener('change', function() {
            endDate.min = this.value;
        });
    }
    
    // Validación de fechas en formulario de solicitud
    const reqStartDate = document.getElementById('request_start_date');
    const reqEndDate = document.getElementById('request_end_date');
    
    if (reqStartDate && reqEndDate) {
        reqStartDate.addEventListener('change', function() {
            reqEndDate.min = this.value;
        });
    }
});

// ===== PREVENT DOUBLE SUBMISSION =====
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                setTimeout(() => {
                    submitBtn.disabled = false;
                }, 2000);
            }
        });
    });
});

console.log('Dashboard JS loaded successfully');