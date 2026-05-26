// Controla la ventana modal de consulta y el envio de consultas de los usuarios.
document.addEventListener('DOMContentLoaded', () => {
  const consultBtn = document.getElementById('openConsultationModal');
  const consultationModal = new bootstrap.Modal(document.getElementById('consultationModal'));
  const consultationForm = document.getElementById('consultationForm');
  const consultationText = document.getElementById('consultationText');
  const consultationAlert = document.getElementById('consultationAlert');
  let userRole = null;

  async function fetchSession() {
    try {
      const res = await fetch('../servidor/api/usuarios/session.php', {
        method: 'GET',
        credentials: 'include',
      });
      if (!res.ok) return null;
      const data = await res.json();
      return data.success ? data.usuario : null;
    } catch (error) {
      console.error(error);
      return null;
    }
  }

  async function submitConsulta(question) {
    try {
      const res = await fetch('../servidor/api/consultas/crear-consultas.php', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ pregunta: question }),
      });
      return await res.json();
    } catch (error) {
      return { success: false, message: 'Error de conexión' };
    }
  }

  async function init() {
    const user = await fetchSession();
    userRole = user?.rol || null;
    if (!consultBtn) return;

    consultBtn.addEventListener('click', async () => {
      if (!user) {
        consultationAlert.innerHTML = 'Debes iniciar sesión para enviar una consulta. <a href="login.html" class="alert-link">Ir a login</a>';
        consultationAlert.className = 'alert alert-info';
        consultationAlert.classList.remove('d-none');
        if (consultationForm) consultationForm.classList.add('d-none');
        consultationModal.show();
        return;
      }

      if (!['registrado', 'plus'].includes(userRole)) {
        consultationAlert.textContent = 'Solo usuarios registrados y Plus pueden enviar consultas desde aquí.';
        consultationAlert.className = 'alert alert-warning';
        consultationAlert.classList.remove('d-none');
        if (consultationForm) consultationForm.classList.add('d-none');
        consultationModal.show();
        return;
      }

      consultationAlert.classList.add('d-none');
      consultationText.value = '';
      consultationModal.show();
    });

    document.getElementById('consultationModal')?.addEventListener('hidden.bs.modal', () => {
      consultationAlert.classList.add('d-none');
      if (consultationForm) consultationForm.classList.remove('d-none');
      consultationText.value = '';
    });
  }

  consultationForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const question = consultationText.value.trim();
    if (!question) {
      consultationAlert.textContent = 'Escribe tu consulta antes de enviarla.';
      consultationAlert.className = 'alert alert-danger';
      consultationAlert.classList.remove('d-none');
      return;
    }

    consultationAlert.classList.add('d-none');
    consultationForm.querySelector('button[type="submit"]').disabled = true;

    const result = await submitConsulta(question);
    consultationForm.querySelector('button[type="submit"]').disabled = false;

    if (result.success) {
      consultationAlert.textContent = result.message;
      consultationAlert.className = 'alert alert-success';
      consultationAlert.classList.remove('d-none');
      consultationText.value = '';
      setTimeout(() => {
        consultationModal.hide();
      }, 1000);
    } else {
      consultationAlert.textContent = result.message || 'Error al enviar la consulta.';
      consultationAlert.className = 'alert alert-danger';
      consultationAlert.classList.remove('d-none');
    }
  });

  init();
});
