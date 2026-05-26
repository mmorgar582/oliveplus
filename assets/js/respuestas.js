// Controla la visualizacion de respuestas de expertos y la seguridad al escapar HTML.
function escapeHtml(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/[&<>"']/g, function (c) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"}[c];
    });
}

// Busca consultas respondidas del usuario actual, devuelve array o null
async function fetchResponsesData() {
    try {
        const sessionRes = await fetch('../servidor/api/usuarios/session.php', { credentials: 'include' });
        if (!sessionRes.ok) return null;
        const sessionData = await sessionRes.json();
        const user = sessionData.success ? sessionData.usuario : null;
        if (!user || !['registrado','plus'].includes(user.rol)) return { auth: false };

        const res = await fetch('../servidor/api/consultas/filtro-respuestas.php', { credentials: 'include' });
        if (!res.ok) return null;
        const data = await res.json();
        if (!data.success) return null;
        return { auth: true, respuestas: data.respuestas };
    } catch (err) {
        console.error('Error al obtener respuestas', err);
        return null;
    }
}

async function showResponsesModal() {
    const modalEl = document.getElementById('responsesModal');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);
    const body = document.getElementById('responsesModalBody');
    const alertEl = document.getElementById('responsesAlert');
    if (!body) return;
    body.innerHTML = '<p>Cargando respuestas...</p>';
    alertEl.classList.add('d-none');
    history.replaceState(null, '', '#respuestas-expertos');
    modal.show();

    modalEl.addEventListener('hidden.bs.modal', () => {
        if (window.location.hash === '#respuestas-expertos') {
            history.replaceState(null, '', window.location.pathname + window.location.search);
        }
    }, { once: true });

    const data = await fetchResponsesData();
    if (!data) {
        body.innerHTML = '';
        alertEl.classList.remove('d-none');
        alertEl.classList.add('alert-danger');
        alertEl.textContent = 'Error al recuperar respuestas. Intenta de nuevo más tarde.';
        return;
    }
    if (!data.auth) {
        body.innerHTML = '';
        alertEl.classList.remove('d-none');
        alertEl.classList.remove('alert-warning');
        alertEl.classList.add('alert-info');
        alertEl.textContent = 'Debes iniciar sesión con una cuenta registrada o Plus para ver tus respuestas.';
        return;
    }

    const respuestas = data.respuestas;
    if (!Array.isArray(respuestas) || respuestas.length === 0) {
        body.innerHTML = '<p>No hay respuestas disponibles.</p>';
        return;
    }

    body.innerHTML = '';
    respuestas.forEach(r => {
        const card = document.createElement('div');
        card.className = 'card mb-3';
        const inner = document.createElement('div');
        inner.className = 'card-body';
        inner.innerHTML = `
            <h5 class="card-title">Pregunta</h5>
            <p class="card-text">${escapeHtml(r.pregunta)}</p>
            <hr />
            <h6 class="card-subtitle mb-2 text-muted">Respuesta</h6>
            <p class="card-text">${escapeHtml(r.respuesta)}</p>
            <p class="text-muted small">Respondida: ${escapeHtml(r.fecha)}</p>
        `;
        card.appendChild(inner);
        body.appendChild(card);
    });
}

// Map hashes to collapse IDs
const hashToCollapse = {
    '#consultar-experto': '#collapseOne',
    '#analisis-suelo': '#collapseTwo',
    '#productos-recomendados': '#collapseThree',
    '#respuestas-expertos': 'responsesModal'
};

function expandFromHash(hash) {
    if (!hash) return;
    const target = hashToCollapse[hash];
    if (!target) return;
    if (target === 'responsesModal') {
        showResponsesModal();
        return;
    }
    const collapseEl = document.querySelector(target);
    if (collapseEl) {
        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false });
        bsCollapse.show();
        collapseEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('openResponsesBtn');
    if (btn) {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            showResponsesModal();
        });
    }

    // Si la pagina carga con hash, abre el servicio correspondiente
    expandFromHash(window.location.hash);
});

window.addEventListener('hashchange', () => {
    expandFromHash(window.location.hash);
});
