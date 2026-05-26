// Controla la barra de navegacion y los botones de acceso segun el estado de sesion.
const navbar = document.querySelector('.navbar-custom');
const API_BASE = '/oliveplus/servidor/api/';

const manejarScroll = () => {
    if (!navbar) return;
    if (window.scrollY > 20) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
};

const obtenerUsuarioSesion = async () => {
    try {
        const response = await fetch(API_BASE + 'usuarios/session.php', {
            method: 'GET',
            credentials: 'include',
        });
        if (!response.ok) {
            return null;
        }
        const data = await response.json();
        return data.success ? data.usuario : null;
    } catch (error) {
        console.error('Error fetching user session:', error);
        return null;
    }
};

const actualizarBotonesNavbar = (user) => {
    const authContainer = document.querySelector('.navbar-custom .d-flex.align-items-center.gap-3');
    if (!authContainer) return;

    if (!user) {
        authContainer.innerHTML = `
            <a class="btn-login" href="login.html">Iniciar sesión</a>
            <a class="btn-registro" href="registro.html">Registro</a>
        `;
        return;
    }

    const isAdmin = user.rol === 'admin';
    const isExpert = user.rol === 'experto';
    authContainer.innerHTML = `
        ${isAdmin ? '<a class="btn-registro" href="../servidor/admin/panel-de-control.php">Gestión</a>' : ''}
        ${isExpert ? '<a class="btn-registro" href="../servidor/experto/panel-de-control-experto.php">Consultas</a>' : ''}
        <a class="btn-login" href="../servidor/logout.php">Cerrar sesión</a>
    `;
};

const cerrarDesplegables = () => {
    document.querySelectorAll('.navbar-custom .dropdown-menu.show').forEach((menu) => {
        menu.classList.remove('show');
        menu.closest('.dropdown')?.querySelector('.dropdown-arrow.show')?.classList.remove('show');
        menu.closest('.dropdown')?.querySelector('.nav-link.dropdown-toggle')?.setAttribute('aria-expanded', 'false');
    });
};

const inicializarFlechasDesplegable = () => {
    const dropdownToggles = document.querySelectorAll('.navbar-custom .nav-item.dropdown .nav-link.dropdown-toggle');
    dropdownToggles.forEach((toggle) => {
        // Usa el comportamiento dropdown de Bootstrap para enlaces de navegacion.
        toggle.setAttribute('data-bs-toggle', 'dropdown');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('role', 'button');
    });
};

window.addEventListener('scroll', () => {
    window.requestAnimationFrame(manejarScroll);
});

window.addEventListener('click', (event) => {
    if (!event.target.closest('.navbar-custom .dropdown')) {
        cerrarDesplegables();
    }
});

window.addEventListener('resize', () => {
    cerrarDesplegables();
});

document.addEventListener('DOMContentLoaded', async () => {
    manejarScroll();
    inicializarFlechasDesplegable();
    const user = await obtenerUsuarioSesion();
    actualizarBotonesNavbar(user);
});
