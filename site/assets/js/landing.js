(function () {
  const navToggle = document.querySelector(".nav-toggle");
  const siteNav = document.querySelector(".site-nav");
  const form = document.querySelector("#quote-form");
  const statusEl = document.querySelector("#form-status");
  const header = document.querySelector(".site-header");
  const progress = document.querySelector(".scroll-progress");
  const heroMedia = document.querySelector(".hero-media");
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  window.requestAnimationFrame(() => {
    document.body.classList.remove("is-loading");
    document.body.classList.add("is-ready");
  });

  if (navToggle && siteNav) {
    const setOpen = (open) => {
      siteNav.classList.toggle("open", open);
      navToggle.setAttribute("aria-expanded", String(open));
      navToggle.setAttribute("aria-label", open ? "Close menu" : "Open menu");
    };

    navToggle.addEventListener("click", () => setOpen(!siteNav.classList.contains("open")));
    siteNav.querySelectorAll("a").forEach((link) => link.addEventListener("click", () => setOpen(false)));
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") setOpen(false);
    });
  }

  document.querySelectorAll("[data-split]").forEach((el) => {
    const words = el.textContent.trim().split(/\s+/);
    el.setAttribute("aria-label", el.textContent.trim());
    const escape = (text) => text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    el.innerHTML = words
      .map((word, index) => `<span class="word" aria-hidden="true"><span style="--d:${0.18 + index * 0.06}s">${escape(word)}</span></span>`)
      .join(" ");
  });

  document.querySelectorAll("[data-ticker]").forEach((ticker) => {
    const list = ticker.querySelector(".brand-list");
    if (!list || reducedMotion) return;
    [...list.children].forEach((item) => {
      const clone = item.cloneNode(true);
      clone.setAttribute("aria-hidden", "true");
      list.appendChild(clone);
    });
  });

  function animateCount(el) {
    const target = Number(el.dataset.count);
    const suffix = el.dataset.suffix || "";
    const duration = 1400;
    const start = performance.now();

    function frame(now) {
      const t = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - t, 3);
      el.textContent = `${Math.round(target * eased)}${suffix}`;
      if (t < 1) requestAnimationFrame(frame);
    }

    requestAnimationFrame(frame);
  }

  const revealObserver = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add("is-in");

        const counter = entry.target.querySelector("[data-count]");
        if (counter && !counter.dataset.done && !reducedMotion) {
          counter.dataset.done = "true";
          animateCount(counter);
        }

        revealObserver.unobserve(entry.target);
      });
    },
    { threshold: 0.18, rootMargin: "0px 0px -8% 0px" }
  );

  document.querySelectorAll("[data-stagger] > *").forEach((child, index) => {
    child.style.setProperty("--d", `${(index % 8) * 80}ms`);
  });

  document.querySelectorAll("[data-reveal], [data-stagger] > *").forEach((el) => {
    if (reducedMotion) {
      el.classList.add("is-in");
      return;
    }
    revealObserver.observe(el);
  });

  document.querySelectorAll("[data-filter-group]").forEach((group) => {
    const buttons = group.querySelectorAll("[data-filter]");
    const cards = document.querySelectorAll("[data-category]");

    buttons.forEach((button) => {
      button.addEventListener("click", () => {
        const filter = button.dataset.filter;
        buttons.forEach((b) => {
          const active = b === button;
          b.classList.toggle("is-active", active);
          b.setAttribute("aria-pressed", String(active));
        });

        let shown = 0;
        cards.forEach((card) => {
          const match = card.dataset.category === filter;
          card.hidden = !match;
          card.classList.remove("is-entering");
          if (match && !reducedMotion) {
            card.style.setProperty("--d", `${shown * 70}ms`);
            void card.offsetWidth;
            card.classList.add("is-entering");
          }
          if (match) shown += 1;
        });
      });
    });
  });

  let ticking = false;
  function updateChrome() {
    ticking = false;
    const scrolled = window.scrollY;
    const docHeight = document.documentElement.scrollHeight - window.innerHeight;
    const ratio = docHeight > 0 ? Math.min(scrolled / docHeight, 1) : 0;

    if (header) header.classList.toggle("is-scrolled", scrolled > 16);
    if (progress) progress.style.width = `${ratio * 100}%`;
    if (heroMedia && !reducedMotion && scrolled < window.innerHeight * 1.2) {
      heroMedia.style.translate = `0 ${scrolled * 0.22}px`;
    }
  }

  updateChrome();
  window.addEventListener(
    "scroll",
    () => {
      if (!ticking) {
        ticking = true;
        requestAnimationFrame(updateChrome);
      }
    },
    { passive: true }
  );

  if (form && statusEl) {
    const phone = form.querySelector('input[name="phone"]');
    if (phone) {
      phone.addEventListener("input", () => {
        phone.value = phone.value.replace(/\D+/g, "").slice(0, 11);
      });
    }

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!form.checkValidity()) {
        statusEl.textContent = "Please fill in your name, a valid email, phone, and project details.";
        form.reportValidity();
        return;
      }

      const button = form.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
      statusEl.textContent = "Sending…";

      try {
        const response = await fetch(form.action, {
          method: "POST",
          body: new FormData(form),
          headers: { Accept: "application/json" },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.ok) throw new Error(data.error || "Request failed");

        form.reset();
        statusEl.textContent = "Inquiry sent. The Bacolod team will get back to you.";
      } catch (error) {
        statusEl.textContent = "Could not send right now. Call +63 34 435 1578 or email deka_bcd@yahoo.com.";
      } finally {
        if (button) button.disabled = false;
      }
    });
  }
})();
