const box = document.getElementById('messageBox');
function showMessage(text, isError) {
    if (text !== undefined) { box.textContent = text; box.classList.toggle('error', !!isError); }
    box.style.display = 'block';
    setTimeout(() => box.style.display = 'none', 4000);
}
if (box.textContent.trim()) showMessage();

function togglePassword(id, btn) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? 'Show' : 'Hide';
}
function swap(showRegister) {
    document.getElementById('loginForm').classList.toggle('hidden', showRegister);
    document.getElementById('registerForm').classList.toggle('hidden', !showRegister);
}
document.getElementById('showRegister').onclick = e => { e.preventDefault(); swap(true); };
document.getElementById('showLogin').onclick = e => { e.preventDefault(); swap(false); };
document.getElementById('forgotPassword').onclick = e => {
    e.preventDefault(); showMessage('Please ask the admin to reset your password.');
};
document.getElementById('register').addEventListener('submit', e => {
    if (document.getElementById('registerPassword').value !== document.getElementById('confirmPassword').value) {
        e.preventDefault(); showMessage('Passwords do not match.', true);
    }
});

// "Remember me" stores the email only, never the password
try {
    const email = document.getElementById('loginEmail'), remember = document.getElementById('rememberMe');
    const saved = localStorage.getItem('pf_email');
    if (saved) { email.value = saved; remember.checked = true; }
    document.getElementById('login').addEventListener('submit', () =>
        remember.checked ? localStorage.setItem('pf_email', email.value) : localStorage.removeItem('pf_email'));
} catch (err) {}
