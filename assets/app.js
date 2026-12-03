const menuButton = document.querySelector(".menu-toggle");
menuButton?.addEventListener("click", () => {
  const sidebar = document.getElementById("sidebar");
  const open = sidebar.classList.toggle("is-open");
  menuButton.setAttribute("aria-expanded", String(open));
  if (open) sidebar.querySelector("nav a")?.focus();
});

for (const list of document.querySelectorAll("[data-list]")) {
  const search = list.querySelector("[data-filter]");
  const type = list.querySelector("[data-type-filter]");
  const rows = [...list.querySelectorAll("[data-row]")];
  const empty = list.querySelector("[data-empty]");
  function applyFilters() {
    const query = search.value.trim().toLowerCase();
    for (const row of rows) {
      const matchesQuery = row.dataset.search.toLowerCase().includes(query);
      const matchesType = !type?.value || row.dataset.type === type.value;
      row.hidden = !matchesQuery || !matchesType;
    }
    empty.hidden = rows.some((row) => !row.hidden);
  }
  search.addEventListener("input", applyFilters);
  type?.addEventListener("change", applyFilters);
  applyFilters();
}

for (const button of document.querySelectorAll("[data-open]")) {
  button.addEventListener("click", () => {
    const dialog = document.getElementById(button.dataset.open);
    const form = dialog.querySelector("form");
    form.reset();
    form.elements.namedItem("id").value = button.dataset.itemId || "0";
    const title = dialog.querySelector("[data-default]");
    const nameField = form.elements.namedItem("name");
    if (nameField) {
      nameField.value = button.dataset.name || "";
      form.elements.namedItem("type").value = button.dataset.type || "";
      form.elements.namedItem("count").value = button.dataset.count || "";
      title.textContent = button.dataset.itemId
        ? "Edit inventory record"
        : title.dataset.default;
    }
    const removeName = dialog.querySelector("[data-remove-name]");
    if (removeName) removeName.textContent = button.dataset.name;
    dialog.showModal();
  });
}

for (const button of document.querySelectorAll("[data-close]")) {
  button.addEventListener("click", () => button.closest("dialog").close());
}
document.querySelector("[data-auto-open]")?.showModal();