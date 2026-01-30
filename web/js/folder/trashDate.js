$(document).ready(function () {
    const InputMonth = $('#date-free-trash');
    const SubmitButton = $('#submit-date');

    let valueInputMonth = 0;
    $.ajax({
        url: './get-interval-delete',
        type: 'POST',
        dataType: 'json',

        success: function(response){
            if(!response.success){
                showError(response.message);
            }
            valueInputMonth = response.interval_delete;
            InputMonth.val(valueInputMonth);
        }
    })

    InputMonth.on('input', function (e) {
        e.preventDefault();
        let value = InputMonth.val();
        let maxValue = InputMonth.prop('max');
        value = value.replace(/[^0-9]/g, '');
        if (value.length > 0) {
            let num = parseInt(value, 10);

            // 2. Blocca il valore numerico a 20 se superato
            if (num > maxValue) {
                // Imposta il valore direttamente a 20
                InputMonth.val(maxValue);
                return; // Ferma l'esecuzione
            }

            // 3. (Opzionale) Impedisce numeri troppo lunghi come '123'
            // Se il numero è compreso tra 1 e 9, permettiamo la digitazione della seconda cifra (es. 1 -> 12)
            // Se il numero è già 20, non permettiamo di digitare altro.
            if (num === maxValue && value.length > 2) {
                InputMonth.val(maxValue);
                return;
            }

            // 4. Se il valore è valido, lo riassegna dopo la pulizia non-numerica
            InputMonth.val(num);

        } else if (InputMonth.val() === '') {
            // Se il campo è vuoto ma non lo era prima, permette la pulizia completa
            InputMonth.val(0);
        }
    });

    InputMonth.on('blur', async function(e){
        await new Promise(r => setInterval(r, 500));
        InputMonth.val(valueInputMonth);
    })


    SubmitButton.on('click', function (e) {
        e.preventDefault();
        valueInputMonth = InputMonth.val();
        $.ajax({
            url: './update-interval-delete',
            type: 'POST',
            dataType: 'json',
            data: {
                'month': InputMonth.val()
            },

            success: function(response){
                if(!response.success){
                    showError(response.message);
                }
                InputMonth.val(valueInputMonth);

            }

        })
    })

})
