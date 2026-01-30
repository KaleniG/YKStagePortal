const toggleButton = $('#togglePassword');
const toggleButtonConf = $('#togglePasswordConf');
// --- TOGGLE PASSWORD (Invariato) ---
toggleButton.on('click', function () {
    const currentType = password.attr('type');
    const newType = currentType === 'password' ? 'text' : 'password';

    password.attr('type', newType);
    this.textContent = (currentType === 'password' ? '🔒' : '👁️');
});

toggleButtonConf.on('click', function () {
    const currentType = password_confirm.attr('type');
    const newType = currentType === 'password' ? 'text' : 'password';

    password_confirm.attr('type', newType);
    this.textContent = (currentType === 'password' ? '🔒' : '👁️');
});