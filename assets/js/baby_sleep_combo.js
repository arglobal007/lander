document.addEventListener('DOMContentLoaded', function () {
  if (window.VanillaCarousel) {
    window.VanillaCarousel.initAll('[data-carousel]');
  }

  var prefersReducedMotion = typeof window.matchMedia === 'function' ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  var reduceMotion = prefersReducedMotion ? prefersReducedMotion.matches : false;

  var animatedElements = document.querySelectorAll('[data-scroll], .fade-in-up');
  if (animatedElements.length) {
    if ('IntersectionObserver' in window && !reduceMotion) {
      var revealObserver = new IntersectionObserver(function (entries, observer) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, { rootMargin: '0px 0px -10% 0px', threshold: 0.2 });

      animatedElements.forEach(function (el) {
        revealObserver.observe(el);
      });
    } else {
      animatedElements.forEach(function (el) {
        el.classList.add('is-visible');
      });
    }

    if (prefersReducedMotion && typeof prefersReducedMotion.addEventListener === 'function') {
      prefersReducedMotion.addEventListener('change', function (event) {
        reduceMotion = event.matches;
        if (event.matches) {
          animatedElements.forEach(function (el) {
            el.classList.add('is-visible');
          });
        }
      });
    }
  }

  var parallaxNodes = document.querySelectorAll('[data-parallax]');
  if (parallaxNodes.length) {
    var parallaxEnabled = false;
    var rafId = null;

    var updateParallax = function () {
      rafId = null;
      var scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
      parallaxNodes.forEach(function (node) {
        var speed = parseFloat(node.getAttribute('data-parallax'));
        if (isNaN(speed)) {
          speed = 0.12;
        }
        node.style.transform = 'translate3d(0,' + scrollTop * speed + 'px,0)';
      });
    };

    var queueParallax = function () {
      if (rafId !== null) {
        return;
      }
      rafId = window.requestAnimationFrame(updateParallax);
    };

    var enableParallax = function () {
      if (parallaxEnabled) {
        return;
      }
      updateParallax();
      window.addEventListener('scroll', queueParallax);
      window.addEventListener('resize', queueParallax);
      parallaxEnabled = true;
    };

    var disableParallax = function () {
      if (!parallaxEnabled) {
        return;
      }
      window.removeEventListener('scroll', queueParallax);
      window.removeEventListener('resize', queueParallax);
      if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
        rafId = null;
      }
      parallaxNodes.forEach(function (node) {
        node.style.transform = '';
      });
      parallaxEnabled = false;
    };

    if (!reduceMotion) {
      enableParallax();
    } else {
      disableParallax();
    }

    if (prefersReducedMotion && typeof prefersReducedMotion.addEventListener === 'function') {
      prefersReducedMotion.addEventListener('change', function (event) {
        reduceMotion = event.matches;
        if (event.matches) {
          disableParallax();
        } else {
          enableParallax();
        }
      });
    }
  }

  var stickyBar = document.querySelector('[data-sticky-bar]');
  if (stickyBar) {
    document.body.classList.add('has-sticky-bar');
    var checkoutSection = document.querySelector('#checkout');
    var stickyVisible = true;

    var showSticky = function () {
      if (!stickyVisible) {
        stickyBar.classList.remove('is-hidden');
        stickyVisible = true;
      }
    };

    var hideSticky = function () {
      if (stickyVisible) {
        stickyBar.classList.add('is-hidden');
        stickyVisible = false;
      }
    };

    var evaluateStickyFallback = function () {
      if (!checkoutSection) return;
      var checkoutTop = checkoutSection.getBoundingClientRect().top;
      if (checkoutTop <= window.innerHeight * 0.65) {
        hideSticky();
      } else {
        showSticky();
      }
    };

    if (checkoutSection) {
      if ('IntersectionObserver' in window) {
        var checkoutObserver = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              hideSticky();
            } else {
              showSticky();
            }
          });
        }, { rootMargin: '0px 0px -25% 0px', threshold: 0.15 });
        checkoutObserver.observe(checkoutSection);
      } else {
        window.addEventListener('scroll', evaluateStickyFallback, { passive: true });
        window.addEventListener('resize', evaluateStickyFallback);
        evaluateStickyFallback();
      }
    }
  }
});
