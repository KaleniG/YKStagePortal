async function updateStorageDeleted(){
    await $.ajax({
        url: './deleted-storage',
        type: 'POST',
        dataType: 'json',
        data: {
            device_id: $('#device-id').val()
        },

        success: function(response){
            if(response.success){
                $('#deleted-storage').text('Spazio da liberare: ' + fromBytes(response.storage));
            }
        }
    })
}