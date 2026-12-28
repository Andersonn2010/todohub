document.querySelectorAll("[data-password-toggle]").forEach((button) => {
    const input = document.getElementById(button.getAttribute("aria-controls"));
    if (!input) return;

    const label = input.id === "confirm_password" ? "confirm password" : "password";
    button.setAttribute("aria-label", `Show ${label}`);
    button.addEventListener("click", () => {
        const showing = input.type === "password";
        input.type = showing ? "text" : "password";
        button.classList.toggle("is-visible", showing);
        button.setAttribute("aria-pressed", String(showing));
        button.setAttribute("aria-label", `${showing ? "Hide" : "Show"} ${label}`);
    });
});