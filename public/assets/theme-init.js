(function () {
  try {
    var pref = localStorage.getItem("td_theme") || "system";
    var isDark = pref === "dark" || (pref === "system" && window.matchMedia("(prefers-color-scheme: dark)").matches);
    document.documentElement.classList.toggle("dark", isDark);
    document.documentElement.setAttribute("data-theme-pref", pref);
    var metaTheme = document.querySelector('meta[name="theme-color"]');
    if (metaTheme) {
      metaTheme.setAttribute("content", isDark ? "#0B1120" : "#F5F1E8");
    }
  } catch (e) {}
})();
