document.addEventListener('DOMContentLoaded', () => {
  const answerModal = new bootstrap.Modal(document.getElementById('answerConsultationModal'));
  const answerForm = document.getElementById('answerConsultationForm');
  const answerTextarea = document.getElementById('answerText');
  const answerIdInput = document.getElementById('answerConsultationId');
  const answerAlert = document.getElementById('answerAlert');

  document.querySelectorAll('.btn-answer-consultation').forEach(button => {
    button.addEventListener('click', () => {
      const consultationId = button.dataset.id;
      const questionText = button.dataset.question;
      document.getElementById('currentQuestionText').textContent = questionText;
      answerIdInput.value = consultationId;
      answerTextarea.value = '';
      answerAlert.classList.add('d-none');
      answerModal.show();
    });
  });

  answerForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const id = answerIdInput.value;
    const respuesta = answerTextarea.value.trim();
    if (!respuesta) {
      answerAlert.textContent = 'Escribe una respuesta antes de enviar.';
      answerAlert.className = 'alert alert-danger';
      answerAlert.classList.remove('d-none');
      return;
    }

    answerForm.querySelector('button[type="submit"]').disabled = true;
    try {
      const res = await fetch('/oliveplus/servidor/api/consultas/avisos-respuesta-consultas.php', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, respuesta }),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        answerAlert.textContent = data.message;
        answerAlert.className = 'alert alert-success';
        answerAlert.classList.remove('d-none');
        setTimeout(() => {
          window.location.reload();
        }, 1000);
      } else {
        answerAlert.textContent = data.message || 'Error al responder la consulta.';
        answerAlert.className = 'alert alert-danger';
        answerAlert.classList.remove('d-none');
      }
    } catch (error) {
      answerAlert.textContent = 'Error de comunicación. Intenta de nuevo.';
      answerAlert.className = 'alert alert-danger';
      answerAlert.classList.remove('d-none');
    } finally {
      answerForm.querySelector('button[type="submit"]').disabled = false;
    }
  });
});

// Anadido: manejador para mostrar renovaciones (suscripciones activas)
// Nota: soy junior, la presentacion en el modal es basica
function formatearFechaVisibleJs(valor) {
  if (!valor || valor === '0000-00-00') {
    return 'Sin fecha';
  }

  const fecha = new Date(String(valor).replace(' ', 'T'));
  if (Number.isNaN(fecha.getTime())) {
    return 'Sin fecha';
  }

  return fecha.toLocaleDateString('es-ES');
}

document.addEventListener('DOMContentLoaded', () => {
  const viewRenewalsBtn = document.getElementById('viewRenewalsBtn');
  if (viewRenewalsBtn) {
    viewRenewalsBtn.addEventListener('click', async () => {
      const modalEl = document.getElementById('renewalsModal');
      const renewalsBody = document.getElementById('renewalsBody');
      if (!modalEl || !renewalsBody) return;
      const modal = new bootstrap.Modal(modalEl);
      renewalsBody.innerHTML = 'Cargando...';
      try {
        const res = await fetch('/oliveplus/servidor/api/suscripciones/activos-expertos.php', { credentials: 'include' });
        if (!res.ok) {
          renewalsBody.innerHTML = '<div class="alert alert-danger">Error al cargar suscripciones.</div>';
          modal.show();
          return;
        }
        const data = await res.json();
        if (!data.success) {
          renewalsBody.innerHTML = '<div class="alert alert-danger">' + (data.message || 'Error desconocido') + '</div>';
          modal.show();
          return;
        }
        const rows = data.suscripciones || [];
        if (!rows.length) {
          renewalsBody.innerHTML = '<p>No hay suscripciones activas actualmente.</p>';
          modal.show();
          return;
        }
        const listHtml = ['<div class="list-group">'];
        rows.forEach(r => {
          listHtml.push(`<div class="list-group-item d-flex justify-content-between align-items-start">
            <div>
              <strong>${escapeHtml(r.nombre)}</strong> <br/>
              <small class="text-muted">${escapeHtml(r.email)}</small>
            </div>
            <div class="text-end">
              <small class="d-block">Inicio: ${escapeHtml(formatearFechaVisibleJs(r.fecha_inicio))}</small>
              <small class="d-block">Fin: ${escapeHtml(formatearFechaVisibleJs(r.fecha_fin))}</small>
            </div>
          </div>`);
        });
        listHtml.push('</div>');
        renewalsBody.innerHTML = listHtml.join('');
        modal.show();
      } catch (err) {
        renewalsBody.innerHTML = '<div class="alert alert-danger">Error de comunicación.</div>';
        modal.show();
      }
    });
  }
});

// Helper para escapar HTML (usa la misma funcion de respuestas.js)
function escapeHtml(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/[&<>\"']/g, function (c) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":"&#39;"}[c];
    });
}
