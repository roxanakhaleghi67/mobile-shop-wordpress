/* Mobile Shop — جلوه‌های حرکتی + دستیار گفت‌وگو (دمو)
   حالت واقعی: اگر window.MS_AI = {endpoint, model, apiKey} تنظیم شود، از همان سرویس سازگار با OpenAI استفاده می‌کند.
   حالت دمو: بدون کلید، پاسخ‌های آماده دربارهٔ محصولات، ارسال و ضمانت می‌دهد. */
(function () {
  "use strict";

  function initReveal() {
    var els = document.querySelectorAll(".ms-reveal");
    if (!("IntersectionObserver" in window)) {
      els.forEach(function (el) { el.classList.add("is-in"); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add("is-in"); io.unobserve(e.target); }
      });
    }, { threshold: 0.12 });
    els.forEach(function (el) { io.observe(el); });
  }

  var KB = [
    { k: ["شارژر", "۲۰ وات", "فست", "سریع"], a: "شارژرهای دیواری ۲۰ وات و ۳۰ وات داریم؛ همه با محافظ ولتاژ و کابل اورجینال همراه‌اند و روی شارژ سریع موبایل کار می‌کنند." },
    { k: ["پاوربانک", "باتری", "۱۰۰۰۰"], a: "پاوربانک‌های ۱۰٬۰۰۰ و ۲۰٬۰۰۰ میلی‌آمپری موجودند؛ شارژ سریع دارند و با کابل تایپ‌سی و لایتنینگ کار می‌کنند." },
    { k: ["کابل", "تایپ", "لایتنینگ"], a: "کابل تایپ‌سی و لایتنینگ با روکش بافته موجود است؛ طول‌های یک و دو متری داریم." },
    { k: ["هندزفری", "هدفون", "بلوتوث", "ایرپاد"], a: "هندزفری بلوتوث و ایرپاد با گارانتی شرکتی موجودند؛ برای تماس و موسیقی هر دو مدل مناسب است." },
    { k: ["ساعت", "اسمارت", "واچ"], a: "ساعت‌های هوشمند با نمایشگر AMOLED و ضدآب IP67 داریم؛ به موبایل اندروید و آیفون وصل می‌شوند." },
    { k: ["ارسال", "پست", "تیپاکس", "چند روز", "کرایه"], a: "ارسال به سراسر کشور است؛ سفارش‌های تهران همان روز و شهرستان یک تا سه روز کاری می‌رسد. خرید بالای ۲٬۰۰۰٬۰۰۰ تومان ارسال رایگان دارد." },
    { k: ["ضمانت", "گارانتی", "اصالت", "مرجوع", "بازگشت"], a: "همهٔ محصولات اصل و گارانتی‌دارند؛ اگر کالا مشکل داشت، تا هفت روز قابل مرجوع است." },
    { k: ["پرداخت", "زیبال", "کارت", "کیف پول", "قسط"], a: "پرداخت با درگاه بانکی زیبال یا از کیف پول انجام می‌شود؛ برای سفارش‌های بالای دو میلیون تومان هم امکان پرداخت در دو مرحله هست." },
    { k: ["قیمت", "چند", "هزینه", "تخفیف"], a: "قیمت‌ها روی هر محصول نوشته شده؛ بخش «پیشنهاد ویژه» هم تخفیف‌های امروز را نشان می‌دهد." },
    { k: ["سلام", "درود", "hi", "hello"], a: "سلام، وقت شما بخیر. برای انتخاب محصول، قیمت، ارسال یا ضمانت راهنمایی‌تان می‌کنم." }
  ];

  function demoAnswer(q) {
    var text = (q || "").toLowerCase();
    for (var i = 0; i < KB.length; i++) {
      for (var j = 0; j < KB[i].k.length; j++) {
        if (text.indexOf(KB[i].k[j]) !== -1) return KB[i].a;
      }
    }
    return "می‌خواهم دقیق راهنمایی کنم؛ اگر بگویید دنبال چه محصول یا چه ویژگی هستید، همان را پیشنهاد می‌کنم. می‌توانید از کلیدهای پیشنهادی زیر هم استفاده کنید.";
  }

  function buildChat() {
    var wrap = document.createElement("div");
    wrap.innerHTML =
      '<button class="ms-chat-btn" type="button" aria-expanded="false"><span class="ms-chat-btn__dot"></span> مشاورهٔ خرید</button>' +
      '<section class="ms-chat" role="dialog" aria-label="مشاور خرید">' +
        '<header class="ms-chat__head"><div><h3>مشاور Mobile Shop</h3><small>انتخاب محصول، ارسال و ضمانت</small></div>' +
        '<button class="ms-chat__close" type="button" aria-label="بستن">×</button></header>' +
        '<div class="ms-chat__body"></div>' +
        '<div class="ms-chat__quick"></div>' +
        '<form class="ms-chat__form"><input type="text" placeholder="سؤال یا نام محصول…" aria-label="متن پیام">' +
        '<button type="submit">ارسال</button></form>' +
      '</section>';
    document.body.appendChild(wrap);

    var btn = wrap.querySelector(".ms-chat-btn");
    var box = wrap.querySelector(".ms-chat");
    var body = wrap.querySelector(".ms-chat__body");
    var quick = wrap.querySelector(".ms-chat__quick");
    var form = wrap.querySelector(".ms-chat__form");
    var input = form.querySelector("input");
    var started = false;

    function bubble(text, who) {
      var el = document.createElement("div");
      el.className = "ms-msg ms-msg--" + who;
      el.textContent = text;
      body.appendChild(el);
      body.scrollTop = body.scrollHeight;
      return el;
    }
    function typing() {
      var el = document.createElement("div");
      el.className = "ms-msg ms-msg--bot ms-msg--typing";
      el.innerHTML = "<span></span><span></span><span></span>";
      body.appendChild(el);
      body.scrollTop = body.scrollHeight;
      return el;
    }
    function open() {
      box.classList.add("is-open");
      btn.setAttribute("aria-expanded", "true");
      if (!started) {
        started = true;
        setTimeout(function () {
          bubble("سلام، خوش آمدید. من مشاور Mobile Shop هستم؛ دربارهٔ محصول، قیمت، ارسال و ضمانت بپرسید تا بهترین گزینه را پیشنهاد کنم.", "bot");
        }, 320);
        ["پاوربانک ۱۰۰۰۰", "زمان ارسال", "ضمانت اصالت"].forEach(function (t) {
          var b = document.createElement("button");
          b.type = "button";
          b.textContent = t;
          b.addEventListener("click", function () { send(t); });
          quick.appendChild(b);
        });
      }
      setTimeout(function () { input.focus(); }, 120);
    }
    function close() {
      box.classList.remove("is-open");
      btn.setAttribute("aria-expanded", "false");
    }

    async function answer(q) {
      var t = typing();
      var cfg = window.MS_AI || null;
      if (cfg && cfg.endpoint && cfg.apiKey) {
        try {
          var res = await fetch(cfg.endpoint.replace(/\/$/, "") + "/chat/completions", {
            method: "POST",
            headers: { "Content-Type": "application/json", "Authorization": "Bearer " + cfg.apiKey },
            body: JSON.stringify({
              model: cfg.model || "gpt-4o-mini",
              messages: [
                { role: "system", content: "تو مشاور خرید گرم و کوتاه‌پاسخ فروشگاه لوازم جانبی موبایل هستی. اگر اطلاعاتی نداری، کاربر را به پشتیبانی ارجاع بده." },
                { role: "user", content: q }
              ]
            })
          });
          var data = await res.json();
          t.remove();
          bubble((data.choices && data.choices[0] && data.choices[0].message.content) || demoAnswer(q), "bot");
          return;
        } catch (e) { /* demo fallback */ }
      }
      setTimeout(function () { t.remove(); bubble(demoAnswer(q), "bot"); }, 650);
    }

    function send(text) {
      var q = (text || "").trim();
      if (!q) return;
      bubble(q, "me");
      input.value = "";
      answer(q);
    }

    btn.addEventListener("click", function () { box.classList.contains("is-open") ? close() : open(); });
    wrap.querySelector(".ms-chat__close").addEventListener("click", close);
    form.addEventListener("submit", function (e) { e.preventDefault(); send(input.value); });
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") close(); });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () { initReveal(); buildChat(); });
  } else { initReveal(); buildChat(); }
})();

