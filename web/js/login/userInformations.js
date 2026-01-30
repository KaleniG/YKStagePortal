$(document).ready(function(){
    let button = $('#userinformations');
    button.on('click', function(e){
        const user_id = $('#user_id').val();
        const ajaxUrl = '../login/userinformations';

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                id: user_id,
            },

            success: function(Response){
                if(!Response.success){
                  showError(Response.message);
                }
                else{
                    const data = Response.user;
                    const name = $('#name_user');
                    const surname = $('#surname_user');
                    const ssid = $('#ssid_user');
                    const email = $('#email_user');
                    const phone = $('#phone_user');
                    const birth_date = $('#birth-date');
                    const birth_nation = $('#birth-nation');
                    const birth_city = $('#birth-city');

                    

                    const stay_nation = $('#nations');
                    const option_nation = $('<option></option>')
                    .text(data.stay_nation)
                    .attr('value', data.stay_nation)
                    .prop('selected', true);
                    stay_nation.append(option_nation);
                    
                    const stay_region = $('#regions');
                    const option_region = $('<option></option>')
                    .text(data.stay_region)
                    .attr('value', data.stay_region)
                    .prop('selected', true);
                    stay_region.append(option_region);

                    const stay_province = $('#provinces');
                    const option_province = $('<option></option>')
                    .text(data.stay_province)
                    .attr('value', data.stay_province)
                    .prop('selected', true);
                    stay_province.append(option_province);

                    const stay_city = $('#select-city');
                    const option_city = $('<option></option>')
                    .text(data.stay_city)
                    .attr('value', data.stay_city)
                    .prop('selected', true);
                    stay_city.append(option_city);

                    if(stay_nation.val()==='Italia'){
                        stay_region.attr('hidden', false);
                        stay_province.attr('hidden', false);
                        stay_city.attr('hidden', false);
                        $('label').attr('hidden', false);
                    }

                    const stay_street_name = $('#stay-street-name');
                    const stay_street_number = $('#stay-street-number');
                    const stay_postal = $('#stay-postal');
                    const created_at = $('#created_at');
                    const role = $('#role');

                    let data_nascita = new Date(data.birth_date);
                    let creazione_account = new Date(data.created_at);
                    creazione_account = creazione_account.toLocaleDateString('it-IT');
                    data_nascita = data_nascita.toLocaleDateString('it-IT');
                    console.log(data);
                    name.text(data.name);
                    surname.text(data.surname);
                    ssid.text(data.ssid);
                    email.text(data.email);
                    phone.val(data.phone);
                    birth_date.text(data_nascita);
                    birth_nation.text(data.birth_nation);
                    birth_city.text(data.birth_city);
                    stay_street_name.val(data.stay_street_name);
                    stay_street_number.val(data.stay_street_number);
                    stay_postal.val(data.stay_postal);
                    created_at.text(creazione_account);
                    role.text(data.role);

                    console.log(birth_nation);
                    console.log(birth_city);
                    console.log(phone);
                    console.log(stay_street_name);
                    console.log(stay_street_number);
                    console.log(stay_postal);
                }
            },

            error: function (xhr, status, error) {
                console.error("Errore AJAX:", status, error);
              showError('Si è verificato un errore di comunicazione con il server.');
            }
        })
    })
    $('#Aggiorna').on('click', function(e){
        e.preventDefault();
        const phone = $('#phone_user').val();
        const stay_nation = $('#nations').val();
        let stay_region = $('#regions').val();
        let stay_province = $('#provinces').val();
        const stay_city = $('[name="stay-city"]').val();
        const stay_street_name = $('#stay-street-name').val();
        const stay_street_number = $('#stay-street-number').val();
        const stay_postal = $('#stay-postal').val();
        if(stay_nation !== 'Italia'){
            stay_region = '';
            stay_province = '';
        }
        const ajaxUrl = '../login/userupdate';
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                phone: phone,
                stay_nation: stay_nation,
                stay_region: stay_region,
                stay_province: stay_province,
                stay_city: stay_city,
                stay_street_name: stay_street_name,
                stay_street_number: stay_street_number,
                stay_postal: stay_postal
            },

            success: function(Response){
                if(!Response.success){
                  showError(Response.message);
                }
                else{
                    const closeModal = $('.btn-close');
                    closeModal.click();
                }
            },
            error: function (xhr, status, error) {
                console.error("Errore AJAX:", status, error);
              showError('Si è verificato un errore di comunicazione con il server.');
            }
        });
    })
})