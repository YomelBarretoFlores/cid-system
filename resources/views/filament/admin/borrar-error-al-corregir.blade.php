{{-- A field that only reaches the server when the form is sent keeps its old message on screen; hide it as soon as the user types or picks a value there. The server drops it too when the value arrives, and the next send validates again. --}}
<script data-navigate-once data-borrar-error-al-corregir>
    (() => {
        const ocultarError = (objetivo) => {
            const campo = objetivo instanceof Element ? objetivo.closest('[data-field-wrapper]') : null;

            if (! campo) {
                return;
            }

            campo.querySelectorAll('[data-validation-error]').forEach((error) => {
                if (error.closest('[data-field-wrapper]') === campo) {
                    error.hidden = true;
                }
            });
            campo.querySelectorAll('.fi-invalid').forEach((marco) => {
                if (marco.closest('[data-field-wrapper]') === campo) {
                    marco.classList.remove('fi-invalid');
                }
            });
        };

        document.addEventListener('input', (evento) => ocultarError(evento.target), true);
        document.addEventListener('change', (evento) => ocultarError(evento.target), true);
        document.addEventListener('click', (evento) => {
            const eleccion = evento.target instanceof Element ? evento.target.closest('[role="option"], [role="gridcell"]') : null;

            if (eleccion) {
                ocultarError(eleccion);
            }
        }, true);
        document.addEventListener('keydown', (evento) => {
            if (evento.key === 'Enter' && evento.target instanceof Element && evento.target.closest('[role="combobox"], [role="listbox"], [role="grid"]')) {
                ocultarError(evento.target);
            }
        }, true);
    })();
</script>
