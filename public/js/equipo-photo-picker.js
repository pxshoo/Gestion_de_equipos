/* Keep the submitted FileList and the removable previews in sync. */
window.createEquipoPhotoPicker = (input, preview, availableCount) => {
    if (!input || !preview) return { clear() {} };
    let selected = [];
    let urls = [];
    const status = document.createElement('p');
    status.className = 'form-text';
    status.setAttribute('role', 'status');
    preview.after(status);

    const sync = () => {
        const transfer = new DataTransfer();
        selected.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
        input.setCustomValidity('');
    };
    const render = () => {
        urls.forEach((url) => URL.revokeObjectURL(url));
        urls = [];
        preview.replaceChildren();
        selected.forEach((file, index) => {
            const card = document.createElement('div');
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            urls.push(img.src);
            img.alt = `Vista previa: ${file.name}`;
            const name = document.createElement('div');
            name.className = 'small text-muted mt-1 text-break';
            name.textContent = file.name;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-sm btn-outline-danger mt-2';
            remove.textContent = 'Quitar';
            remove.setAttribute('aria-label', `Quitar ${file.name} de la selección`);
            remove.addEventListener('click', () => {
                selected.splice(index, 1);
                sync();
                render();
                status.textContent = `${selected.length} fotos seleccionadas. Puedes agregar más.`;
                (preview.querySelectorAll('button')[Math.min(index, selected.length - 1)] || input).focus();
            });
            card.append(img, name, remove);
            preview.append(card);
        });
    };
    input.addEventListener('change', () => {
        const incoming = Array.from(input.files);
        const errors = [];
        for (const file of incoming) {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
                errors.push(`${file.name}: usa JPG, PNG o WebP de hasta 5 MB.`);
                continue;
            }
            if (selected.some((item) => item.name === file.name && item.size === file.size && item.lastModified === file.lastModified)) continue;
            if (selected.length >= availableCount()) {
                errors.push('Alcanzaste el límite de 10 fotos por equipo. Quita una para agregar otra.');
                break;
            }
            selected.push(file);
        }
        sync();
        render();
        status.textContent = errors.length ? errors.join(' ') : `${selected.length} fotos seleccionadas. Puedes agregar más o quitar cualquiera antes de guardar.`;
    });
    return {
        clear() {
            selected = [];
            sync();
            render();
            status.textContent = '';
        },
    };
};
