const menuToggle = document.querySelector('.menu-toggle');
const nav = document.querySelector('.nav-links');

function closeMenu() {
  nav?.classList.remove('open');
  menuToggle?.setAttribute('aria-expanded', 'false');
  document.body.classList.remove('menu-open');
}

menuToggle?.addEventListener('click', function () {
  const willOpen = !nav?.classList.contains('open');
  nav?.classList.toggle('open', willOpen);
  this.setAttribute('aria-expanded', String(willOpen));
  document.body.classList.toggle('menu-open', willOpen);
});

document.querySelectorAll('.nav-links a').forEach(link => {
  link.addEventListener('click', closeMenu);
});

document.addEventListener('keydown', event => {
  if (event.key === 'Escape') closeMenu();
});

window.addEventListener('resize', () => {
  if (window.innerWidth > 650) closeMenu();
});

const topbar = document.querySelector('.topbar');
const updateTopbar = () => topbar?.classList.toggle('scrolled', window.scrollY > 12);
updateTopbar();
window.addEventListener('scroll', updateTopbar, { passive: true });

const sectionLinks = [...document.querySelectorAll('.nav-links a[href^="#"]')];
const sections = sectionLinks
  .map(link => document.querySelector(link.getAttribute('href')))
  .filter(Boolean);

if ('IntersectionObserver' in window && sections.length) {
  const observer = new IntersectionObserver(entries => {
    const visible = entries
      .filter(entry => entry.isIntersecting)
      .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
    if (!visible) return;
    sectionLinks.forEach(link => {
      link.classList.toggle('active', link.getAttribute('href') === '#' + visible.target.id);
    });
  }, { rootMargin: '-25% 0px -65%', threshold: [0.05, 0.25, 0.5] });
  sections.forEach(section => observer.observe(section));
}
