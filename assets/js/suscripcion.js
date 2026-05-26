// Modulo de suscripcion: gestiona el modal de suscripcion Premium y valida los datos ingresados.
// - Carga datos de la sesion del usuario.
// - Evita que administradores y expertos activen una suscripcion.
// - Envia la solicitud al servidor y muestra el estado al usuario.
const SUBSCRIPTION_API_BASE = '/oliveplus/servidor/api/suscripciones/';
const SUBSCRIPTION_SESSION_API = '/oliveplus/servidor/api/usuarios/session.php';

const validarSuscripcion = (formData) => {
    const errores = [];
    const { nombre_completo, direccion, provincia, codigo_postal, telefono, tarjeta, expiracion, cvv, accept } = formData;

    if (!nombre_completo.trim()) errores.push('El nombre completo es obligatorio.');
    if (!direccion.trim()) errores.push('La dirección es obligatoria.');
    if (!provincia.trim()) errores.push('La provincia es obligatoria.');
    if (!codigo_postal.trim() || !/^\d{4,5}$/.test(codigo_postal.trim())) errores.push('El código postal debe tener 4 o 5 dígitos.');
    if (!telefono.trim() || !/^\+?[0-9]{7,15}$/.test(telefono.trim().replace(/\s+/g, ''))) errores.push('El teléfono debe contener entre 7 y 15 dígitos.');
    if (!tarjeta.trim() || !/^\d{13,19}$/.test(tarjeta.replace(/\s+/g, ''))) errores.push('El número de tarjeta debe ser un valor numérico válido.');
    if (!expiracion.trim() || !/^\d{2}\/\d{2}$/.test(expiracion.trim())) {
        errores.push('La fecha de expiración debe tener el formato MM/AA.');
    } else {
        const [mes, anio] = expiracion.trim().split('/').map(Number);
        const currentDate = new Date();
        const expiracionDate = new Date(2000 + anio, mes - 1, 1);
        if (mes < 1 || mes > 12 || expiracionDate < new Date(currentDate.getFullYear(), currentDate.getMonth(), 1)) {
            errores.push('La fecha de expiración no es válida o ya ha caducado.');
        }
    }
    if (!cvv.trim() || !/^\d{3,4}$/.test(cvv.trim())) errores.push('El CVV debe tener 3 o 4 dígitos.');
    if (!accept) errores.push('Debes aceptar la simulación académica.');

    return errores;
};

const mostrarAlertaSuscripcion = (message, type = 'danger') => {
    // Muestra un aviso de validacion o error en el modal de suscripcion.
    const alertEl = document.getElementById('subscriptionAlert');
    if (!alertEl) return;
    alertEl.className = `alert alert-${type}`;
    alertEl.textContent = message;
    alertEl.classList.remove('d-none');
};

const ocultarAlertaSuscripcion = () => {
    // Oculta el aviso del modal cuando el usuario corrige datos.
    const alertEl = document.getElementById('subscriptionAlert');
    if (!alertEl) return;
    alertEl.classList.add('d-none');
};

const obtenerUsuarioSesionPremium = async () => {
    try {
        const response = await fetch(SUBSCRIPTION_SESSION_API, {
            method: 'GET',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' }
        });

        if (!response.ok) return null;
        const data = await response.json();
        return data.success ? data.usuario : null;
    } catch (error) {
        console.error('Error obteniendo sesión:', error);
        return null;
    }
};

