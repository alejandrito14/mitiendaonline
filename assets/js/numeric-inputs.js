(function () {
    function actualizarCampo(input, limpiar) {
        const decimal = input.dataset.numeric === 'decimal';
        if (limpiar) {
            const posicion = input.selectionStart;
            const original = input.value;
            const limpiarValor = (valor) => {
                if (!decimal) return valor.replace(/[^0-9]/g, '');
                valor = valor.replace(/,/g, '.').replace(/[^0-9.]/g, '');
                const punto = valor.indexOf('.');
                if (punto === -1) return valor;
                const entero = valor.slice(0, punto) || '0';
                const fraccion = valor.slice(punto + 1).replace(/\./g, '').slice(0, 2);
                return entero + '.' + fraccion;
            };
            const antes = posicion === null ? null : limpiarValor(original.slice(0, posicion)).length;
            input.value = limpiarValor(original);
            if (antes !== null) input.setSelectionRange(antes, antes);
        }

        input.setCustomValidity('');
        if (input.value === '') return;
        const valor = Number(input.value);
        if (input.dataset.min !== undefined && valor < Number(input.dataset.min)) {
            input.setCustomValidity('El valor mínimo permitido es ' + input.dataset.min + '.');
        } else if (input.dataset.max !== undefined && valor > Number(input.dataset.max)) {
            input.setCustomValidity('El valor máximo permitido es ' + input.dataset.max + '.');
        }
    }

    document.addEventListener('input', function (event) {
        if (event.target.matches('input[data-numeric]')) actualizarCampo(event.target, true);
    });
    document.querySelectorAll('input[data-numeric]').forEach(function (input) {
        actualizarCampo(input, false);
    });
})();
