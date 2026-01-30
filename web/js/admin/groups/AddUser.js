$(document).ready(() => {
  let sizes = {
    B: 1024 ** 0,
    KB: 1024 ** 1,
    MB: 1024 ** 2,
    GB: 1024 ** 3,
    TB: 1024 ** 4
  } //un oggetto contenente le varie conversioni da unità a valore

  const userModalElement = $('#addUserModal')

  const submitUser = $('#submit-add-user')
  const formUser = $('#user-add-form')

  let groupStorageSize = 0
  submitUser.on('click', function (e) {
    e.preventDefault()

    if (!inputsSet(formUser)) {
      showError('non hai compilato tutti i campi')
      return
    }
    if ($('[name="User[storage_size]"]').val().length > 3) {
      showError('quota troppo lunga')
      return
    }

    groupStorageSize = formUser.data('storage-size')

    let userStorageSize =
      $('[name="Group[storage_size]"]').val() *
      sizes[$('[name="Group[unit]"]').val()]

    if (userStorageSize > groupStorageSize) {
      showError(
        "la quota inserita per il gruppo supera quella disponibile per l'azienda"
      )
      return
    }

    $.ajax({
      url: formUser.prop('action'),
      type: 'POST',
      dataType: 'json',
      data: {
        formdata: formUser.serialize() + '&User[group_id]=' + $("#btn-add-user").data("group-id")
      },
      success: function (Response) {
        if (Response.success) {
          let table = $('.table tbody')
          let id = Response.user.id
          let user = {
            name: Response.user.name,
            surname: Response.user.surname,
            storage_used: Response.user.storage_used,
            storage_size: Response.user.storage_size,
            role: Response.user.role
          }
          users[id] = Response.user;
          Records[id] = Response.user;
          console.log(Records[id])
          addRowUser(table, user, id, $('tr[data-type="group"]').length,$('tr[data-type="group"]:last'))
          const userModal = bootstrap.Modal.getInstance(userModalElement)
          userModal.hide()
          showSuccess(Response.message);
        }
        else{
            showError(Response.message);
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

function addRowUser (table, user, id, groupCount, lastGroupTr) {
  let tr = $('<tr data-id="' + id + '" data-type="user" draggable = "true" dropzone = "false"></tr>')
  tr.css('cursor', 'pointer')
  tr.append($('<td><input type="checkbox" data-toggle="tooltip" class="user-selected"></td>'));
  td_name = $('<td></td>')
  td_name.text('👤 ' + user['name'] + ' ' + user['surname'])
  tr.append(td_name)

  td_username = $('<td></td>')
  tr.append(td_username)

  td_storage = $('<td></td>')
  td_storage.text(
    fromBytes(user['storage_used']) + ' / ' + fromBytes(user['storage_size'])
  )
  tr.append(td_storage)

  td_role = $('<td></td>')
  td_role.text(user['role'])
  tr.append(td_role)

  groupCount > 0 ? lastGroupTr.after(tr) : table.prepend(tr);
}
