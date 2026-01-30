let id_user = null;
let tr_dragged = null;

$('body').on('click', function (e) {
  $('tbody tr').css('border', '1px solid #dee2e6');
  $('.group-item').css('border', '1px solid #dee2e6');
});

$('body').on('dblclick', function (e) {
  $('tbody tr').css('border', '1px solid #dee2e6');
  $('.group-item').css('border', '1px solid #dee2e6');
});

// --- GESTIONE DRAG START ---
// supporta sia le righe della tabella che gli elementi .group sulla sidebar/breadcrumb
$('body').on('dragstart', 'tbody tr[data-id], #left-groups .group, #breadcrumb .group', function (e) {
  id_user = $(this).data('id');
  tr_dragged = $(this);

  // Effetti visivi
  tr_dragged.attr('dropzone-disabled', 'true');
  tr_dragged.css('opacity', '0.5').css('border', '2px dashed #000');

  e.originalEvent.dataTransfer.setData('text/plain', id_user);

  // Ottieni il tipo e il parent attuale
  const dragged_type = tr_dragged.data('type');
  let current_parent_id = null;

  if (dragged_type === 'user') {
    current_parent_id = users?.[id_user]?.group_id ?? null;
  } else if (dragged_type === 'group') {
    current_parent_id = tr_dragged.data('parent-id');
  }

  // non disabilitare altri dropzone qui; la prevenzione del drop nello stesso gruppo
  // è gestita nel listener 'drop'
});

// --- GESTIONE DRAG ---
$('body').on('drag', 'tbody tr[data-id], #left-groups .group, #breadcrumb .group', function (e) {
  e.preventDefault();

  // Reset bordi
  $('tbody tr[dropzone="true"]').css('border', '1px solid #dee2e6');
  $('span[data-id], a[data-id]').css('border', 'none');

  if (!tr_dragged) return;

  if (tr_dragged.is('tr') && tr_dragged.data('type') === 'group') {
    $('#left-groups').attr('dropzone', 'true');
  }

  if (tr_dragged.hasClass('group')) {
    // è un gruppo nel breadcrumb
    $('tbody').attr('dropzone', 'true');
  }
  else {
    $('tbody').attr('dropzone', 'false');
  }
  const dragged_type = tr_dragged.data('type');
  let current_parent_id = null;

  if (dragged_type === 'user') {
    current_parent_id = users?.[id_user]?.group_id ?? null;
  } else if (dragged_type === 'group') {
    current_parent_id = tr_dragged.data('parent-id');
  }

  // Applica bordo tratteggiato blu solo alle destinazioni valide (non lo stesso parent)
  $('[dropzone="true"]')
    .not(tr_dragged)
    .filter(function () {
      return $(this).data('id') !== current_parent_id;
    })
    .css('border', '2px dashed #65aefcff');

  $('#left-groups').css('border', '2px dashed #000c75ff');
});

// --- GESTIONE DRAG END ---
$('body').on('dragend', 'tbody tr[data-id], #left-groups .group, #breadcrumb .group', function (e) {
  e.preventDefault();

  if (tr_dragged) {
    tr_dragged.removeAttr('dropzone-disabled');
  }

  // Ripristina stili
  $(this).css('opacity', '1').css('border', '1px solid #dee2e6').css('cursor', 'pointer');
  $('tbody tr').css('border', '1px solid #dee2e6');
  $('span[data-id], a[data-id]').css('border', 'none');
  $('.group-item').css('border', '1px solid #dee2e6');
  $('tbody').css('border', 'none');
  $('#left-groups').css('border', 'none');
});

// --- GESTIONE DRAGOVER ---
$('body').on('dragover', '[dropzone="true"]', function (e) {
  e.preventDefault();
});

// --- FUNZIONE HELPER PER IL NOME DEL GRUPPO ---
function getGroupName(element) {
  let text = $(element).children(':first').text().replace(/^[\s>👥🏭]+/, '').trim();
  if (!text) {
    text = $(element).text().replace(/^[\s>👥🏭]+/, '').trim();
  }

  return text;
}

