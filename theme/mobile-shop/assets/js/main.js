/**
 * Mobile Shop — اسکریپت فروشگاه (وانیلا، بدون وابستگی).
 * سبک و ایمن برای PageSpeed موبایل.
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    // ۱) هدر چسبنده پس از اسکرول.
    var header = document.querySelector('.ast-primary-header-bar, #masthead');
    var lastY = 0;
    function onScroll() {
      var y = window.pageYOffset || document.documentElement.scrollTop;
      if (header) {
        header.classList.toggle('ms-scrolled', y > 30);
      }
      lastY = y;
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // ۲) اسکرول نرم برای لینک‌های داخلی.
    document.querySelectorAll('a[href^="#"]:not([href="#"])').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var target = document.querySelector(a.getAttribute('href'));
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });

    // ۳) بازخورد دکمهٔ «افزودن به سبد» ووکامرس.
    document.body.addEventListener('click', function (e) {
      var btn = e.target.closest('.add_to_cart_button');
      if (btn && !btn.classList.contains('is-disabled')) {
        btn.classList.add('ms-loading');
      }
    });

    // ۴) بستن خودکار پیام‌های ووکامرس بعد از چند ثانیه.
    var notices = document.querySelectorAll('.woocommerce-message, .woocommerce-info');
    notices.forEach(function (n) {
      setTimeout(function () {
        n.style.transition = 'opacity .4s ease';
        n.style.opacity = '0';
        setTimeout(function () { n.style.display = 'none'; }, 420);
      }, 6000);
    });
  });
})();
