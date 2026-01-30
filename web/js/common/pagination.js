/**
 * Funzione ausiliaria per eseguire una singola richiesta AJAX con Promise.
 */
function fetchPage(url, requestData) {
    return new Promise((resolve, reject) => {
        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: requestData,
            success: function (Response) {

                if (Response.success) {
                    resolve(Response);
                } else {
                    reject('Errore dal server: ' + Response.message);
                }
            },
            error: function (xhr, status, error) {
                reject('Errore di comunicazione: ' + status + ' ' + error);
            }
        });
    });
}


/**
 * Carica dati in modo incrementale (paginato) e ricorsivo.
 * Utilizza la ricorsione Promise Return (più stabile) e la coercizione dei tipi.
 */
async function loadData(state, url, data, perPage, showFunc, showParams, end = true, dataKeys = [], ...objects) {

    if (state.isLastPage || state.isLoading) return;

    state.isLoading = true;

    try {
        while (!state.isLastPage) {

            const requestData = {
                ...data,
                page: state.currentPage,
                perPage: perPage
            };

            const Response = await fetchPage(url, requestData);
            const responseData = Response.data;
            const pagination = Response.pagination;

            dataKeys.forEach((key, index) => {
                const targetObject = objects[index];
                const sourceData = responseData[key];

                if (targetObject && sourceData) {
                    // Object.assign è ideale per unire oggetti (come i tuoi groups e users)
                    Object.assign(targetObject, sourceData);
                }
            });
            if (showFunc && !end) {
                if (showParams && Array.isArray(showParams)) {
                    showFunc(...showParams);
                } else {
                    showFunc(null);
                }
            }

            // --- PAGINAZIONE ---
            const current = parseInt(pagination.currentPage, 10);
            const total = parseInt(pagination.pageCount, 10);

            if (current < total) {
                state.currentPage++;
            } else {
                state.isLastPage = true;
            }
        }

        // Fine paginazione
        state.isLoading = false;

        if (showFunc && end) {
            if (showParams && Array.isArray(showParams)) {
                showFunc(...showParams);
            } else {
                showFunc(null);
            }
        }

    } catch (error) {

        state.isLoading = false;
        state.isLastPage = true;

        console.error("ERRORE FATALE loadData (iterativa):", error);

        if (showFunc) {
            if (showParams && Array.isArray(showParams)) {
                showFunc(...showParams);
            } else {
                showFunc(null);
            }
        }
    }
}

