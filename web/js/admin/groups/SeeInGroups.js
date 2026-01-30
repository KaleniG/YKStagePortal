let groups = {};
let users = {};
let user_id = null;


const leftGroups = $("#left-groups");
const tableGroups = $(".table");
const divBreadcrumb = $("#breadcrumb");
const btnAddSubgroup = $('#btn-add-subgroup')
const tbody = $("tbody");
//le informazioni vengono messe negli oggetti in base all'ordine in cui vengono passate alla funzione e a cui vengono restituite dall'endpoint


$(document).ready(() => {



    leftGroups.on("click", "a", function (e) {

        e.preventDefault()
        const groupId = $(this).data("id");
        const startId = $('h6').data("id");
        const parentId = $(this).data("parent-id");
        removeBreadCrumbs(divBreadcrumb, startId, groupId, parentId);
        showGroups(groups, users, tbody, groupId, startId, btnAddSubgroup);
    });

    divBreadcrumb.on("click", "a", function (e) {

        e.preventDefault()
        const groupId = $(this).data("id");
        const startId = $('h6').data("id");
        const parentId = $(this).data("parent-id");
        removeBreadCrumbs(divBreadcrumb, startId, groupId, parentId);
        showGroups(groups, users, tbody, groupId, startId, btnAddSubgroup);
    });

    tableGroups.on("dblclick", "[data-type=\"group\"]", function (e) {
        e.preventDefault();
        if($(e.target).is(':first-child')) return; //se il doppio click è avvenuto sul td delle checkbox
        const groupId = $(this).data("id");
        const startId = $('h6').data("id");
        const parentId = $(this).data("parent-id");
        Selected = { group: {}, user: {}}
        $('#btn-disable, #btn-enable').hide();
        $('.all-selected').prop('checked', false);
        removeBreadCrumbs(divBreadcrumb, startId, groupId, parentId);
        showGroups(groups, users, tbody, groupId, startId, btnAddSubgroup);

    });

	let groupState = { currentPage: 1, isLastPage: false, isLoading: false };
    loadData(groupState, 'get-groups', ' ', 10, null, null, false,['groups', 'users'], groups, users);

});
//rimuove i breadcrumbs fino a quando non ne trova uno con lo stesso id
    function removeBreadCrumbs(div, startId, stopId, parentId = 0) {
        spans = div.find("span");
        for (i = spans.length - 1; i >= 0; i--) {
            if ($(spans[i]).data("id") === startId) break;
            if ($(spans[i]).data("id") === stopId) {
                $(spans[i]).remove(); //se incontro lo stopId lo rimuovo e poi esco in modo che da non creare problemi quando da un gruppo fuglio passo al padre dalla lista a sinistra
                console.log('rimuovendo id: ' + $(spans[i]).data("id"));
                break;
            }
            if ($(spans[i]).data("id") === parentId) break; //se incontro il parentId esco senza rimuoverlo
            $(spans[i]).remove();
        }
    }
function showGroups(groups, users, tbody, groupId, startId, btnToShow) {
    if (!jQuery.isEmptyObject(groups)) {
        if (groupId !== startId) {
            spans = divBreadcrumb.find("span");
            let connector = spans.length > 0 ? ">" : "";
            span = $("<span class=\"d-flex align-items-center text-muted \" data-id='" + groupId + "'></span>");
            span.append("<p class='mx-1 mb-0'>" + connector + " </p>");
            span.append("👥 <a href='' data-id='" + groupId + "'>" + groups[groupId].name + "</a>");
            divBreadcrumb.append(span);
            btnToShow.data("parent-id", groupId);
        }
        else {
            btnToShow.data("parent-id", startId);
        }

        tbody.empty();
        // Imposta sempre l'ID del gruppo corrente nel tbody
        tbody.attr('data-id', groupId);
        tbody.attr('dropzone', 'true');

        $("#btn-add-user").data("group-id", groupId);


            for (field in groups) {
                if (groups[field].parent_id === groupId) {
                    let classes = groups[field].enabled ? '' : 'table-secondary text-muted';
                    let tr = $("<tr data-id='" + groups[field].id + "' data-parent-id='" + groups[field].parent_id + "' data-type='group' draggable='true' dropzone='true'></tr>").css({ cursor: 'pointer' }).addClass(classes);
                    tr.append($('<td><input type="checkbox" data-toggle="tooltip" class="group-selected"></td>').addClass(classes));
                    tr.append($("<td> 👥 " + groups[field].name + "</td>").css({ color: 'blue' }).addClass(classes));
                    tr.append($("<td></td>").addClass(classes));
                    tr.append($("<td>" + fromBytes(groups[field].storage_used) + " / " + fromBytes(groups[field].storage_size) + "</td>").addClass(classes));
                    tr.append($("<td> gruppo </td>").addClass(classes));
                    tbody.append(tr);
                }
            }

        // Aggiunge gli utenti
        for (field in users) {
            if (users[field].group_id === groupId) {
                let classes = users[field].enabled ? '' : 'table-secondary text-muted';
                let tr = $("<tr data-id='" + users[field].id + "' data-type='user' draggable='true'></tr>");
                tr.append($('<td><input type="checkbox" data-toggle="tooltip" class="user-selected"></td>').addClass(classes));
                tr.append($("<td> 👤 " + users[field].name + " " + users[field].surname + "</td>").addClass(classes));
                tr.append($("<td>" + (users[field].username ?? '') + "</td>").addClass(classes));
                tr.append($("<td>" + fromBytes(users[field].storage_used) + " / " + fromBytes(users[field].storage_size) + "</td>").addClass(classes));
                tr.append($("<td>" + users[field].role + "</td>").addClass(classes));
                tbody.append(tr);
            }
        }

        // Rendi tutti i potenziali contenitori come dropzone
        tbody.data('id', groupId)
        divBreadcrumb.find('span').attr('dropzone', 'true');
        leftGroups.find('a').attr('dropzone', 'true');
    }
}

