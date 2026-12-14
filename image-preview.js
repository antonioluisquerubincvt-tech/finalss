document.querySelectorAll('.image-preview-input').forEach((input) => {
    const preview = input.closest('label').nextElementSibling;
    let previewUrl = null;

    input.addEventListener('change', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        preview.replaceChildren();
        const file = input.files && input.files[0];
        if (!file) {
            preview.hidden = true;
            return;
        }

        const image = document.createElement('img');
        previewUrl = URL.createObjectURL(file);
        image.src = previewUrl;
        image.alt = 'Selected image preview';
        image.addEventListener('load', () => {
            const details = document.createElement('p');
            const size = file.size < 1024 * 1024
                ? `${(file.size / 1024).toFixed(1)} KB`
                : `${(file.size / (1024 * 1024)).toFixed(2)} MB`;
            details.textContent = `Original size: ${image.naturalWidth} × ${image.naturalHeight} px · File size: ${size}`;
            preview.append(image, details);
            preview.hidden = false;
        }, { once: true });

        image.addEventListener('error', () => {
            const message = document.createElement('p');
            message.textContent = 'Unable to preview this image file.';
            preview.append(message);
            preview.hidden = false;
        }, { once: true });
    });
});
