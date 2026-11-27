document.querySelector('.menu-toggle')?.addEventListener('click', function () {
  const nav = document.querySelector('.nav-links');
  nav.classList.toggle('open');
  this.setAttribute('aria-expanded', nav.classList.contains('open'));
});

document.querySelectorAll('.nav-links a').forEach(link => link.addEventListener('click', () => {
  document.querySelector('.nav-links')?.classList.remove('open');
}));
