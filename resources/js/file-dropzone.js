const uploadSelector = '[data-file-upload]';
const inputSelector = '[data-file-input]';
const dropzoneSelector = '[data-file-dropzone]';

const formatBytes = (bytes) => {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const fileExtension = (fileName) => fileName.includes('.')
    ? fileName.split('.').pop().toUpperCase()
    : 'FILE';

const matchesAcceptedType = (file, accept) => {
    const acceptedTypes = accept.split(',').map((type) => type.trim().toLowerCase()).filter(Boolean);

    if (acceptedTypes.length === 0) {
        return true;
    }

    const fileName = file.name.toLowerCase();
    const mimeType = file.type.toLowerCase();

    return acceptedTypes.some((acceptedType) => {
        if (acceptedType.startsWith('.')) {
            return fileName.endsWith(acceptedType);
        }

        if (acceptedType.endsWith('/*')) {
            return mimeType.startsWith(acceptedType.slice(0, -1));
        }

        return mimeType === acceptedType;
    });
};

const elementsFor = (upload) => ({
    dropzone: upload.querySelector(dropzoneSelector),
    input: upload.querySelector(inputSelector),
    list: upload.querySelector('[data-file-list]'),
    status: upload.querySelector('[data-file-status]'),
});

const clearError = (upload) => {
    upload.classList.remove('is-invalid');
    elementsFor(upload).dropzone?.removeAttribute('aria-invalid');
};

const showError = (upload, message) => {
    const { dropzone, list, status } = elementsFor(upload);

    upload.classList.add('is-invalid');
    dropzone?.classList.remove('has-files');
    dropzone?.setAttribute('aria-invalid', 'true');

    if (status) {
        status.textContent = message;
    }

    if (list) {
        list.replaceChildren();
        list.hidden = true;
    }
};

const renderFiles = (upload) => {
    const { dropzone, input, list, status } = elementsFor(upload);
    if (!input) {
        return;
    }

    const files = Array.from(input.files ?? []);
    const totalSize = files.reduce((total, file) => total + file.size, 0);

    clearError(upload);
    dropzone?.classList.toggle('has-files', files.length > 0);

    if (status) {
        status.textContent = files.length === 0
            ? upload.dataset.emptyLabel || 'Ningún archivo seleccionado'
            : `${files.length} ${files.length === 1 ? 'archivo listo' : 'archivos listos'} · ${formatBytes(totalSize)} en total`;
    }

    if (!list) {
        return;
    }

    list.replaceChildren(...files.map((file) => {
        const item = document.createElement('li');
        const type = document.createElement('span');
        const information = document.createElement('span');
        const name = document.createElement('strong');
        const size = document.createElement('small');

        type.className = 'file-dropzone__file-type';
        type.textContent = fileExtension(file.name);
        information.className = 'file-dropzone__file-info';
        name.textContent = file.name;
        name.title = file.name;
        size.textContent = formatBytes(file.size);
        information.append(name, size);
        item.append(type, information);

        return item;
    }));
    list.hidden = files.length === 0;
};

const validationMessage = (upload, input, files) => {
    const maximumFiles = Number(upload.dataset.maxFiles || (input.multiple ? Infinity : 1));
    const maximumSize = Number(upload.dataset.maxSize || Infinity);

    if (files.length > maximumFiles) {
        return `Puedes seleccionar un máximo de ${maximumFiles} archivos.`;
    }

    const unsupportedFile = files.find((file) => !matchesAcceptedType(file, input.accept));
    if (unsupportedFile) {
        return `El formato de “${unsupportedFile.name}” no está admitido.`;
    }

    const oversizedFile = files.find((file) => file.size > maximumSize);
    if (oversizedFile) {
        return `“${oversizedFile.name}” supera el límite de ${formatBytes(maximumSize)}.`;
    }

    return '';
};

const validateSelection = (upload) => {
    const { input } = elementsFor(upload);
    if (!input) {
        return false;
    }

    const message = validationMessage(upload, input, Array.from(input.files ?? []));
    if (!message) {
        renderFiles(upload);
        return true;
    }

    input.value = '';
    showError(upload, message);
    window.mostrarToast?.('error', message);

    return false;
};

const assignDroppedFiles = (upload, droppedFiles) => {
    const { input } = elementsFor(upload);
    if (!input || droppedFiles.length === 0) {
        return;
    }

    const files = Array.from(droppedFiles);
    const message = validationMessage(upload, input, files);

    if (message) {
        showError(upload, message);
        window.mostrarToast?.('error', message);
        return;
    }

    const transfer = new DataTransfer();
    files.forEach((file) => transfer.items.add(file));
    input.files = transfer.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
};

document.addEventListener('click', (event) => {
    const dropzone = event.target.closest?.(dropzoneSelector);
    if (!dropzone) {
        return;
    }

    dropzone.closest(uploadSelector)?.querySelector(inputSelector)?.click();
});

document.addEventListener('keydown', (event) => {
    const dropzone = event.target.closest?.(dropzoneSelector);
    if (!dropzone || !['Enter', ' '].includes(event.key)) {
        return;
    }

    event.preventDefault();
    dropzone.closest(uploadSelector)?.querySelector(inputSelector)?.click();
});

document.addEventListener('change', (event) => {
    if (!event.target.matches?.(inputSelector)) {
        return;
    }

    const upload = event.target.closest(uploadSelector);
    if (upload) {
        validateSelection(upload);
    }
});

document.addEventListener('dragenter', (event) => {
    const dropzone = event.target.closest?.(dropzoneSelector);
    if (!dropzone || !event.dataTransfer?.types.includes('Files')) {
        return;
    }

    event.preventDefault();
    dropzone.classList.add('is-dragging');
});

document.addEventListener('dragover', (event) => {
    const dropzone = event.target.closest?.(dropzoneSelector);
    if (!dropzone || !event.dataTransfer?.types.includes('Files')) {
        return;
    }

    event.preventDefault();
    event.dataTransfer.dropEffect = 'copy';
    dropzone.classList.add('is-dragging');
});

document.addEventListener('dragleave', (event) => {
    const dropzone = event.target.closest?.(dropzoneSelector);
    if (!dropzone || dropzone.contains(event.relatedTarget)) {
        return;
    }

    dropzone.classList.remove('is-dragging');
});

document.addEventListener('drop', (event) => {
    const dropzone = event.target.closest?.(dropzoneSelector);
    if (!dropzone) {
        return;
    }

    event.preventDefault();
    dropzone.classList.remove('is-dragging');

    const upload = dropzone.closest(uploadSelector);
    if (upload) {
        assignDroppedFiles(upload, event.dataTransfer?.files ?? []);
    }
});

document.addEventListener('invalid', (event) => {
    if (!event.target.matches?.(inputSelector)) {
        return;
    }

    const upload = event.target.closest(uploadSelector);
    if (!upload) {
        return;
    }

    event.preventDefault();
    showError(upload, 'Selecciona al menos un archivo para continuar.');
    elementsFor(upload).dropzone?.focus();
}, true);

document.addEventListener('reset', (event) => {
    if (event.target instanceof HTMLFormElement) {
        window.setTimeout(() => {
            event.target.querySelectorAll(uploadSelector).forEach(renderFiles);
        }, 0);
    }
});
