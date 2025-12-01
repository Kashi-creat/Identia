/**
 * Cliente WebAuthn para Registro y Login
 */

// Convierte ArrayBuffer a Base64
function arrayBufferToBase64(buffer) {
    let binary = '';
    const bytes = new Uint8Array(buffer);
    for (let i = 0; i < bytes.byteLength; i++) {
        binary += String.fromCharCode(bytes[i]);
    }
    return window.btoa(binary);
}

// Convierte Base64URL a ArrayBuffer
function base64urlToBuffer(base64url) {
    // Convertir Base64URL a Base64 estándar
    const base64 = base64url.replace(/-/g, '+').replace(/_/g, '/');
    // Agregar padding
    const padded = base64.padEnd(base64.length + (4 - base64.length % 4) % 4, '=');
    // Decodificar
    const binary = window.atob(padded);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }
    return bytes.buffer;
}

/**
 * REGISTRO (Activación de Huella)
 */
window.webauthnRegister = async function(serverResponse) {
    // El servidor devuelve {publicKey: {...}}
    const options = serverResponse.publicKey;
    
    // Convertir challenge y user.id de Base64URL a ArrayBuffer
    options.challenge = base64urlToBuffer(options.challenge);
    options.user.id = base64urlToBuffer(options.user.id);
    
    // Si hay excludeCredentials
    if (options.excludeCredentials) {
        options.excludeCredentials = options.excludeCredentials.map(cred => ({
            ...cred,
            id: base64urlToBuffer(cred.id)
        }));
    }

    // Llamar a la API del navegador
    const credential = await navigator.credentials.create({
        publicKey: options
    });

    // Preparar respuesta
    return {
        id: credential.id,
        rawId: arrayBufferToBase64(credential.rawId),
        type: credential.type,
        response: {
            clientDataJSON: arrayBufferToBase64(credential.response.clientDataJSON),
            attestationObject: arrayBufferToBase64(credential.response.attestationObject)
        }
    };
};
/**
 * LOGIN (Autenticación con Huella)
 */
window.webauthnLogin = async function(serverResponse) {
    const options = serverResponse.publicKey;
    
    // Convertir challenge
    options.challenge = base64urlToBuffer(options.challenge);
    
    // Convertir allowCredentials
    if (options.allowCredentials) {
        options.allowCredentials = options.allowCredentials.map(cred => ({
            ...cred,
            id: base64urlToBuffer(cred.id)
        }));
    }

    // Llamar a la API del navegador para obtener la firma
    const assertion = await navigator.credentials.get({
        publicKey: options
    });

    // Preparar respuesta
    return {
        id: assertion.id,
        rawId: arrayBufferToBase64(assertion.rawId),
        type: assertion.type,
        response: {
            clientDataJSON: arrayBufferToBase64(assertion.response.clientDataJSON),
            authenticatorData: arrayBufferToBase64(assertion.response.authenticatorData),
            signature: arrayBufferToBase64(assertion.response.signature),
            userHandle: assertion.response.userHandle ? arrayBufferToBase64(assertion.response.userHandle) : null
        }
    };
};