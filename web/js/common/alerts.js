function showError(message) {
  Swal.fire({
    icon: 'error',
    title: 'Errore',
    text: message,
    confirmButtonColor: '#d33'
  });
}

function showSuccess(message) {
  Swal.fire({
    icon: 'success',
    title: 'Successo',
    text: message,
    confirmButtonColor: '#3085d6'
  });
}