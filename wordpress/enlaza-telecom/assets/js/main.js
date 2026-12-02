/* ENLAZA Telecom — interacciones del tema */
(function () {
  'use strict';

  // Sombra de la cabecera al desplazarse
  var cabecera = document.getElementById('cabecera');
  var alDesplazar = function () {
    if (cabecera) cabecera.classList.toggle('con-sombra', window.scrollY > 10);
  };
  window.addEventListener('scroll', alDesplazar, { passive: true });
  alDesplazar();

  // Menú móvil
  var boton = document.querySelector('.cabecera__boton-menu');
  var nav = document.getElementById('navegacion');
  if (boton && nav) {
    boton.addEventListener('click', function () {
      var abierto = nav.classList.toggle('abierta');
      boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
      boton.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
      document.body.style.overflow = abierto ? 'hidden' : '';
      document.body.classList.toggle('menu-abierto', abierto);
    });
    nav.addEventListener('click', function (e) {
      if (e.target.closest('a')) {
        nav.classList.remove('abierta');
        boton.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        document.body.classList.remove('menu-abierto');
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('abierta')) boton.click();
    });
  }

  // Aparición suave de tarjetas al entrar en pantalla
  var elementos = document.querySelectorAll('.tarjeta-servicio, .tarjeta-sector, .pasos li, .tarjeta-equipo, .tarjeta-valor, .solucion, .servicio-detalle, .tarjeta-sede, .tarjeta-mv');
  if ('IntersectionObserver' in window) {
    var obs = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add('visible');
          obs.unobserve(en.target);
        }
      });
    }, { threshold: 0.12 });
    elementos.forEach(function (el, i) {
      el.classList.add('revelar');
      el.style.transitionDelay = (i % 4) * 80 + 'ms';
      obs.observe(el);
    });
  }

  // Validación rápida en el navegador (el servidor valida de nuevo)
  var form = document.querySelector('.formulario');
  if (form) {
    form.addEventListener('submit', function (e) {
      if (!form.checkValidity()) {
        e.preventDefault();
        form.reportValidity();
      }
    });
  }
})();
