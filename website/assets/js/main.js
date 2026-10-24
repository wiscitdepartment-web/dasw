const header = document.querySelector(".site-header");
const navToggle = document.querySelector(".nav-toggle");
const mobileNav = document.querySelector("#mobile-nav");
const year = document.querySelector("#year");
const form = document.querySelector("#quote-form");
const statusEl = document.querySelector("#form-status");
const successBox = document.querySelector("#form-success");
const contactPhone = document.querySelector("#contact-phone");

contactPhone?.addEventListener("input", () => {
  contactPhone.value = contactPhone.value.replace(/\D/g, "").slice(0, 11);
});
contactPhone?.addEventListener("paste", (event) => {
  event.preventDefault();
  const text = (event.clipboardData || window.clipboardData).getData("text");
  contactPhone.value = String(text).replace(/\D/g, "").slice(0, 11);
});

if (year) {
  year.textContent = new Date().getFullYear();
}

if (navToggle && mobileNav) {
  navToggle.addEventListener("click", () => {
    const open = mobileNav.classList.toggle("open");
    navToggle.setAttribute("aria-expanded", String(open));
    navToggle.setAttribute("aria-label", open ? "Close menu" : "Open menu");
  });
}

const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

window.addEventListener("scroll", () => {
  if (header) {
    header.classList.toggle("is-scrolled", window.scrollY > 20);
  }
}, { passive: true });

function runCount(el) {
  const target = Number(el.dataset.count || 0);
  const suffix = el.dataset.suffix || "";
  if (reduceMotion || !target) {
    el.textContent = target + suffix;
    return;
  }
  const start = performance.now();
  const duration = 1300;
  const tick = (now) => {
    const t = Math.min(1, (now - start) / duration);
    const eased = 1 - (1 - t) ** 3;
    el.textContent = Math.round(target * eased) + suffix;
    if (t < 1) requestAnimationFrame(tick);
  };
  requestAnimationFrame(tick);
}

const revealObserver = new IntersectionObserver((entries) => {
  entries.forEach((entry) => {
    if (!entry.isIntersecting) return;
    entry.target.classList.add("active");
    if (entry.target.hasAttribute("data-count-group")) {
      entry.target.querySelectorAll("[data-count]").forEach(runCount);
    }
    revealObserver.unobserve(entry.target);
  });
}, { threshold: 0.12, rootMargin: "0px 0px -8% 0px" });

document.querySelectorAll(".reveal-stagger").forEach((group) => {
  [...group.children].forEach((child, index) => {
    child.classList.add("reveal");
    if (!reduceMotion) {
      child.style.transitionDelay = `${index * 90}ms`;
    }
  });
});

if (reduceMotion) {
  document.querySelectorAll(".reveal").forEach((el) => el.classList.add("active"));
  document.querySelectorAll("[data-count]").forEach(runCount);
} else {
  document.querySelectorAll(".reveal").forEach((el) => revealObserver.observe(el));
}

const heroPhoto = document.querySelector(".hero-home .hero-photo-wrap");
if (heroPhoto && !reduceMotion) {
  window.addEventListener("scroll", () => {
    const y = window.scrollY;
    if (y > window.innerHeight) return;
    heroPhoto.style.transform = `translate3d(0, ${y * 0.22}px, 0)`;
  }, { passive: true });
}

document.querySelectorAll("[data-filter-group]").forEach((group) => {
  const buttons = group.querySelectorAll("[data-filter]");
  const cards = document.querySelectorAll("[data-category]");

  buttons.forEach((button) => {
    button.addEventListener("click", () => {
      const filter = button.dataset.filter;
      buttons.forEach((item) => item.classList.toggle("is-active", item === button));
      cards.forEach((card) => {
        card.hidden = card.dataset.category !== filter;
      });
    });
  });
});

if (form && statusEl) {
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    statusEl.textContent = "Sending...";
    statusEl.className = "form-status";

    try {
      const response = await fetch(form.action, {
        method: "POST",
        body: new FormData(form),
        headers: { Accept: "application/json" },
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok || !data.ok) {
        throw new Error(data.error || "Request failed");
      }
      form.reset();
      statusEl.textContent = "";
      openSentModal();
    } catch (error) {
      statusEl.className = "form-status err";
      statusEl.textContent = error.message || "Something went wrong. Please try again.";
    }
  });
}

function openSentModal() {
  if (!successBox) return;
  successBox.hidden = false;
  document.body.classList.add("modal-open");
}

function closeSentModal() {
  if (!successBox) return;
  successBox.hidden = true;
  document.body.classList.remove("modal-open");
}

document.querySelector("#send-another")?.addEventListener("click", closeSentModal);
document.querySelectorAll("[data-close-sent]").forEach((el) => {
  el.addEventListener("click", closeSentModal);
});

const loginModal = document.querySelector("#login-modal");
const loginForm = document.querySelector("#login-modal-form");
const loginError = document.querySelector("#login-modal-error");

function openLoginModal() {
  if (!loginModal) return;
  loginModal.hidden = false;
  document.body.classList.add("modal-open");
  loginModal.querySelector("input[name='email']")?.focus();
}

function closeLoginModal() {
  if (!loginModal) return;
  loginModal.hidden = true;
  document.body.classList.remove("modal-open");
  if (loginError) {
    loginError.hidden = true;
    loginError.textContent = "";
  }
}

document.querySelectorAll("[data-open-login]").forEach((button) => {
  button.addEventListener("click", (event) => {
    event.preventDefault();
    if (mobileNav) mobileNav.classList.remove("open");
    openLoginModal();
  });
});

document.querySelectorAll("[data-close-login]").forEach((el) => {
  el.addEventListener("click", closeLoginModal);
});

document.addEventListener("keydown", (event) => {
  if (event.key !== "Escape") return;
  closeLoginModal();
  closeSentModal();
});

loginForm?.addEventListener("submit", async (event) => {
  event.preventDefault();
  if (loginError) {
    loginError.hidden = true;
    loginError.textContent = "";
  }
  const submit = loginForm.querySelector("button[type='submit']");
  if (submit) {
    submit.disabled = true;
    submit.textContent = "Signing in...";
  }
  try {
    const response = await fetch(loginForm.action, {
      method: "POST",
      body: new FormData(loginForm),
      headers: { Accept: "application/json" },
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.ok) {
      throw new Error(data.error || "Invalid email or password.");
    }
    window.location.assign(data.redirect || "portal/erp.php");
  } catch (error) {
    if (loginError) {
      loginError.hidden = false;
      loginError.textContent = error.message;
    }
  } finally {
    if (submit) {
      submit.disabled = false;
      submit.textContent = "Sign in";
    }
  }
});

document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
  const input = document.getElementById(btn.getAttribute("data-toggle-password"));
  if (!input) return;
  btn.addEventListener("click", () => {
    const show = input.type === "password";
    input.type = show ? "text" : "password";
    btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
    btn.querySelector(".pw-eye")?.toggleAttribute("hidden", show);
    btn.querySelector(".pw-eyeoff")?.toggleAttribute("hidden", !show);
  });
});
