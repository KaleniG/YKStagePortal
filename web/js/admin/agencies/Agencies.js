$(document).ready(function () {
  let trs = $('tbody tr')

  var Records = {}

  let inputStorage = $('#agency-storage-size');
  let inputUnit = $('#agency-spazio')
  let formChangeStorageAgency = $('#storage-change-form')
  let modalElement = $('#agencyModal')

  let contextMenu = $('#context-menu')


  $.ajax({
    url: 'get-agencies',
    type: 'POST',
    dataType: 'json',
    data: ' ',
    success: function (Response) {
      if (Response.success) {
        Records = Response.data
      } else {
        showError('Errore: ' + Response.message)
      }
    },
    error: function (xhr, status, error) {
      console.error('Errore AJAX:', status, error)
      showError(
        'Si è verificato un errore di comunicazione con il server. Riprovare più tardi'
      )
    }
  });

  trs.each(function () {
    // $(this) è la riga (<tr>) corrente come oggetto jQuery
    let tr = $(this)


    tr.css({
      cursor: 'pointer'
    })
  })

  formChangeStorageAgency.on('submit', function (e) {
    e.preventDefault();

    id = contextMenu.data('id')
    let Record = Records[id];

    $.ajax({
      url: './change-storage',
      type: 'POST',
      dataType: 'json',
      data: {
        formdata: $(this).serialize() + '&id=' + id + '&type=agency',
      },
      success: function (Response) {
        if (Response.success) {
          Record.storage_size = Response.storage_size;
          $('tr#' + id).find('td:nth-child(2)').text(fromBytes(Record.storage_used) + " / " + fromBytes(Record.storage_size))
          let Modal = bootstrap.Modal.getInstance(modalElement.get(0));
          Modal.hide();
        } else {
          showError('Errore: ' + Response.message)
        }
      },
      error: function (xhr, status, error) {
        console.error('Errore AJAX:', status, error)
        showError(
          'Si è verificato un errore di comunicazione con il server. Riprovare più tardi'
        )
      },

    });


  })

  inputStorage.on('input', function (e) {
    e.preventDefault();

    id = contextMenu.data('id')
    Record = Records[id]
    let storageUsed = Record['storage_used']

    let storageSize = inputStorage.val()
    let storageUnit = inputUnit.val()
    storageSize = toBytes(storageSize + storageUnit);

    if (storageSize < storageUsed) {
      inputStorage.removeClass('is-valid');
      inputStorage.addClass('is-invalid');
    } else {
      inputStorage.removeClass('is-invalid');
      inputStorage.addClass('is-valid');
    }

  })

  $(document).on('contextmenu', 'tbody tr', RightClick)
  $(document).on('dblclick', 'tbody tr', function (e) {
    e.preventDefault()

    let id = $(e.target).parent().prop('id')

    window.location.href = '../admin/groups?id=' + id
  })

  let storageSizeField = $('#agency-storage-size-add')

  storageSizeField.on('input', function () {
    $(this).val(
      $(this)
        .val()
        .replace(/[^0-9]/g, '')
    )
  })

  let idInputs = $('.row.id input')
  for (idInput of idInputs) {
    $(idInput).on('input', function () {
      $(this).val($(this).val().toUpperCase()) // fa in modo che l'input dei codici fiscali e dell'iva sia sempre maiuscolo
    })
  }



  $(document).on('click keydown', function (e) {
    // Se il click non è sul menù stesso E non è l'elemento target originale
    if (!contextMenu.is(e.target) && contextMenu.has(e.target).length === 0) {
      // Nascondi il menù se non stiamo interagendo con un elemento del menù
      contextMenu.hide()
    }

    // Nascondi anche con il tasto ESC
    if (e.key === 'Escape') {
      contextMenu.hide()
    }
  })

  contextMenu.on('click', 'a#see-more', function (e) {
    e.preventDefault()
    let id = contextMenu.data('id')



    if (Records !== undefined && Records !== null) {
      //mostra la modale

      let modal = new bootstrap.Modal(modalElement, {
        keyboard: true // Opzionale: permette di chiudere con ESC
      })
      modal.show()

      console.log(id)
      let Record = Records[id]
      let Modal = $('#agencyModal')
      //scorre ogni campo del record e matcha il nome del campo con l'id del div e inserisce il valore nel db nel p della Modale
      for (field in Record) {
        if (field === 'storage_used') {
          let p = Modal.find('#agency-storage-used')
          p.text(fromBytes(Record[field]))
          continue;
        }
        if (field === 'storage_size') {
          // Quota Massima (storage_size) - Input e Unità di Misura
          let inputSize = modalElement.find('#agency-storage-size') // L'input del numero
          let inputUnit = modalElement.find('#agency-spazio') // Il select dell'unità

          // Assumo che 'fromBytes', 'getUnitPart', 'getNumericPart' siano funzioni definite altrove
          let size = fromBytes(Record[field])
          let unit = getUnitPart(size);
          console.log(unit)
          let number = getNumericPart(size);

          inputSize.val(Math.round(number));
          inputUnit.val(unit);

          continue
        }
        field_changed = underscoreToHyphen(field)
        let p = Modal.find('#' + field_changed + ' p')
        p.text(Record[field])
      }
    } else {
      console.log('errore')
    }
  });

  contextMenu.find('a:last').on('click', function (e) {
    e.preventDefault()
    let id = contextMenu.data('id')

    let a_id = $(e.target).prop('id').trim()  //prendo l'id dell'elemento cliccato (che corrisponde all'action da eseguire)
    $.ajax({
      url: './' + a_id,
      type: 'POST',
      dataType: 'json',
      data: {
        id: id
      },
      success: function (Response) {
        if (Response.success) {
          if (a_id === 'disable-agency') {
            let tr = $('tbody tr#' + id)
            tr.addClass('table-secondary text-muted')
            tr.find('td, td *').addClass('table-secondary text-muted')
            contextMenu.hide()
          } else if (a_id === 'enable-agency') {
            let tr = $('tbody tr#' + id)
            tr.removeClass('table-secondary text-muted')
            tr.find('td, td *').removeClass('table-secondary text-muted')
            contextMenu.hide()
          } else {
            console.error('il link non ha un id')
          }
        } else {
          showError('Errore: ' + Response.message)
        }
      },
      error: function (xhr, status, error) {
        console.error('Errore AJAX:', status, error)
        showError(
          'Si è verificato un errore di comunicazione con il server. Riprovare più tardi'
        )
      }
    })
  })
})
// sostituisce il trattino basso con il trattino normale
function underscoreToHyphen(text) {
  return text.replace('_', '-')
}
