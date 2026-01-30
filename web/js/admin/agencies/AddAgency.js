$(document).ready(() => {
  let sizes = {
    B: 1024 ** 0,
    KB: 1024 ** 1,
    MB: 1024 ** 2,
    GB: 1024 ** 3,
    TB: 1024 ** 4
  } //un oggetto contenente le varie conversioni da unità a valore

  const agencyModalElement = $('#addAgencyModal')
  const adminModalElement = $('#addAdminModal')

  const formAgency = $('#agency-add-form')
  const submitAgency = $('#submit-add-agency')

  const formAdmin = $('#admin-add-form')
  const submitAdmin = $('#submit-add-admin')

  let serializedAgencyForm = ''
  let agencyStorageSize = 0
  let agencyStorageUnit = 'B'

  let adminModal = new bootstrap.Modal(adminModalElement, {
    keyboard: true
  })

  adminModalElement
    .find('button:not(#submit-add-admin)')
    .on('click', function (e) {
      //fa in modo che quando viene premuta la X sulla modal dell'admin la modal viene chiusa
      e.preventDefault()
      adminModal.hide()
    })

  submitAgency.on('click', function (e) {
    e.preventDefault()

    if (!inputsSet(formAgency)) {
      showError('non hai compilato tutti i campi')
      return
    }
    if ($('[name="Agency[iva]"]').val().length > 13) {
      showError('iva troppo lunga')
      return
    }
    if ($('[name="Agency[ssid]"]').val().length > 13) {
      showError('codice fiscale troppo lungo')
      return
    }

    agencyStorageSize = $('[name="Agency[storage_size]"]').val()
    agencyStorageUnit = $('[name="Agency[unit]"]').val()

    agencyStorageSize = agencyStorageSize * sizes[agencyStorageUnit]

    serializedAgencyForm = formAgency.serialize()

    let agencyModal = bootstrap.Modal.getInstance(agencyModalElement[0])
    agencyModal.hide()

    adminModal.show()
  })

  submitAdmin.on('click', function (e) {
    e.preventDefault()

    if (!inputsSet(formAdmin)) {
      showError('non hai compilato tutti i campi')
      return
    }
    if ($('[name="Agency[admin_ssid]"]').val().length > 16) {
      showError('codice fiscale troppo lungo')
      return
    }
    adminStorageSize =
      $('[name="Agency[admin_storage_size]"]').val() *
      sizes[$('[name="Agency[admin_unit]"]').val()]
    if (adminStorageSize > agencyStorageSize) {
      showError(
        "è stato inserito una quota per l'admin più grande di quella dell'azienda"
      )
      return
    }

    $.ajax({
      url: formAdmin.prop('action'),
      type: 'POST',
      dataType: 'json',
      data: {
        formdata: formAdmin.serialize() + '&' + serializedAgencyForm
      },

      success: function (Response) {
        if (Response.success) {
          let tbody = $('tbody')
          id = Response.agency.id
          let data = [
            Response.agency.name,
            '0 byte /' + Response.storage_size + ' ' + Response.storage_unit,
            Response.agency.description
          ]
          console.log(Response)
          addRow(tbody, data, id)
          adminModal.hide()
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

function inputsSet (form) {
  let id = form.prop('id')
  let inputs = $('#' + id + ' input[name!="_method"]')
  for (input of inputs) {
    if (!isset(input)) {
      console.log(input)
      return false
    }
  }
  return true
}

function isset (element) {
  if (
    element.value == undefined ||
    element.value == null ||
    element.value == ''
  )
    return false
  return true
}

function addRow (table, data, id) {
  let tr = $('<tr id=' + id + '></tr>')
  data.forEach(text => {
    let td = $('<td></td>')
    td.text(text)
    tr.append(td)
    tr.on('contextmenu', RightClick)
    tr.on('dblclick', function (e) {
      e.preventDefault()

      let id = $(e.target).parent().prop('id')

      window.location.href = './groups?id=' + id
    })
    tr.css({
      cursor: 'pointer'
    })
  })
  table.prepend(tr)
}
