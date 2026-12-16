document.addEventListener("DOMContentLoaded", function () {
  const search = document.getElementById("tableSearch");
  if (search) {
    search.addEventListener("input", function () {
      const q = this.value.toLocaleLowerCase("id");
      document.querySelectorAll(".searchable-table tbody tr").forEach(function (row) {
        row.hidden = !row.innerText.toLocaleLowerCase("id").includes(q);
      });
    });
  }
  document.querySelectorAll(".edit-btn").forEach(function (btn) {
    btn.addEventListener("click", function () {
      const modal = document.querySelector(this.getAttribute("data-bs-target"));
      if (!modal) return;
      Object.keys(this.dataset).forEach(function (key) {
        const input = modal.querySelector("#edit-" + key);
        if (input) input.value = this.dataset[key];
      }, this);
    });
  });

  const menu = document.querySelector(".menu-toggle");
  const sidebar = document.querySelector(".sidebar");
  const backdrop = document.querySelector(".sidebar-backdrop");
  const closeButton = document.querySelector(".sidebar-close");
  function setMenuOpen(open) {
    if (!menu || !sidebar || !backdrop) return;
    sidebar.classList.toggle("is-open", open);
    backdrop.classList.toggle("is-visible", open);
    document.body.classList.toggle("menu-open", open);
    menu.setAttribute("aria-expanded", open ? "true" : "false");
  }
  if (menu) menu.addEventListener("click", function () { setMenuOpen(true); });
  if (closeButton) closeButton.addEventListener("click", function () { setMenuOpen(false); });
  if (backdrop) backdrop.addEventListener("click", function () { setMenuOpen(false); });
  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") setMenuOpen(false);
  });
});