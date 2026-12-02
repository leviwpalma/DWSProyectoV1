document.addEventListener('DOMContentLoaded', function () {

    const buscador = document.getElementById('search');
    const tablaPacientes = document.getElementById('pacientes-table');

    if (!buscador || !tablaPacientes) {
        return;
    }

    buscador.addEventListener('input', function () {

        const textoBusqueda = buscador.value
            .toLowerCase()
            .trim();

        const filas = tablaPacientes.querySelectorAll('tr');

        filas.forEach(function (fila) {

            const textoFila = fila.textContent
                .toLowerCase()
                .trim();

            if (textoFila.includes(textoBusqueda)) {
                fila.style.display = '';
            } else {
                fila.style.display = 'none';
            }

        });

    });

});