// --- GESTIONE DROP ---
$('body').on('drop', '[dropzone="true"]:not([dropzone-disabled="true"])', function (e) {
  e.preventDefault();
  let id_group = null;
  if ($(e.target).is('td') && $(e.target).closest('tr').data('type') === 'user') {
    id_group = $('tbody').data('id');
    console.log(id_group + ' nel tbody');
  }
  else if ($(e.target).is('td') && $(e.target).closest('tr').data('type') === 'group') {
    id_group = $(e.target).closest('tr').data('id');
    console.log(id_group + ' non nel tbody');
  }
  else {
    id_group = $(e.target).data('id');
    console.log(id_group + ' non nel tbody');
  }
  let current_parent_id = null;
  let dragged_type = tr_dragged ? tr_dragged.data('type') : null;
  $('#left-groups').removeAttr('dropzone');
  $('tbody').removeAttr('dropzone');
  $('.group-item').css('border', '1px solid #dee2e6');
  $('#left-groups').css('border', 'none');
  console.log(id_user);
  console.log(dragged_type);
  // 1. Verifica essenziale degli ID
  if (id_user === null || id_group === undefined || !tr_dragged || !dragged_type) {
    showError('Errore: ID elemento trascinato o Gruppo di destinazione non catturato correttamente.');
    if (tr_dragged) {
      tr_dragged.css('opacity', '1').css('border', '1px solid #dee2e6').css('cursor', 'pointer');
    }
    $('span[data-id], a[data-id]').css('border', 'none');
    $('.group-item').css('border', '1px solid #dee2e6');
    id_user = null;
    tr_dragged = null;
    return;
  }

  // 2. Determina il gruppo/genitore corrente
  if (dragged_type === 'user') {
    if (typeof users !== 'undefined' && users[id_user]) {
      current_parent_id = users[id_user].group_id;
    }
  } else if (dragged_type === 'group') {
    current_parent_id = tr_dragged.data('parent-id');
  }

  // 3. PREVENZIONE SPOSTAMENTO NELLO STESSO GRUPPO
  if (current_parent_id == id_group) {
    let item_name = dragged_type === 'user' ? 'L\'utente' : 'Il gruppo';
    let error_message = item_name + ' è già in questo gruppo.';
    showError(error_message);

    // Ripristina lo stato visivo
    tr_dragged.css('opacity', '1').css('border', '1px solid #dee2e6').css('cursor', 'pointer');
    $('tbody tr').css('border', '1px solid #dee2e6');
    $('span[data-id], a[data-id]').css('border', 'none');

    return;
  }
  var spans = $('#breadcrumb').find("span:last");

  let text = null;
  if ($(e.target).is('td') && $(e.target).closest('tr').data('type') !== 'group') {
    text = spans;
  }
  else if ($(e.target).hasClass('list-group')) {
    text = $('h6');
  }
  else {
    text = e.target;
  }
  // 4. Conferma e AJAX
  Swal.fire({
    title: 'Sei sicuro di voler spostare questo ' + (dragged_type === 'user' ? 'utente' : 'gruppo') + ' in ' + getGroupName(text) + '?',
    text: "Questa azione non può essere annullata!",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Conferma',
    cancelButtonText: 'Annulla',
  }).then((result) => {

    // Ripristina i bordi subito dopo la conferma/annullamento
    $('tbody tr').css('border', '1px solid #dee2e6');
    $('span[data-id], a[data-id]').css('border', 'none');

    if (!result.isConfirmed) {
      if (tr_dragged) {
        tr_dragged.css('opacity', '1').css('border', '1px solid #dee2e6').css('cursor', 'pointer');
      }
      return;
    }
    console.log(id_user);
    oldGroupid = dragged_type == 'user' ? users[id_user].group_id : groups[id_user].parent_id;
    // Continua con l'AJAX
    $.ajax({
      url: 'change-user-group',
      type: 'POST',
      data: {
        id: id_user,
        group_id: id_group,
        item_type: dragged_type
      },
      success: function (response) {
        $('.group-item').css('border', '1px solid #dee2e6');
        if (response.success) {
          users = response.users;
          showingGroupId = $('span:last').data('id');
          parentId = (showingGroupId !== 0 && groups[showingGroupId] !== undefined) ? groups[showingGroupId].parent_id : null

          if (dragged_type === 'user' && typeof users !== 'undefined' && users[id_user]) {
            users[id_user].group_id = id_group;
          } else if (dragged_type === 'group') {
            if (typeof groups !== 'undefined') {
              if (!groups[id_user]) {
                // se non esiste (edge case) crea un placeholder minimale
                groups[id_user] = { id: id_user, parent_id: id_group, name: getGroupName(tr_dragged), storage_used: 0, storage_size: 0 };
              } else {
                groups[id_user].parent_id = id_group;
              }
            }
          }

          // Rimozione visuale originale
          const name = getGroupName(tr_dragged);
          console.log(tr_dragged);
          tr_dragged.remove();
          $('tbody tr').css('border', '1px solid #dee2e6');
          $('.group-item').css('border', '1px solid #dee2e6');
          // Se ho spostato un gruppo nella company/root (h6 data-id) lo metto nella lista sinistra
          const rootId = $('h6').data('id');
          if (dragged_type === 'group') {
            tr_dragged.remove();
            if (id_group === rootId) {
              addRowAgency($('#left-groups'), groups[id_user].name ?? name, id_user);
            } else {
              // se lo sposto nel gruppo visibile a destra (tbody corrente) lo aggiungo nella tabella
              const tbodyGroupId = $('tbody').data('id');
              if (id_group === tbodyGroupId) {
                addRowGroup($('tbody'), groups[id_user], id_user, id_group);
                $('tbody tr').css('border', '1px solid #dee2e6');
              }
            }
          }

          id_user = null;
          tr_dragged = null;

          removeBreadCrumbs($('#breadcrumb'), $('h6').data('id'), showingGroupId, parentId);
          showGroups(groups, users, $('tbody'), oldGroupid, $('h6').data('id'), $('#btn-add-subgroup'));

          $('tbody tr').css('border', '1px solid #dee2e6');
          $('.group-item').css('border', '1px solid #dee2e6');
        } else {
          showError('Errore: ' + (response.message || 'Errore nel cambio gruppo.'));
          if (tr_dragged) {
            tr_dragged.css('opacity', '1').css('border', '1px solid #dee2e6').css('cursor', 'pointer');
          }
          id_user = null;
          tr_dragged = null;
        }
      },
      error: function () {
        showError('Errore di rete durante il cambio gruppo.');
        if (tr_dragged) {
          tr_dragged.css('opacity', '1').css('border', '1px solid #dee2e6').css('cursor', 'pointer');
        }
        id_user = null;
        tr_dragged = null;
      }
    });
  });
});