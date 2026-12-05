function showToast(message, type = 'info') {
const container = document.getElementById('toastContainer');
const toast = document.createElement('div');
toast.className = 'toast ' + type;
const icons = { success: '✅', error: '❌', info: 'ℹ️' };
toast.innerHTML = `<span>${icons[type] || 'ℹ️'}</span> ${message}`;
container.appendChild(toast);
setTimeout(() => {
toast.classList.add('removing');
setTimeout(() => toast.remove(), 300);
}, 2500);
}

document.querySelector('.search-input').addEventListener('keydown', (e) => {
if (e.key === 'Enter' && e.target.value.trim()) {
showToast('Поиск: ' + e.target.value, 'info');
}
});

// Переключатель темы
const themeToggle = document.getElementById('themeToggle');
const savedTheme = localStorage.getItem('vampqwe-theme');
if (savedTheme === 'light') {
document.body.classList.remove('dark');
themeToggle.textContent = '☀️';
}
themeToggle.addEventListener('click', () => {
document.body.classList.toggle('dark');
const isDark = document.body.classList.contains('dark');
themeToggle.textContent = isDark ? '🌙' : '☀️';
localStorage.setItem('vampqwe-theme', isDark ? 'dark' : 'light');
showToast(isDark ? 'Тёмная тема включена' : 'Светлая тема включена', 'success');
});

console.log('🚀 VampqweHub — Социальная сеть (Dark Theme)');