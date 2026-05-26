// Carga y muestra recomendaciones de productos desde el servidor.
document.addEventListener('DOMContentLoaded', () => {
    const openBtn = document.getElementById('openRecommendationsBtn');
    const recommendationsModalEl = document.getElementById('recommendationsModal');
    if (!openBtn || !recommendationsModalEl) return;

    const recommendationsModal = new bootstrap.Modal(recommendationsModalEl);
    const contentEl = document.getElementById('recommendationsContent');
    const alertEl = document.getElementById('recommendationsAlert');

    openBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        alertEl.classList.add('d-none');
        contentEl.innerHTML = '<div class="text-center py-4">Cargando recomendaciones...</div>';
        recommendationsModal.show();

        try {
            const res = await fetch('../servidor/api/productos_recomendados.php');
            const data = await res.json();
            if (!data.success) throw new Error('No se pudieron cargar los productos');

            const productos = data.productos || [];
            if (productos.length === 0) {
                contentEl.innerHTML = '<div class="text-center py-4">No hay productos disponibles.</div>';
                return;
            }

            // Agrupa por categoria
            const grouped = productos.reduce((acc, p) => {
                const cat = p.categoria || 'otros';
                if (!acc[cat]) acc[cat] = [];
                acc[cat].push(p);
                return acc;
            }, {});

            // Dibuja categorias
            const html = Object.keys(grouped).map(cat => {
                const items = grouped[cat].map(prod => {
                    const img = prod.imagen ? `<img src="../${prod.imagen}" alt="${escapeHtml(prod.nombre)}" class="recommendation-card-image">` : `<div class="recommendation-card-image">`;
                    const tiendaBtn = prod.enlace_externo ? `<a href="${escapeHtml(prod.enlace_externo)}" target="_blank" rel="noopener noreferrer" class="btn btn-primary-carousel">Ir a tienda</a>` : '';
                    return `
                        <div class="recommendation-card">
                            ${prod.imagen ? `<div>${img}</div>` : `<div class="recommendation-card-image"></div>`}
                            <div class="recommendation-card-body">
                                <div>
                                    <div class="recommendation-card-title">${escapeHtml(prod.nombre)}</div>
                                    <div class="recommendation-card-meta">${escapeHtml(prod.marca || '')} • ${escapeHtml(prod.categoria || '')}</div>
                                    <div class="recommendation-card-description">${escapeHtml(prod.descripcion || '')}</div>
                                </div>
                                <div class="recommendation-card-actions">
                                    ${tiendaBtn}
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');

                return `
                    <section class="recommendation-category">
                        <h5>${escapeHtml(cat)}</h5>
                        <div class="recommendation-list">${items}</div>
                    </section>
                `;
            }).join('');

            contentEl.innerHTML = html;
        } catch (err) {
            console.error(err);
            alertEl.classList.remove('d-none');
            alertEl.classList.add('alert-danger');
            alertEl.textContent = 'Error cargando recomendaciones. Inténtalo más tarde.';
            contentEl.innerHTML = '';
        }
    });

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, function(m) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#039;"})[m]; });
    }
});
