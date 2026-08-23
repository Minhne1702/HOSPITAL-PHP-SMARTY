/**
 * MedicalCare — GSAP + ScrollTrigger (CDN self-host).
 * prefers-reduced-motion: tắt hiệu ứng nặng, giữ nội dung hiển thị đầy đủ.
 */
(function () {
  'use strict';

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function revealAllDataAnimate() {
    document.querySelectorAll('[data-animate]').forEach(function (el) {
      el.classList.add('visible');
      Array.from(el.children).forEach(function (ch) {
        ch.style.opacity = '';
        ch.style.transform = '';
        ch.style.transitionDelay = '';
        ch.style.transition = '';
      });
    });
  }

  function intersectionFallback() {
    if (!('IntersectionObserver' in window)) {
      revealAllDataAnimate();
      return;
    }
    document.documentElement.classList.add('has-animate');
    var obs = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var el = entry.target;
          if (el.dataset.animate === 'stagger') {
            Array.from(el.children).forEach(function (child, idx) {
              child.style.transitionDelay = idx * 80 + 'ms';
              child.style.opacity = '0';
              child.style.transform = 'translateY(20px)';
              child.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
              setTimeout(function () {
                child.style.opacity = '1';
                child.style.transform = 'none';
              }, idx * 80);
            });
            el.classList.add('visible');
          } else {
            el.classList.add('visible');
          }
          obs.unobserve(el);
        });
      },
      { threshold: 0.12 }
    );
    document.querySelectorAll('[data-animate]').forEach(function (el) {
      obs.observe(el);
    });
  }

  /** Bỏ qua phần hero — có timeline riêng (initHeroIntro). */
  function inHero(el) {
    return !!(el && el.closest && el.closest('.hero'));
  }

  function initScrollAnimations() {
    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') {
      intersectionFallback();
      return;
    }

    gsap.registerPlugin(ScrollTrigger);

    document.querySelectorAll('[data-animate]:not([data-animate="stagger"])').forEach(function (el) {
      if (inHero(el)) return;
      gsap.fromTo(
        el,
        { autoAlpha: 0, y: 28 },
        {
          autoAlpha: 1,
          y: 0,
          duration: 0.72,
          ease: 'power2.out',
          scrollTrigger: {
            trigger: el,
            start: 'top 88%',
            once: true,
          },
        }
      );
    });

    document.querySelectorAll('[data-animate="stagger"]').forEach(function (container) {
      if (inHero(container)) return;
      var kids = gsap.utils.toArray(container.children);
      if (!kids.length) return;
      gsap.fromTo(
        kids,
        { autoAlpha: 0, y: 22 },
        {
          autoAlpha: 1,
          y: 0,
          duration: 0.55,
          stagger: 0.07,
          ease: 'power2.out',
          scrollTrigger: {
            trigger: container,
            start: 'top 86%',
            once: true,
          },
        }
      );
    });
  }

  /** Trang chủ: ô hero + statsbar không trùng với ScrollTrigger của [data-animate] trong hero. */
  function initHeroIntro() {
    if (typeof gsap === 'undefined') return;
    if (document.getElementById('adminMain')) return;
    var inner = document.querySelector('.hero .hero__inner');
    if (!inner) return;

    var tl = gsap.timeline({ defaults: { ease: 'power2.out' } });
    var chunks = gsap.utils.toArray('.hero__content > *');
    if (chunks.length) {
      tl.from(chunks, { autoAlpha: 0, y: 18, duration: 0.48, stagger: 0.055 }, 0);
    }
    var vis = document.querySelector('.hero__visual');
    if (vis) {
      tl.from(vis, { autoAlpha: 0, scale: 0.95, y: 18, duration: 0.58 }, 0.06);
    }
    var bar = document.querySelector('.hero__statsbar');
    if (bar) {
      var barItems = bar.querySelectorAll('.statsbar__item');
      if (barItems.length) {
        tl.from(
          Array.from(barItems),
          { autoAlpha: 0, y: 12, duration: 0.36, stagger: 0.07 },
          '-=0.22'
        );
      } else {
        tl.from(bar, { autoAlpha: 0, y: 14, duration: 0.42 }, '-=0.25');
      }
    }
  }

  function initAuthIntro() {
    if (typeof gsap === 'undefined') return;
    var section = document.querySelector('.auth-section');
    if (!section || document.getElementById('adminMain')) return;

    var brand = section.querySelector('.auth-brand');
    var form = section.querySelector('.auth-form-wrap');
    var single = section.querySelector('.auth-single-wrap');
    var tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
    if (brand) {
      tl.from(brand, { autoAlpha: 0, x: -26, duration: 0.65 }, 0);
    }
    if (form) {
      tl.from(form, { autoAlpha: 0, x: 28, duration: 0.62 }, 0.1);
    }
    if (!brand && single) {
      tl.from(single, { autoAlpha: 0, y: 22, duration: 0.58 }, 0);
    }
  }

  function initAdminMotion() {
    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;
    var main = document.getElementById('adminMain');
    if (!main) return;

    gsap.registerPlugin(ScrollTrigger);

    var sel =
      '.admin-topnav, .page-toolbar, .status-tabs, .patient-welcome, ' +
      '.patient-stats > .patient-stat-card, .welcome-banner, .today-ticket, ' +
      '.stat-card, .patient-dashboard .stat-grid > .stat-card, .content-card, ' +
      '.dashboard-card, .admin-card, .notif-card, .dashboard-grid > *, ' +
      '.admin-main .alert';
    var raw = Array.from(main.querySelectorAll(sel));
    var nodes = Array.from(new Set(raw)).filter(Boolean);
    if (!nodes.length) return;

    gsap.from(nodes, {
      autoAlpha: 0,
      y: 16,
      duration: 0.44,
      stagger: 0.035,
      ease: 'power2.out',
      delay: 0.05,
      scrollTrigger: {
        trigger: main,
        start: 'top 94%',
        once: true,
      },
    });
  }

  /** Newsletter + footer cột — chỉ khách (trang không có #adminMain). */
  function initFooterMotion() {
    if (document.getElementById('adminMain')) return;
    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;

    gsap.registerPlugin(ScrollTrigger);

    var nl = document.querySelector('.footer-newsletter__inner');
    if (nl && nl.children.length) {
      gsap.fromTo(
        Array.from(nl.children),
        { autoAlpha: 0, y: 18 },
        {
          autoAlpha: 1,
          y: 0,
          duration: 0.52,
          stagger: 0.07,
          ease: 'power2.out',
          scrollTrigger: { trigger: nl, start: 'top 90%', once: true },
        }
      );
    }

    var grid = document.querySelector('.footer-main__grid');
    var cols = [];
    if (grid) {
      Array.prototype.forEach.call(grid.children, function (el) {
        if (el.classList && el.classList.contains('footer-col')) cols.push(el);
      });
    }
    if (cols.length) {
      gsap.fromTo(
        cols,
        { autoAlpha: 0, y: 22 },
        {
          autoAlpha: 1,
          y: 0,
          duration: 0.48,
          stagger: 0.06,
          ease: 'power2.out',
          scrollTrigger: { trigger: grid, start: 'top 88%', once: true },
        }
      );
    }

    var bottom = document.querySelector('.footer-bottom__inner');
    if (bottom) {
      gsap.fromTo(
        bottom,
        { autoAlpha: 0, y: 12 },
        {
          autoAlpha: 1,
          y: 0,
          duration: 0.45,
          ease: 'power2.out',
          scrollTrigger: { trigger: bottom, start: 'top 95%', once: true },
        }
      );
    }
  }

  /** Nút đặt lịch hero / chip — phản hồi nhẹ (không chặn hover CSS). */
  function initMicroUi() {
    if (typeof gsap === 'undefined') return;

    document.querySelectorAll('.search-btn').forEach(function (btn) {
      btn.addEventListener('mousedown', function () {
        gsap.to(btn, { scale: 0.96, duration: 0.12, yoyo: true, repeat: 1, ease: 'power2.inOut' });
      });
    });

    document.querySelectorAll('.hero__chips .chip').forEach(function (chip) {
      chip.addEventListener('mousedown', function () {
        gsap.to(chip, { scale: 0.94, duration: 0.12, yoyo: true, repeat: 1, ease: 'power2.inOut' });
      });
    });

    document.querySelectorAll('.btn-book, .btn-outline, .btn-cta-primary').forEach(function (btn) {
      btn.addEventListener('mousedown', function () {
        gsap.to(btn, { scale: 0.97, duration: 0.11, yoyo: true, repeat: 1, ease: 'power2.inOut' });
      });
    });
  }

  if (reduce) {
    revealAllDataAnimate();
    return;
  }

  initScrollAnimations();
  initHeroIntro();
  initAuthIntro();
  initAdminMotion();
  initFooterMotion();
  initMicroUi();

  window.addEventListener('load', function () {
    if (typeof ScrollTrigger !== 'undefined') {
      ScrollTrigger.refresh();
    }
  });
})();
