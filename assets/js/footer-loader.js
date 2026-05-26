document.addEventListener('DOMContentLoaded', function(){
    const placeholderId = 'site-footer';
    const placeholder = document.getElementById(placeholderId);
    if(!placeholder) return;

    const currentPath = window.location.pathname;
    const baseDir = currentPath.substring(0, currentPath.lastIndexOf('/') + 1);
    const candidates = [
        baseDir + 'footer.html',
        baseDir + '../paginas/footer.html',
        '/oliveplus/paginas/footer.html',
        './footer.html'
    ];

    const tryFetch = (index) => {
        if (index >= candidates.length) {
            console.error('Error cargando footer: ninguna ruta válida encontrada');
            return;
        }
        fetch(candidates[index])
            .then(res => {
                if (!res.ok) throw new Error('Ruta inválida: ' + candidates[index]);
                return res.text();
            })
            .then(html => {
                placeholder.innerHTML = html;
            })
            .catch(() => {
                tryFetch(index + 1);
            });
    };

    tryFetch(0);
});