// Logica de analisis de suelo en el frontend
document.addEventListener('DOMContentLoaded', () => {
  const calculateBtn = document.getElementById('calculateSoilBtn');
  const saveBtn = document.getElementById('saveSoilBtn');
  const form = document.getElementById('soilAnalysisForm');
  const resultContainer = document.getElementById('soilResult');
  const authMessage = document.getElementById('soilAuthMessage');
  const fechaInput = document.getElementById('analisisFecha');
  let userAllowed = false;
  let saveLocked = false;

  function getLocalDateString() {
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }

  function setAnalysisDate() {
    if (!fechaInput) return;
    if (!fechaInput.value) {
      fechaInput.value = getLocalDateString();
    }
  }

  function readForm() {
    const data = {
      ph: parseFloat(document.getElementById('ph').value),
      nitrogeno: document.getElementById('nitrogeno').value,
      fosforo: document.getElementById('fosforo').value,
      potasio: document.getElementById('potasio').value,
      materia_organica: document.getElementById('materia_organica').value,
      humedad: document.getElementById('humedad').value,
      textura: document.getElementById('textura').value,
      fecha: fechaInput.value,
    };
    return data;
  }

  function validate(data) {
    if (isNaN(data.ph) || data.ph < 0 || data.ph > 14) return 'pH inválido';
    const selects = ['nitrogeno','fosforo','potasio','materia_organica','humedad','textura'];
    for (const k of selects) {
      if (!data[k] || data[k].trim() === '') return `Falta ${k}`;
    }
    return null;
  }

  function determineType(data) {
    // ARCILLOSO
    if (
      data.humedad === 'humeda' &&
      data.textura === 'arcilloso' &&
      (data.materia_organica === 'alta' || data.materia_organica === 'media') &&
      data.ph <= 7.5
    ) return 'Arcilloso';

    // ARENOSO
    if (
      data.humedad === 'seca' &&
      data.textura === 'arenoso' &&
      data.materia_organica === 'baja' &&
      data.nitrogeno === 'bajo'
    ) return 'Arenoso';

    // CALIZO
    if (
      data.ph >= 7.5 &&
      (data.fosforo === 'bajo' || data.fosforo === 'medio') &&
      (data.textura === 'franco' || data.textura === 'arcilloso')
    ) return 'Calizo';

    return 'Indeterminado';
  }

  function getRecommendations(tipo) {
    const map = {
      'Arcilloso': {
        desc: 'Suelo con buena retención de agua, tendencia a compactarse. Manejar labranzas suaves y drenaje.',
        rec: ['Aumentar aireación con enmiendas orgánicas', 'Evitar laboreo en condiciones muy húmedas', 'Aplicar fertilización balanceada'],
        prod: ['Compost estabilizado', 'Enmiendas calcareas (si procede)', 'Aireadores de suelo']
      },
      'Arenoso': {
        desc: 'Suelo ligero, de drenaje rápido y baja retención de nutrientes.',
        rec: ['Aumentar materia orgánica', 'Aplicar fertilizantes fraccionados', 'Aumentar frecuencia de riego corto'],
        prod: ['Abono orgánico granular', 'Retentores de humedad', 'Fertilizantes de liberación controlada']
      },
      'Calizo': {
        desc: 'Suelo con pH elevado, posible déficit de disponibilidad de algunos microelementos.',
        rec: ['Corregir con enmiendas según análisis completo', 'Usar fertilizantes quelatados para microelementos', 'Monitorear pH periódicamente'],
        prod: ['Quelatos de hierro', 'Correctores de pH específicos', 'Fertilizantes fosfatados']
      },
      'Indeterminado': {
        desc: 'Los parámetros no encajan en una categoría clara. Considere análisis de laboratorio detallado.',
        rec: ['Repetir muestreo', 'Solicitar análisis químico completo', 'Consultar a un experto si hay dudas'],
        prod: ['Kits de análisis de suelo', 'Consultoría experta']
      }
    };
    return map[tipo] || map['Indeterminado'];
  }

  function renderResult(tipo, data) {
    const info = getRecommendations(tipo);
    resultContainer.style.display = 'block';
    resultContainer.innerHTML = `
      <div class="card" style="border-radius:12px; box-shadow:0 18px 40px rgba(47,61,38,0.08);">
        <div class="card-body">
          <h5 class="card-title">Tu tipo de suelo es: <strong>${tipo}</strong></h5>
          <p class="card-text">${info.desc}</p>
          <p class="small text-muted">Fecha del análisis: ${data.fecha} · Vigencia hasta ${getExpirationDate(data.fecha)}</p>
          <div class="row">
            <div class="col-md-6">
              <h6>Recomendaciones</h6>
              <ul>${info.rec.map(r=>`<li>${r}</li>`).join('')}</ul>
            </div>
            <div class="col-md-6">
              <h6>Productos recomendados</h6>
              <ul>${info.prod.map(p=>`<li>${p}</li>`).join('')}</ul>
            </div>
          </div>
        </div>
      </div>
    `;
    saveBtn.disabled = saveLocked;
    saveBtn.dataset.analisis = JSON.stringify({...data, tipo: tipo});
  }

  // Formatea la fecha de vencimiento del analisis en formato espanol.
  function getExpirationDate(fecha) {
    if (!fecha) return 'Fecha no disponible';

    const [year, month, day] = fecha.split('-').map(Number);
    if (!year || !month || !day) return 'Fecha no disponible';

    const current = new Date(year, month - 1, day);
    if (Number.isNaN(current.getTime())) return 'Fecha no disponible';

    current.setMonth(current.getMonth() + 3);
    return current.toLocaleDateString('es-ES');
  }

  function showAuthMessage(message, type = 'warning') {
    authMessage.textContent = message;
    authMessage.className = `alert alert-${type}`;
    authMessage.classList.remove('d-none');
  }

  function hideAuthMessage() {
    authMessage.className = 'alert d-none';
    authMessage.textContent = '';
  }

  async function fetchSession() {
    try {
      const res = await fetch('../servidor/api/usuarios/session.php', { credentials: 'include' });
      return await res.json();
    } catch (error) {
      return { success: false, usuario: null };
    }
  }

  async function checkSaveAllowed() {
    try {
      const res = await fetch('../servidor/api/analisis/guardado-analisis.php', { credentials: 'include' });
      return await res.json();
    } catch (error) {
      return { success: false, allowed: true };
    }
  }

  async function saveAnalysis(payload) {
    try {
      const res = await fetch('../servidor/api/analisis/crear-analisis.php', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const body = await res.json().catch(()=>({}));
      return { status: res.status, ok: res.ok, body };
    } catch (e) {
      return { status: 0, ok: false, body: { success: false, message: e.message } };
    }
  }

  function updateAuthorization(user) {
    const allowedRoles = ['registrado', 'plus'];
    userAllowed = user && allowedRoles.includes(user.rol);
    if (!user) {
      saveLocked = true;
      showAuthMessage('Sólo usuarios registrados y Olive Plus pueden realizar este análisis. Por favor, inicia sesión o regístrate.', 'info');
      calculateBtn.disabled = true;
      saveBtn.disabled = true;
      return;
    }

    if (!userAllowed) {
      saveLocked = true;
      showAuthMessage('Los administradores y expertos no pueden solicitar análisis de suelo aquí. Usa una cuenta registrada o Plus.', 'warning');
      calculateBtn.disabled = true;
      saveBtn.disabled = true;
      return;
    }

    saveLocked = false;
    hideAuthMessage();
    calculateBtn.disabled = false;
    saveBtn.disabled = true;
  }

  async function refreshSaveAvailability() {
    const status = await checkSaveAllowed();
    if (status.allowed === false) {
      saveLocked = true;
      saveBtn.disabled = true;
      showAuthMessage(`Ya tienes un análisis guardado. Podrás guardar el siguiente a partir del ${status.nextAllowedDate}.`, 'warning');
      return false;
    }

    saveLocked = false;
    hideAuthMessage();
    return true;
  }

  calculateBtn.addEventListener('click', (e) => {
    if (!userAllowed) {
      return;
    }
    const data = readForm();
    const err = validate(data);
    if (err) {
      resultContainer.style.display = 'block';
      resultContainer.innerHTML = `<div class="alert alert-danger">${err}</div>`;
      return;
    }
    const tipo = determineType(data);
    renderResult(tipo, data);
  });

  saveBtn.addEventListener('click', async () => {
    if (!userAllowed) {
      showAuthMessage('No tienes permisos para guardar un análisis. Usa una cuenta registrada o Plus.', 'warning');
      return;
    }
    const payload = JSON.parse(saveBtn.dataset.analisis || '{}');
    if (!payload || !payload.tipo) return;
    saveBtn.disabled = true;
    saveBtn.textContent = 'Guardando...';
    const res = await saveAnalysis(payload);
    if (res.status === 401) {
      saveBtn.disabled = false;
      saveBtn.textContent = 'Guardar análisis';
      authMessage.innerHTML = 'Debes iniciar sesión para guardar el análisis. <a href="login.html" class="alert-link text-white">Ir a login</a>';
      authMessage.className = 'alert alert-info';
      authMessage.classList.remove('d-none');
      return;
    }
    if (res.status === 403) {
      saveBtn.disabled = false;
      saveBtn.textContent = 'Guardar análisis';
      showAuthMessage((res.body && res.body.message) || 'Acceso denegado.', 'danger');
      return;
    }
    if (res.ok && res.body && res.body.success) {
      saveBtn.textContent = 'Guardado';
      saveBtn.classList.remove('btn-registro');
      saveBtn.classList.add('btn-primary-carousel');
      saveBtn.disabled = true;
      await refreshSaveAvailability();
    } else {
      saveBtn.disabled = false;
      saveBtn.textContent = 'Guardar análisis';
      const errorMessage = (res.body && res.body.message) || 'Error desconocido';
      resultContainer.innerHTML = '<div class="alert alert-danger"></div>';
      resultContainer.querySelector('.alert').textContent = 'Error al guardar: ' + errorMessage;
    }
  });

  async function initialize() {
    setAnalysisDate();
    const session = await fetchSession();
    updateAuthorization(session && session.success ? session.usuario : null);
    if (session && session.success && userAllowed) {
      await refreshSaveAvailability();
    }
  }

  const soilAnalysisModal = document.getElementById('soilAnalysisModal');
  if (soilAnalysisModal) {
    soilAnalysisModal.addEventListener('shown.bs.modal', () => {
      setAnalysisDate();
    });
  }

  initialize();
});
