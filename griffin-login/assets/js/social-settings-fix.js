(function () {
    "use strict";

    function activate(key) {
        var tabs = document.querySelectorAll("[data-gl-social-tab]");
        var panes = document.querySelectorAll("[data-gl-social-pane]");
        var found = false;

        panes.forEach(function (pane) {
            var active = pane.getAttribute("data-gl-social-pane") === key;
            pane.hidden = !active;
            if (active) { found = true; }
        });

        if (!found && panes.length) {
            key = panes[0].getAttribute("data-gl-social-pane");
            panes[0].hidden = false;
        }

        tabs.forEach(function (tab) {
            var active = tab.getAttribute("data-gl-social-tab") === key;
            tab.classList.toggle("is-active", active);
            tab.setAttribute("aria-selected", active ? "true" : "false");
        });

        try { window.sessionStorage.setItem("griffinSocialProvider", key); } catch (ignore) {}
    }

    document.addEventListener("click", function (event) {
        var tab = event.target.closest("[data-gl-social-tab]");
        if (tab) {
            event.preventDefault();
            activate(tab.getAttribute("data-gl-social-tab"));
            return;
        }

        var copy = event.target.closest("[data-gl-copy]");
        if (!copy) { return; }
        event.preventDefault();
        var text = copy.getAttribute("data-gl-copy") || "";
        var done = function () {
            var old = copy.textContent;
            copy.textContent = "کپی شد";
            window.setTimeout(function () { copy.textContent = old; }, 1400);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done);
        } else {
            var area = document.createElement("textarea");
            area.value = text;
            document.body.appendChild(area);
            area.select();
            document.execCommand("copy");
            area.remove();
            done();
        }
    });

    document.addEventListener("DOMContentLoaded", function () {
        var key = "google";
        try { key = window.sessionStorage.getItem("griffinSocialProvider") || key; } catch (ignore) {}
        activate(key);
    });
}());
