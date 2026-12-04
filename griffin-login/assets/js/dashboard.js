/**
 * Griffin Login — اسکریپت داشبورد
 */
(function () {
    "use strict";

    var side = document.getElementById("grd-side");
    var scrim = document.getElementById("grd-scrim");
    var burger = document.getElementById("grd-burger");
    var closer = document.getElementById("grd-side-close");

    function openSide() {
        if (!side) {
            return;
        }
        side.classList.add("is-open");
        document.body.classList.add("grd-drawer-open");
        if (scrim) {
            scrim.hidden = false;
            scrim.classList.add("is-open");
        }
        if (burger) {
            burger.setAttribute("aria-expanded", "true");
        }
    }

    function closeSide() {
        if (!side) {
            return;
        }
        side.classList.remove("is-open");
        document.body.classList.remove("grd-drawer-open");
        if (scrim) {
            scrim.classList.remove("is-open");
            window.setTimeout(function () {
                if (!side.classList.contains("is-open")) {
                    scrim.hidden = true;
                }
            }, 220);
        }
        if (burger) {
            burger.setAttribute("aria-expanded", "false");
        }
    }

    if (burger) {
        burger.addEventListener("click", function () {
            if (side && side.classList.contains("is-open")) {
                closeSide();
            } else {
                openSide();
            }
        });
    }

    if (closer) {
        closer.addEventListener("click", closeSide);
    }

    if (scrim) {
        scrim.addEventListener("click", closeSide);
    }

    /* در موبایل با انتخاب هر آیتم منو، کشو بسته می‌شود. */
    if (side) {
        side.addEventListener("click", function (event) {
            var link = event.target.closest ? event.target.closest(".grd-nav-item") : null;
            if (link && window.matchMedia("(max-width: 960px)").matches) {
                closeSide();
            }
        });
    }

    document.addEventListener("keydown", function (event) {
        if ("Escape" === event.key) {
            closeSide();
        }
    });

    var mq = window.matchMedia("(max-width: 960px)");
    var onMQ = function () {
        if (!mq.matches) {
            closeSide();
        }
    };
    if (mq.addEventListener) {
        mq.addEventListener("change", onMQ);
    } else if (mq.addListener) {
        mq.addListener(onMQ);
    }

    /* کپی کد تخفیف */
    document.addEventListener("click", function (event) {
        var btn = event.target.closest ? event.target.closest("[data-gl-copy]") : null;
        if (!btn) {
            return;
        }
        var code = btn.getAttribute("data-gl-copy");
        var label = btn.querySelector("span");
        var done = function () {
            if (label) {
                var old = label.textContent;
                label.textContent = "کپی شد";
                window.setTimeout(function () {
                    label.textContent = old;
                }, 1600);
            }
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(done).catch(function () {
                fallbackCopy(code, done);
            });
        } else {
            fallbackCopy(code, done);
        }
    });

    function fallbackCopy(text, done) {
        var area = document.createElement("textarea");
        area.value = text;
        area.setAttribute("readonly", "");
        area.style.position = "fixed";
        area.style.opacity = "0";
        document.body.appendChild(area);
        area.select();
        try {
            document.execCommand("copy");
            done();
        } catch (e) {
            /* نادیده */
        }
        document.body.removeChild(area);
    }

    /* بستن خودکار پیام‌ها پس از چند ثانیه */
    window.setTimeout(function () {
        var notice = document.querySelector(".grd-notice.is-ok");
        if (notice) {
            notice.style.transition = "opacity .4s ease";
            notice.style.opacity = "0.55";
        }
    }, 6000);
}());