const renderSubscriptionModal = (user) => {
    const body = document.getElementById('subscriptionModalBody');
    if (!body) return;

    if (!user) {
        body.innerHTML = `
            <div class="text-center py-4">
                <h5>Inicia sesión para suscribirte</h5>
                <p class="mb-3">Debes iniciar sesión o registrarte antes de activar Olive Plus Premium.</p>
                <a href="/oliveplus/paginas/login.html" class="btn btn-primary me-2">Iniciar sesión</a>
                <a href="/oliveplus/paginas/registro.html" class="btn btn-secondary">Registrarse</a>
            </div>
        `;
        return;
    }

    

    if (user.rol === 'plus') {
        body.innerHTML = `
            <div class="text-center py-4">
                <h5>Ya tienes suscripción Premium</h5>
                <p class="mb-3">Tu cuenta ya está en modo <strong>Plus</strong> y no necesitas suscribirte de nuevo.</p>
                <p class="small text-muted">Entorno de demostración académica. No se realizan cobros reales.</p>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        `;
        return;
    }

    body.innerHTML = `
        <div id="subscriptionAlert" class="alert d-none" role="alert"></div>
        <p class="small text-muted">Entorno de demostración académica. No se realizan cobros reales.</p>
        ${(user.rol === 'admin' || user.rol === 'experto') ? `
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <strong>Nota:</strong> Como ${user.rol === 'admin' ? 'administrador' : 'experto'}, tu rol se mantendrá como <strong>${user.rol}</strong> pero se activará tu acceso Premium.
            </div>
        ` : ''}
        <form id="subscriptionForm" class="row g-3">
            <div class="col-md-6">
                <label for="subscriptionName" class="form-label">Nombre completo</label>
                <input type="text" class="form-control" id="subscriptionName" name="nombre_completo" value="${user.nombre ? user.nombre.replace(/"/g, '&quot;') : ''}" required>
            </div>
            <div class="col-md-6">
                <label for="subscriptionDireccion" class="form-label">Dirección de envío</label>
                <input type="text" class="form-control" id="subscriptionDireccion" name="direccion" required>
            </div>
            <div class="col-md-6">
                <label for="subscriptionProvincia" class="form-label">Provincia</label>
                <input type="text" class="form-control" id="subscriptionProvincia" name="provincia" required>
            </div>
            <div class="col-md-6">
                <label for="subscriptionCP" class="form-label">Código postal</label>
                <input type="text" class="form-control" id="subscriptionCP" name="codigo_postal" required>
            </div>
            <div class="col-md-6">
                <label for="subscriptionTelefono" class="form-label">Teléfono</label>
                <input type="tel" class="form-control" id="subscriptionTelefono" name="telefono" required>
            </div>
            <div class="col-md-6">
                <label for="subscriptionTarjeta" class="form-label">Número de tarjeta</label>
                <input type="text" class="form-control" id="subscriptionTarjeta" name="tarjeta" inputmode="numeric" maxlength="19" placeholder="0000 0000 0000 0000" required>
            </div>
            <div class="col-md-4">
                <label for="subscriptionExpiracion" class="form-label">Fecha expiración</label>
                <input type="text" class="form-control" id="subscriptionExpiracion" name="expiracion" placeholder="MM/AA" maxlength="5" required>
            </div>
            <div class="col-md-4">
                <label for="subscriptionCvv" class="form-label">CVV</label>
                <input type="password" class="form-control" id="subscriptionCvv" name="cvv" maxlength="4" required>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="subscriptionAccept" name="subscriptionAccept" required>
                    <label class="form-check-label" for="subscriptionAccept">Acepto la simulación académica.</label>
                </div>
            </div>
            <div class="col-12">
                <div class="card bg-light p-3">
                    <h6 class="mb-2">Resumen</h6>
                    <p class="mb-1">Olive Plus Premium</p>
                    <p class="mb-1">15€/mes</p>
                    <p class="mb-0">Duración: 3 meses</p>
                </div>
            </div>
            <div class="col-12 text-end">
                <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="subscriptionSubmit">Confirmar suscripción</button>
            </div>
        </form>
    `;
    attachSubscriptionFormHandler();
};

const abrirModalSuscripcion = async () => {
    const usuario = await obtenerUsuarioSesionPremium();
    renderSubscriptionModal(usuario);
    const subscriptionModal = document.getElementById('subscriptionModal');
    if (subscriptionModal) {
        const modal = new bootstrap.Modal(subscriptionModal);
        modal.show();
    }
};

const actualizarBotonSuscripcion = (button, active) => {
    if (!button) return;
    button.disabled = active;
    if (active) {
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Procesando suscripción...';
    } else {
        button.innerHTML = 'Confirmar suscripción';
    }
};

const attachSubscriptionFormHandler = () => {
    // Vincula el envio al formulario de suscripcion.
    // Elimina el listener previo para no agregar eventos duplicados.
    const subscriptionForm = document.getElementById('subscriptionForm');
    if (!subscriptionForm) return;
    subscriptionForm.removeEventListener('submit', manejarEnvioSuscripcion);
    subscriptionForm.addEventListener('submit', manejarEnvioSuscripcion);
    // Agrega mensajes de validacion HTML5 en espanol para campos obligatorios
    setSpanishRequiredMessages(subscriptionForm);
};

