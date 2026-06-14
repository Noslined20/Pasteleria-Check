// Tema (guarda preferencia)
const root = document.documentElement;
const savedTheme = localStorage.getItem('theme');
if (savedTheme) root.setAttribute('data-theme', savedTheme);

function toggleTheme() {
  const now = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
  if (now === 'dark') root.removeAttribute('data-theme'); else root.setAttribute('data-theme','light');
  localStorage.setItem('theme', now);
}

// Marcar activo el link del menú según URL
(function markActive(){
  const here = location.pathname.replace(/\/+$/,'');
  document.querySelectorAll('.nav a').forEach(a=>{
    const href = a.getAttribute('href').replace(/\/+$/,'');
    if (href && here.endsWith(href)) a.classList.add('active');
  });
})();
