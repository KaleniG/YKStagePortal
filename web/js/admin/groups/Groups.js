let Records = {}
let Selected = {
  group: {},
  user: {},
}
let SelectedByClick = { id: null, type: '' };
$(document).ready(() => {

  const inputUserStorage = $('#user-storage-size, #user-spazio');
  const inputGroupStorage = $('#group-storage-size, #group-spazio');
  const formUserChangeStorage = $('#user-storage-change-form');
  const formGroupChangeStorage = $('#group-storage-change-form');
  const trs = $('tbody tr')
  const userModalElement_global = $('#UserModal')
  const groupModalElement_global = $('#GroupModal')
  const btnChange_global = userModalElement_global.find('#btn-change-role');
  const storageSizeFields = $(
    '#user-storage-size-add, #group-storage-size-add, #group-admin-storage-size-add'
  )


  trs.each(function () {
    let tr = $(this)
    tr.css({
      cursor: 'pointer'
    })
  })

  formUserChangeStorage.on('submit', function (e) {
    e.preventDefault();
    id = userModalElement_global.data('id')
    type = userModalElement_global.data('type')
    $.ajax({
      url: './change-storage',
      type: 'POST',
      dataType: 'json',
      data: {
        formdata: $(this).serialize() + '&id=' + id + '&type=' + type,
      },
      success: function (Response) {
        if (Response.success) {
          if (type === 'user') {
            users[id].storage_size = Response.storage_size;
            $('tr[data-id="' + id + '"][data-type="user"]').find('td:nth-child(4)').text(fromBytes(users[id].storage_used) + " / " + fromBytes(users[id].storage_size))
          } else if (type === 'group') {
            groups[id].storage_size = Response.storage_size;
            $('tr[data-id="' + id + '"][data-type="group"]').find('td:nth-child(4)').text(fromBytes(groups[id].storage_used) + " / " + fromBytes(groups[id].storage_size))

          }
          let Modal = bootstrap.Modal.getInstance(userModalElement_global.get(0));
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

  });

  formGroupChangeStorage.on('submit', function (e) {
    e.preventDefault();
    id = groupModalElement_global.data('id')
    type = groupModalElement_global.data('type')
    $.ajax({
      url: './change-storage',
      type: 'POST',
      dataType: 'json',
      data: {
        formdata: $(this).serialize() + '&id=' + id + '&type=' + type,
      },
      success: function (Response) {
        if (Response.success) {
          if (type === 'user') {
            users[id].storage_size = Response.storage_size;
            $('tr[data-id="' + id + '"][data-type="user"]').find('td:nth-child(3)').text(fromBytes(users[id].storage_used) + " / " + fromBytes(users[id].storage_size))
          } else if (type === 'group') {
            groups[id].storage_size = Response.storage_size;
            $('tr[data-id="' + id + '"][data-type="group"]').find('td:nth-child(3)').text(fromBytes(groups[id].storage_used) + " / " + fromBytes(groups[id].storage_size))

          }
          let Modal = bootstrap.Modal.getInstance(groupModalElement_global.get(0));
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

  });

  inputGroupStorage.on('input', function (e) {
    e.preventDefault()

    inputUnit = groupModalElement_global.find('#group-spazio')

    groupId = groupModalElement_global.data('id')
    parentId = groups[groupId]['parent_id']
    parent_storage_size = groups[parentId]['storage_size']
    parent_storage_labeled = groups[parentId]['storage_labeled']

    storage_used = groups[groupId]['storage_used']

    actual_storage_size = groups[groupId]['storage_size']
    actual_storage_labeled = groups[groupId]['storage_labeled']
    storage_size = $('#group-storage-size').val()
    unit = inputUnit.val()
    storage_size = toBytes(storage_size + unit);

    if (storage_size < storage_used || storage_size + (parent_storage_labeled - actual_storage_size) > parent_storage_size || storage_size < actual_storage_labeled) { // 2° condizione: se la nuova storage_size + la storage_labeled del gruppo senza la vecchia storage_size supera la storage_size del group non va bene
      $('#group-storage-size').removeClass('is-valid');
      $('#group-storage-size').addClass('is-invalid');
    } else {
      $('#group-storage-size').removeClass('is-invalid');
      $('#group-storage-size').addClass('is-valid');
    }

  })

  inputUserStorage.on('input', function (e) {
    e.preventDefault()

    inputUnit = userModalElement_global.find('#user-spazio')

    userId = userModalElement_global.data('id')
    groupId = users[userId]['group_id']

    group_storage_size = groups[groupId]['storage_size']
    group_storage_labeled = groups[groupId]['storage_labeled']

    storage_used = users[userId]['storage_used']

    actual_storage_size = users[userId]['storage_size']
    storage_size = $('#user-storage-size').val()
    unit = inputUnit.val()

    storage_size = toBytes(storage_size + unit);

    if (storage_size < storage_used || storage_size + (group_storage_labeled - actual_storage_size) > group_storage_size) { // 2° condizione: se la nuova storage_size + la storage_labeled del gruppo senza la vecchia storage_size supera la storage_size del group non va bene
      $('#user-storage-size').removeClass('is-valid');
      $('#user-storage-size').addClass('is-invalid');
    } else {
      $('#user-storage-size').removeClass('is-invalid');
      $('#user-storage-size').addClass('is-valid');
    }

  })

  $('tbody').on('contextmenu', 'tr, td', RightClick);
  $('#left-groups').on('contextmenu', 'a', RightClick);
  $('tbody').on('click', 'td', function (e) {

    //resetta le cehckbox selezionate
    resetCheckboxes()

    let id = $(e.target).parent().data('id');
    let type = $(e.target).parent().data('type');
    if (SelectedByClick.id != id || SelectedByClick.type != type) { // se è la prima volta che clicco questa riga
      $(e.target).parent().addClass('active');
      if(SelectedByClick.id != null && SelectedByClick.type != '') { // se c'è già un'altra riga attiva la disattiva
        $('tr[data-id="' + SelectedByClick.id + '"][data-type="' + SelectedByClick.type + '"]').removeClass('active');
      }
      SelectedByClick.id = id;
      SelectedByClick.type = type;
      console.log()
      enabled = (type == 'user' ? users[id].enabled : groups[id].enabled);
      displayButtons(true, enabled);
    } else { //se riclicco
      $(e.target).parent().removeClass('active');
      SelectedByClick.id = null;
      SelectedByClick.type = '';
      displayButtons(false)
    }
  })
  $('tbody').on('dblclick', 'tr, td', function (e) {
    e.preventDefault()
    let id = $(e.target).parent().prop('id')
  })


  storageSizeFields.on('input', function () {
    $(this).val(
      $(this)
        .val()
        .replace(/[^0-9]/g, '')
    )
  })

  let SsidInputs = $("#user-ssid-add, #admin-ssid-add")
  SsidInputs.on('input', function () {
    $(this).val($(this).val().toUpperCase()) // fa in modo che l'input dei codici fiscali sia tutto maiuscolo
  })

  let contextMenu = $('#context-menu')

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
    e.preventDefault();

    let id = contextMenu.data('id');

    // Se l'elemento cliccato è un gruppo
    if (contextMenu.data('type') === 'group') {
      let Record = groups[id];

      let modalElement = groupModalElement_global;
      let title = 'Visualizza le informazioni di ';

      // Controlla che la modale esista prima di inizializzarla
      if (modalElement.length === 0) {
        console.error("Errore: La modale con ID #GroupModal non è stata trovata.");
        return;
      }

      // 1. Mostra la Modale
      let modal = new bootstrap.Modal(modalElement.get(0), {
        keyboard: true
      })
      modal.show()

      modalElement.data('id', id);
      modalElement.data('type', contextMenu.data('type'))

      // 2. Aggiorna il Titolo della Modale
      let titleElement = modalElement.find('.modal-header h2');
      titleElement.text(title + Record['name']);


      // 4. Popola i campi della Modale con gli ID specifici

      // Nome e Cognome
      modalElement.find('#group-name').text(Record['name']);

      // Username
      modalElement.find('#group-description').text(Record['description']);

      // Quota Utilizzata (storage_used)
      // Assumo che 'fromBytes' sia una funzione definita altrove
      modalElement.find('#group-storage-used').text(
        fromBytes(Record['storage_used'])
      )

      // Quota Massima (storage_size) - Input e Unità di Misura
      let inputSize = modalElement.find('#group-storage-size') // L'input del numero
      let inputUnit = modalElement.find('#group-spazio') // Il select dell'unità

      // Assumo che 'fromBytes', 'getUnitPart', 'getNumericPart' siano funzioni definite altrove
      let size = fromBytes(Record['storage_size'])
      let unit = getUnitPart(size);
      let number = getNumericPart(size);

      inputSize.val(Math.round(number));
      inputUnit.val(unit);
    } else {
      let Record = users[id];

      user_id = users.user_id;

      if (user_id == null) return;
      if (Record['id'] == user_id) {
        $('c div, #user-storage-change-form div hr, #btn-change-role').css({ display: 'none' });
      } else {
        $('#user-storage-change-form div, #user-storage-change-form div hr, #btn-change-role').css({ display: 'inline-block' });
      }

      let modalElement = userModalElement_global;
      let btnChange = $('#btn-change-role'); // Assicurati che l'ID sia corretto
      let title = 'Visualizza le informazioni di ';

      // Controlla che la modale esista prima di inizializzarla
      if (modalElement.length === 0) {
        console.error("Errore: La modale con ID #UserModal non è stata trovata.");
        return;
      }

      // 1. Mostra la Modale
      let modal = new bootstrap.Modal(modalElement.get(0), {
        keyboard: true
      })
      modal.show()

      modalElement.data('id', id);
      modalElement.data('type', contextMenu.data('type'))

      // 2. Aggiorna il Titolo della Modale
      let titleElement = modalElement.find('.modal-header h2');
      titleElement.text(title + Record['name'] + ' ' + Record['surname']);

      // 3. Logica per il pulsante "Rendi utente/admin"
      let text = '';
      let role = '';
      if (Record['role'] === 'admin') {
        text = 'Rendi utente';
        role = 'user';
      } else if (Record['role'] === 'user') {
        text = 'Rendi admin';
        role = 'admin';
      } else {
        // Gestione di un ruolo sconosciuto
        text = 'Errore Ruolo';
        role = Record['role'];
      }

      groupId = users[id].group_id;
      if (role === 'user') {
        admins = Object.keys(users).filter((key) => {
          user = users[key]
          if (user.group_id === groupId && user.role === 'admin') {
            return true
          }
          else return false
        }).reduce((obj, key) => {
          obj[key] = users[key]
          return obj;
        }, {}); // prende ogni chiave dell'oggetto (le chiavi degli utenti), verifica se a quelal chiave corrisponde un' utente admin e una volta controllati tutti gli utenti ricrea un oggetto contenente solo gli utenti filtrati

        if (Object.keys(admins).length > 1) {
          btnChange.removeClass('d-none')
        }
        else {
          btnChange.addClass('d-none');
        }
      }
      else {
        btnChange.removeClass('d-none');
      }
      btnChange.text(text).data('id', id).data('role', role);

      // 4. Popola i campi della Modale con gli ID specifici

      // Nome e Cognome
      modalElement.find('#user-name').text(Record['name'] + ' ' + Record['surname']);

      // Username
      modalElement.find('#user-username').text(Record['username']);

      // Email
      modalElement.find('#user-email').text(Record['email']);

      // Codice Fiscale (Assumendo che 'ssid' sia il campo nel DB)
      modalElement.find('#user-ssid').text(Record['ssid']);

      // Quota Utilizzata (storage_used)
      // Assumo che 'fromBytes' sia una funzione definita altrove
      modalElement.find('#user-storage-used').text(
        fromBytes(Record['storage_used'])
      )

      // Quota Massima (storage_size) - Input e Unità di Misura
      let inputSize = modalElement.find('#user-storage-size') // L'input del numero
      let inputUnit = modalElement.find('#user-spazio') // Il select dell'unità

      // Assumo che 'fromBytes', 'getUnitPart', 'getNumericPart' siano funzioni definite altrove
      let size = fromBytes(Record['storage_size'])
      let unit = getUnitPart(size);
      let number = getNumericPart(size);

      inputSize.val(Math.round(number));
      inputUnit.val(unit);
    }
  })

  contextMenu.on('click', 'a:last', function (e) {
    e.preventDefault()

    let id = contextMenu.data('id')
    let type = contextMenu.data('type');

    let action = $(e.target).data('action').trim() //prendo l'id dell'elemento cliccato (che corrisponde all'action da eseguire)
    console.log(action);
    disableEntity(id, type, action, contextMenu);

  });

  $('#btn-disable').on('click', function () {
    let action = '';
    
    if (Object.keys(Selected.group).length != 0 || Object.keys(Selected.user).length != 0) {
      Object.keys(Selected).forEach(type => {
        Object.keys(Selected[type]).forEach(id => {

          let entity = Selected[type][id];

          // Se l’entità è abilitata

          if (entity.enabled) {
            if (type !== 'user') {
              action = 'disable-group'
            } else {
              action = 'disable-user'          
            }
            console.log('disabilitando');
            disableEntity(entity.id, type, action, null);
          }

        });
      });
    } else if (SelectedByClick.id != null && SelectedByClick.type != '') {
      entity = SelectedByClick.type == 'group' ? groups[SelectedByClick.id] : users[SelectedByClick.id];

      if (entity && entity.enabled) {
        if (SelectedByClick.type !== 'user') {
          action = 'disable-group'
        } else {
          action = 'disable-user'
        }
        console.log('disabilitando');
        disableEntity(entity.id, SelectedByClick.type, action, null);
      }
      $('tr[data-id="' + entity.id + '"][data-type="' + SelectedByClick.type + '"]').removeClass('active');
      SelectedByClick.id = null;
      SelectedByClick.type = '';
    }
    resetCheckboxes()

  });

  $('#btn-enable').on('click', function () {
    let action = '';
    if (Object.keys(Selected.group).length != 0 || Object.keys(Selected.user).length != 0) {
      console.log('non so 0')
      Object.keys(Selected).forEach(type => {
        Object.keys(Selected[type]).forEach(id => {
          console.log('ce stanno');
          let entity = Selected[type][id];

          // Se l’entità è disabilitata
          if (!(entity.enabled)) {
            if (type !== 'user') {
              action = 'enable-group'
            } else {
              action = 'enable-user'
            }
            disableEntity(entity.id, type, action, null);
          }


        });
      });
    } else if (SelectedByClick.id != null && SelectedByClick.type != '') {
      entity = SelectedByClick.type == 'group' ? groups[SelectedByClick.id] : users[SelectedByClick.id];

      console.log(entity)
      if (entity && !(entity.enabled)) {
        if (SelectedByClick.type !== 'user') {
          action = 'enable-group'
        } else {
          action = 'enable-user'
        }
        console.log('abilitando');
        disableEntity(entity.id, SelectedByClick.type, action, null);
      }
      $('tr[data-id="' + entity.id + '"][data-type="' + SelectedByClick.type + '"]').removeClass('active');
      SelectedByClick.id = null;
      SelectedByClick.type = '';
    } else {
      console.log('cane dio')
    }

    resetCheckboxes()

  });

  btnChange_global.on('click', function (e) {
    e.preventDefault();
    let id = $(this).data('id');
    let finalRole = $(this).data('role');
    $.ajax({
      url: './change-role',
      type: 'POST',
      dataType: 'json',
      data: {
        id: id,
        role: finalRole, // Usa finalRole invece di role
      },
      success: function (Response) {
        if (Response.success) {
          users[id].role = finalRole; // Usa finalRole invece di role
          let modal = bootstrap.Modal.getInstance(userModalElement_global.get(0));
          modal.hide();
          let tr = $('tr[data-id="' + id + '"][data-type="user"]');
          tr.find('td:last').text(finalRole); // Usa finalRole invece di role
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
  })

  //gestione delle checkbox

  $('.all-selected').on('click', function (e) { //se la checkbox globale viene selezionato tutte le checkbox vengono selezionate
    e.stopPropagation();
    $('tbody input[type="checkbox"]').each((i, checkbox) => {
      checkbox.checked = e.target.checked;
      selectedLogic(checkbox, $(checkbox).closest('tr'), true)

    });
  });

  $('tbody').on('click', 'input[type="checkbox"]', function (e) {
    e.stopPropagation();

    //resetta i dati delle caselle selezionate
    $('tr').removeClass('active');
    SelectedByClick.id = null;
    SelectedByClick.type = '';

    selectedLogic(e.target, $(e.target).closest('tr'))
    if (!e.target.checked) {
      $('.all-selected').prop('checked', false);
    }
  });

});

function resetCheckboxes() {
  $('input[type="checkbox"]').prop('checked', false);
  $('#btn-enable, #btn-disable').hide();
  Selected = {
    group: {},
    user: {},
  }
}

function disableEntity(id, type, action, objectToShow) {
  $.ajax({
    url: './' + action,
    type: 'POST',
    dataType: 'json',
    data: {
      id: id
    },
    success: function (Response) {
      if (Response.success) {
        let tr = $('tbody tr[data-id="' + id + '"][data-type="' + type + '"]')
        if (action.includes('disable')) {
          if (type === 'user') {
            tr.addClass('table-secondary text-muted')
            tr.find('td, td *').addClass('table-secondary text-muted')
            users[id].enabled = false;
          }
          else {
            disableGroupsRecursevly(id);
          }
          if (objectToShow) objectToShow.hide();
        } else if (action.includes('enable')) {
          if (type === 'user') {
            tr.removeClass('table-secondary text-muted')
            tr.find('td, td *').removeClass('table-secondary text-muted')
            users[id].enabled = true;
          }
          else {
            enableGroupsRecursevly(id);
          }
          if (objectToShow) objectToShow.hide();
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
}

function selectedLogic(checkbox, dataElement) {

    const id = dataElement.data('id');
    const type = dataElement.data('type');

    if (checkbox.checked) {
        // Nota: Assicurati che 'users' e 'groups' siano accessibili qui
        Selected[type][id] = (type === 'user' ? users[id] : groups[id]);
    } else {
        delete Selected[type][id];
    }
    // Crea un unico array contenente SOLO i booleani (true/false) di tutto ciò che è selezionato
    const userStatuses = Object.keys(Selected.user).map(key => users[key].enabled);
    const groupStatuses = Object.keys(Selected.group).map(key => groups[key].enabled);
    
    // unisce i due array
    const allStatuses = [...userStatuses, ...groupStatuses];
    console.log(allStatuses);
    // Passo A: Nascondi tutto preventivamente per partire da stato pulito
    $('#btn-enable').hide();
    $('#btn-disable').hide();

    // Passo B: Se non c'è nulla di selezionato, abbiamo finito (bottoni nascosti)
    if (allStatuses.length === 0) {
        console.log('Nessuna selezione: nascondo tutto');
        return; 
    }

    // Passo C: Analisi dello stato misto
    const hasActive = allStatuses.includes(true);  // C'è almeno un elemento abilitato?
    const hasInactive = allStatuses.includes(false); // C'è almeno un elemento disabilitato?

    if (hasActive && hasInactive) {
        // CASO MISTO: Ho sia elementi attivi che disattivi.
        // Mostro entrambi i bottoni per permettere di uniformare tutto.
        $('#btn-enable').show();
        $('#btn-disable').show();
    } 
    else if (hasActive) {
        // TUTTI ATTIVI: Non ha senso "abilitare" ancora. Mostro solo "Disabilita".
        $('#btn-disable').show();
    } 
    else {
        // TUTTI DISATTIVI (hasInactive è true): Mostro solo "Abilita".
        $('#btn-enable').show();
    }
}

function displayButtons(show, enabled) {
  if (show) {
    $('#btn-enable').hide();
    $('#btn-disable').hide();
    enabled ? $('#btn-disable').show() : $('#btn-enable').show();
  } else {
    $('#btn-enable').hide();
    $('#btn-disable').hide();
  }
}

function underscoreToHyphen(text) {
  return text.replace('_', '-')
}

async function disableGroupsRecursevly(groupId) {
  if ($('a[data-id="' + groupId + '"][data-type="group"]').length > 0) {
    $('a[data-id="' + groupId + '"][data-type="group"]').addClass('list-group-item-secondary text-muted')
  }
  groups[groupId].enabled = false;
  let tr = $('tr[data-id="' + groupId + '"][data-type="group"]');
  if (tr.length > 0) {
    tr.addClass('table-secondary text-muted')
    tr.find('td, td *').addClass('table-secondary text-muted')
  }

  for (field in users) {
    if (users[field].group_id === groupId) {
      users[field].enabled = false;
      let tr = $('tr[data-id="' + users[field].id + '"][data-type="user"]');
      if (tr.length > 0) {
        tr.addClass('table-secondary text-muted')
        tr.find('td, td *').addClass('table-secondary text-muted')
      }
    }
  }

  for (field in groups) {
    if (groups[field].parent_id === groupId) {
      disableGroupsRecursevly(groups[field].id);
    }
  }
}

async function enableGroupsRecursevly(groupId) {
  if ($('a[data-id="' + groupId + '"][data-type="group"]').length > 0) {
    $('a[data-id="' + groupId + '"][data-type="group"]').removeClass('list-group-item-secondary text-muted')
  }
  groups[groupId].enabled = true;
  let tr = $('tr[data-id="' + groupId + '"][data-type="group"]');
  if (tr.length > 0) {
    tr.removeClass('table-secondary text-muted')
    tr.find('td, td *').removeClass('table-secondary text-muted')
  }

  for (field in users) {
    if (users[field].group_id === groupId) {
      users[field].enabled = true;
      let tr = $('tr[data-id="' + users[field].id + '"][data-type="user"]');
      if (tr.length > 0) {
        tr.removeClass('table-secondary text-muted')
        tr.find('td, td *').removeClass('table-secondary text-muted')
      }
    }
  }

  for (field in groups) {
    if (groups[field].parent_id === groupId) {
      enableGroupsRecursevly(groups[field].id);
    }
  }
}