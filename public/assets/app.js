(function () {
  "use strict";

  // Switcher tema 3 mode (Otomatis / Terang / Gelap) di footer
  var themeSwitcher = document.querySelector("[data-theme-switcher]");
  if (themeSwitcher) {
    var mqDark = window.matchMedia("(prefers-color-scheme: dark)");
    var themeButtons = themeSwitcher.querySelectorAll("[data-theme-choice]");

    function applyTheme(pref) {
      var effectiveDark = pref === "dark" || (pref === "system" && mqDark.matches);
      document.documentElement.classList.toggle("dark", effectiveDark);
      document.documentElement.setAttribute("data-theme-pref", pref);
      var metaTheme = document.querySelector('meta[name="theme-color"]');
      if (metaTheme) {
        metaTheme.setAttribute("content", effectiveDark ? "#0B1120" : "#F5F1E8");
      }
      themeButtons.forEach(function (btn) {
        var active = btn.getAttribute("data-theme-choice") === pref;
        btn.setAttribute("aria-pressed", active ? "true" : "false");
        btn.classList.toggle("bg-[#00B65E]", active);
        btn.classList.toggle("text-white", active);
        btn.classList.toggle("text-[#5B6578]", !active);
      });
    }

    var savedPref = "system";
    try {
      savedPref = localStorage.getItem("td_theme") || "system";
    } catch (e) { }
    applyTheme(savedPref);

    themeButtons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var choice = btn.getAttribute("data-theme-choice") || "system";
        try {
          localStorage.setItem("td_theme", choice);
        } catch (e) { }
        applyTheme(choice);
      });
    });

    if (typeof mqDark.addEventListener === "function") {
      mqDark.addEventListener("change", function () {
        var current = "system";
        try {
          current = localStorage.getItem("td_theme") || "system";
        } catch (e) { }
        if (current === "system") {
          applyTheme("system");
        }
      });
    }
  }

  // Accordion FAQ: hanya 1 pertanyaan terbuka dalam satu waktu
  document.querySelectorAll("[data-faq-accordion]").forEach(function (wrap) {
    var items = wrap.querySelectorAll("details");
    items.forEach(function (item) {
      item.addEventListener("toggle", function () {
        if (!item.open) return;
        items.forEach(function (other) {
          if (other !== item && other.open) {
            other.open = false;
          }
        });
      });
    });
  });

  // Tab filter platform game (Semua / Mobile / PC / Console) di Beranda dan Katalog
  document.querySelectorAll("[data-platform-tabs]").forEach(function (section) {
    var btns = section.querySelectorAll("[data-platform-btn]");
    var cards = section.querySelectorAll("[data-game-card]");
    var searchInput = section.querySelector("[data-catalog-search]");
    var genreSelect = section.querySelector("[data-catalog-genre]");
    var activePlatform = "all";

    function filterCards() {
      var q = searchInput ? String(searchInput.value || "").toLowerCase().trim() : "";
      var genre = genreSelect ? String(genreSelect.value || "") : "";
      var visible = 0;

      cards.forEach(function (card) {
        var platforms = String(card.getAttribute("data-platforms") || "").split(",");
        var cardGenre = String(card.getAttribute("data-genre") || "");
        var cardName = String(card.getAttribute("data-name") || "").toLowerCase();

        var matchPlatform = activePlatform === "all" || platforms.indexOf(activePlatform) !== -1;
        var matchGenre = genre === "" || cardGenre === genre;
        var matchQuery = q === "" || cardName.indexOf(q) !== -1;

        var show = matchPlatform && matchGenre && matchQuery;
        card.classList.toggle("hidden", !show);
        if (show) visible++;
      });

      var countEl = section.querySelector("[data-catalog-count]");
      if (countEl) {
        countEl.textContent = String(visible);
      }
    }

    btns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        activePlatform = btn.getAttribute("data-platform-btn") || "all";
        btns.forEach(function (b) {
          var active = b === btn;
          b.setAttribute("aria-pressed", active ? "true" : "false");
          b.classList.toggle("bg-[#00B65E]", active);
          b.classList.toggle("text-white", active);
          b.classList.toggle("border-[#00B65E]", active);
          b.classList.toggle("bg-white", !active);
          b.classList.toggle("text-[#111827]", !active);
        });
        filterCards();
      });
    });

    if (searchInput) searchInput.addEventListener("input", filterCards);
    if (genreSelect) genreSelect.addEventListener("change", filterCards);
  });

  // Toggle menu mobile navbar
  var menuBtn = document.querySelector("[data-menu-toggle]");
  var mobileNav = document.querySelector("[data-mobile-nav]");
  if (menuBtn && mobileNav) {
    menuBtn.addEventListener("click", function () {
      var expanded = menuBtn.getAttribute("aria-expanded") === "true";
      menuBtn.setAttribute("aria-expanded", expanded ? "false" : "true");
      mobileNav.classList.toggle("hidden");
    });
  }

  // Desktop Hover Mega Menu Katalog (>= 1024px saja, dengan hover-intent delay 180ms)
  var catBtn = document.querySelector("[data-catalog-toggle]");
  var catMenu = document.querySelector("[data-catalog-menu]");
  var catBackdrop = document.querySelector("[data-catalog-backdrop]");
  if (catBtn && catMenu) {
    var megaCloseTimer = null;

    function openMegaMenu() {
      if (window.innerWidth < 1024) return;
      clearTimeout(megaCloseTimer);
      catMenu.classList.remove("hidden");
      if (catBackdrop) catBackdrop.classList.remove("hidden");
      catBtn.setAttribute("aria-expanded", "true");
    }

    function closeMegaMenu(immediate) {
      clearTimeout(megaCloseTimer);
      if (immediate) {
        catMenu.classList.add("hidden");
        if (catBackdrop) catBackdrop.classList.add("hidden");
        catBtn.setAttribute("aria-expanded", "false");
        return;
      }
      megaCloseTimer = setTimeout(function () {
        catMenu.classList.add("hidden");
        if (catBackdrop) catBackdrop.classList.add("hidden");
        catBtn.setAttribute("aria-expanded", "false");
      }, 180);
    }

    catBtn.addEventListener("mouseenter", openMegaMenu);
    catBtn.addEventListener("mouseleave", function () { closeMegaMenu(false); });
    catMenu.addEventListener("mouseenter", openMegaMenu);
    catMenu.addEventListener("mouseleave", function () { closeMegaMenu(false); });

    catBtn.addEventListener("click", function (e) {
      if (window.innerWidth < 1024) return;
      e.stopPropagation();
      if (catMenu.classList.contains("hidden")) openMegaMenu();
      else closeMegaMenu(true);
    });

    if (catBackdrop) {
      catBackdrop.addEventListener("click", function () { closeMegaMenu(true); });
    }

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && !catMenu.classList.contains("hidden")) {
        closeMegaMenu(true);
      }
    });

    document.addEventListener("click", function (e) {
      if (!catMenu.classList.contains("hidden") && !catMenu.contains(e.target) && !catBtn.contains(e.target)) {
        closeMegaMenu(true);
      }
    });

    // Perpindahan tab kategori kiri saat hover atau fokus keyboard
    var megaCatBtns = catMenu.querySelectorAll("[data-mega-cat]");
    var megaPanes = catMenu.querySelectorAll("[data-mega-pane]");
    function activateMegaCat(catKey) {
      megaCatBtns.forEach(function (b) {
        var active = b.getAttribute("data-mega-cat") === catKey;
        b.classList.toggle("is-active", active);
        b.setAttribute("aria-selected", active ? "true" : "false");
      });
      megaPanes.forEach(function (p) {
        p.classList.toggle("hidden", p.getAttribute("data-mega-pane") !== catKey);
      });
    }
    megaCatBtns.forEach(function (btn) {
      btn.addEventListener("mouseenter", function () {
        activateMegaCat(btn.getAttribute("data-mega-cat") || "");
      });
      btn.addEventListener("focus", function () {
        activateMegaCat(btn.getAttribute("data-mega-cat") || "");
      });
      btn.addEventListener("click", function () {
        activateMegaCat(btn.getAttribute("data-mega-cat") || "");
      });
    });
  }

  // Dropdown Profil di navbar
  var profBtn = document.querySelector("[data-profile-toggle]");
  var profMenu = document.querySelector("[data-profile-menu]");
  if (profBtn && profMenu) {
    profBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      var expanded = profBtn.getAttribute("aria-expanded") === "true";
      profBtn.setAttribute("aria-expanded", expanded ? "false" : "true");
      profMenu.classList.toggle("hidden");
    });
    document.addEventListener("click", function (e) {
      if (!profMenu.classList.contains("hidden") && !profMenu.contains(e.target) && !profBtn.contains(e.target)) {
        profMenu.classList.add("hidden");
        profBtn.setAttribute("aria-expanded", "false");
      }
    });
  }

  // Live Search Suggestion (Autocomplete) di navbar desktop & mobile
  function escHtml(s) {
    return String(s == null ? "" : s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  document.querySelectorAll("[data-search-box]").forEach(function (form) {
    var input = form.querySelector("[data-search-input]");
    var panel = form.querySelector("[data-search-results]");
    var baseEndpoint = form.getAttribute("data-suggest-url") || "/api/search-suggest";
    var formAction = form.getAttribute("action") || "/jelajah";
    // Sesuaikan prefix subfolder otomatis (misalnya /titipdulu) dari form action
    var prefix = formAction.replace(/\/jelajah$/, "");
    var endpoint = prefix + baseEndpoint;
    var timer = null;

    if (!input || !panel) return;

    function closePanel() {
      panel.classList.add("hidden");
    }

    function renderResults(data) {
      var games = Array.isArray(data.games) ? data.games : [];
      var listings = Array.isArray(data.listings) ? data.listings : [];
      if (games.length === 0 && listings.length === 0) {
        panel.innerHTML = '<div class="p-4 text-xs text-[#5B6578]">Tidak ditemukan hasil cepat. Tekan Enter untuk mencari di semua listing.</div>';
        panel.classList.remove("hidden");
        return;
      }

      var html = "";
      if (games.length > 0) {
        html += '<div class="p-2 border-b border-[#E5E9F0]">';
        html += '<p class="px-2 py-1 text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Game</p>';
        games.forEach(function (g) {
          var img = g.icon
            ? '<img src="' + escHtml(g.icon) + '" alt="" class="w-7 h-7 aspect-square object-cover rounded-[7px] shrink-0">'
            : '<span class="w-7 h-7 rounded-[7px] bg-[#EAF2F7] shrink-0"></span>';
          html += '<a href="' + escHtml(g.url) + '" class="flex items-center justify-between gap-2 px-2 py-1.5 rounded-[8px] hover:bg-[#F4F6F9] text-sm text-[#111827]">'
            + '<span class="flex items-center gap-2.5 min-w-0">' + img + '<span class="font-semibold truncate">' + escHtml(g.name) + '</span></span>'
            + '<span class="text-[11px] text-[#5B6578] shrink-0">' + escHtml((g.platforms || []).join(", ").toUpperCase()) + '</span>'
            + '</a>';
        });
        html += "</div>";
      }

      if (listings.length > 0) {
        html += '<div class="p-2 border-b border-[#E5E9F0]">';
        html += '<p class="px-2 py-1 text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Listing aktif</p>';
        listings.forEach(function (l) {
          var img = l.icon
            ? '<img src="' + escHtml(l.icon) + '" alt="" class="w-8 h-8 aspect-square object-cover rounded-[8px] shrink-0">'
            : '<span class="w-8 h-8 rounded-[8px] bg-[#EAF2F7] shrink-0"></span>';
          html += '<a href="' + escHtml(l.url) + '" class="flex items-center justify-between gap-2 px-2 py-1.5 rounded-[8px] hover:bg-[#F4F6F9] text-sm text-[#111827]">'
            + '<span class="flex items-center gap-2.5 min-w-0">' + img
            + '<span class="min-w-0"><span class="block font-semibold text-xs sm:text-sm truncate">' + escHtml(l.title) + '</span>'
            + '<span class="block text-[11px] text-[#5B6578]">' + escHtml(l.game_name) + '</span></span></span>'
            + '<span class="text-xs font-bold text-[#00B65E] shrink-0">' + escHtml(l.price_formatted) + '</span>'
            + '</a>';
        });
        html += "</div>";
      }

      html += '<a href="' + escHtml(data.all_url || (formAction + "?q=" + encodeURIComponent(data.query || ""))) + '" class="block px-4 py-2.5 text-xs font-semibold text-[#00B65E] hover:bg-[#F4F6F9]">Lihat semua hasil untuk "' + escHtml(data.query || "") + '"</a>';
      panel.innerHTML = html;
      panel.classList.remove("hidden");
    }

    input.addEventListener("input", function () {
      var val = String(input.value || "").trim();
      clearTimeout(timer);
      if (val.length < 2) {
        closePanel();
        return;
      }
      timer = setTimeout(function () {
        panel.innerHTML = '<div class="p-3 space-y-2.5" aria-busy="true">'
          + '<div class="flex items-center gap-3"><div class="td-skeleton w-8 h-8 rounded-[8px] shrink-0"></div><div class="flex-1 space-y-1.5"><div class="td-skeleton h-3.5 w-3/4"></div><div class="td-skeleton h-3 w-1/2"></div></div></div>'
          + '<div class="flex items-center gap-3"><div class="td-skeleton w-8 h-8 rounded-[8px] shrink-0"></div><div class="flex-1 space-y-1.5"><div class="td-skeleton h-3.5 w-2/3"></div><div class="td-skeleton h-3 w-2/5"></div></div></div>'
          + '<div class="flex items-center gap-3"><div class="td-skeleton w-8 h-8 rounded-[8px] shrink-0"></div><div class="flex-1 space-y-1.5"><div class="td-skeleton h-3.5 w-4/5"></div><div class="td-skeleton h-3 w-1/2"></div></div></div>'
          + '</div>';
        panel.classList.remove("hidden");
        fetch(endpoint + "?q=" + encodeURIComponent(val), { headers: { Accept: "application/json" } })
          .then(function (r) { return r.json(); })
          .then(renderResults)
          .catch(closePanel);
      }, 200);
    });

    input.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        closePanel();
      }
    });

    document.addEventListener("click", function (e) {
      if (!form.contains(e.target)) {
        closePanel();
      }
    });
  });

  // Auto-format angka ribuan Indonesia (contoh: 9000000 -> 9.000.000) pada semua input nominal uang
  function formatThousandsId(raw) {
    var digits = String(raw || "").replace(/\D+/g, "");
    if (digits === "") return "";
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
  }

  function parseRupiahDigits(raw) {
    var digits = String(raw || "").replace(/\D+/g, "");
    return digits === "" ? 0 : parseInt(digits, 10) || 0;
  }

  document.querySelectorAll("[data-rupiah-input]").forEach(function (el) {
    if (el.value) {
      el.value = formatThousandsId(el.value);
    }
    el.addEventListener("input", function () {
      var prevLen = el.value.length;
      var cursor = el.selectionStart || prevLen;
      var formatted = formatThousandsId(el.value);
      el.value = formatted;
      var diff = formatted.length - prevLen;
      var nextPos = Math.max(0, cursor + diff);
      try {
        el.setSelectionRange(nextPos, nextPos);
      } catch (e) { }
    });
  });

  // Kalkulator biaya rekber interaktif di beranda
  document.querySelectorAll("[data-fee-calculator]").forEach(function (box) {
    try {
      var cfg = JSON.parse(box.getAttribute("data-fee-calculator") || "{}");
      var input = box.querySelector("[data-calc-input]");
      var elBuyer = box.querySelector("[data-calc-buyer]");
      var elBuyerFee = box.querySelector("[data-calc-buyer-fee]");
      var elSeller = box.querySelector("[data-calc-seller]");

      function fmtRp(n) {
        return "Rp " + Math.max(0, Math.round(n)).toLocaleString("id-ID");
      }

      function recalc() {
        var price = parseRupiahDigits(input ? input.value : "0");
        var bFee = Math.max(cfg.buyer_fee_min || 1500, Math.floor((price * (cfg.buyer_fee_bps || 150)) / 10000));
        if (cfg.buyer_fee_max > 0) bFee = Math.min(cfg.buyer_fee_max, bFee);
        if (price === 0) bFee = 0;

        var sFee = Math.max(cfg.fee_min_amount || 3000, Math.floor((price * (cfg.fee_percent || 4)) / 100));
        if (cfg.fee_max_amount > 0) sFee = Math.min(cfg.fee_max_amount, sFee);
        sFee = Math.min(price, sFee);

        if (elBuyer) elBuyer.textContent = fmtRp(price + bFee);
        if (elBuyerFee) elBuyerFee.textContent = fmtRp(bFee);
        if (elSeller) elSeller.textContent = fmtRp(price - sFee);
      }

      box.querySelectorAll("[data-calc-preset]").forEach(function (chip) {
        chip.addEventListener("click", function () {
          if (!input) return;
          input.value = formatThousandsId(chip.getAttribute("data-calc-preset") || "0");
          recalc();
        });
      });

      if (input) {
        input.addEventListener("input", recalc);
        recalc();
      }
    } catch (e) {
      // Abaikan
    }
  });

  // Widget Popup Live Chat Bantuan di pojok kanan bawah
  var supWidget = document.querySelector("[data-support-widget]");
  if (supWidget) {
    var fab = supWidget.querySelector("[data-support-fab]");
    var panel = supWidget.querySelector("[data-support-panel]");
    var closeBtn = supWidget.querySelector("[data-support-close]");
    var startForm = supWidget.querySelector("[data-support-start-form]");
    var chatView = supWidget.querySelector("[data-support-chat-view]");
    var msgsWrap = supWidget.querySelector("[data-support-messages]");
    var replyForm = supWidget.querySelector("[data-support-reply-form]");
    var topicLabel = supWidget.querySelector("[data-support-topic-label]");
    var newBtn = supWidget.querySelector("[data-support-new]");
    var errEl = supWidget.querySelector("[data-support-error]");

    // Ambil prefix subfolder otomatis dari link beranda (misalnya /titipdulu)
    var homeLink = document.querySelector('header a[href]');
    var basePrefix = "";
    if (homeLink) {
      var h = homeLink.getAttribute("href") || "/";
      if (h.length > 1 && h.endsWith("/")) basePrefix = h.slice(0, -1);
      else if (h !== "/") basePrefix = h;
    }

    var startUrl = basePrefix + (supWidget.getAttribute("data-start-url") || "/api/support-chat/start");
    var listUrl = basePrefix + (supWidget.getAttribute("data-list-url") || "/api/support-chat/messages");
    var sendUrl = basePrefix + (supWidget.getAttribute("data-send-url") || "/api/support-chat/send");
    var pollTimer = null;

    function getToken() {
      try { return localStorage.getItem("td_support_token") || ""; } catch (e) { return ""; }
    }
    function setToken(t) {
      try {
        if (t) localStorage.setItem("td_support_token", t);
        else localStorage.removeItem("td_support_token");
      } catch (e) { }
    }

    function renderSupportMessages(messages) {
      if (!msgsWrap) return;
      var html = "";
      messages.forEach(function (m) {
        var isVisitor = m.sender_type === "visitor";
        html += '<div class="flex flex-col ' + (isVisitor ? "items-end" : "items-start") + '">'
          + '<div class="max-w-[85%] rounded-[10px] px-3 py-2 ' + (isVisitor ? "bg-[#00B65E] text-white" : "bg-[#F4F6F9] border border-[#E5E9F0] text-[#111827]") + '">'
          + '<p class="text-[10px] opacity-80 font-semibold mb-0.5">' + escHtml(m.sender_name) + "</p>"
          + '<p class="whitespace-pre-line">' + escHtml(m.body) + "</p>"
          + "</div>"
          + '<span class="text-[10px] text-[#5B6578] mt-0.5">' + escHtml(m.time || "") + "</span>"
          + "</div>";
      });
      msgsWrap.innerHTML = html;
      msgsWrap.scrollTop = msgsWrap.scrollHeight;
    }

    function fetchMessages() {
      var tok = getToken();
      if (!tok) return;
      fetch(listUrl + "?token=" + encodeURIComponent(tok), { headers: { Accept: "application/json" } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.active) {
            if (startForm) startForm.classList.add("hidden");
            if (chatView) chatView.classList.remove("hidden");
            if (topicLabel && data.topic_label) topicLabel.textContent = data.topic_label;
            renderSupportMessages(data.messages || []);
          }
        })
        .catch(function () { });
    }

    function openSupport() {
      if (!panel) return;
      panel.classList.remove("hidden");
      if (getToken()) {
        if (msgsWrap && msgsWrap.children.length === 0) {
          msgsWrap.innerHTML = '<div class="space-y-3 py-2" aria-busy="true">'
            + '<div class="td-skeleton h-10 w-3/4 rounded-[10px]"></div>'
            + '<div class="td-skeleton h-10 w-2/3 ml-auto rounded-[10px]"></div>'
            + '</div>';
        }
        fetchMessages();
      }
      clearInterval(pollTimer);
      pollTimer = setInterval(function () {
        if (!panel.classList.contains("hidden") && getToken()) {
          fetchMessages();
        }
      }, 5000);
    }

    function closeSupport() {
      if (panel) panel.classList.add("hidden");
      clearInterval(pollTimer);
    }

    if (fab) {
      fab.addEventListener("click", function () {
        if (panel && panel.classList.contains("hidden")) openSupport();
        else closeSupport();
      });
    }
    if (closeBtn) closeBtn.addEventListener("click", closeSupport);
    document.querySelectorAll("[data-open-support-chat]").forEach(function (btn) {
      btn.addEventListener("click", function (e) {
        if (window.innerWidth < 1024) {
          if (btn.tagName !== "A") {
            e.preventDefault();
            window.location.href = basePrefix + "/bantuan-chat";
          }
          return;
        }
        e.preventDefault();
        openSupport();
      });
    });

    if (supWidget.getAttribute("data-auto-open") === "1") {
      openSupport();
    }

    if (newBtn) {
      newBtn.addEventListener("click", function () {
        setToken("");
        if (chatView) chatView.classList.add("hidden");
        if (startForm) startForm.classList.remove("hidden");
      });
    }

    if (startForm) {
      startForm.addEventListener("submit", function (e) {
        e.preventDefault();
        if (errEl) errEl.classList.add("hidden");
        var fd = new FormData(startForm);
        fetch(startUrl, {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "application/json" },
          body: JSON.stringify({
            name: fd.get("name"),
            contact: fd.get("contact"),
            topic: fd.get("topic"),
            message: fd.get("message")
          })
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.ok && res.token) {
              setToken(res.token);
              startForm.reset();
              fetchMessages();
            } else if (errEl) {
              errEl.textContent = (res && res.error) || "Gagal memulai chat.";
              errEl.classList.remove("hidden");
            }
          })
          .catch(function () { });
      });
    }

    if (replyForm) {
      replyForm.addEventListener("submit", function (e) {
        e.preventDefault();
        var input = replyForm.querySelector('input[name="message"]');
        var text = input ? String(input.value || "").trim() : "";
        if (!text || !getToken()) return;
        input.value = "";
        fetch(sendUrl, {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "application/json" },
          body: JSON.stringify({ token: getToken(), message: text })
        })
          .then(function () { fetchMessages(); })
          .catch(function () { });
      });
    }
  }

  // Tombol geser kiri/kanan pada strip game horizontal (/jelajah)
  document.querySelectorAll("[data-home-listings]").forEach(function (sec) {
    var btns = sec.querySelectorAll("[data-home-filter]");
    var cards = sec.querySelectorAll("[data-home-listing-card]");
    var emptyEl = sec.querySelector("[data-home-filter-empty]");
    if (!btns.length || !cards.length) return;

    btns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var bucket = btn.getAttribute("data-home-filter") || "all";
        btns.forEach(function (b) {
          var active = b === btn;
          b.setAttribute("aria-pressed", active ? "true" : "false");
          b.classList.toggle("bg-[#00B65E]", active);
          b.classList.toggle("text-white", active);
          b.classList.toggle("border-[#00B65E]", active);
          b.classList.toggle("bg-white", !active);
          b.classList.toggle("text-[#111827]", !active);
          b.classList.toggle("border-[#E5E9F0]", !active);
        });
        var shown = 0;
        cards.forEach(function (card) {
          var match = bucket === "all" || card.getAttribute("data-listing-bucket") === bucket;
          card.classList.toggle("hidden", !match);
          if (match) shown++;
        });
        if (emptyEl) emptyEl.classList.toggle("hidden", shown > 0);
      });
    });
  });

  document.querySelectorAll("[data-strip-scroll]").forEach(function (wrap) {
    var track = wrap.querySelector("[data-strip-track]");
    var prev = wrap.querySelector("[data-strip-prev]");
    var next = wrap.querySelector("[data-strip-next]");
    if (!track) return;
    if (prev) {
      prev.addEventListener("click", function () {
        track.scrollBy({ left: -260, behavior: "smooth" });
      });
    }
    if (next) {
      next.addEventListener("click", function () {
        track.scrollBy({ left: 260, behavior: "smooth" });
      });
    }
  });

  // Tab switcher (misalnya Cara Kerja: Pembeli vs Penjual di beranda)
  document.querySelectorAll("[data-tabs]").forEach(function (group) {
    var buttons = group.querySelectorAll("[data-tab-target]");
    var panels = group.querySelectorAll("[data-tab-panel]");

    buttons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var target = btn.getAttribute("data-tab-target");
        buttons.forEach(function (b) {
          var active = b === btn;
          b.setAttribute("aria-selected", active ? "true" : "false");
          b.classList.toggle("bg-[#0B3B5C]", active);
          b.classList.toggle("text-white", active);
          b.classList.toggle("text-[#5B6578]", !active);
          b.classList.toggle("bg-transparent", !active);
        });
        panels.forEach(function (panel) {
          var match = panel.getAttribute("data-tab-panel") === target;
          panel.classList.toggle("hidden", !match);
        });
      });
    });
  });

  // Tutup toast / flash notification (manual & auto-hilang setelah 5 detik)
  document.querySelectorAll("[data-toast]").forEach(function (toast) {
    function dismissToast() {
      if (!toast || !toast.parentNode) return;
      toast.style.transition = "opacity 0.25s ease, transform 0.25s ease";
      toast.style.opacity = "0";
      toast.style.transform = "translateY(-6px)";
      setTimeout(function () {
        if (toast.parentNode) toast.remove();
      }, 260);
    }

    var dismissBtn = toast.querySelector("[data-dismiss-toast]");
    if (dismissBtn) {
      dismissBtn.addEventListener("click", dismissToast);
    }
    setTimeout(dismissToast, 5000);
  });

  // Modal konfirmasi generik
  document.querySelectorAll("[data-modal-open]").forEach(function (trigger) {
    trigger.addEventListener("click", function () {
      var id = trigger.getAttribute("data-modal-open");
      var modal = id ? document.getElementById(id) : null;
      if (modal) {
        modal.classList.remove("hidden");
        modal.setAttribute("aria-hidden", "false");
      }
    });
  });

  document.querySelectorAll("[data-modal-close]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var modal = btn.closest("[data-modal]");
      if (modal) {
        modal.classList.add("hidden");
        modal.setAttribute("aria-hidden", "true");
      }
    });
  });

  // Drawer filter mobile di halaman Jelajah
  var filterBtn = document.querySelector("[data-filter-toggle]");
  var filterPanel = document.querySelector("[data-filter-panel]");
  if (filterBtn && filterPanel) {
    filterBtn.addEventListener("click", function () {
      var expanded = filterBtn.getAttribute("aria-expanded") === "true";
      filterBtn.setAttribute("aria-expanded", expanded ? "false" : "true");
      filterPanel.classList.toggle("hidden");
    });
  }

  // Form listing dinamis berdasarkan attribute_schema game
  var schemaScript = document.getElementById("td-games-schema");
  var listingForm = document.querySelector("[data-listing-form]");
  if (schemaScript && listingForm) {
    try {
      var payload = JSON.parse(schemaScript.textContent || "{}");
      var gamesMap = payload.games || {};
      var deliveryLabels = payload.deliveryLabels || {};

      var gameSelect = listingForm.querySelector("[data-game-select]");
      var typeSelect = listingForm.querySelector("[data-type-select]");
      var deliverySelect = listingForm.querySelector("[data-delivery-select]");
      var typeSelect = listingForm.querySelector("[data-type-select]");
      var typeLockHint = listingForm.querySelector("[data-type-lock-hint]");
      var unitHintEl = listingForm.querySelector("[data-unit-hint]");
      var socialOnlySlugs = ["instagram", "facebook", "gmail", "tiktok"];
      var riskBox = listingForm.querySelector("[data-game-risk-box]");
      var attrsContainer = listingForm.querySelector("[data-dynamic-attributes]");
      var nonStoreWrap = listingForm.querySelector("[data-non-store-wrap]");

      function isDigitalGame(game) {
        if (!game) return false;
        var g = String(game.genre || "").toLowerCase();
        return g === "akun_digital" || g === "ai_saas" || socialOnlySlugs.indexOf(game.slug || "") !== -1;
      }

      function escapeHtml(str) {
        return String(str == null ? "" : str)
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;");
      }

      function renderGameSchema(gameId) {
        var game = gamesMap[String(gameId)];
        if (!game) return;

        if (riskBox) {
          var riskText = riskBox.querySelector("[data-game-risk-text]");
          if (riskText) {
            riskText.textContent = game.risk_note || "";
          } else {
            riskBox.textContent = game.risk_note || "";
          }
        }

        var isDigital = isDigitalGame(game);
        var isAiSaas = String(game.genre || "").toLowerCase() === "ai_saas";

        var attrsHeading = listingForm.querySelector("[data-attrs-heading]");
        if (attrsHeading) {
          attrsHeading.textContent = isAiSaas
            ? "Spesifikasi Layanan & Akses"
            : (isDigital ? "Spesifikasi Akun Digital" : "Spesifikasi Khusus Game");
        }
        var riskTitle = listingForm.querySelector("[data-game-risk-title]");
        if (riskTitle) {
          riskTitle.textContent = isAiSaas
            ? "Catatan Keamanan Layanan"
            : (isDigital ? "Catatan Keamanan Akun Digital" : "Catatan Keamanan Game");
        }
        var tipsList = listingForm.querySelector("[data-tips-list]");
        if (tipsList) {
          if (isDigital) {
            tipsList.innerHTML =
              "<li>Cantumkan paket atau tier, masa aktif, tipe akses (Private/Shared/Invite), dan garansi di judul.</li>" +
              "<li>Unggah screenshot asli halaman billing atau profil akun tanpa menyertakan nomor WA atau Telegram.</li>" +
              "<li>Aktifkan fitur <strong>Boost Listing</strong> di menu Iklan setelah terbit agar tampil di urutan teratas.</li>";
          } else {
            tipsList.innerHTML =
              "<li>Cantumkan nama Server, nominal satuan, atau spesifikasi utama di judul.</li>" +
              "<li>Unggah screenshot asli yang jernih tanpa menyertakan nomor WA atau Telegram.</li>" +
              "<li>Aktifkan fitur <strong>Boost Listing</strong> di menu Iklan setelah terbit agar tampil di urutan teratas.</li>";
          }
        }
        if (typeSelect) {
          var itemOpt = typeSelect.querySelector('option[value="item"]');
          var koinOpt = typeSelect.querySelector('option[value="koin"]');
          var akunOpt = typeSelect.querySelector('option[value="akun"]');
          if (itemOpt) {
            itemOpt.disabled = isDigital;
            itemOpt.hidden = isDigital;
          }
          if (koinOpt) {
            koinOpt.disabled = isDigital;
            koinOpt.hidden = isDigital;
          }
          if (akunOpt) {
            if (game.slug === "facebook") {
              akunOpt.textContent = "Akun / Halaman Facebook";
            } else if (isAiSaas) {
              akunOpt.textContent = "Akun / Langganan / Akses";
            } else if (isDigital) {
              akunOpt.textContent = "Akun Digital / Email";
            } else {
              akunOpt.textContent = "Akun";
            }
          }
          if (isDigital) {
            typeSelect.value = "akun";
          }
          if (typeLockHint) {
            typeLockHint.classList.toggle("hidden", !isDigital);
          }
        }

        var unitInpEl = listingForm.querySelector("#listing-unit");
        if (unitInpEl) {
          if (isDigital) {
            unitInpEl.placeholder = "Contoh: Akun, Slot, Bulan, atau Paket";
            if (!unitInpEl.value.trim() || unitInpEl.value.trim() === "pcs" || unitInpEl.value.trim() === "1K Koin") {
              unitInpEl.value = isAiSaas ? "Slot" : "Akun";
            }
          } else {
            unitInpEl.placeholder = "Contoh: 1K Gold, 100K Kinah, 100 Lucent, pcs";
            if (unitInpEl.value.trim() === "Akun" || unitInpEl.value.trim() === "Slot") {
              unitInpEl.value = "pcs";
            }
          }
        }
        if (unitHintEl) {
          if (isDigital) {
            unitHintEl.innerHTML = 'Contoh penulisan: <span class="font-medium text-[#14213D]">Akun</span>, <span class="font-medium text-[#14213D]">Slot</span>, <span class="font-medium text-[#14213D]">Bulan</span>, atau <span class="font-medium text-[#14213D]">Paket</span>.';
          } else {
            unitHintEl.innerHTML = 'Contoh penulisan: <span class="font-medium text-[#14213D]">1K Gold</span>, <span class="font-medium text-[#14213D]">100K Kinah</span>, <span class="font-medium text-[#14213D]">100 Lucent</span>, <span class="font-medium text-[#14213D]">1 DL</span>, atau <span class="font-medium text-[#14213D]">pcs</span>.';
          }
        }

        var allowed = Array.isArray(game.allowed_delivery_methods) ? game.allowed_delivery_methods : [];
        if (deliverySelect) {
          deliverySelect.innerHTML = "";
          allowed.forEach(function (dm) {
            var opt = document.createElement("option");
            opt.value = dm;
            opt.textContent = deliveryLabels[dm] || dm;
            deliverySelect.appendChild(opt);
          });
        }

        if (typeSelect) {
          var allowsAkun = allowed.indexOf("account_credentials") !== -1;
          var hasNonAkunMethod = allowed.some(function (dm) { return dm !== "account_credentials"; });
          var akunOnlyGame = allowsAkun && !hasNonAkunMethod;
          var akunOpt = typeSelect.querySelector('option[value="akun"]');
          var itemOpt2 = typeSelect.querySelector('option[value="item"]');
          var koinOpt2 = typeSelect.querySelector('option[value="koin"]');

          if (itemOpt2) {
            itemOpt2.disabled = isDigital || akunOnlyGame;
            itemOpt2.hidden = isDigital || akunOnlyGame;
          }
          if (koinOpt2) {
            koinOpt2.disabled = isDigital || akunOnlyGame;
            koinOpt2.hidden = isDigital || akunOnlyGame;
          }
          if (akunOpt) {
            akunOpt.disabled = !allowsAkun;
            if (!allowsAkun && typeSelect.value === "akun") {
              typeSelect.value = "item";
            }
          }
          if (akunOnlyGame) {
            typeSelect.value = "akun";
          }
        }

        if (nonStoreWrap) {
          var hasNotice = Boolean(game.attribute_schema && game.attribute_schema.disallowed_notice);
          nonStoreWrap.classList.toggle("hidden", !hasNotice);
        }

        if (attrsContainer) {
          var fields = (game.attribute_schema && Array.isArray(game.attribute_schema.fields))
            ? game.attribute_schema.fields
            : [];
          var html = "";
          fields.forEach(function (field) {
            var name = field.name || "";
            var label = field.label || name;
            var ftype = field.type || "text";
            var opts = Array.isArray(field.options) ? field.options : [];
            var usePills = ftype === "select" && opts.length > 0 && opts.length <= 6;
            var spanFull = (ftype === "textarea" || (usePills && opts.length >= 4)) ? "sm:col-span-2" : "";
            var showTypes = Array.isArray(field.show_for_types) ? field.show_for_types : [];
            var showAttr = showTypes.length ? ' data-show-for-types="' + escapeHtml(showTypes.join(",")) + '"' : "";
            var reqMark = field.required ? ' <span class="text-[#DC2626]">*</span>' : "";

            html += '<div class="' + spanFull + '"' + showAttr + '>';
            html += '<label for="attr-' + escapeHtml(name) + '" class="td-label">' + escapeHtml(label) + reqMark + "</label>";

            if (usePills) {
              html += '<input type="hidden" id="attr-' + escapeHtml(name) + '" name="attributes[' + escapeHtml(name) + ']" value="" data-choice-input data-attr-label="' + escapeHtml(label) + '">';
              html += '<div class="td-choice-pills" role="group" aria-label="' + escapeHtml(label) + '">';
              opts.forEach(function (opt) {
                html += '<button type="button" data-choice-pill data-choice-value="' + escapeHtml(opt.value) + '" data-choice-label="' + escapeHtml(opt.label) + '" aria-pressed="false" class="td-choice-pill">' + escapeHtml(opt.label) + "</button>";
              });
              html += "</div>";
            } else if (ftype === "select") {
              html += '<select id="attr-' + escapeHtml(name) + '" name="attributes[' + escapeHtml(name) + ']" class="td-input">';
              html += '<option value="">Pilih ' + escapeHtml(label) + "</option>";
              opts.forEach(function (opt) {
                html += '<option value="' + escapeHtml(opt.value) + '">' + escapeHtml(opt.label) + "</option>";
              });
              html += "</select>";
            } else if (ftype === "textarea") {
              html += '<textarea id="attr-' + escapeHtml(name) + '" name="attributes[' + escapeHtml(name) + ']" rows="3" placeholder="' + escapeHtml(field.placeholder || "") + '" class="td-input"></textarea>';
            } else if (ftype === "number") {
              var minAttr = field.min != null ? ' min="' + Number(field.min) + '"' : "";
              var maxAttr = field.max != null ? ' max="' + Number(field.max) + '"' : "";
              html += '<input id="attr-' + escapeHtml(name) + '" type="number" name="attributes[' + escapeHtml(name) + ']"' + minAttr + maxAttr + ' class="td-input">';
            } else {
              html += '<input id="attr-' + escapeHtml(name) + '" type="text" name="attributes[' + escapeHtml(name) + ']" placeholder="' + escapeHtml(field.placeholder || "") + '" class="td-input">';
            }
            html += "</div>";
          });
          attrsContainer.innerHTML = html;
          syncTypeVisibility();
        }
      }

      function syncTypeVisibility() {
        var currentType = typeSelect ? typeSelect.value : "item";
        var curGame = gameSelect ? gamesMap[String(gameSelect.value)] : null;
        var curSlug = curGame ? String(curGame.slug || "") : "";
        var curIsDigital = isDigitalGame(curGame);
        if (listingForm) {
          listingForm.querySelectorAll("[data-stock-qty-fields]").forEach(function (el) {
            el.classList.toggle("hidden", currentType === "akun" && !curIsDigital);
          });
        }
        var serverWrap = listingForm ? listingForm.querySelector("[data-server-field-wrap]") : null;
        if (serverWrap && gameSelect) {
          var hideSrv = curIsDigital || curSlug === "ingress";
          serverWrap.classList.toggle("hidden", hideSrv);
        }
        if (attrsContainer) {
          var visibleCount = 0;
          attrsContainer.querySelectorAll("[data-show-for-types]").forEach(function (wrap) {
            var allowedTypes = (wrap.getAttribute("data-show-for-types") || "").split(",").filter(Boolean);
            var visible = allowedTypes.length === 0 || allowedTypes.indexOf(currentType) !== -1;
            wrap.classList.toggle("hidden", !visible);
            wrap.querySelectorAll("input,select,textarea").forEach(function (inp) {
              inp.disabled = !visible;
            });
          });
          Array.prototype.slice.call(attrsContainer.children || []).forEach(function (ch) {
            if (!ch.classList.contains("hidden")) visibleCount++;
          });
          var attrsSec = listingForm ? listingForm.querySelector("[data-attrs-section]") : null;
          if (attrsSec) {
            attrsSec.classList.toggle("hidden", visibleCount === 0);
          }
        }
        if (deliverySelect) {
          var opts = Array.prototype.slice.call(deliverySelect.options || []);
          opts.forEach(function (o) {
            var isCred = o.value === "account_credentials";
            var hideOpt = currentType === "akun" ? !isCred : isCred;
            o.disabled = hideOpt;
            o.hidden = hideOpt;
          });
          if (currentType === "akun") {
            var credOpt = opts.find(function (o) { return o.value === "account_credentials"; });
            if (credOpt) deliverySelect.value = "account_credentials";
          } else if (deliverySelect.value === "account_credentials" || (deliverySelect.selectedOptions[0] && deliverySelect.selectedOptions[0].disabled)) {
            var nonCredOpt = opts.find(function (o) { return o.value !== "account_credentials" && !o.disabled; });
            if (nonCredOpt) deliverySelect.value = nonCredOpt.value;
          }
        }
      }

      if (gameSelect && !gameSelect.disabled) {
        gameSelect.addEventListener("change", function () {
          renderGameSchema(gameSelect.value);
          updateListingPreview();
        });
      }

      // Searchable Category Picker (ketik manual + pilih dari 149 kategori dengan ikon & grup)
      var catPicker = listingForm.querySelector("[data-cat-picker]");
      if (catPicker && gameSelect && !gameSelect.disabled) {
        var catTrigger = catPicker.querySelector("[data-cat-trigger]");
        var catTrigIcon = catPicker.querySelector("[data-cat-trigger-icon]");
        var catTrigName = catPicker.querySelector("[data-cat-trigger-name]");
        var catTrigGroup = catPicker.querySelector("[data-cat-trigger-group]");
        var catDropdown = catPicker.querySelector("[data-cat-dropdown]");
        var catSearch = catPicker.querySelector("[data-cat-search]");
        var catClear = catPicker.querySelector("[data-cat-clear]");
        var catList = catPicker.querySelector("[data-cat-list]");
        var catEmpty = catPicker.querySelector("[data-cat-empty]");
        var gamesOrder = Array.isArray(payload.gamesOrder) ? payload.gamesOrder : Object.keys(gamesMap);
        var catFocusedIdx = -1;

        function getCatBucket(g) {
          var gn = String((g && g.genre) || "").toLowerCase();
          if (gn === "ai_saas") return "ai_saas";
          if (gn === "akun_digital" || socialOnlySlugs.indexOf(String((g && g.slug) || "")) !== -1) return "akun_digital";
          return "game";
        }

        function updateTriggerDisplay(gameId) {
          var g = gamesMap[String(gameId)];
          if (!g) return;
          if (catTrigName) catTrigName.textContent = g.name || "";
          if (catTrigGroup) catTrigGroup.textContent = g.group_label || "Game";
          if (catTrigIcon) {
            if (g.icon_path) {
              catTrigIcon.src = g.icon_path;
              catTrigIcon.classList.remove("hidden");
            } else {
              catTrigIcon.classList.add("hidden");
            }
          }
        }

        function renderCatOptions(query) {
          if (!catList) return;
          var q = String(query || "").trim().toLowerCase();
          if (catClear) catClear.classList.toggle("hidden", q === "");

          var buckets = {
            ai_saas: { title: "AI Tools & SaaS", items: [] },
            akun_digital: { title: "Akun Medsos, Email & Streaming", items: [] },
            game: { title: "Game PC, Mobile & Console", items: [] }
          };

          gamesOrder.forEach(function (gid) {
            var g = gamesMap[String(gid)];
            if (!g) return;
            var hay = (String(g.name || "") + " " + String(g.slug || "") + " " + String(g.group_label || "") + " " + String(g.genre || "")).toLowerCase();
            if (q !== "" && hay.indexOf(q) === -1) return;
            buckets[getCatBucket(g)].items.push(g);
          });

          var currentId = String(gameSelect.value || "");
          var html = "";
          var totalFound = 0;

          ["ai_saas", "akun_digital", "game"].forEach(function (bKey) {
            var b = buckets[bKey];
            if (!b.items.length) return;
            html += '<div class="td-cat-group-title">' + escapeHtml(b.title) + " (" + b.items.length + ")</div>";
            b.items.forEach(function (g) {
              totalFound++;
              var isSel = String(g.id) === currentId;
              var iconHtml = g.icon_path
                ? '<img src="' + escapeHtml(g.icon_path) + '" alt="" loading="lazy" class="w-6 h-6 rounded-[6px] object-cover shrink-0">'
                : '<span class="w-6 h-6 rounded-[6px] bg-[#E5E9F0] shrink-0"></span>';
              html +=
                '<button type="button" role="option" aria-selected="' + (isSel ? "true" : "false") + '" data-cat-option-id="' + escapeHtml(String(g.id)) + '" class="td-cat-option' + (isSel ? " is-selected" : "") + '">' +
                '<span class="flex items-center gap-2.5 min-w-0">' + iconHtml + '<span class="truncate">' + escapeHtml(g.name) + "</span></span>" +
                '<span class="td-cat-group-pill shrink-0">' + escapeHtml(g.group_label || "Game") + "</span>" +
                "</button>";
            });
          });

          catList.innerHTML = html;
          if (catEmpty) catEmpty.classList.toggle("hidden", totalFound > 0);
          catFocusedIdx = -1;
        }

        function openCatDropdown() {
          if (!catDropdown || !catTrigger) return;
          renderCatOptions(catSearch ? catSearch.value : "");
          catDropdown.classList.remove("hidden");
          catTrigger.setAttribute("aria-expanded", "true");
          if (catSearch) {
            setTimeout(function () { catSearch.focus(); }, 10);
          }
        }

        function closeCatDropdown() {
          if (!catDropdown || !catTrigger) return;
          catDropdown.classList.add("hidden");
          catTrigger.setAttribute("aria-expanded", "false");
          catFocusedIdx = -1;
        }

        function selectCategory(gid) {
          gameSelect.value = String(gid);
          updateTriggerDisplay(gid);
          closeCatDropdown();
          if (catSearch) catSearch.value = "";
          gameSelect.dispatchEvent(new Event("change", { bubbles: true }));
        }

        if (catTrigger) {
          catTrigger.addEventListener("click", function () {
            if (catDropdown && !catDropdown.classList.contains("hidden")) {
              closeCatDropdown();
            } else {
              openCatDropdown();
            }
          });
        }

        if (catSearch) {
          catSearch.addEventListener("input", function () {
            renderCatOptions(catSearch.value);
          });
          catSearch.addEventListener("keydown", function (e) {
            var opts = catList ? Array.prototype.slice.call(catList.querySelectorAll("[data-cat-option-id]")) : [];
            if (e.key === "ArrowDown") {
              e.preventDefault();
              if (!opts.length) return;
              catFocusedIdx = Math.min(opts.length - 1, catFocusedIdx + 1);
              opts.forEach(function (el, idx) { el.classList.toggle("is-focused", idx === catFocusedIdx); });
              opts[catFocusedIdx].scrollIntoView({ block: "nearest" });
            } else if (e.key === "ArrowUp") {
              e.preventDefault();
              if (!opts.length) return;
              catFocusedIdx = Math.max(0, catFocusedIdx - 1);
              opts.forEach(function (el, idx) { el.classList.toggle("is-focused", idx === catFocusedIdx); });
              opts[catFocusedIdx].scrollIntoView({ block: "nearest" });
            } else if (e.key === "Enter") {
              e.preventDefault();
              var target = catFocusedIdx >= 0 ? opts[catFocusedIdx] : opts[0];
              if (target) selectCategory(target.getAttribute("data-cat-option-id"));
            } else if (e.key === "Escape") {
              e.preventDefault();
              closeCatDropdown();
              if (catTrigger) catTrigger.focus();
            }
          });
        }

        if (catClear) {
          catClear.addEventListener("click", function () {
            if (catSearch) {
              catSearch.value = "";
              catSearch.focus();
            }
            renderCatOptions("");
          });
        }

        if (catList) {
          catList.addEventListener("click", function (e) {
            var btn = e.target.closest("[data-cat-option-id]");
            if (!btn) return;
            selectCategory(btn.getAttribute("data-cat-option-id"));
          });
        }

        document.addEventListener("click", function (e) {
          if (catDropdown && !catDropdown.classList.contains("hidden") && !catPicker.contains(e.target)) {
            closeCatDropdown();
          }
        });
      }
      if (typeSelect) {
        typeSelect.addEventListener("change", function () {
          syncTypeVisibility();
          updateListingPreview();
        });
        syncTypeVisibility();
      }

      // Live Preview Ringkasan, Estimasi Terima Bersih Penjual, Counter Judul, & Thumbnail Preview
      var feeCfg = payload.feeConfig || { fee_percent: 4, fee_min_amount: 3000, fee_max_amount: 100000, fee_payer: "split" };
      function fmtRpForm(n) {
        return "Rp " + String(Math.max(0, Math.round(n))).replace(/\B(?=(\d{3})+(?!\d))/g, ".");
      }
      function updateListingPreview() {
        var pvGame = listingForm.querySelector("[data-pv-game]");
        var pvType = listingForm.querySelector("[data-pv-type]");
        var pvDelivery = listingForm.querySelector("[data-pv-delivery]");
        var pvServerRow = listingForm.querySelector("[data-pv-server-row]");
        var pvServer = listingForm.querySelector("[data-pv-server]");
        var pvStockRow = listingForm.querySelector("[data-pv-stock-row]");
        var pvStock = listingForm.querySelector("[data-pv-stock]");
        var pvPrice = listingForm.querySelector("[data-pv-price]");
        var pvFee = listingForm.querySelector("[data-pv-fee]");
        var pvNet = listingForm.querySelector("[data-pv-net]");
        var titleCounter = listingForm.querySelector("[data-title-counter]");
        var titleInp = listingForm.querySelector("#listing-title");
        if (titleCounter && titleInp) {
          titleCounter.textContent = String(titleInp.value.length) + "/180";
        }

        var gObj = gameSelect ? gamesMap[String(gameSelect.value)] : null;
        if (pvGame && gObj) pvGame.textContent = gObj.name || "-";

        var tVal = typeSelect ? typeSelect.value : "item";
        var pvIsDigital = isDigitalGame(gObj);
        var pvIsAiSaas = gObj && String(gObj.genre || "").toLowerCase() === "ai_saas";
        if (titleInp && gObj) {
          var gNm = gObj.name || "Game";
          if (pvIsAiSaas) {
            titleInp.placeholder = "Contoh: " + gNm + " 1 Bulan Private Full Garansi";
          } else if (pvIsDigital) {
            titleInp.placeholder = "Contoh: Akun " + gNm + " Fresh Siap Pakai (Satuan / Bulk)";
          } else if (tVal === "koin") {
            titleInp.placeholder = "Contoh: Stok Koin " + gNm + " Proses Cepat dan Aman";
          } else if (tVal === "akun") {
            titleInp.placeholder = "Contoh: Akun " + gNm + " Full Spec Siap Main";
          } else {
            titleInp.placeholder = "Contoh: Item " + gNm + " Siap Kirim Cepat";
          }
        }
        if (pvType) {
          pvType.textContent = pvIsAiSaas ? "Akun / Langganan" : (pvIsDigital ? "Akun Digital" : (tVal === "akun" ? "Akun" : (tVal === "koin" ? "Koin / Mata Uang" : "Item")));
        }
        if (pvDelivery && deliverySelect) {
          pvDelivery.textContent = deliveryLabels[deliverySelect.value] || deliverySelect.value || "-";
        }
        var srvInp = listingForm.querySelector("#listing-server");
        if (pvServerRow && pvServer && srvInp) {
          var srvVal = pvIsDigital ? "" : srvInp.value.trim();
          pvServerRow.classList.toggle("hidden", srvVal === "");
          pvServer.textContent = srvVal;
        }
        var stockInp = listingForm.querySelector("#listing-stock");
        var unitInp = listingForm.querySelector("#listing-unit");
        var unitTxt = (unitInp && unitInp.value.trim()) ? unitInp.value.trim() : (pvIsDigital ? "Akun" : "pcs");
        var showStockPv = tVal !== "akun" || pvIsDigital;
        if (pvStockRow && pvStock) {
          pvStockRow.classList.toggle("hidden", !showStockPv);
          var stockNum = stockInp ? String(stockInp.value || "1").replace(/\D+/g, "") : "1";
          pvStock.textContent = formatThousandsId(stockNum || "1") + " " + unitTxt;
        }
        var priceInp = listingForm.querySelector("#listing-price");
        var rawPrice = priceInp ? parseInt(String(priceInp.value || "").replace(/\D+/g, ""), 10) : 0;
        if (isNaN(rawPrice) || rawPrice < 0) rawPrice = 0;

        var sellerFee = 0;
        if (rawPrice > 0 && feeCfg.fee_payer !== "buyer") {
          sellerFee = Math.max(feeCfg.fee_min_amount || 0, Math.floor((rawPrice * (feeCfg.fee_percent || 4)) / 100));
          var feeBps = (feeCfg.fee_bps != null) ? Number(feeCfg.fee_bps) : ((feeCfg.fee_percent || 4) * 100);
          sellerFee = Math.max(feeCfg.fee_min_amount || 0, Math.floor((rawPrice * feeBps) / 10000));
          if ((feeCfg.fee_max_amount || 0) > 0) sellerFee = Math.min(feeCfg.fee_max_amount, sellerFee);
          sellerFee = Math.min(rawPrice, sellerFee);
        }
        var netVal = Math.max(0, rawPrice - sellerFee);

        if (pvPrice) pvPrice.textContent = fmtRpForm(rawPrice) + (showStockPv ? " / " + unitTxt : "");
        if (pvFee) pvFee.textContent = fmtRpForm(sellerFee);
        if (pvNet) pvNet.textContent = fmtRpForm(netVal);

        var pvAttrs = listingForm.querySelector("[data-pv-attrs]");
        if (pvAttrs && attrsContainer) {
          var attrHtml = "";
          attrsContainer.querySelectorAll("select, input[type='text'], input[type='number'], input[data-choice-input]").forEach(function (inp) {
            if (inp.disabled) return;
            var val = "";
            if (inp.tagName === "SELECT") {
              var opt = inp.options[inp.selectedIndex];
              if (opt && opt.value) val = opt.textContent.trim();
            } else if (inp.hasAttribute("data-choice-input")) {
              var wrap0 = inp.closest("div");
              var actBtn = wrap0 ? wrap0.querySelector("[data-choice-pill].is-active") : null;
              if (actBtn) val = actBtn.getAttribute("data-choice-label") || actBtn.textContent.trim();
            } else {
              val = (inp.value || "").trim();
            }
            if (!val) return;
            var wrap = inp.closest("div");
            var lblEl = wrap ? wrap.querySelector("label") : null;
            var lbl = lblEl ? lblEl.textContent.replace("*", "").trim() : "";
            if (!lbl) return;
            attrHtml += '<div class="flex items-center justify-between gap-2"><span class="text-[#5B6578]">' + escapeHtml(lbl) + '</span><span class="font-semibold text-[#14213D] text-right truncate">' + escapeHtml(val) + "</span></div>";
          });
          pvAttrs.innerHTML = attrHtml;
        }
      }

      if (attrsContainer) {
        attrsContainer.addEventListener("input", updateListingPreview);
        attrsContainer.addEventListener("change", updateListingPreview);
        attrsContainer.addEventListener("click", function (e) {
          var pill = e.target && e.target.closest ? e.target.closest("[data-choice-pill]") : null;
          if (!pill) return;
          var wrap = pill.closest("[data-show-for-types], .td-choice-pills").parentElement;
          var hiddenInp = wrap ? wrap.querySelector("input[data-choice-input]") : null;
          var group = pill.closest(".td-choice-pills");
          if (group) {
            group.querySelectorAll("[data-choice-pill]").forEach(function (b) {
              b.classList.remove("is-active");
              b.setAttribute("aria-pressed", "false");
            });
          }
          pill.classList.add("is-active");
          pill.setAttribute("aria-pressed", "true");
          if (hiddenInp) {
            hiddenInp.value = pill.getAttribute("data-choice-value") || "";
          }
          updateListingPreview();
        });
      }

      listingForm.querySelectorAll("[data-preview-trigger]").forEach(function (el) {
        el.addEventListener("input", updateListingPreview);
        el.addEventListener("change", updateListingPreview);
      });
      if (gameSelect) gameSelect.addEventListener("change", updateListingPreview);
      if (deliverySelect) deliverySelect.addEventListener("change", updateListingPreview);
      updateListingPreview();

      var imgInput = listingForm.querySelector("[data-listing-img-input]");
      var imgPreview = listingForm.querySelector("[data-listing-img-preview]");
      if (imgInput && imgPreview) {
        imgInput.addEventListener("change", function () {
          imgPreview.innerHTML = "";
          var files = Array.prototype.slice.call(imgInput.files || []).slice(0, 4);
          if (files.length === 0) {
            imgPreview.classList.add("hidden");
            return;
          }
          imgPreview.classList.remove("hidden");
          files.forEach(function (f) {
            if (!f.type || f.type.indexOf("image/") !== 0) return;
            var url = URL.createObjectURL(f);
            var wrap = document.createElement("div");
            wrap.className = "relative rounded-[10px] overflow-hidden border border-[#E5E9F0] bg-[#F4F6F9] aspect-[4/3]";
            var im = document.createElement("img");
            im.src = url;
            im.alt = f.name;
            im.className = "w-full h-full object-cover";
            im.onload = function () { URL.revokeObjectURL(url); };
            wrap.appendChild(im);
            imgPreview.appendChild(wrap);
          });
        });
      }
    } catch (e) {
      // Abaikan jika JSON tidak valid
    }
  }

  // Login & Register dengan Google via Neon Auth (Better Auth)
  var googleButtons = document.querySelectorAll("[data-neon-google-btn]");
  googleButtons.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var authBase = (btn.getAttribute("data-neon-auth-url") || "").replace(/\/+$/, "");
      if (!authBase) return;
      var errEl = btn.parentElement ? btn.parentElement.querySelector("[data-neon-google-error]") : null;
      var cbLink = btn.parentElement ? btn.parentElement.querySelector("[data-neon-callback-link]") : null;
      var callbackUrl = cbLink
        ? new URL(cbLink.getAttribute("href") || "/auth/google/callback", window.location.origin).toString()
        : window.location.origin + "/auth/google/callback";

      if (errEl) {
        errEl.classList.add("hidden");
        errEl.textContent = "";
      }
      btn.disabled = true;
      var prevOpacity = btn.style.opacity;
      btn.style.opacity = "0.7";

      fetch(authBase + "/sign-in/social", {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          provider: "google",
          callbackURL: callbackUrl
        })
      })
        .then(function (res) {
          return res.json().then(function (data) {
            return { ok: res.ok, data: data };
          });
        })
        .then(function (r) {
          if (r.ok && r.data && r.data.url) {
            window.location.href = r.data.url;
            return;
          }
          var msg = (r.data && (r.data.message || r.data.error)) || "Gagal memulai login Google. Pastikan domain ini sudah terdaftar di Neon Auth Trusted Domains.";
          if (errEl) {
            errEl.textContent = msg;
            errEl.classList.remove("hidden");
          }
          btn.disabled = false;
          btn.style.opacity = prevOpacity;
        })
        .catch(function () {
          if (errEl) {
            errEl.textContent = "Tidak dapat terhubung ke layanan autentikasi Google. Periksa koneksi internet atau Trusted Domains di Neon Console.";
            errEl.classList.remove("hidden");
          }
          btn.disabled = false;
          btn.style.opacity = prevOpacity;
        });
    });
  });

  // Callback Google OAuth dari Neon Auth -> ambil session token lalu kirim ke PHP backend untuk verifikasi DB
  var googleCb = document.querySelector("[data-neon-google-callback]");
  if (googleCb) {
    var cbAuthBase = (googleCb.getAttribute("data-neon-auth-url") || "").replace(/\/+$/, "");
    var verifier = googleCb.getAttribute("data-session-verifier") || "";
    var verifyForm = googleCb.querySelector("[data-neon-verify-form]");
    var tokenInput = googleCb.querySelector("[data-neon-session-token]");
    var errWrap = googleCb.querySelector("[data-neon-callback-error]");
    var errText = googleCb.querySelector("[data-neon-callback-error-text]");
    var statusText = googleCb.querySelector("[data-neon-callback-status]");

    function showCbError(msg) {
      if (statusText) statusText.classList.add("hidden");
      if (errText) errText.textContent = msg;
      if (errWrap) errWrap.classList.remove("hidden");
    }

    if (cbAuthBase && verifyForm && tokenInput) {
      var sessionEndpoint = cbAuthBase + "/get-session" + (verifier ? "?neon_auth_session_verifier=" + encodeURIComponent(verifier) : "");
      fetch(sessionEndpoint, {
        method: "GET",
        credentials: "include"
      })
        .then(function (res) {
          return res.json().then(function (data) {
            return { ok: res.ok, data: data };
          });
        })
        .then(function (r) {
          var token = r.data && r.data.session && r.data.session.token ? String(r.data.session.token) : "";
          if (r.ok && token) {
            tokenInput.value = token;
            verifyForm.submit();
            return;
          }
          showCbError("Sesi Google tidak ditemukan atau sudah kedaluwarsa. Silakan ulangi proses masuk dengan Google.");
        })
        .catch(function () {
          showCbError("Gagal memverifikasi sesi Google. Pastikan cookie pihak ketiga tidak diblokir dan domain terdaftar di Neon Auth.");
        });
    }
  }

  // Form dinamis tambah rekening Bank vs E-Wallet (/akun/rekening)
  var payoutForm = document.querySelector("[data-payout-account-form]");
  if (payoutForm) {
    var radios = payoutForm.querySelectorAll("[data-payout-type-radio]");
    var bankWrap = payoutForm.querySelector("[data-payout-bank-wrap]");
    var ewalletWrap = payoutForm.querySelector("[data-payout-ewallet-wrap]");
    var numLabel = payoutForm.querySelector("[data-payout-number-label]");
    var numInput = payoutForm.querySelector("[data-payout-number-input]");
    var numHint = payoutForm.querySelector("[data-payout-number-hint]");
    var holderLabel = payoutForm.querySelector("[data-payout-holder-label]");

    function syncPayoutFormType() {
      var checked = payoutForm.querySelector("[data-payout-type-radio]:checked");
      var isEwallet = checked && checked.value === "ewallet";
      if (bankWrap) bankWrap.classList.toggle("hidden", isEwallet);
      if (ewalletWrap) ewalletWrap.classList.toggle("hidden", !isEwallet);
      if (numLabel) numLabel.textContent = isEwallet ? "Nomor HP Terdaftar" : "Nomor Rekening";
      if (numInput) numInput.placeholder = isEwallet ? "Contoh: 081234567890" : "Contoh: 1234567890";
      if (numHint) numHint.textContent = isEwallet ? "Masukkan nomor HP akun e-wallet diawali 08." : "Masukkan angka nomor rekening bank tanpa spasi.";
      if (holderLabel) holderLabel.textContent = isEwallet ? "Nama Akun E-Wallet" : "Nama Pemilik Rekening";
    }

    radios.forEach(function (r) {
      r.addEventListener("change", syncPayoutFormType);
    });
    syncPayoutFormType();
  }

  // Tombol nominal cepat di halaman Dompet (/dompet)
  var wdAmountInput = document.getElementById("wd-amount");
  if (wdAmountInput) {
    document.querySelectorAll("[data-wd-preset]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var val = parseInt(btn.getAttribute("data-wd-preset") || "0", 10);
        if (!isNaN(val) && val > 0) {
          wdAmountInput.value = val.toLocaleString("id-ID");
          wdAmountInput.dispatchEvent(new Event("input", { bubbles: true }));
        }
      });
    });
  }

  // Dropzone upload file kustom (mendukung single & multi-file di /akun/kyc, /jual/baru, /pesanan)
  document.querySelectorAll("[data-file-dropzone]").forEach(function (zone) {
    var input = zone.querySelector("[data-file-input]");
    var labelEl = zone.querySelector("[data-file-label]");
    var metaEl = zone.querySelector("[data-file-meta]");
    if (!input) return;

    input.addEventListener("change", function () {
      var files = input.files ? Array.prototype.slice.call(input.files) : [];
      if (files.length === 0) return;
      if (files.length === 1) {
        var f = files[0];
        if (labelEl) labelEl.textContent = f.name;
        if (metaEl) {
          var kb = Math.max(1, Math.round(f.size / 1024));
          metaEl.textContent = "File siap diunggah (" + (kb >= 1024 ? (kb / 1024).toFixed(2) + " MB" : kb + " KB") + ")";
        }
      } else {
        var names = files.slice(0, 3).map(function (f) { return f.name; }).join(", ");
        if (files.length > 3) names += " (+" + (files.length - 3) + " lainnya)";
        if (labelEl) labelEl.textContent = files.length + " file dipilih";
        if (metaEl) metaEl.textContent = names;
      }
    });
  });

  // Lampiran file gaya WhatsApp di chat pesanan (/pesanan/{code})
  document.querySelectorAll("[data-wa-chat-form]").forEach(function (form) {
    var fileInput = form.querySelector("[data-wa-file-input]");
    var chip = form.querySelector("[data-wa-file-chip]");
    var nameEl = form.querySelector("[data-wa-file-name]");
    var clearBtn = form.querySelector("[data-wa-file-clear]");
    if (!fileInput || !chip || !nameEl) return;

    fileInput.addEventListener("change", function () {
      var f = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
      if (!f) {
        chip.classList.add("hidden");
        chip.classList.remove("flex");
        return;
      }
      var kb = Math.max(1, Math.round(f.size / 1024));
      nameEl.textContent = "Lampiran: " + f.name + " (" + (kb >= 1024 ? (kb / 1024).toFixed(2) + " MB" : kb + " KB") + ")";
      chip.classList.remove("hidden");
      chip.classList.add("flex");
    });

    if (clearBtn) {
      clearBtn.addEventListener("click", function () {
        fileInput.value = "";
        chip.classList.add("hidden");
        chip.classList.remove("flex");
      });
    }
  });

  // Tombol salin teks (Nomor VA / kode lainnya)
  document.querySelectorAll("[data-copy-text]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var text = btn.getAttribute("data-copy-text") || "";
      if (!text) return;
      var orig = btn.textContent;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () {
          btn.textContent = "Tersalin";
          setTimeout(function () { btn.textContent = orig; }, 1800);
        });
      }
    });
  });

  // Auto-polling & tombol cek status pembayaran internal (/bayar/{code})
  var payPoller = document.querySelector("[data-payment-poller]");
  if (payPoller) {
    var homeAnchorPay = document.querySelector('header a[href]');
    var payBasePrefix = "";
    if (homeAnchorPay) {
      var hHref = (homeAnchorPay.getAttribute("href") || "").replace(/\/+$/, "");
      if (hHref.indexOf("/") === 0 && hHref.length > 1) {
        payBasePrefix = hHref;
      }
    }
    var rawPollUrl = payPoller.getAttribute("data-poll-url") || "";
    var pollUrl = rawPollUrl && rawPollUrl.indexOf(payBasePrefix + "/") !== 0 ? (payBasePrefix + rawPollUrl) : rawPollUrl;
    var statusEl = payPoller.querySelector("[data-poll-status]");
    var checkBtn = payPoller.querySelector("[data-check-payment-btn]");
    var pollBusy = false;

    function checkPaymentNow(manual) {
      if (!pollUrl || pollBusy) return;
      pollBusy = true;
      var origBtnText = checkBtn ? checkBtn.textContent : "";
      if (manual && checkBtn) {
        checkBtn.disabled = true;
        checkBtn.textContent = "Mengecek...";
      }
      if (manual && statusEl) statusEl.textContent = "Mengecek status pembayaran ke gateway...";
      fetch(pollUrl, { headers: { Accept: "application/json" } })
        .then(function (r) {
          if (!r.ok) throw new Error("HTTP " + r.status);
          return r.json();
        })
        .then(function (data) {
          if (data && data.redirect) {
            if (statusEl) statusEl.textContent = "Pembayaran diterima! Mengalihkan...";
            var redir = String(data.redirect);
            if (payBasePrefix && redir.indexOf("/") === 0 && redir.indexOf(payBasePrefix + "/") !== 0) {
              redir = payBasePrefix + redir;
            }
            window.location.href = redir;
            return;
          }
          if (manual && statusEl) {
            statusEl.textContent = "Pembayaran belum diterima. Jika baru saja transfer, tunggu beberapa detik lalu cek ulang.";
          }
        })
        .catch(function () {
          if (manual && statusEl) statusEl.textContent = "Gagal menghubungi server. Coba lagi sebentar.";
        })
        .finally(function () {
          pollBusy = false;
          if (manual && checkBtn) {
            checkBtn.disabled = false;
            checkBtn.textContent = origBtnText;
          }
        });
    }

    if (checkBtn) {
      checkBtn.addEventListener("click", function () { checkPaymentNow(true); });
    }
    setInterval(function () { checkPaymentNow(false); }, 8000);
  }

  // Konfirmasi form aksi sensitif / destruktif (misal Batalkan pesanan)
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      var msg = form.getAttribute("data-confirm") || "Lanjutkan tindakan ini?";
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Unduh gambar QRIS sebagai PNG putih bersih (untuk scan dari galeri di HP)
  document.querySelectorAll("[data-download-qris]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var svg = document.querySelector("[data-qris-svg-wrap] svg");
      if (!svg) return;
      var filename = btn.getAttribute("data-download-qris") || "qris-titipdulu.png";
      var xml = new XMLSerializer().serializeToString(svg);
      var blob = new Blob([xml], { type: "image/svg+xml;charset=utf-8" });
      var url = URL.createObjectURL(blob);
      var img = new Image();
      img.onload = function () {
        var canvas = document.createElement("canvas");
        canvas.width = 640;
        canvas.height = 640;
        var ctx = canvas.getContext("2d");
        if (ctx) {
          ctx.fillStyle = "#FFFFFF";
          ctx.fillRect(0, 0, 640, 640);
          ctx.drawImage(img, 32, 32, 576, 576);
          var link = document.createElement("a");
          link.download = filename;
          link.href = canvas.toDataURL("image/png");
          link.click();
        }
        URL.revokeObjectURL(url);
      };
      img.src = url;
    });
  });

  // Top Progress Bar untuk koneksi lambat saat berpindah halaman atau submit form
  var topLoader = document.getElementById("td-top-loader");
  var loaderTimer = null;
  function startTopLoader() {
    if (!topLoader) return;
    topLoader.classList.add("is-active");
    topLoader.style.width = "32%";
    clearTimeout(loaderTimer);
    loaderTimer = setTimeout(function () {
      if (topLoader) topLoader.style.width = "76%";
    }, 280);
  }
  var pageSkeleton = document.getElementById("td-page-skeleton");
  var skeletonTimer = null;

  function pickSkeletonPreset(href) {
    var path = String(href || "").split("?")[0].split("#")[0];
    if (/^\/(listing|checkout|bayar|pesanan)\//.test(path)) return "detail";
    if (/^\/(game|rekber|panduan|kebijakan-|syarat-|cara-kerja|faq|biaya)/.test(path)) return "editorial";
    if (/^\/(admin|akun|dompet|iklan|jual|pesan-tanya)/.test(path)) return "dashboard";
    return "grid";
  }

  function showPageSkeletonDelayed(href) {
    if (!pageSkeleton) return;
    var preset = pickSkeletonPreset(href);
    pageSkeleton.querySelectorAll("[data-skel-preset]").forEach(function (el) {
      if (el.getAttribute("data-skel-preset") === preset) {
        el.classList.remove("hidden");
      } else {
        el.classList.add("hidden");
      }
    });
    clearTimeout(skeletonTimer);
    skeletonTimer = setTimeout(function () {
      pageSkeleton.classList.remove("hidden");
      requestAnimationFrame(function () {
        pageSkeleton.classList.add("is-visible");
      });
    }, 90);
  }

  function resetTopLoader() {
    clearTimeout(loaderTimer);
    clearTimeout(skeletonTimer);
    if (topLoader) {
      topLoader.classList.remove("is-active");
      topLoader.style.width = "0";
    }
    if (pageSkeleton) {
      pageSkeleton.classList.remove("is-visible");
      pageSkeleton.classList.add("hidden");
    }
    var bRes = document.querySelector("[data-browse-results]");
    var bSkel = document.querySelector("[data-browse-skeleton]");
    if (bRes) bRes.classList.remove("hidden");
    if (bSkel) bSkel.classList.add("hidden");
  }
  window.addEventListener("pageshow", resetTopLoader);

  document.addEventListener("click", function (e) {
    var a = e.target && e.target.closest ? e.target.closest("a[href]") : null;
    if (!a) return;
    var href = a.getAttribute("href") || "";
    if (
      href === "" ||
      href.charAt(0) === "#" ||
      href.indexOf("javascript:") === 0 ||
      a.getAttribute("target") === "_blank" ||
      a.hasAttribute("download") ||
      a.hasAttribute("data-lightbox-src") ||
      a.hasAttribute("data-open-support-chat") ||
      e.metaKey || e.ctrlKey || e.shiftKey || e.altKey
    ) {
      return;
    }
    startTopLoader();
    showPageSkeletonDelayed(href);
  });

  document.addEventListener("submit", function (e) {
    if (e.defaultPrevented) return;
    var form = e.target;
    startTopLoader();
    if (form && form.matches && form.matches("form[data-browse-filter-form]")) {
      var bRes = document.querySelector("[data-browse-results]");
      var bSkel = document.querySelector("[data-browse-skeleton]");
      if (bRes && bSkel) {
        bRes.classList.add("hidden");
        bSkel.classList.remove("hidden");
      }
      return;
    }
    if (form && form.matches && !form.matches("form[data-payment-method-form]")) {
      showPageSkeletonDelayed();
    }
  });

  // Skeleton otomatis saat pengguna memilih metode pembayaran di /bayar/{code}
  var paySelector = document.querySelector("[data-payment-selector]");
  var paySkeleton = document.querySelector("[data-payment-skeleton]");
  if (paySelector && paySkeleton) {
    document.querySelectorAll("form[data-payment-method-form]").forEach(function (f) {
      f.addEventListener("submit", function () {
        paySelector.classList.add("hidden");
        paySkeleton.classList.remove("hidden");
        document.querySelectorAll("form[data-payment-method-form] button").forEach(function (b) {
          b.disabled = true;
        });
        startTopLoader();
      });
    });
  }

  // Lazy-image skeleton otomatis untuk gambar yang masih diunduh pada koneksi lambat
  document.querySelectorAll('img[loading="lazy"]').forEach(function (img) {
    if (img.complete && img.naturalWidth > 0) return;
    img.classList.add("td-skeleton", "td-img-fade", "td-img-loading");
    function done() {
      img.classList.remove("td-skeleton", "td-img-loading");
    }
    img.addEventListener("load", done, { once: true });
    img.addEventListener("error", done, { once: true });
  });

  // Pemilih bintang rating penjual (1-5) di halaman detail pesanan selesai
  document.querySelectorAll("[data-star-rating]").forEach(function (form) {
    var hidden = form.querySelector("[data-star-value]");
    var label = form.querySelector("[data-star-label]");
    var btns = form.querySelectorAll("[data-star-btn]");
    function paint(val) {
      if (hidden) hidden.value = String(val);
      if (label) label.textContent = val + " dari 5 bintang";
      btns.forEach(function (b) {
        var n = parseInt(b.getAttribute("data-star-btn") || "0", 10);
        if (n <= val) {
          b.style.color = "#D97706";
          b.style.opacity = "1";
        } else {
          b.style.color = "#94A3B8";
          b.style.opacity = "0.45";
        }
      });
    }
    btns.forEach(function (b) {
      b.addEventListener("click", function () {
        paint(parseInt(b.getAttribute("data-star-btn") || "5", 10));
      });
    });
    paint(parseInt((hidden && hidden.value) || "5", 10));
  });

  // Popup Cookie Consent (Accept All / Tolak Opsional / Atur Pilihan)
  var cookieBanner = document.querySelector("[data-cookie-banner]");
  if (cookieBanner) {
    var prefsBox = cookieBanner.querySelector("[data-cookie-prefs]");
    var analyticsToggle = cookieBanner.querySelector("[data-cookie-analytics-toggle]");
    var togglePrefsBtn = cookieBanner.querySelector("[data-cookie-toggle-prefs]");
    var savePrefsBtn = cookieBanner.querySelector("[data-cookie-save]");

    function getCookieVal(name) {
      var m = document.cookie.match(new RegExp("(?:^|; )" + name + "=([^;]*)"));
      return m ? decodeURIComponent(m[1]) : "";
    }

    function setCookieConsent(val) {
      var maxAge = 60 * 60 * 24 * 180;
      document.cookie = "td_cookie_consent=" + encodeURIComponent(val) + "; path=/; max-age=" + maxAge + "; SameSite=Lax";
      cookieBanner.classList.add("hidden");
      if (typeof window.gtag === "function") {
        var granted = val === "all" ? "granted" : "denied";
        window.gtag("consent", "update", {
          ad_storage: granted,
          analytics_storage: granted,
          ad_user_data: granted,
          ad_personalization: granted
        });
      }
    }

    var currentConsent = getCookieVal("td_cookie_consent");
    if (!currentConsent) {
      cookieBanner.classList.remove("hidden");
    }
    if (analyticsToggle) {
      analyticsToggle.checked = currentConsent === "all";
    }

    cookieBanner.querySelectorAll("[data-cookie-accept]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var val = btn.getAttribute("data-cookie-accept") === "all" ? "all" : "essential";
        if (analyticsToggle) analyticsToggle.checked = val === "all";
        setCookieConsent(val);
      });
    });

    if (togglePrefsBtn && prefsBox) {
      togglePrefsBtn.addEventListener("click", function () {
        prefsBox.classList.toggle("hidden");
      });
    }

    if (savePrefsBtn) {
      savePrefsBtn.addEventListener("click", function () {
        var val = analyticsToggle && analyticsToggle.checked ? "all" : "essential";
        setCookieConsent(val);
      });
    }

    document.querySelectorAll("[data-open-cookie-consent]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var cur = getCookieVal("td_cookie_consent");
        if (analyticsToggle) analyticsToggle.checked = cur === "all";
        if (prefsBox) prefsBox.classList.remove("hidden");
        cookieBanner.classList.remove("hidden");
      });
    });
  }

  // Lightbox popup gambar (chat pesanan & transcript admin): klik tombol tutup, klik di mana saja, atau tombol Esc
  var lightboxEl = null;
  var lightboxImg = null;
  function ensureLightbox() {
    if (lightboxEl) return;
    lightboxEl = document.createElement("div");
    lightboxEl.className = "td-lightbox hidden";
    lightboxEl.setAttribute("role", "dialog");
    lightboxEl.setAttribute("aria-modal", "true");
    lightboxEl.setAttribute("aria-label", "Pratinjau gambar");
    lightboxEl.innerHTML = '<button type="button" class="td-lightbox-close" aria-label="Tutup pratinjau">&times; Tutup</button><img src="" alt="Pratinjau gambar">';
    lightboxImg = lightboxEl.querySelector("img");
    lightboxEl.addEventListener("click", function () {
      lightboxEl.classList.add("hidden");
      if (lightboxImg) lightboxImg.src = "";
    });
    document.body.appendChild(lightboxEl);
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && lightboxEl && !lightboxEl.classList.contains("hidden")) {
        lightboxEl.classList.add("hidden");
        if (lightboxImg) lightboxImg.src = "";
      }
    });
  }

  document.addEventListener("click", function (e) {
    var trigger = e.target && e.target.closest ? e.target.closest("[data-lightbox-src]") : null;
    if (!trigger) return;
    e.preventDefault();
    var src = trigger.getAttribute("data-lightbox-src") || "";
    if (!src) return;
    var imgInside = trigger.querySelector("img");
    var resolvedSrc = imgInside && imgInside.currentSrc ? imgInside.currentSrc : src;
    ensureLightbox();
    if (lightboxImg) lightboxImg.src = resolvedSrc;
    if (lightboxEl) lightboxEl.classList.remove("hidden");
  });

  // Hero Banner Slider (Vanilla JS ringan: panah, dots, touch swipe, autoplay 6 detik, respect reduced-motion)
  document.querySelectorAll("[data-hero-slider]").forEach(function (slider) {
    var track = slider.querySelector("[data-hero-track]");
    var slides = track ? track.children : [];
    var count = slides.length;
    if (!track || count <= 1) return;

    var dots = slider.querySelectorAll("[data-hero-dot]");
    var prevBtn = slider.querySelector("[data-hero-prev]");
    var nextBtn = slider.querySelector("[data-hero-next]");
    var idx = 0;
    var timer = null;
    var reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    function go(nextIdx) {
      idx = (nextIdx + count) % count;
      track.style.transform = "translateX(-" + (idx * 100) + "%)";
      dots.forEach(function (d, i) {
        d.classList.toggle("is-active", i === idx);
        d.setAttribute("aria-current", i === idx ? "true" : "false");
      });
    }

    function startAuto() {
      if (reduced) return;
      stopAuto();
      timer = setInterval(function () { go(idx + 1); }, 6000);
    }
    function stopAuto() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    if (prevBtn) prevBtn.addEventListener("click", function () { go(idx - 1); startAuto(); });
    if (nextBtn) nextBtn.addEventListener("click", function () { go(idx + 1); startAuto(); });
    dots.forEach(function (d, i) {
      d.addEventListener("click", function () { go(i); startAuto(); });
    });

    slider.addEventListener("mouseenter", stopAuto);
    slider.addEventListener("mouseleave", startAuto);

    var touchStartX = 0;
    slider.addEventListener("touchstart", function (e) {
      stopAuto();
      touchStartX = e.touches && e.touches[0] ? e.touches[0].clientX : 0;
    }, { passive: true });
    slider.addEventListener("touchend", function (e) {
      var endX = e.changedTouches && e.changedTouches[0] ? e.changedTouches[0].clientX : 0;
      var diff = touchStartX - endX;
      if (Math.abs(diff) > 40) {
        go(diff > 0 ? idx + 1 : idx - 1);
      }
      startAuto();
    }, { passive: true });

    startAuto();
  });

  // Filter cepat daftar 60+ game di halaman /admin/games
  document.querySelectorAll("[data-admin-games-filter]").forEach(function (box) {
    var searchInput = box.querySelector("[data-games-search]");
    var statusSelect = box.querySelector("[data-games-status]");
    var rows = box.querySelectorAll("[data-game-row]");
    function apply() {
      var q = searchInput ? String(searchInput.value || "").trim().toLowerCase() : "";
      var st = statusSelect ? String(statusSelect.value || "all") : "all";
      rows.forEach(function (tr) {
        var txt = tr.getAttribute("data-game-text") || "";
        var act = tr.getAttribute("data-game-active") || "active";
        var okText = q === "" || txt.indexOf(q) !== -1;
        var okStatus = st === "all" || act === st;
        tr.classList.toggle("hidden", !(okText && okStatus));
      });
    }
    if (searchInput) searchInput.addEventListener("input", apply);
    if (statusSelect) statusSelect.addEventListener("change", apply);
  });

  // Dropdown Lonceng Notifikasi & Inbox Chat di Navbar + tombol Tandai Semua Dibaca
  var navDropdowns = document.querySelectorAll("[data-nav-dropdown]");
  function closeAllNavDropdowns(except) {
    navDropdowns.forEach(function (wrap) {
      if (wrap === except) return;
      var menu = wrap.querySelector("[data-nav-dropdown-menu]");
      var btn = wrap.querySelector("[data-nav-dropdown-toggle]");
      if (menu) menu.classList.add("hidden");
      if (btn) btn.setAttribute("aria-expanded", "false");
    });
  }
  navDropdowns.forEach(function (wrap) {
    var btn = wrap.querySelector("[data-nav-dropdown-toggle]");
    var menu = wrap.querySelector("[data-nav-dropdown-menu]");
    if (!btn || !menu) return;
    btn.addEventListener("click", function (e) {
      e.stopPropagation();
      var willOpen = menu.classList.contains("hidden");
      closeAllNavDropdowns(wrap);
      menu.classList.toggle("hidden", !willOpen);
      btn.setAttribute("aria-expanded", willOpen ? "true" : "false");
    });
  });
  document.addEventListener("click", function (e) {
    var inside = e.target && e.target.closest ? e.target.closest("[data-nav-dropdown]") : null;
    if (!inside) closeAllNavDropdowns(null);
  });

  document.querySelectorAll("[data-mark-read]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var cat = btn.getAttribute("data-mark-read") || "all";
      var csrf = btn.getAttribute("data-csrf") || "";
      var homeAnchor = document.querySelector('header a[href]');
      var prefix = "";
      if (homeAnchor) {
        var h = (homeAnchor.getAttribute("href") || "").replace(/\/+$/, "");
        if (h.indexOf("/") === 0 && h.length > 1) prefix = h;
      }
      var fd = new FormData();
      fd.append("_csrf", csrf);
      fd.append("category", cat);
      fetch(prefix + "/api/notifikasi/baca-semua", {
        method: "POST",
        body: fd,
        headers: { Accept: "application/json" }
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.ok) {
            var badge = document.querySelector('[data-nav-badge="' + cat + '"]');
            if (badge) badge.remove();
            btn.textContent = "Sudah dibaca";
          }
        })
        .catch(function () { });
    });
  });
  // Tombol Show/Hide Kata Sandi di halaman Masuk, Daftar, dan Reset Sandi
  document.querySelectorAll("[data-pw-toggle]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var targetId = btn.getAttribute("data-pw-toggle") || "";
      var inp = targetId ? document.getElementById(targetId) : null;
      if (!inp) return;
      var showing = inp.type === "text";
      inp.type = showing ? "password" : "text";
      var eyeShow = btn.querySelector("[data-eye-show]");
      var eyeHide = btn.querySelector("[data-eye-hide]");
      if (eyeShow) eyeShow.classList.toggle("hidden", !showing);
      if (eyeHide) eyeHide.classList.toggle("hidden", showing);
      inp.dispatchEvent(new Event("td-pw-visibility-change", { bubbles: true }));
    });
  });

  // Maskot Interaktif "Titip Squad" (ikuti kursor, tutup mata saat ketik password, Biti melirik saat Show Password)
  document.querySelectorAll("[data-auth-scope]").forEach(function (scope) {
    var stage = scope.querySelector("[data-mascot-stage]");
    if (!stage) return;
    var svg = stage.querySelector("svg");
    var pupils = Array.prototype.slice.call(stage.querySelectorAll("[data-pupil]"));
    var pwInputs = Array.prototype.slice.call(scope.querySelectorAll("[data-mascot-password]"));
    var reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var rafId = 0;
    var lastMouse = null;

    function syncMascotState() {
      var anyRevealed = pwInputs.some(function (inp) { return inp.type === "text"; });
      var anyFocused = pwInputs.some(function (inp) { return document.activeElement === inp; });
      stage.classList.remove("is-peeking");
      stage.classList.toggle("is-shy", anyRevealed || anyFocused);
    }

    pwInputs.forEach(function (inp) {
      inp.addEventListener("focus", syncMascotState);
      inp.addEventListener("input", syncMascotState);
      inp.addEventListener("blur", function () {
        setTimeout(syncMascotState, 120);
      });
    });
    scope.addEventListener("td-pw-visibility-change", syncMascotState);

    if (!reduced && svg && pupils.length) {
      function updatePupils() {
        rafId = 0;
        if (!lastMouse || stage.classList.contains("is-shy") || stage.classList.contains("is-peeking")) return;
        var rect = svg.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        var mx = ((lastMouse.x - rect.left) / rect.width) * 400;
        var my = ((lastMouse.y - rect.top) / rect.height) * 320;
        pupils.forEach(function (g) {
          var cx = parseFloat(g.getAttribute("data-cx") || "0");
          var cy = parseFloat(g.getAttribute("data-cy") || "0");
          var maxR = parseFloat(g.getAttribute("data-r") || "5");
          var dx = mx - cx;
          var dy = my - cy;
          var dist = Math.hypot(dx, dy) || 1;
          var clamped = Math.min(maxR, dist * 0.08);
          var tx = (dx / dist) * clamped;
          var ty = (dy / dist) * clamped;
          g.style.transform = "translate(" + tx.toFixed(2) + "px, " + ty.toFixed(2) + "px)";
        });
      }

      window.addEventListener("mousemove", function (e) {
        lastMouse = { x: e.clientX, y: e.clientY };
        if (!rafId) rafId = requestAnimationFrame(updatePupils);
      }, { passive: true });
    }
  });

  // Pemilih & Pengacak Avatar Lokal Inkfolk di /akun/keamanan
  document.querySelectorAll("[data-avatar-picker]").forEach(function (box) {
    var input = box.querySelector("[data-avatar-input]");
    var preview = box.querySelector("[data-avatar-preview]");
    var randBtn = box.querySelector("[data-avatar-random]");
    var choices = box.querySelectorAll("[data-avatar-choice]");
    var homeAnchor = document.querySelector('header a[href]');
    var prefix = "";
    if (homeAnchor) {
      var h = (homeAnchor.getAttribute("href") || "").replace(/\/+$/, "");
      if (h.indexOf("/") === 0 && h.length > 1) prefix = h;
    }

    function selectAvatar(path) {
      if (!path) return;
      if (input) input.value = path;
      if (preview) preview.src = prefix + path;
      choices.forEach(function (btn) {
        var match = btn.getAttribute("data-avatar-choice") === path;
        btn.classList.toggle("border-[#00B65E]", match);
        btn.classList.toggle("border-transparent", !match);
      });
    }

    choices.forEach(function (btn) {
      btn.addEventListener("click", function () {
        selectAvatar(btn.getAttribute("data-avatar-choice") || "");
      });
    });

    if (randBtn) {
      randBtn.addEventListener("click", function () {
        try {
          var pool = JSON.parse(randBtn.getAttribute("data-avatar-pool") || "[]");
          if (Array.isArray(pool) && pool.length > 0) {
            var cur = input ? input.value : "";
            var pick = pool[Math.floor(Math.random() * pool.length)];
            if (pick === cur && pool.length > 1) {
              pick = pool[(pool.indexOf(pick) + 1) % pool.length];
            }
            selectAvatar(pick);
          }
        } catch (e) { }
      });
    }
  });

  // Multi-select & Mass Nonaktifkan / Aktifkan akun di /admin/pengguna
  document.querySelectorAll("[data-bulk-users]").forEach(function (box) {
    var selectAll = box.querySelector("[data-select-all]");
    var items = Array.prototype.slice.call(box.querySelectorAll("[data-select-item]"));
    var bulkBar = box.querySelector("[data-bulk-bar]");
    var countEl = box.querySelector("[data-bulk-count]");
    var clearBtn = box.querySelector("[data-bulk-clear]");
    var bulkForm = box.querySelector("[data-bulk-form]");
    var actionInput = box.querySelector("[data-bulk-action-input]");
    var idsContainer = box.querySelector("[data-bulk-ids-container]");

    function selectedItems() {
      return items.filter(function (cb) { return cb.checked; });
    }

    function syncBulkUI() {
      var checked = selectedItems();
      if (countEl) countEl.textContent = String(checked.length);
      if (bulkBar) bulkBar.classList.toggle("hidden", checked.length === 0);
      if (selectAll) {
        selectAll.checked = items.length > 0 && checked.length === items.length;
        selectAll.indeterminate = checked.length > 0 && checked.length < items.length;
      }
    }

    if (selectAll) {
      selectAll.addEventListener("change", function () {
        items.forEach(function (cb) { cb.checked = selectAll.checked; });
        syncBulkUI();
      });
    }
    items.forEach(function (cb) {
      cb.addEventListener("change", syncBulkUI);
    });
    if (clearBtn) {
      clearBtn.addEventListener("click", function () {
        items.forEach(function (cb) { cb.checked = false; });
        syncBulkUI();
      });
    }

    box.querySelectorAll("[data-bulk-submit]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var checked = selectedItems();
        if (!checked.length || !bulkForm || !actionInput || !idsContainer) return;
        var act = btn.getAttribute("data-bulk-submit") || "";
        var label = act === "activate" ? "aktifkan" : "nonaktifkan";
        if (!window.confirm("Yakin ingin me-" + label + " " + checked.length + " akun pengguna yang dipilih?")) {
          return;
        }
        actionInput.value = act;
        idsContainer.innerHTML = "";
        checked.forEach(function (cb) {
          var h = document.createElement("input");
          h.type = "hidden";
          h.name = "user_ids[]";
          h.value = cb.value;
          idsContainer.appendChild(h);
        });
        bulkForm.submit();
      });
    });
  });

  // Magic.link Email OTP Login & Register (https://docs.magic.link/embedded-wallets/authentication/login/email-otp)
  document.querySelectorAll("[data-magic-otp-form]").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var pk = form.getAttribute("data-magic-pk") || "";
      var mode = form.getAttribute("data-magic-mode") || "login";
      var verifyPath = form.getAttribute("data-magic-verify-url") || "/auth/magic-otp/verify";
      var csrf = form.getAttribute("data-csrf") || "";
      var errEl = form.querySelector("[data-magic-otp-error]");
      var submitBtn = form.querySelector("[data-magic-otp-btn]");
      var emailInput = form.querySelector('input[name="email"]');
      var nameInput = form.querySelector('input[name="name"]');
      var ageInput = form.querySelector('input[name="confirm_age"]');
      var termsInput = form.querySelector('input[name="accept_terms"]');

      function showErr(msg) {
        if (errEl) {
          errEl.textContent = msg;
          errEl.classList.remove("hidden");
        }
      }

      if (errEl) {
        errEl.classList.add("hidden");
        errEl.textContent = "";
      }

      var email = emailInput ? String(emailInput.value || "").trim() : "";
      if (!email || email.indexOf("@") === -1) {
        showErr("Masukkan alamat email yang valid.");
        return;
      }

      if (mode === "register") {
        var nm = nameInput ? String(nameInput.value || "").trim() : "";
        if (nm.length < 3) {
          showErr("Nama minimal 3 karakter.");
          return;
        }
        if (ageInput && !ageInput.checked) {
          showErr("Kamu wajib mengonfirmasi batas usia minimal.");
          return;
        }
        if (termsInput && !termsInput.checked) {
          showErr("Kamu wajib menyetujui syarat dan ketentuan.");
          return;
        }
      }

      if (typeof window.Magic !== "function" || !pk) {
        showErr("SDK Magic.link belum selesai dimuat. Tunggu sebentar lalu coba lagi.");
        return;
      }

      var homeAnchor = document.querySelector('header a[href]');
      var prefix = "";
      if (homeAnchor) {
        var h = (homeAnchor.getAttribute("href") || "").replace(/\/+$/, "");
        if (h.indexOf("/") === 0 && h.length > 1) prefix = h;
      }

      var origText = submitBtn ? submitBtn.textContent : "";
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = "Membuka verifikasi Email OTP...";
      }

      try {
        var magic = new window.Magic(pk);
        magic.auth.loginWithEmailOTP({ email: email })
          .then(function (didToken) {
            if (!didToken) {
              throw new Error("Verifikasi OTP dibatalkan.");
            }
            if (submitBtn) submitBtn.textContent = "Memverifikasi sesi...";
            var csrfInput = form.querySelector('input[name="_csrf"]');
            var activeCsrf = (csrfInput && csrfInput.value) ? csrfInput.value : csrf;
            var fd = new FormData();
            fd.append("_csrf", activeCsrf);
            fd.append("did_token", didToken);
            fd.append("mode", mode);
            if (nameInput) fd.append("name", String(nameInput.value || "").trim());
            if (ageInput && ageInput.checked) fd.append("confirm_age", "1");
            if (termsInput && termsInput.checked) fd.append("accept_terms", "1");

            return fetch(prefix + verifyPath, {
              method: "POST",
              credentials: "same-origin",
              body: fd,
              headers: { Accept: "application/json" }
            }).then(function (r) {
              return r.text().then(function (txt) {
                try {
                  return JSON.parse(txt);
                } catch (parseErr) {
                  return { ok: false, error: "Respon server tidak valid (HTTP " + r.status + "). Silakan muat ulang halaman lalu coba lagi." };
                }
              });
            });
          })
          .then(function (res) {
            if (res && res.ok) {
              window.location.href = prefix + (res.redirect || "/akun");
              return;
            }
            showErr((res && res.error) || "Verifikasi OTP gagal. Coba lagi.");
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.textContent = origText;
            }
          })
          .catch(function (err) {
            showErr((err && err.message) ? err.message : "Proses verifikasi Email OTP dibatalkan atau gagal.");
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.textContent = origText;
            }
          });
      } catch (ex) {
        showErr("Gagal memulai Magic.link Email OTP.");
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = origText;
        }
      }
    });
  });

  // Hybrid S3 -> Local Instant Image Fallback (Zero Broken Images jika S3/U3 down)
  document.addEventListener("error", function (e) {
    var img = e.target;
    if (!img || img.tagName !== "IMG") return;
    var fb = img.getAttribute("data-fallback-src");
    if (!fb || img.getAttribute("src") === fb) return;
    img.removeAttribute("data-fallback-src");
    img.setAttribute("src", fb);
  }, true);

  // Pencarian cepat di dalam Desktop Mega Menu Katalog
  var megaSearch = document.querySelector("[data-mega-search]");
  if (megaSearch) {
    megaSearch.addEventListener("input", function () {
      var q = String(megaSearch.value || "").trim().toLowerCase();
      var menu = document.getElementById("catalog-dropdown");
      if (!menu) return;
      var panes = menu.querySelectorAll("[data-mega-pane]");
      var activePane = null;
      panes.forEach(function (p) {
        if (!p.classList.contains("hidden")) activePane = p;
      });
      if (!activePane) return;
      activePane.querySelectorAll("[data-mega-game-item]").forEach(function (item) {
        var name = item.getAttribute("data-game-name") || "";
        item.classList.toggle("hidden", q !== "" && name.indexOf(q) === -1);
      });
    });
  }

  // Quantity Picker & Real-Time Subtotal (Detail Listing & Checkout)
  document.querySelectorAll("[data-qty-picker]").forEach(function (picker) {
    var unitPrice = parseInt(picker.getAttribute("data-unit-price") || "0", 10) || 0;
    var minQty = Math.max(1, parseInt(picker.getAttribute("data-min-qty") || "1", 10) || 1);
    var maxQty = Math.max(minQty, parseInt(picker.getAttribute("data-max-qty") || "1", 10) || 1);
    var unitLabel = picker.getAttribute("data-unit-label") || "pcs";
    var baseCheckout = picker.getAttribute("data-base-checkout") || "";
    var inp = picker.querySelector("[data-qty-input]");
    var dec = picker.querySelector("[data-qty-dec]");
    var inc = picker.querySelector("[data-qty-inc]");
    var disp = picker.querySelector("[data-qty-display]");
    var subEl = picker.querySelector("[data-qty-subtotal]");
    var btnLbl = picker.querySelector("[data-qty-btn-label]");
    var linkEl = picker.querySelector("[data-qty-checkout-link]");

    function fmtRp(n) {
      return "Rp " + String(Math.max(0, Math.round(n))).replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    function parseIntClean(raw) {
      var s = String(raw || "").replace(/\D+/g, "");
      return s ? parseInt(s, 10) : NaN;
    }

    function applyQty(raw) {
      var v = parseIntClean(raw);
      if (isNaN(v) || v < minQty) v = minQty;
      if (v > maxQty) v = maxQty;
      var fmtV = formatThousandsId(String(v));
      if (inp) inp.value = fmtV;
      if (disp) disp.textContent = fmtV;
      if (subEl) subEl.textContent = fmtRp(v * unitPrice);
      if (btnLbl) btnLbl.textContent = fmtV + " " + unitLabel;
      if (linkEl && baseCheckout) {
        linkEl.setAttribute("href", baseCheckout + "?qty=" + v);
      }
    }

    if (dec) dec.addEventListener("click", function () { applyQty((parseIntClean(inp ? inp.value : minQty) || minQty) - 1); });
    if (inc) inc.addEventListener("click", function () { applyQty((parseIntClean(inp ? inp.value : minQty) || minQty) + 1); });
    if (inp) {
      inp.addEventListener("input", function () {
        var v = parseIntClean(inp.value);
        if (!isNaN(v) && v > 0) {
          var clamped = Math.min(maxQty, Math.max(minQty, v));
          var fmtC = formatThousandsId(String(clamped));
          if (disp) disp.textContent = fmtC;
          if (subEl) subEl.textContent = fmtRp(clamped * unitPrice);
          if (btnLbl) btnLbl.textContent = fmtC + " " + unitLabel;
          if (linkEl && baseCheckout) linkEl.setAttribute("href", baseCheckout + "?qty=" + clamped);
        }
      });
      inp.addEventListener("blur", function () { applyQty(inp.value); });
    }
  });

  // GA4 Full-Funnel Event Dispatcher + Deduplikasi + Click Tracking
  window.tdTrack = function (eventName, params, dedupeKey) {
    if (!eventName || typeof window.gtag !== "function") return;
    if (dedupeKey) {
      try {
        var storageKey = "td_ga4_" + dedupeKey;
        if (window.localStorage && window.localStorage.getItem(storageKey)) {
          return;
        }
        if (window.localStorage) {
          window.localStorage.setItem(storageKey, String(Date.now()));
        }
      } catch (_e) { }
    }
    try {
      window.gtag("event", eventName, params || {});
    } catch (_err) { }
  };

  if (Array.isArray(window.__TD_GA4_EVENTS__) && window.__TD_GA4_EVENTS__.length > 0) {
    window.__TD_GA4_EVENTS__.forEach(function (ev) {
      if (ev && ev.name) {
        window.tdTrack(ev.name, ev.params || {}, ev.dedupe_key || null);
      }
    });
    window.__TD_GA4_EVENTS__ = [];
  }

  document.addEventListener("click", function (e) {
    var target = e.target && e.target.closest ? e.target.closest("[data-ga4-event]") : null;
    if (!target) return;
    var evName = target.getAttribute("data-ga4-event");
    var rawParams = target.getAttribute("data-ga4-params");
    var params = {};
    if (rawParams) {
      try {
        params = JSON.parse(rawParams);
      } catch (_e) { }
    }
    window.tdTrack(evName, params);
  });
})();
