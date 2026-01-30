function RightClick (e) {
  e.preventDefault()
  const contextMenu = $('#context-menu')
  if( $(e.target).closest('tr').data('id') == undefined && $(e.target).data('id') === undefined) { return;}
  contextMenu.data('type', $(e.target).closest('tr').data('type')?? $(e.target).data('type')) //salvo l'id del record direttamente sul menu
  contextMenu.data('id', $(e.target).closest('tr').data('id')?? $(e.target).data('id')) //salvo l'id del record direttamente sul menu
  let a = contextMenu.find('a:last')
  let id = ''
  if ($(e.target).prop('class').includes('text-muted')) {
    if($(e.target).closest('tr').data("type") !== 'user') {
      id = 'enable-group'
      a.text('Abilita gruppo')
    }
    else {
      id = 'enable-user'
      a.text('Abilita utente')
    }
  } 
  else {
    if($(e.target).closest('tr').data("type") !== 'user') {
      id = 'disable-group'
      a.text('Disabilita gruppo')
    }
    else {
      id = 'disable-user'
      a.text('Disabilita utente')
    }
  }

  a.prop('id', id)
  a.data('action', id) //l'id è lo stesso nome dell'action

  //posizionamento sulla posizione del cursore
  let posX = e.pageX
  let posY = e.pageY + 5

  //controllo per non mandare il menu fuori dalla pagina
  let menuWidth = contextMenu.outerWidth()
  let menuHeight = contextMenu.outerHeight()
  let windowWidth = $(window).width()
  let windowHeight = $(window).height()

  if (posX + menuWidth > windowWidth - 10) {
    posX = windowWidth - menuWidth - 10
  }
  if (posY + menuHeight > windowHeight - 10) {
    posY = windowHeight - menuHeight + 10
  }

  contextMenu
    .css({
      left: posX + 'px',
      top: posY + 'px'
    })
    .show()
}
