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
