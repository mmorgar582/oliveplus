// Esperar a que el documento HTML este completamente cargado
document.addEventListener('DOMContentLoaded', function() {
    // URL base para todas las llamadas AJAX
    const URL_BASE = '/oliveplus/servidor/api/';

    // Obtener el formulario de registro
    const formularioRegistro = document.getElementById('formularioRegistro');
    // Obtener el div donde se mostraran los mensajes
    const divMensaje = document.getElementById('mensajeRegistro');

    // Verificar que el formulario existe
    if (formularioRegistro) {
        // Agregar un escuchador al evento submit del formulario
        formularioRegistro.addEventListener('submit', async function(e) {
            // Prevenir que se recargue la pagina
            e.preventDefault();

            // Obtener los valores del formulario
            const nombre = document.getElementById('nombre').value.trim();
            const correo = document.getElementById('correo').value.trim();
            const contraseña = document.getElementById('contraseña').value;
            const confirmarContraseña = document.getElementById('confirmarContraseña').value;

            // Limpiar mensajes anteriores
            divMensaje.innerHTML = '';

            // Validar que todos los campos esten completos
            if (!nombre || !correo || !contraseña || !confirmarContraseña) {
                divMensaje.innerHTML = '<div class="mensaje mensaje-error">Por favor, completa todos los campos.</div>';
                return;
            }

            // // Validar que el nombre tenga al menos 3 caracteres
            // if (nombre.length < 3) {
            //     divMensaje.innerHTML = '<div class="mensaje mensaje-error">El nombre debe tener al menos 3 caracteres.</div>';
            //     return;
            // }

            // // Validar que la contrasena tenga al menos 6 caracteres
            // if (contraseña.length < 6) {
            //     divMensaje.innerHTML = '<div class="mensaje mensaje-error">La contrasena debe tener al menos 6 caracteres.</div>';
            //     return;
            // }

            // // Validar que las contrasenas coincidan
            // if (contraseña !== confirmarContraseña) {
            //     divMensaje.innerHTML = '<div class="mensaje mensaje-error">Las contraseñas no coinciden.</div>';
            //     return;
            // }

            try {
                // Enviar los datos al servidor
                const respuesta = await fetch(URL_BASE + 'usuarios/registro.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ 
                        nombre: nombre,
                        email: correo, 
                        password: contraseña 
                    }),
                });

                // Convertir la respuesta a JSON
                const datos = await respuesta.json();

                // Verificar si el registro fue exitoso
                if (datos.success) {
                    // Mostrar mensaje de exito
                    divMensaje.innerHTML = '<div class="mensaje mensaje-exito">' + datos.message + '</div>';
                    
                    // Limpiar el formulario
                    formularioRegistro.reset();
                    
                    // Esperar 2 segundos y redirigir al login
                    setTimeout(() => {
                        window.location.href = 'login.html';
                    }, 2000);
                } else {
                    // Mostrar mensaje de error
                    if (datos.errors && Array.isArray(datos.errors)) {
                        // Si hay multiples errores, mostrarlos como lista
                        divMensaje.innerHTML = '<div class="mensaje mensaje-error"><ul>' + 
                            datos.errors.map(error => '<li>' + error + '</li>').join('') + 
                            '</ul></div>';
                    } else {
                        // Mostrar un error generico
                        divMensaje.innerHTML = '<div class="mensaje mensaje-error">' + 
                            (datos.message || 'Error desconocido.') + 
                            '</div>';
                    }
                }
            } catch (error) {
                // Mostrar error de conexion
                divMensaje.innerHTML = '<div class="mensaje mensaje-error">Error de conexión. Intenta nuevamente.</div>';
                console.error('Error en el registro:', error);
            }
        });
    }
});
