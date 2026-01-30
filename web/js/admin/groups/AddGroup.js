$(document).ready(() => {
  let sizes = {
    B: 1024 ** 0,
    KB: 1024 ** 1,
    MB: 1024 ** 2,
    GB: 1024 ** 3,
    TB: 1024 ** 4
  } //un oggetto contenente le varie conversioni da unità a valore

  const btnAdd = $('#btn-add-subgroup');

  const groupModalElement = $('#addGroupModal')
  const submitGroup = $('#submit-add-group')
  const formGroup = $('#group-add-form')

  const adminModalElement = $('#addAdminModal');
  const submitAdmin = $('#submit-add-admin')
  const formAdmin = $('#admin-add-form')

  let agencyStorageSize = 0
  let serializedForm = '';
  let is_main = false;
  let parentId = null;


  btnAdd.on('click', function (e) {
    e.preventDefault();
    parentId = $(this).data('parent-id');
    submitAdmin.data('parent-id', parentId);
    is_main = parentId === 0 ? true : false;
  });

  submitGroup.on('click', function (e) {
    e.preventDefault()
    let parent_id = $(e.target).data('parent-id');
    if (!inputsSet(formGroup)) {
      showError('non hai compilato tutti i campi')
      return
    }
    if ($('[name="Group[storage_size]"]').val().length > 3) {
      showError('quota troppo lunga')
      return
    }

    agencyStorageSize = formGroup.data('storage-size')

    let groupStorageSize =
      $('[name="Group[storage_size]"]').val() *
      sizes[$('[name="Group[unit]"]').val()]

    if (groupStorageSize > agencyStorageSize) {
      showError(
        "la quota inserita per il gruppo supera quella disponibile per l'azienda"
      )
      return
    }

    serializedFormGroup = formGroup.serialize() + '&Group[parent_id]=' + parentId + '&Group[is_main]=' + is_main
    const groupModal = bootstrap.Modal.getInstance(groupModalElement);
    groupModal.hide();
    const adminModal = bootstrap.Modal.getInstance(adminModalElement);
    adminModal.show();

  })

  submitAdmin.on('click', function (e) {
    e.preventDefault();

    serializedForm = formAdmin.serialize() + '&' + serializedFormGroup;
    console.log(serializedForm);
    $.ajax({
      url: formGroup.prop('action'),
      type: 'POST',
      dataType: 'json',
      data: {
        formdata: serializedForm
      },
      success: function (Response) {
        if (Response.success) {
          console.log(Response)
          let div = $('#left-groups')
          let id = Response.group.id
          let parentId = Response.group.parent_id
          if (parentId === $('h6').data('id')) {
            addRowAgency(div, $('[name="Group[name]"]').val(), id)
            addRowGroup($('tbody'), Response.group, id, parentId)
          }
          else {
            addRowGroup($('tbody'), Response.group, id, parentId)
          }
          const adminModal = bootstrap.Modal.getInstance(adminModalElement)
          adminModal.hide()
          groups[id] = Response.group;
          users[Response.user.id] = Response.user;
          
        }
        else {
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
  });




})

function inputsSet(form) {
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

function isset(element) {
  if (
    element.value == undefined ||
    element.value == null ||
    element.value == ''
  )
    return false
  return true
}
function addRowAgency(div, name, id) {
  let a = $(
    '<a href="#" class="list-group-item group-item group" data-id="' + id + '" draggable = "true" dropzone = "true" data-type="group"></a>'
  )
  a.text('👥 ' + name)
  div.append(a)
}

function addRowGroup(table, group, id, parentId) {
  let tr = $('<tr data-id="' + id + '" data-parent-id="' + parentId + '" data-type="group" draggable = "true" dropzone = "true" class = "group"></tr>')
  tr.css('cursor', 'pointer')
  td_check = $('<td><input type="checkbox" data-toggle="tooltip" class="group-selected"></td>')
  tr.append(td_check)
  td_name = $('<td></td>')
  td_name.text('👥 ' + group['name']).css({ color: 'blue' })
  tr.append(td_name)
  td_fill = $('<td></td>')
  tr.append(td_fill)
  td_storage = $('<td></td>')
  td_storage.text(
    fromBytes(group['storage_used']) + ' / ' + fromBytes(group['storage_size'])
  )
  tr.append(td_storage)

  td_role = $('<td></td>')
  td_role.text('gruppo')
  tr.append(td_role)

  table.prepend(tr)
}