/* ---------- working cart + floating shapes (demo) ---------- */
(function () {
  "use strict";
  var KEY = "ms_cart_v1";
  function fa(n) { try { return Number(n).toLocaleString("fa-IR"); } catch (e) { return String(n); } }
  function toNum(s) {
    if (typeof s === "number") return s;
    var t = String(s || "").replace(/[۰-۹]/g, function (d) { return "۰۱۲۳۴۵۶۷۸۹".indexOf(d); });
    t = t.replace(/[^0-9]/g, "");
    return parseInt(t || "0", 10);
  }
  function load() { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } }
  function save() { try { localStorage.setItem(KEY, JSON.stringify(cart)); } catch (e) {} }
  var cart = load();

  function ready(fn) { if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", fn); else fn(); }

  ready(function () {
    /* floating decorative shapes */
    var deco = document.createElement("div");
    deco.className = "ms-floaties"; deco.setAttribute("aria-hidden", "true");
    deco.innerHTML = '<span class="ms-floaty ms-floaty--1">✦</span><span class="ms-floaty ms-floaty--2">✧</span>' +
      '<span class="ms-floaty ms-floaty--3">❋</span><span class="ms-floaty ms-floaty--4">✿</span>' +
      '<span class="ms-floaty ms-floaty--5">✺</span><span class="ms-floaty ms-floaty--6">✵</span>';
    document.body.appendChild(deco);

    /* toast */
    var toast = document.createElement("div");
    toast.className = "ms-toast"; toast.setAttribute("role", "status");
    document.body.appendChild(toast);
    var tTimer = null;
    function say(msg) {
      toast.textContent = msg; toast.classList.add("is-on");
      clearTimeout(tTimer); tTimer = setTimeout(function () { toast.classList.remove("is-on"); }, 2600);
    }

    /* drawer */
    var overlay = document.createElement("div");
    overlay.className = "ms-cart__overlay";
    var drawer = document.createElement("aside");
    drawer.className = "ms-cart"; drawer.setAttribute("aria-hidden", "true");
    drawer.innerHTML = '<div class="ms-cart__panel" role="dialog" aria-label="سبد خرید">' +
      '<div class="ms-cart__head"><b>سبد خرید</b><button type="button" class="ms-cart__close" aria-label="بستن">×</button></div>' +
      '<div class="ms-cart__body"></div>' +
      '<div class="ms-cart__foot"><div class="ms-cart__total"><span>مجموع</span><b>۰ تومان</b></div>' +
      '<a class="ms-btn ms-btn--accent ms-btn--lg" style="width:100%" href="checkout.html">ادامهٔ تسویه</a></div></div>';
    document.body.appendChild(overlay); document.body.appendChild(drawer);

    function count() { return cart.reduce(function (s, i) { return s + (i.q || 1); }, 0); }
    function total() { return cart.reduce(function (s, i) { return s + i.p * (i.q || 1); }, 0); }

    function refresh() {
      var c = count();
      document.querySelectorAll(".ms-count, .ms-flycart__count").forEach(function (el) { el.textContent = fa(c); });
      var body = drawer.querySelector(".ms-cart__body");
      body.innerHTML = cart.length ? cart.map(function (it, i) {
        return '<div class="ms-cart__rowitem">' +
          (it.img ? '<img src="' + it.img + '" alt="">' : '<span class="ms-cart__ph">🛍</span>') +
          '<div class="ms-cart__info"><b>' + it.n + '</b><small>' + fa(it.p) + ' تومان</small>' +
          '<div class="ms-cart__qty"><button type="button" data-dec="' + i + '">−</button><span>' + fa(it.q || 1) + '</span><button type="button" data-inc="' + i + '">+</button></div></div>' +
          '<button type="button" class="ms-cart__del" data-del="' + i + '">×</button></div>';
      }).join("") : '<p class="ms-cart__empty">سبد خرید خالی است.</p>';
      drawer.querySelector(".ms-cart__total b").textContent = fa(total()) + " تومان";
      renderCartPage();
    }
    function open() { drawer.classList.add("is-open"); overlay.classList.add("is-on"); drawer.setAttribute("aria-hidden", "false"); refresh(); }
    function close() { drawer.classList.remove("is-open"); overlay.classList.remove("is-on"); drawer.setAttribute("aria-hidden", "true"); }

    function add(name, price, img, qty) {
      var found = cart.filter(function (i) { return i.n === name; })[0];
      var q = qty || 1;
      if (found) found.q = (found.q || 1) + q;
      else cart.push({ n: name, p: price, img: img || "", q: q });
      save(); refresh();
      say("«" + name + "» به سبد اضافه شد ✅");
      document.querySelectorAll(".ms-count, .ms-flycart__count").forEach(function (el) {
        el.classList.add("is-bump"); setTimeout(function () { el.classList.remove("is-bump"); }, 460);
      });
    }
    function priceOf(scope) {
      var ins = scope.querySelector("ins");
      if (ins) return toNum(ins.textContent);
      var p = scope.querySelector(".ms-product__price, .ms-single__price, .price");
      if (p) return toNum(p.textContent);
      return 0;
    }

    /* cart page rebuild */
    function renderCartPage() {
      var row = document.querySelector(".ms-cart__row");
      if (!row) return;
      var left = row.children[0];
      var items = left.querySelectorAll(".ms-cart__item");
      if (items.length && !left.dataset.dynamic) {
        /* remove the static demo items once */
        items.forEach(function (n) { n.remove(); });
        left.dataset.dynamic = "1";
        if (!cart.length) cart = [];
      }
      /* remove previously injected dynamic nodes */
      left.querySelectorAll("[data-ms-dyn]").forEach(function (n) { n.remove(); });
      if (!cart.length) {
        var empty = document.createElement("div");
        empty.setAttribute("data-ms-dyn", "1");
        empty.className = "ms-box";
        empty.innerHTML = '<p style="margin:0">سبد خرید خالی است. <a href="index.html" style="color:var(--ms-accent)">بازگشت به فروشگاه</a></p>';
        left.appendChild(empty);
      } else {
        cart.forEach(function (it, i) {
          var el = document.createElement("div");
          el.setAttribute("data-ms-dyn", "1");
          el.className = "ms-cart__item";
          el.innerHTML = '<div class="ms-cart__thumb" style="overflow:hidden;padding:0">' +
            (it.img ? '<img src="' + it.img + '" alt="" style="width:100%;height:100%;object-fit:cover">' : '🛍') + '</div>' +
            '<div><strong>' + it.n + '</strong><div class="ms-single__meta">' + fa(it.q || 1) + ' عدد</div>' +
            '<div class="ms-cart__qty"><button type="button" data-dec="' + i + '">−</button><button type="button" data-inc="' + i + '">+</button></div></div>' +
            '<div style="text-align:left"><strong>' + fa(it.p * (it.q || 1)) + ' تومان</strong>' +
            '<div><a href="#" data-del="' + i + '" style="color:#e0405c;font-size:13px">حذف</a></div></div>';
          left.appendChild(el);
        });
      }
      var sums = row.querySelectorAll(".ms-sum");
      var sub = total(), ship = sub > 0 ? 45000 : 0;
      if (sums[0]) sums[0].children[1].textContent = fa(sub) + " تومان";
      if (sums[2]) sums[2].children[1].textContent = fa(ship) + " تومان";
      var tot = row.querySelector(".ms-sum--total");
      if (tot) tot.children[1].textContent = fa(sub + ship) + " تومان";
    }

    document.addEventListener("click", function (e) {
      var t = e.target;
      if (!t || !t.closest) return;
      var openBtn = t.closest("[data-cart-open]");
      if (openBtn) { e.preventDefault(); open(); return; }
      if (t.closest(".ms-cart__close")) { close(); return; }
      if (t === overlay) { close(); return; }
      var inc = t.closest("[data-inc]");
      if (inc) { e.preventDefault(); cart[+inc.getAttribute("data-inc")].q++; save(); refresh(); return; }
      var dec = t.closest("[data-dec]");
      if (dec) { e.preventDefault(); var di = +dec.getAttribute("data-dec"); if (cart[di].q > 1) cart[di].q--; else cart.splice(di, 1); save(); refresh(); return; }
      var del = t.closest("[data-del]");
      if (del) { e.preventDefault(); cart.splice(+del.getAttribute("data-del"), 1); save(); refresh(); say("از سبد حذف شد"); return; }

      /* product page: quantity stepper + variants */
      var qbtn = t.closest(".ms-qty button");
      if (qbtn) {
        e.preventDefault();
        var box = qbtn.closest(".ms-qty"), span = box.querySelector("span");
        var v = toNum(span.textContent) || 1;
        v += /\+/.test(qbtn.textContent) ? 1 : -1;
        if (v < 1) v = 1;
        span.textContent = fa(v); return;
      }
      var variant = t.closest(".ms-variant");
      if (variant) { e.preventDefault(); variant.parentElement.querySelectorAll(".ms-variant").forEach(function (s) { s.classList.remove("is-on"); }); variant.classList.add("is-on"); return; }

      /* add to cart */
      var btn = t.closest("a.ms-btn, button.ms-btn");
      if (btn && /افزودن به سبد/.test(btn.textContent)) {
        e.preventDefault();
        var card = btn.closest(".ms-product") || btn.closest(".ms-single__grid") || document.querySelector("main");
        var nameEl = (card && (card.querySelector(".ms-product__title, .ms-single__title"))) || document.querySelector("h1");
        var imgEl = card && card.querySelector("img.ms-photo, .ms-single__media img, img");
        var qtyEl = card && card.querySelector(".ms-qty span");
        add(nameEl ? nameEl.textContent.trim() : "محصول", priceOf(card || document.body), imgEl ? imgEl.getAttribute("src") : "", toNum(qtyEl ? qtyEl.textContent : 1) || 1);
        return;
      }
      /* checkout */
      if (btn && /ثبت سفارش|پرداخت/.test(btn.textContent) && /checkout/.test(location.pathname)) {
        e.preventDefault();
        if (!cart.length) { say("سبد خرید خالی است."); return; }
        say("سفارش شما ثبت شد (نمایشی) — پرداخت امن با زیبال");
        cart = []; save(); refresh();
        return;
      }
      /* wallet charge */
      if (btn && /شارژ/.test(btn.textContent)) { e.preventDefault(); say("کیف پول شارژ شد (نمایشی) ✅"); return; }
      /* messenger order */
      if (btn && /پیام‌رسان|تلگرام|بله/.test(btn.textContent) && btn.getAttribute("href") === "#") {
        e.preventDefault(); say("در نسخهٔ واقعی، سفارش از پیام‌رسان ثبت می‌شود."); return;
      }
    });

    refresh();
  });
})();

