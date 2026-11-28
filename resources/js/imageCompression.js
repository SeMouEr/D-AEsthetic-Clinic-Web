const TARGET_BYTES = 3 * 1024 * 1024;
const MAX_INPUT_BYTES = 20 * 1024 * 1024;
const MAX_WIDTH = 1920;

function loadImage(file) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        const objectUrl = URL.createObjectURL(file);

        image.onload = () => {
            URL.revokeObjectURL(objectUrl);
            resolve(image);
        };
        image.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('Gambar tidak dapat dibaca.'));
        };
        image.src = objectUrl;
    });
}

function canvasToBlob(canvas, type, quality) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) {
                resolve(blob);
                return;
            }

            reject(new Error('Gambar tidak dapat dikompres.'));
        }, type, quality);
    });
}

async function compressImage(file) {
    if (file.size <= TARGET_BYTES) {
        return file;
    }

    const image = await loadImage(file);
    let width = image.naturalWidth;
    let height = image.naturalHeight;

    if (width > MAX_WIDTH) {
        height = Math.round(height * (MAX_WIDTH / width));
        width = MAX_WIDTH;
    }

    const canvas = document.createElement('canvas');
    let quality = 0.85;
    let blob;

    for (let attempt = 0; attempt < 30; attempt++) {
        canvas.width = width;
        canvas.height = height;
        canvas.getContext('2d').drawImage(image, 0, 0, width, height);
        blob = await canvasToBlob(canvas, 'image/webp', quality);

        if (blob.size < TARGET_BYTES) {
            return new File([blob], `${file.name.replace(/\.[^.]+$/, '')}.webp`, {
                type: 'image/webp',
                lastModified: Date.now(),
            });
        }

        if (quality > 0.25) {
            quality -= 0.05;
            continue;
        }

        const nextWidth = Math.max(320, Math.floor(width * 0.85));
        if (nextWidth >= width) {
            break;
        }

        height = Math.round(height * (nextWidth / width));
        width = nextWidth;
        quality = 0.8;
    }

    throw new Error('Gambar tidak dapat dikompres hingga di bawah 3 MB.');
}

function getActiveImageInputs(form) {
    return [...(form.elements || [])].filter((element) => (
        element instanceof HTMLInputElement
        && element.type === 'file'
        && element.accept.includes('image')
        && !element.disabled
        && element.files.length > 0
    ));
}

function submitFormCleanly(form, submitter) {
    form.dataset.imageCompressionComplete = 'true';

    if (
        submitter
        && submitter.isConnected
        && !submitter.disabled
        && submitter.form === form
    ) {
        form.requestSubmit(submitter);
        return;
    }

    let tempInput = null;
    if (submitter && submitter.name) {
        tempInput = document.createElement('input');
        tempInput.type = 'hidden';
        tempInput.name = submitter.name;
        tempInput.value = submitter.value ?? '';
        form.appendChild(tempInput);
    }

    try {
        form.requestSubmit();
    } catch {
        HTMLFormElement.prototype.submit.call(form);
    } finally {
        if (tempInput && form.dataset.imageCompressionComplete !== 'true') {
            tempInput.remove();
        }
    }
}

async function compressFormImages(form, submitter) {
    const inputs = getActiveImageInputs(form);

    for (const input of inputs) {
        const file = input.files[0];

        if (file.size > MAX_INPUT_BYTES) {
            throw new Error('Ukuran file asli tidak boleh melebihi 20 MB.');
        }

        const compressedFile = await compressImage(file);
        if (compressedFile === file) {
            continue;
        }

        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(compressedFile);
        input.files = dataTransfer.files;
    }

    // Wait one macrotask so the current native submit dispatch exits Chromium's
    // "firing submission events" guard before re-invoking form.requestSubmit().
    await new Promise((resolve) => setTimeout(resolve, 0));

    submitFormCleanly(form, submitter);
}

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || form.dataset.imageCompressionComplete === 'true') {
        delete form.dataset.imageCompressionComplete;
        return;
    }

    const imageInputs = getActiveImageInputs(form);
    if (imageInputs.length === 0) {
        return;
    }

    const requiresAsyncHandling = imageInputs.some((input) => input.files[0].size > TARGET_BYTES);
    if (!requiresAsyncHandling) {
        return;
    }

    event.preventDefault();
    form.setAttribute('aria-busy', 'true');

    compressFormImages(form, event.submitter)
        .catch((error) => {
            delete form.dataset.imageCompressionComplete;
            console.error('Image compression error:', error);
            const errorEvent = new CustomEvent('image-compression-error', { detail: { message: error.message }, bubbles: true });
            form.dispatchEvent(errorEvent);
        })
        .finally(() => {
            form.removeAttribute('aria-busy');
        });
}, true);
