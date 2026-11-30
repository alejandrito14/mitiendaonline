(function () {
    const tiposPermitidos = new Set(['image/jpeg', 'image/jpg', 'image/png', 'image/gif']);
    const urlsPorCampo = new Map();

    function limpiar(input) {
        (urlsPorCampo.get(input) || []).forEach((url) => URL.revokeObjectURL(url));
        urlsPorCampo.delete(input);
        const preview = input.parentElement.querySelector('[data-image-preview]');
        if (preview) preview.replaceChildren();
        input.setCustomValidity('');
    }

    document.querySelectorAll('input[data-preview-images]').forEach((input) => {
        const preview = input.parentElement.querySelector('[data-image-preview]');
        if (!preview) return;

        input.addEventListener('change', () => {
            limpiar(input);
            const archivos = Array.from(input.files || []);
            if (!archivos.length) return;
            if (archivos.some((archivo) => !tiposPermitidos.has(archivo.type))) {
                input.setCustomValidity('Selecciona imágenes JPG, PNG o GIF.');
                const mensaje = document.createElement('p');
                mensaje.className = 'text-danger small mb-0';
                mensaje.textContent = 'Selecciona imágenes JPG, PNG o GIF.';
                preview.appendChild(mensaje);
                return;
            }

            const titulo = document.createElement('p');
            titulo.className = 'small text-muted mb-2';
            titulo.textContent = archivos.length === 1 ? 'Imagen seleccionada' : 'Imágenes seleccionadas';
            preview.appendChild(titulo);
            const lista = document.createElement('div');
            lista.className = 'image-preview-list';
            const urls = [];
            archivos.forEach((archivo) => {
                const url = URL.createObjectURL(archivo);
                urls.push(url);
                const imagen = document.createElement('img');
                imagen.src = url;
                imagen.alt = 'Vista previa de ' + archivo.name;
                imagen.className = 'image-preview-thumbnail';
                lista.appendChild(imagen);
            });
            urlsPorCampo.set(input, urls);
            preview.appendChild(lista);
        });

        if (input.form) input.form.addEventListener('reset', () => limpiar(input));
    });

    window.addEventListener('pagehide', () => {
        urlsPorCampo.forEach((urls) => urls.forEach((url) => URL.revokeObjectURL(url)));
        urlsPorCampo.clear();
    });
})();