// Establece mensajes de validacion en espanol para inputs requeridos del formulario
const setSpanishRequiredMessages = (form) => {
    if (!form) return;
    const requiredEls = form.querySelectorAll('[required]');
    requiredEls.forEach((el) => {
        // Cuando el campo no es valido, muestra un mensaje en espanol
        el.addEventListener('invalid', (e) => {
            // Evita que el navegador muestre mensajes en ingles por defecto
            e.preventDefault();
            if (!e.target.validity.valid) {
                // Mensaje generico; los campos ya se validan en JS
                e.target.setCustomValidity('Por favor rellena este campo.');
            }
        });
        // Al escribir o seleccionar, limpia el mensaje personalizado
        el.addEventListener('input', (e) => {
            e.target.setCustomValidity('');
            // tambien oculta avisos internos si corrige
            ocultarAlertaSuscripcion();
        });
    });
};

const manejarEnvioSuscripcion = async (event) => {
    // Gestiona el envio del formulario de suscripcion, valida datos y llama al servidor.
    event.preventDefault();
    const form = event.target;
    const submitBtn = document.getElementById('subscriptionSubmit');
    const bodyContent = document.getElementById('subscriptionModalBody');
    if (!form || !submitBtn || !bodyContent) return;

    const formData = {
        nombre_completo: form.nombre_completo?.value || '',
        direccion: form.direccion?.value || '',
        provincia: form.provincia?.value || '',
        codigo_postal: form.codigo_postal?.value || '',
        telefono: form.telefono?.value || '',
        tarjeta: form.tarjeta?.value || '',
        expiracion: form.expiracion?.value || '',
        cvv: form.cvv?.value || '',
        accept: form.subscriptionAccept?.checked || false,
    };

    const errores = validarSuscripcion(formData);
    if (errores.length > 0) {
        // Si hay errores de validacion, muestra el primer aviso.
        mostrarAlertaSuscripcion(errores[0]);
        return;
    }

    // Si todo es valido, oculta el aviso y bloquea el boton mientras procesa.
    ocultarAlertaSuscripcion();
    actualizarBotonSuscripcion(submitBtn, true);

    try {
        const response = await fetch(SUBSCRIPTION_API_BASE + 'crear-suscripciones.php', {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });

        const result = await response.json();
        if (!response.ok || !result.success) {
            mostrarAlertaSuscripcion(result.message || 'Error al procesar la suscripción.');
            return;
        }

        bodyContent.innerHTML = `
            <div class="text-center py-4">
                <div class="mb-3">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="12" cy="12" r="11" stroke="#5d7a2b" stroke-width="2" fill="rgba(93,122,43,0.08)"/>
                        <path d="M8 12.5L10.5 15L16 9.5" stroke="#5d7a2b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h5>¡Suscripción activada!</h5>
                <p class="mb-3">${
                    result.rol_changed 
                        ? 'Tu plan Olive Plus Premium se ha activado correctamente. Tu rol ha sido actualizado a <strong>Plus</strong> y se ha guardado tu dirección de envío.'
                        : 'Tu suscripción Premium se ha activado correctamente. Se ha guardado tu dirección de envío y tu acceso a las herramientas Premium está disponible.'
                }</p>
                <p class="small text-muted">Entorno de demostración académica. No se realizan cobros reales.</p>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        `;
    } catch (error) {
        console.error(error);
        mostrarAlertaSuscripcion('Error de comunicación con el servidor. Intenta más tarde.');
    } finally {
        actualizarBotonSuscripcion(submitBtn, false);
    }
};

const inicializarSuscripcion = () => {
    // Configura los botones de suscripcion para que abran el modal y no naveguen.
    const suscribeButtons = document.querySelectorAll('.btn-open-subscription');
    suscribeButtons.forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            abrirModalSuscripcion();
        });
    });

    // Agrega un listener adicional si el formulario ya esta en la pagina.
    const subscriptionForm = document.getElementById('subscriptionForm');
    if (subscriptionForm) {
        subscriptionForm.addEventListener('submit', manejarEnvioSuscripcion);
        setSpanishRequiredMessages(subscriptionForm);
    }
};

window.addEventListener('DOMContentLoaded', () => {
    inicializarSuscripcion();
});
