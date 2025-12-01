<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activar Cuenta Identia</title>
    <style>
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #f4f4f4; margin: 0; }
        .box { background: white; padding: 2rem; border-radius: 8px; text-align: center; width: 90%; max-width: 350px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        input { width: 90%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; }
        button { width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:disabled { background: #ccc; }
        #msg { margin-top: 15px; font-size: 0.9rem; }
    </style>
</head>
<body>

    <div class="box">
        <h2>👋 Bienvenido</h2>
        <p>Activa tu cuenta de empleado</p>
        
        <div id="step1">
            <input type="text" id="user" placeholder="Usuario (ej. jperez)">
            <input type="text" id="code" placeholder="Código de Invitación">
            <button onclick="startActivation()" id="btn">Registrar Huella</button>
        </div>

        <p id="msg"></p>
    </div>

    <script src="static/webauthn2.js"></script>

    <script>
        async function startActivation() {
            const user = document.getElementById('user').value;
            const code = document.getElementById('code').value;
            const msg = document.getElementById('msg');
            const btn = document.getElementById('btn');

            if(!user || !code) return alert("Faltan datos");

            try {
                btn.disabled = true;
                btn.innerText = "Verificando...";
                msg.style.color = "black";
                msg.innerText = "Conectando...";

                // 1. Verificar código
                const r1 = await fetch('api/activar_inicio.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ username: user, token: code })
                });

                const texto = await r1.text();
                console.log("=== RESPUESTA DEL SERVIDOR ===");
                console.log(texto);

                const data1 = JSON.parse(texto);
                console.log("=== OBJETO PARSEADO ===");
                console.log(data1);
                console.log("publicKey:", data1.publicKey);
                console.log("challenge:", data1.publicKey?.challenge);

                if(data1.error) throw new Error(data1.error);

                // 2. Huella
                msg.innerText = "📲 Pon tu huella/rostro...";
                const cred = await window.webauthnRegister(data1);
 
                // 3. Guardar
                msg.innerText = "Guardando...";
                const r2 = await fetch('api/activar_fin.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(cred)
                });
                const data2 = await r2.json();
                if(data2.error) throw new Error(data2.error);

                msg.style.color = "green";
                msg.innerText = "✅ ¡Cuenta Activada! Bienvenido.";
                document.getElementById('step1').style.display = 'none';

            } catch (e) {
                console.error(e);
                msg.style.color = "red";
                msg.innerText = "Error: " + e.message;
                btn.disabled = false;
                btn.innerText = "Reintentar";
            }
        }
    </script>
</body>
</html>