<!-- Modal: Enviar Mensaje -->
<div id="messageModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>💬 Nuevo Mensaje</h2>
            <button class="modal-close" onclick="closeModal('messageModal')">&times;</button>
        </div>
        
        <form id="messageForm" class="modal-form">
            <input type="hidden" name="action" value="send_message">
            
            <div class="form-group">
                <label for="message_receiver">Destinatario *</label>
                <select id="message_receiver" name="receiver_id" class="form-control" required>
                    <option value="">Seleccionar destinatario...</option>
                    <?php
                    $users = getUsersForMessages($pdo, $user_id);
                    $current_role = '';
                    foreach ($users as $u):
                        // Agrupar por rol
                        if ($current_role !== $u['role']):
                            if ($current_role !== '') echo '</optgroup>';
                            $role_labels = [
                                'admin' => 'Administradores',
                                'rrhh' => 'Recursos Humanos',
                                'empleado' => 'Empleados'
                            ];
                            echo '<optgroup label="' . ($role_labels[$u['role']] ?? 'Otros') . '">';
                            $current_role = $u['role'];
                        endif;
                    ?>
                        <option value="<?php echo $u['id']; ?>">
                            <?php echo htmlspecialchars($u['name']); ?>
                            <?php if ($u['position']): ?>
                                - <?php echo htmlspecialchars($u['position']); ?>
                            <?php endif; ?>
                        </option>
                    <?php 
                    endforeach;
                    if ($current_role !== '') echo '</optgroup>';
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="message_subject">Asunto *</label>
                <input type="text" 
                       id="message_subject" 
                       name="subject" 
                       class="form-control" 
                       required
                       maxlength="150"
                       placeholder="Asunto del mensaje">
            </div>
            
            <div class="form-group">
                <label for="message_body">Mensaje *</label>
                <textarea id="message_body" 
                          name="body" 
                          class="form-control" 
                          rows="6"
                          required
                          placeholder="Escribe tu mensaje aquí..."></textarea>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('messageModal')">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-primary">
                    📤 Enviar Mensaje
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Manejar envío del formulario
document.getElementById('messageForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    submitForm(this, 'messageModal');
});
</script>