// Script de login: este archivo envia el formulario al servidor y maneja la respuesta
document.addEventListener('DOMContentLoaded', function() {
    // URL base para las llamadas al API del servidor
    const URL_BASE = '/oliveplus/servidor/api/';

    // Intento obtener el formulario de login y el contenedor de mensajes
    const formularioLogin = document.getElementById('formularioLogin');
    const divMensaje = document.getElementById('mensajeLogin');

    // Si el formulario existe, agrego el listener para submit
    if (formularioLogin) {
        // Cuando el usuario envia el formulario, hago la peticion al servidor
        formularioLogin.addEventListener('submit', async function(e) {
            // Evito que la pagina recargue, porque uso fetch para enviar datos
            e.preventDefault();

            // Tomo los valores del formulario. No estoy 100% seguro si los ids siempre estan bien,
            // asi que los leo tal cual: si cambian en el HTML esto romperia.
            const correo = document.getElementById('correo').value.trim();
            const contraseña = document.getElementById('contraseña').value;

            // Limpio mensajes previos
            divMensaje.innerHTML = '';

            // Validacion basica en el cliente: verificar que no esten vacios
            if (!correo || !contraseña) {
                divMensaje.innerHTML = '<div class="mensaje mensaje-error">Por favor, completa todos los campos.</div>';
                return;
            }

            try {
                // Envio los datos al servidor usando fetch. Uso JSON porque el backend lo espera.
                const respuesta = await fetch(URL_BASE + 'usuarios/login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ 
                        email: correo, 
                        password: contraseña 
                    }),
                });

                // Intento convertir la respuesta a JSON. Si el servidor devuelve otro formato, esto fallaria.
                const datos = await respuesta.json();

                // Si el backend indica exito, muestro mensaje y redirijo
                if (datos.success) {
                    divMensaje.innerHTML = '<div class="mensaje mensaje-exito">' + datos.message + '</div>';
                    // Espero un instante para que el usuario vea el mensaje
                    setTimeout(() => {
                        window.location.href = 'index.html';
                    }, 1000);
                } else {
                    // Si hay errores, intento mostrarlos. Aqui podria mejorar el formato.
                    if (datos.errors && Array.isArray(datos.errors)) {
                        divMensaje.innerHTML = '<div class="mensaje mensaje-error"><ul>' + 
                            datos.errors.map(error => '<li>' + error + '</li>').join('') + 
                            '</ul></div>';
                    } else {
                        // Mensaje generico si no hay lista de errores
                        divMensaje.innerHTML = '<div class="mensaje mensaje-error">' + 
                            (datos.message || 'Error desconocido.') + 
                            '</div>';
                    }
                }
            } catch (error) {
                // Si la peticion falla (red, servidor caido, etc), aviso al usuario
                divMensaje.innerHTML = '<div class="mensaje mensaje-error">Error de conexion. Intenta nuevamente.</div>';
                // Para debugeo: imprimo el error en consola. Yo aun no uso herramientas de logging avanzadas.
                console.error('Error en el login:', error);
            }
        });
    }
});