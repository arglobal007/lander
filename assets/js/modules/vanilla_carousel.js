/**
 * Vanilla Carousel Module
 * Lightweight multi-instance carousel engine with autoplay, touch/mouse pause, and dot indicators.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (window) {
  'use strict';

  function initCarousel(carousel) {
    var track = carousel.querySelector('[data-carousel-track]');
    if (!track) return;
    var slides = Array.prototype.slice.call(track.children);
    if (slides.length === 0) return;

    var dots = carousel.querySelectorAll('[data-carousel-dot]');
    var prevBtn = carousel.querySelector('[data-carousel-prev]');
    var nextBtn = carousel.querySelector('[data-carousel-next]');
    var activeIndex = 0;
    var autoplayDelay = 6000;
    var timerId = null;

    function update(active) {
      activeIndex = (active + slides.length) % slides.length;
      track.style.transform = 'translateX(-' + activeIndex * 100 + '%)';
      dots.forEach(function (dot, idx) {
        dot.classList.toggle('bg-sky-500', idx === activeIndex);
        dot.classList.toggle('w-10', idx === activeIndex);
        dot.classList.toggle('bg-slate-200', idx !== activeIndex);
        dot.classList.toggle('w-8', idx !== activeIndex);
      });
    }

    function next() { update(activeIndex + 1); }
    function prev() { update(activeIndex - 1); }

    function restartAutoplay() {
      if (timerId) clearInterval(timerId);
      timerId = setInterval(next, autoplayDelay);
    }

    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        var idx = parseInt(dot.getAttribute('data-index'), 10);
        if (!isNaN(idx)) {
          update(idx);
          restartAutoplay();
        }
      });
    });

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        prev();
        restartAutoplay();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        next();
        restartAutoplay();
      });
    }

    carousel.addEventListener('mouseenter', function () {
      if (timerId) {
        clearInterval(timerId);
        timerId = null;
      }
    });

    carousel.addEventListener('mouseleave', function () {
      restartAutoplay();
    });

    update(0);
    restartAutoplay();
  }

  function initAll(selector) {
    var targets = document.querySelectorAll(selector || '[data-carousel]');
    targets.forEach(initCarousel);
  }

  window.VanillaCarousel = {
    init: initCarousel,
    initAll: initAll
  };
})(window);
