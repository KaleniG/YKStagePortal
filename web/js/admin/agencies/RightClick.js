function RightClick(e) {
    e.preventDefault();

    let contextMenu = $("#context-menu");

    contextMenu.data("id", $(e.target).parent().prop("id")); //salvo l'id del record direttamente sul menu

    let a = contextMenu.find("a:last");
    let id = "";
    if($(e.target).prop("class").includes("table-secondary text-muted")) {
        id = " enable-agency";
        a.text('Abilita azienda');
    } else {
        id = "disable-agency";
        a.text('Disabilita azienda');
    }
    
    a.prop("id", id);
    a.prop("data-action", id); //l'id è lo stesso nome dell'action

    
    
    //posizionamento sulla posizione del cursore
    let posX = e.pageX;
    let posY = e.pageY + 5;

    //controllo per non mandare il menu fuori dalla pagina
    let menuWidth = contextMenu.outerWidth();
    let menuHeight = contextMenu.outerHeight();
    let windowWidth = $(window).width();
    let windowHeight = $(window).height();

    if(posX + menuWidth > windowWidth - 10) {
       posX = windowWidth - menuWidth - 10;
    }
    if(posY + menuHeight > windowHeight - 10) {
        posY = windowHeight - menuHeight + 10;

    }

    contextMenu.css({
        left: posX + 'px',
        top: posY + 'px'
    }).show();
}