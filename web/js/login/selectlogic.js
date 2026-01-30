var nations = $('#nations');
var selectRegions = $('#regions');
var selectProvinces = $('#provinces');
var selectCities = $('#select-city');

var labelRegions = $('#label-regions');
var labelProvinces = $('#label-provinces');
var labelCities = $('#label-select-city');

let municipalitiesData = [];
let uniqueRegioni = [];
let uniqueProvinces = [];
let uniqueCities = [];
$(document).ready(function () {
    selectRegions.prop('hidden', true);
    selectProvinces.prop('hidden', true);
    selectCities.prop('hidden', true);

    labelRegions.prop('hidden', true);
    labelProvinces.prop('hidden', true);
    labelCities.prop('hidden', true);
    nations.val('');
    nations.prop('disabled', false);
    nations.empty();
    nations.append('<option value="" selected disabled> Seleziona nazione </option>');



    $(nations).ready(function (e) {
        const ajaxUrl = '/registration/getnations';


        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            dataType: 'json',
            success: function (Response) {
                if (!Response.success) {
                    showError(Response.message);
                    nations.html('<option> Errore di caricamento </option>');
                    nations.blur();
                } else {
                    const nationsArray = Response.nations;
                    // 3. Popola le options
                    nationsArray.forEach(nation => {
                        const option = $('<option></option>')
                            .attr('value', nation.name)
                            .text(nation.name);

                        // Se è Italia, salvala e impostala come selezionata
                        if (nation.code === 'ITA') {
                            nations.prepend(option);
                        }
                        else {
                            nations.append(option);
                        }
                    });
                }
            },
            error: function (xhr, status, error) {
                console.error("Errore AJAX:", status, error);
                showError('Si è verificato un errore di comunicazione con il server.');
                nations.html('<option> Errore di connessione </option>');
            }
        });

        nations.on('change', function (e) {
            const inputCity = $('#city-input');
            if (nations.val() === 'Italia') {
                selectRegions.prop('hidden', false);
                selectRegions.val('');
                labelRegions.prop('hidden', false);
                inputCity.prop('hidden', true);
            }
            else {
                selectRegions.prop('hidden', true);
                selectProvinces.prop('hidden', true);
                inputCity.prop('hidden', false);
                labelRegions.prop('hidden', true);
                selectProvinces.prop('hidden', true);
                labelProvinces.prop('hidden', true);
                selectCities.prop('hidden', true);
                labelCities.prop('hidden', true);
            }
        });
    });
    $.ajax({
        url: '/registration/getallmunicipalities',
        type: 'POST',
        dataType: 'json',
        success: function (Response) {
            if (!Response.success) {
                showError(Response.message);
            }
            else {
                municipalitiesData = Response.municipalities;
                const regioni = municipalitiesData.map(m => m.region);
                uniqueRegioni = [...new Set(regioni)];
                uniqueRegioni.forEach(region => {
                    const option = $('<option></option>')
                        .attr('value', region)
                        .text(region);
                    selectRegions.append(option);
                }
                );

                uniqueProvinces = [...new Set(municipalitiesData.map(m => m.province))];

            }
        },
        error: function (xhr, status, error) {
            console.error("Errore AJAX:", status, error);
            showError('Si è verificato un errore di comunicazione con il server.');
        }
    });
    selectRegions.on('change', function (e) {
        if (selectRegions.val() !== '') {
            selectProvinces.empty();
            selectProvinces.prop('hidden', false);
            selectProvinces.val('');
            labelProvinces.prop('hidden', false);

            let allProvinces = municipalitiesData.filter(m => m.region === selectRegions.val());
            uniqueProvinces = [...new Set(allProvinces.map(m => m.province))];
            uniqueProvinces.forEach(province => {
                const option = $('<option></option>')
                    .attr('value', province)
                    .text(province);
                selectProvinces.append(option);
            });
        }
        else {
            selectProvinces.prop('hidden', true);
            labelProvinces.prop('hidden', true);
        }
    });
    selectProvinces.on('change', function (e) {
        selectCities.prop('hidden', false);
        selectCities.val('');
        labelCities.prop('hidden', false);

        let allCities = municipalitiesData.filter(m => m.province === selectProvinces.val());
        uniqueCities = [...new Set(allCities.map(m => m.name))];
        selectCities.empty();
        uniqueCities.forEach(city => {
            const option = $('<option></option>')
                .attr('value', city)
                .text(city);
            selectCities.append(option);
        });
    });
});