/* ---------- live search + extra feedback (demo) ---------- */
(function () {
  "use strict";
  function toast(msg) {
    var t = document.querySelector(".ms-toast");
    if (!t) return;
    t.textContent = msg; t.classList.add("is-on");
    clearTimeout(t._tm); t._tm = setTimeout(function () { t.classList.remove("is-on"); }, 2400);
  }
  function ready(fn) { if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", fn); else fn(); }
  ready(function () {
    document.querySelectorAll(".ms-search input").forEach(function (inp) {
      function apply() {
        var q = (inp.value || "").trim();
        var cards = document.querySelectorAll(".ms-product");
        if (!cards.length) return;
        var hits = 0;
        cards.forEach(function (c) {
          var name = (c.querySelector(".ms-product__title") || {}).textContent || "";
          var ok = !q || name.indexOf(q) > -1;
          c.style.display = ok ? "" : "none";
          if (ok) hits++;
        });
        if (q) toast(hits ? "نتایج جست‌وجو برای «" + q + "»" : "محصولی پیدا نشد");
      }
      inp.addEventListener("input", apply);
      inp.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
          e.preventDefault();
          if (!document.querySelectorAll(".ms-product").length) location.href = "index.html#best";
          else apply();
        }
      });
    });
    /* brand chips */
    document.querySelectorAll(".ms-brand").forEach(function (b) {
      b.style.cursor = "pointer";
      b.addEventListener("click", function () { toast("محصولات برند " + b.textContent.trim() + " (نمایشی)"); });
    });
  });
})();
