document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    document.querySelectorAll('.fecha-inicio-poliza').forEach((input) => {
        const form = input.closest('form');
        const out = form ? form.querySelector('.fecha-vencimiento-poliza') : null;
        const update = () => {
            if (!out || !input.value) return;
            const d = new Date(input.value + 'T00:00:00');
            d.setFullYear(d.getFullYear() + 1);
            out.value = d.toISOString().slice(0, 10);
        };
        input.addEventListener('change', update);
        update();
    });
});
