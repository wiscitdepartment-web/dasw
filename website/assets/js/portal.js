const sidebar = document.querySelector("#sidebar");
const overlay = document.querySelector("#sidebar-overlay");
const toggle = document.querySelector("#sidebar-toggle");
const closeBtn = document.querySelector("#sidebar-close");

function setSidebar(open) {
  sidebar?.classList.toggle("open", open);
  overlay?.classList.toggle("show", open);
  toggle?.setAttribute("aria-expanded", open ? "true" : "false");
}

function closeSidebar() {
  setSidebar(false);
}

toggle?.addEventListener("click", () => {
  setSidebar(!sidebar?.classList.contains("open"));
});
overlay?.addEventListener("click", closeSidebar);
closeBtn?.addEventListener("click", closeSidebar);
sidebar?.querySelectorAll("a").forEach((link) => {
  link.addEventListener("click", closeSidebar);
});
window.addEventListener("resize", () => {
  if (window.innerWidth >= 1024) closeSidebar();
});

document.querySelectorAll(".nav-group").forEach((group) => {
  group.addEventListener("toggle", () => {
    if (!group.open) return;
    document.querySelectorAll(".nav-group").forEach((other) => {
      if (other !== group) other.open = false;
    });
  });
});

document.querySelectorAll(".top-user details").forEach((menu) => {
  menu.addEventListener("toggle", () => {
    if (!menu.open) return;
    document.querySelectorAll(".top-user details").forEach((other) => {
      if (other !== menu) other.open = false;
    });
  });
});

function bindPasswordToggle(btn, input) {
  if (!btn || !input) return;
  btn.addEventListener("click", () => {
    const show = input.type === "password";
    input.type = show ? "text" : "password";
    btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
    btn.querySelector(".pw-eye")?.toggleAttribute("hidden", show);
    btn.querySelector(".pw-eyeoff")?.toggleAttribute("hidden", !show);
  });
}

document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
  bindPasswordToggle(btn, document.getElementById(btn.getAttribute("data-toggle-password")));
});

const phone = document.querySelector("#profile-phone");
phone?.addEventListener("input", () => {
  phone.value = phone.value.replace(/\D/g, "").slice(0, 11);
});

const newPassword = document.querySelector("#new_password");
const confirmPassword = document.querySelector("#confirm_password");
const meterBar = document.querySelector("#pw-meter-bar");
const rules = document.querySelectorAll("#pw-rules [data-rule]");

function passwordChecks(value) {
  return {
    length: value.length >= 8,
    upper: /[A-Z]/.test(value),
    lower: /[a-z]/.test(value),
    number: /[0-9]/.test(value),
    special: /[^A-Za-z0-9]/.test(value),
  };
}

function refreshPasswordStrength() {
  if (!newPassword) return;
  const checks = passwordChecks(newPassword.value);
  const passed = Object.values(checks).filter(Boolean).length;
  rules.forEach((item) => {
    item.classList.toggle("is-ok", Boolean(checks[item.dataset.rule]));
  });
  if (meterBar) {
    meterBar.style.width = `${(passed / 5) * 100}%`;
    meterBar.dataset.level = String(passed);
  }
  if (confirmPassword) {
    const match = confirmPassword.value !== "" && confirmPassword.value === newPassword.value;
    confirmPassword.classList.toggle("is-match", match);
    confirmPassword.classList.toggle("is-mismatch", confirmPassword.value !== "" && !match);
  }
}

newPassword?.addEventListener("input", refreshPasswordStrength);
confirmPassword?.addEventListener("input", refreshPasswordStrength);
document.querySelector("#password-form")?.addEventListener("submit", (event) => {
  if (!newPassword) return;
  const checks = passwordChecks(newPassword.value);
  if (Object.values(checks).some((ok) => !ok) || newPassword.value !== confirmPassword?.value) {
    event.preventDefault();
    refreshPasswordStrength();
  }
});

const flashModal = document.querySelector("#flash-modal");
function closeFlash(event) {
  event?.preventDefault();
  if (!flashModal) return;
  flashModal.hidden = true;
  flashModal.setAttribute("hidden", "hidden");
  document.body.classList.remove("flash-open");
}
document.addEventListener("click", (event) => {
  if (event.target.closest("[data-close-flash]")) closeFlash(event);
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") closeFlash(event);
});
flashModal?.querySelector(".btn")?.focus();

function bindMrForm() {
  const form = document.querySelector("#mr-form");
  const list = form?.querySelector("#mr-lines");
  const tpl = document.querySelector("#mr-line-template");
  if (!form || !list || !tpl) return;
  const typeSel = form.querySelector("[name=request_type]");
  const hint = form.querySelector("#mr-hint");
  const estInput = form.querySelector("#mr-est-cost");
  const estLabel = form.querySelector("#mr-est-label");

  function fillLine(row, opt) {
    const name = row.querySelector("[name='line_name[]']");
    const unit = row.querySelector("[name='line_unit[]']");
    const meta = row.querySelector(".mr-line-meta");
    if (!opt || !opt.value) {
      row.dataset.cost = "0";
      if (meta) meta.textContent = "Custom item — not reserved from warehouse";
      return;
    }
    if (name && (!name.value || name.dataset.fromSku === "1")) {
      name.value = opt.dataset.name || "";
      name.dataset.fromSku = "1";
    }
    if (unit) unit.value = opt.dataset.unit || unit.value || "pc";
    row.dataset.cost = opt.dataset.cost || "0";
    if (meta) {
      meta.textContent = `${opt.dataset.avail || "0"} ${opt.dataset.unit || "pc"} available`;
    }
  }

  function recalc() {
    let total = 0;
    list.querySelectorAll(".mr-line").forEach((row) => {
      const qty = parseFloat(row.querySelector("[name='line_qty[]']")?.value || "0");
      const cost = parseFloat(row.dataset.cost || "0");
      total += (Number.isFinite(qty) ? qty : 0) * (Number.isFinite(cost) ? cost : 0);
    });
    if (estInput) estInput.value = total.toFixed(2);
    if (estLabel) {
      estLabel.textContent = `₱${total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }
  }

  function bindRow(row) {
    const sku = row.querySelector("[name='line_sku[]']");
    const name = row.querySelector("[name='line_name[]']");
    sku?.addEventListener("change", () => {
      if (name) name.dataset.fromSku = sku.value ? "1" : "";
      fillLine(row, sku.selectedOptions[0]);
      recalc();
    });
    name?.addEventListener("input", () => {
      name.dataset.fromSku = "";
    });
    row.querySelector("[name='line_qty[]']")?.addEventListener("input", recalc);
    row.querySelector("[data-remove-line]")?.addEventListener("click", () => {
      if (list.querySelectorAll(".mr-line").length < 2) return;
      row.remove();
      recalc();
    });
    fillLine(row, sku?.selectedOptions[0]);
  }

  list.querySelectorAll(".mr-line").forEach(bindRow);
  form.querySelector("[data-add-line]")?.addEventListener("click", () => {
    const node = tpl.content.firstElementChild.cloneNode(true);
    list.appendChild(node);
    bindRow(node);
    recalc();
  });
  typeSel?.addEventListener("change", () => {
    if (!hint) return;
    hint.textContent = typeSel.value === "purchase"
      ? "Purchase lines are not reserved. Warehouse will not deduct them."
      : "Stock requests reserve warehouse SKUs when approved, then deduct when issued.";
  });
  recalc();
}

bindMrForm();
