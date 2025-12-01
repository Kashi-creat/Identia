<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Identia HR</title>
    <style>
        body { 
            font-family: sans-serif; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0; 
            padding: 20px;
            box-sizing: border-box;
        }
        .box { 
            background: white; 
            padding: 2rem; 
            border-radius: 16px; 
            text-align: center; 
            width: 100%; 
            max-width: 400px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h2 { 
            color: #333; 
            margin: 0 0 0.5rem 0;
            font-size: 1.8rem;
        }
        .subtitle {
            color: #666;
            margin: 0 0 2rem 0;
            font-size: 0.95rem;
        }
        input { 
            width: 100%; 
            padding: 14px; 
            margin: 10px 0; 
            border: 2px solid #e0e0e0; 
            border-radius: 8px; 
            font-size: 16px;
            box-sizing: border-box;
            transition: border 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        button { 
            width: 100%; 
            padding: 14px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-size: 16px;
            font-weight: 600;
            margin-top: 10px;
            transition: transform 0.2s, opacity 0.3s;
        }
        button:hover:not(:disabled) {
            transform: translateY(-2px);
        }
        button:active:not(:disabled) {
            transform: translateY(0);
        }
        button:disabled { 
            opacity: 0.6;
            cursor: not-allowed;
        }
        #msg { 
            margin-top: 20px; 
            font-size: 0.95rem;
            padding: 12px;
            border-radius: 8px;
            display: none;
        }
        #msg.show {
            display: block;
        }
        #msg.error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        #msg.success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }
        #msg.info {
            background: #eef;
            color: #33c;
            border: 1px solid #ccf;
        }
        .fingerprint-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="box">
        <div class="fingerprint-icon">🔐</div>
        <h2>Bienvenido</h2>
        <p class="subtitle">Inicia sesión con tu huella digital</p>
        
        <div id="loginForm">
            <input type="text" id="username" placeholder="Usuario (ej. jperez)" autocomplete="username">
            <button onclick="startLogin()" id="btnLogin">
                <span id="btnText">Iniciar Sesión</span>
            </button>
        </div>

        <div id="msg"></div>
    </div>

    <script src="static/webauthn2.js"></script>

    <script>
        function showMessage(text, type = 'info') {
            const msg = document.getElementById('msg');
            msg.textContent = text;
            msg.className = 'show ' + type;
        }

        function hideMessage() {
            document.getElementById('msg').className = '';
        }

        async function startLogin() {
            const username = document.getElementById('username').value.trim();
            const btn = document.getElementById('btnLogin');
            const btnText = document.getElementById('btnText');

            if (!username) {
                showMessage('Por favor ingresa tu usuario', 'error');
                return;
            }

            try {
                btn.disabled = true;
                btnText.innerHTML = '<span class="loading"></span> Verificando...';
                hideMessage();

                // 1. Solicitar challenge del servidor
                const r1 = await fetch('api/login_inicio.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ username: username })
                });

                const data1 = await r1.json();
                
                if (data1.error) {
                    throw new Error(data1.error);
                }

                // 2. Mostrar prompt de huella
                showMessage('🔐 Coloca tu huella o usa tu PIN...', 'info');
                btnText.textContent = 'Verificando huella...';

                const assertion = await window.webauthnLogin(data1);

                // 3. Enviar al servidor para verificación
                btnText.innerHTML = '<span class="loading"></span> Validando...';
                
                const r2 = await fetch('api/login_fin.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(assertion)
                });

                const data2 = await r2.json();
                
                if (data2.error) {
                    throw new Error(data2.error);
                }

                // 4. Login exitoso
                showMessage('✅ ¡Bienvenido! Redirigiendo...', 'success');
                document.getElementById('loginForm').style.display = 'none';
                
                setTimeout(() => {
                    window.location.href = 'empleado_dashboard.php'; // Redirigir al dashboard
                }, 1500);

            } catch (e) {
                console.error(e);
                
                // Mensajes de error específicos
                let errorMsg = 'Error desconocido';
                
                if (e.name === 'NotAllowedError') {
                    errorMsg = '❌ Autenticación cancelada o huella no reconocida';
                } else if (e.name === 'InvalidStateError') {
                    errorMsg = '⚠️ Esta huella no está registrada en este dispositivo';
                } else if (e.name === 'NotSupportedError') {
                    errorMsg = '⚠️ Este dispositivo no soporta autenticación biométrica';
                } else if (e.message.includes('Usuario no encontrado')) {
                    errorMsg = '❌ Usuario no encontrado';
                } else if (e.message.includes('No tiene credenciales')) {
                    errorMsg = '⚠️ Usuario sin huella registrada. Activa tu cuenta primero.';
                } else if (e.message.includes('Firma inválida')) {
                    errorMsg = '❌ Huella no válida. Intenta de nuevo.';
                } else {
                    errorMsg = '❌ ' + e.message;
                }
                
                showMessage(errorMsg, 'error');
                btn.disabled = false;
                btnText.textContent = 'Reintentar';
            }
        }

        // Permitir login con Enter
        document.getElementById('username').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                startLogin();
            }
        });
    </script>
</body>
</html>