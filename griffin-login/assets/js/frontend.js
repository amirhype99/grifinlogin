/**
 * Griffin Login — اسکریپت فرم ورود، پاپ‌آپ، تشخیص تم دستگاه و اتصال دکمه‌های قالب.
 */
(function () {
    "use strict";

    var CFG = window.GriffinLogin || {};
    var MSG = CFG.messages || {};
    var STORE_KEY = "griffin-theme";
    var roots = [];

    /* ------------------------------------------------------------------
     * ابزارها
     * --------------------------------------------------------------- */
    function qs(sel, ctx) {
        return (ctx || document).querySelector(sel);
    }

    function qsa(sel, ctx) {
        return Array.prototype.slice.call((ctx || document).querySelectorAll(sel));
    }

    function post(action, data) {
        var body = new URLSearchParams();
        body.set("action", action);
        body.set("nonce", CFG.nonce || "");
        Object.keys(data || {}).forEach(function (key) {
            body.set(key, data[key]);
        });
        return fetch(CFG.ajaxUrl, {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
            body: body.toString()
        }).then(function (res) {
            return res.json().catch(function () {
                return { success: false, data: { message: MSG.error } };
            });
        });
    }

    function store(key, value) {
        try {
            if ("undefined" === typeof value) {
                return window.localStorage.getItem(key);
            }
            window.localStorage.setItem(key, value);
        } catch (e) {
            return null;
        }
        return value;
    }

    /* ------------------------------------------------------------------
     * تشخیص تم دستگاه کاربر
     * --------------------------------------------------------------- */
    function systemTheme() {
        return window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
    }

    function resolveTheme(root) {
        var forced = root.getAttribute("data-forced-theme") === "1";
        if (forced) {
            return "dark";
        }
        var policy = root.getAttribute("data-theme-policy") || "auto";
        if ("light" === policy || "dark" === policy) {
            return policy;
        }
        var saved = store(STORE_KEY);
        if (saved === "light" || saved === "dark") {
            return saved;
        }
        return systemTheme();
    }

    function paintTheme(root, theme) {
        root.setAttribute("data-theme", theme);
        if (document.body) {
            document.body.setAttribute("data-gl-theme", theme);
        }
        root.classList.toggle("gl-dark", "dark" === theme);
        root.classList.toggle("gl-light", "light" === theme);
        var toggle = qs(".gl-theme-btn", root);
        if (toggle) {
            toggle.setAttribute("aria-label", "dark" === theme ? "حالت روشن" : "حالت تیره");
            toggle.innerHTML = "dark" === theme
                ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.2 5.2l1.4 1.4M17.4 17.4l1.4 1.4M18.8 5.2l-1.4 1.4M6.6 17.4l-1.4 1.4"/></svg>'
                : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.5 14.3A8.5 8.5 0 0 1 9.7 3.5a8.5 8.5 0 1 0 10.8 10.8Z"/></svg>';
        }
    }

    function addThemeToggle(root) {
        var policy = root.getAttribute("data-theme-policy") || "auto";
        if (root.getAttribute("data-forced-theme") === "1") {
            return;
        }
        if ("auto" !== policy && "both" !== policy) {
            return;
        }
        var card = qs(".gl-card", root);
        if (!card || qs(".gl-theme-btn", card)) {
            return;
        }
        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "gl-theme-btn";
        btn.setAttribute("aria-label", "تغییر حالت روشن/تیره");
        btn.addEventListener("click", function () {
            var next = "dark" === root.getAttribute("data-theme") ? "light" : "dark";
            store(STORE_KEY, next);
            paintTheme(root, next);
        });
        card.appendChild(btn);
        paintTheme(root, resolveTheme(root));
    }

    function detectDevice(root) {
        var coarse = window.matchMedia && window.matchMedia("(pointer: coarse)").matches;
        var width = window.innerWidth;
        var device = width < 640 ? "mobile" : (width < 1024 ? "tablet" : "desktop");
        root.setAttribute("data-device", device);
        root.classList.toggle("gl-touch", !!coarse);
    }

    /* ------------------------------------------------------------------
     * تعویض نما (ورود / ثبت‌نام / بازیابی)
     * --------------------------------------------------------------- */
    function setView(root, view) {
        var views = qsa(".gl-view", root);
        var has = views.some(function (item) {
            return item.getAttribute("data-view") === view;
        });
        if (!has) {
            return;
        }
        views.forEach(function (item) {
            item.hidden = item.getAttribute("data-view") !== view;
        });
        qsa(".gl-tab", root).forEach(function (tab) {
            var active = tab.getAttribute("data-gl-view") === view;
            tab.classList.toggle("is-active", active);
            tab.setAttribute("aria-selected", active ? "true" : "false");
        });
        var subLogin = qs('[data-gl-sub="login"]', root);
        var subReg = qs('[data-gl-sub="register"]', root);
        if (subLogin && subReg) {
            subLogin.hidden = "login" !== view;
            subReg.hidden = "register" !== view;
        }
        var title = qs(".gl-title", root);
        if (title) {
            var regTitle = title.getAttribute("data-reg-title");
            var logTitle = title.getAttribute("data-log-title");
            if ("register" === view && regTitle) {
                title.textContent = regTitle;
            } else if (logTitle) {
                title.textContent = logTitle;
            }
        }
        status(root, "");
        var first = qs(".gl-view:not([hidden]) input", root);
        if (first && "desktop" !== root.getAttribute("data-device")) {
            first.focus({ preventScroll: true });
        }
    }

    function status(root, text, isError, isSuccess) {
        var box = qs(".gl-status", root);
        if (!box) {
            return;
        }
        box.textContent = text || "";
        box.classList.toggle("is-error", !!isError);
        box.classList.toggle("is-success", !!isSuccess);
    }

    function busy(form, on) {
        var btn = qs(".gl-submit", form);
        if (!btn) {
            return;
        }
        btn.classList.toggle("is-loading", !!on);
        btn.disabled = !!on;
        var label = qs("span", btn);
        if (on && label) {
            btn.setAttribute("data-label", label.textContent);
            label.textContent = MSG.working || "…";
        } else if (label && btn.getAttribute("data-label")) {
            label.textContent = btn.getAttribute("data-label");
        }
    }

    /* ------------------------------------------------------------------
     * قدرت رمز عبور
     * --------------------------------------------------------------- */
    var STRENGTH_LABELS = ["خیلی ضعیف", "ضعیف", "متوسط", "قوی", "خیلی قوی"];

    function scorePassword(value, user) {
        if (!value) {
            return 0;
        }
        var score = 0;
        var classes = 0;
        if (/[a-z]/.test(value)) { classes++; }
        if (/[A-Z]/.test(value)) { classes++; }
        if (/[0-9]/.test(value)) { classes++; }
        if (/[^A-Za-z0-9]/.test(value)) { classes++; }

        if (value.length >= 6) { score++; }
        if (value.length >= 10) { score++; }
        if (value.length >= 14) { score++; }
        if (classes >= 2) { score++; }
        if (classes >= 3) { score++; }
        if (classes >= 4) { score++; }

        /* تنوع کاراکترها */
        var unique = {};
        for (var i = 0; i < value.length; i++) { unique[value[i]] = 1; }
        if (Object.keys(unique).length >= value.length * 0.7) { score++; }

        /* تکرار پشت‌سرهم و توالی ساده */
        if (/(.)\1{2,}/.test(value)) { score -= 2; }
        if (/(012|123|234|345|456|567|678|789|abc|qwe|asd|zxc)/i.test(value)) { score -= 2; }

        /* شبیه بودن به نام کاربری */
        if (user && user.length >= 3 && value.toLowerCase().indexOf(user.toLowerCase()) !== -1) {
            score -= 2;
        }
        if (/^(password|admin|123456|qwerty|iloveyou)/i.test(value)) {
            score = 1;
        }

        if (score <= 1) { return 1; }
        if (score <= 3) { return 2; }
        if (score <= 5) { return 3; }
        if (score <= 6) { return 4; }
        return 5;
    }

    function paintStrength(box, score) {
        box.hidden = false;
        box.setAttribute("data-score", String(score));
        var bars = qsa("i", box);
        bars.forEach(function (bar, index) {
            bar.classList.toggle("is-on", index < score);
        });
        var label = qs(".gl-strength-label", box);
        if (label) {
            label.textContent = "قدرت رمز: " + (STRENGTH_LABELS[score - 1] || "—");
        }
    }

    function checkPolicy(input) {
        if (!input || "1" !== input.getAttribute("data-gl-policy")) {
            return "";
        }
        var value = input.value || "";
        var min = parseInt(input.getAttribute("data-gl-min"), 10) || 8;
        var userInput = input.form ? input.form.querySelector('[name="username"]') : null;
        var user = userInput ? userInput.value : "";

        if (value.length < min) {
            return "رمز عبور باید حداقل " + min + " کاراکتر باشد.";
        }
        if ("1" === input.getAttribute("data-gl-upper") && !/[A-Z]/.test(value)) {
            return "رمز عبور باید حداقل یک حرف بزرگ انگلیسی داشته باشد.";
        }
        if (!/[a-z]/.test(value)) {
            return "رمز عبور باید حداقل یک حرف کوچک انگلیسی داشته باشد.";
        }
        if ("1" === input.getAttribute("data-gl-number") && !/[0-9]/.test(value)) {
            return "رمز عبور باید حداقل یک عدد داشته باشد.";
        }
        if ("1" === input.getAttribute("data-gl-symbol") && !/[^A-Za-z0-9]/.test(value)) {
            return "رمز عبور باید حداقل یک کاراکتر ویژه داشته باشد.";
        }
        if (user && user.length >= 3 && value.toLowerCase().indexOf(user.toLowerCase()) !== -1) {
            return "رمز عبور نباید شبیه نام کاربری باشد.";
        }
        return "";
    }

    function bindStrength(root) {
        var input = qs('[data-gl-form="register"] [name="password"]', root);
        if (!input) {
            return;
        }
        var box = qs("[data-gl-strength]", root);
        var userInput = qs('[data-gl-form="register"] [name="username"]', root);

        function update() {
            var value = input.value || "";
            if (!value) {
                if (box) {
                    box.hidden = true;
                }
                return;
            }
            if (box) {
                paintStrength(box, scorePassword(value, userInput ? userInput.value : ""));
            }
        }

        input.addEventListener("input", update);
        if (userInput) {
            userInput.addEventListener("input", update);
        }
        update();
    }

    /* ------------------------------------------------------------------
     * فرم‌ها
     * --------------------------------------------------------------- */
    function bindForm(root) {
        var shell = root;

        qsa("[data-gl-view]", shell).forEach(function (btn) {
            btn.addEventListener("click", function (event) {
                event.preventDefault();
                setView(shell, btn.getAttribute("data-gl-view"));
            });
        });

        qsa("[data-gl-method]", shell).forEach(function (btn) {
            btn.addEventListener("click", function () {
                var method = btn.getAttribute("data-gl-method");
                qsa("[data-gl-method]", shell).forEach(function (item) {
                    item.classList.toggle("is-active", item === btn);
                });
                var pw = qs('[data-gl-form="password"]', shell);
                var otp = qs('[data-gl-form="otp"]', shell);
                if (pw) {
                    pw.hidden = "password" !== method;
                }
                if (otp) {
                    otp.hidden = "otp" !== method;
                }
                status(shell, "");
            });
        });

        qsa(".gl-eye", shell).forEach(function (eye) {
            eye.addEventListener("click", function () {
                var input = eye.parentNode.querySelector("input");
                if (!input) {
                    return;
                }
                input.type = "password" === input.type ? "text" : "password";
            });
        });

        var pwForm = qs('[data-gl-form="password"]', shell);
        if (pwForm) {
            pwForm.addEventListener("submit", function (event) {
                event.preventDefault();
                var data = new FormData(pwForm);
                if (!data.get("login") || !data.get("password")) {
                    status(shell, "شناسه و رمز عبور را وارد کنید.", true);
                    return;
                }
                busy(pwForm, true);
                status(shell, MSG.checking || "در حال بررسی…");
                post("griffin_login", {
                    login: data.get("login"),
                    password: data.get("password"),
                    remember: data.get("remember") ? "1" : "",
                    redirect_to: data.get("redirect_to") || ""
                }).then(function (res) {
                    busy(pwForm, false);
                    if (res && res.success && res.data) {
                        status(shell, res.data.message || "ورود موفق", false, true);
                        window.location.href = res.data.redirect || CFG.dashUrl || "/";
                    } else {
                        status(shell, (res && res.data && res.data.message) || MSG.error, true);
                    }
                }).catch(function () {
                    busy(pwForm, false);
                    status(shell, MSG.error, true);
                });
            });
        }

        var regForm = qs('[data-gl-form="register"]', shell);
        if (regForm) {
            var passInput = qs('[name="password"]', regForm);
            var confirmInput = qs('[name="password2"]', regForm);

            function policyError() {
                var message = checkPolicy(passInput);
                if (message) {
                    return message;
                }
                if (confirmInput && confirmInput.value !== passInput.value) {
                    return "رمز عبور و تکرار آن یکسان نیست.";
                }
                return "";
            }

            if (passInput) {
                passInput.addEventListener("blur", function () {
                    var message = policyError();
                    if (message && passInput.value) {
                        status(shell, message, true);
                    }
                });
            }

            regForm.addEventListener("submit", function (event) {
                event.preventDefault();
                var blocked = policyError();
                if (blocked) {
                    status(shell, blocked, true);
                    if (passInput) {
                        passInput.focus({ preventScroll: true });
                    }
                    return;
                }
                var data = new FormData(regForm);
                busy(regForm, true);
                status(shell, MSG.creating || "در حال ایجاد حساب…");
                post("griffin_register", {
                    name: data.get("name") || "",
                    username: data.get("username") || "",
                    email: data.get("email") || "",
                    phone: data.get("phone") || "",
                    gl_cc: data.get("gl_cc") || "",
                    country: data.get("country") || "",
                    national_id: data.get("national_id") || "",
                    password: data.get("password") || "",
                    password2: data.get("password2") || "",
                    terms: data.get("terms") ? "1" : "",
                    redirect_to: data.get("redirect_to") || ""
                }).then(function (res) {
                    busy(regForm, false);
                    if (res && res.success && res.data) {
                        status(shell, res.data.message || "حساب ساخته شد", false, true);
                        window.location.href = res.data.redirect || CFG.dashUrl || "/";
                    } else {
                        status(shell, (res && res.data && res.data.message) || MSG.error, true);
                    }
                }).catch(function () {
                    busy(regForm, false);
                    status(shell, MSG.error, true);
                });
            });
        }

        var lostForm = qs('[data-gl-form="lost"]', shell);
        if (lostForm) {
            lostForm.addEventListener("submit", function (event) {
                event.preventDefault();
                var data = new FormData(lostForm);
                busy(lostForm, true);
                post("griffin_lost_password", { account: data.get("account") || "" }).then(function (res) {
                    busy(lostForm, false);
                    if (res && res.success && res.data) {
                        status(shell, res.data.message, false, true);
                    } else {
                        status(shell, (res && res.data && res.data.message) || MSG.error, true);
                    }
                }).catch(function () {
                    busy(lostForm, false);
                    status(shell, MSG.error, true);
                });
            });
        }

        var otpForm = qs('[data-gl-form="otp"]', shell);
        if (otpForm) {
            var sendBtn = qs(".gl-send", otpForm);
            if (sendBtn) {
                sendBtn.addEventListener("click", function () {
                    var phone = (qs('[name="phone"]', otpForm) || {}).value || "";
                    sendBtn.disabled = true;
                    status(shell, MSG.sending || "در حال ارسال کد…");
                    post("griffin_send_otp", { phone: phone }).then(function (res) {
                        if (res && res.success && res.data) {
                            status(shell, res.data.message || MSG.sent, false, true);
                            var wait = parseInt(res.data.resend, 10) || 60;
                            var timer = window.setInterval(function () {
                                wait--;
                                sendBtn.textContent = "ارسال مجدد (" + wait + ")";
                                if (wait <= 0) {
                                    window.clearInterval(timer);
                                    sendBtn.disabled = false;
                                    sendBtn.textContent = "ارسال کد تأیید";
                                }
                            }, 1000);
                        } else {
                            sendBtn.disabled = false;
                            status(shell, (res && res.data && res.data.message) || MSG.error, true);
                        }
                    }).catch(function () {
                        sendBtn.disabled = false;
                        status(shell, MSG.error, true);
                    });
                });
            }
            otpForm.addEventListener("submit", function (event) {
                event.preventDefault();
                var data = new FormData(otpForm);
                busy(otpForm, true);
                post("griffin_verify_otp", {
                    phone: data.get("phone") || "",
                    code: data.get("code") || "",
                    redirect_to: data.get("redirect_to") || ""
                }).then(function (res) {
                    busy(otpForm, false);
                    if (res && res.success && res.data) {
                        window.location.href = res.data.redirect || CFG.dashUrl || "/";
                    } else {
                        status(shell, (res && res.data && res.data.message) || MSG.error, true);
                    }
                }).catch(function () {
                    busy(otpForm, false);
                    status(shell, MSG.error, true);
                });
            });
        }
    }

    /* ------------------------------------------------------------------
     * پاپ‌آپ
     * --------------------------------------------------------------- */
    function modal() {
        return document.getElementById("griffin-login-modal");
    }

    /* فونت فرم فقط وقتی لازم می‌شود که فرم واقعاً دیده شود.
       درخواست فونت گوگل روی بسیاری از هاست‌های ایران کند یا مسدود است و
       بارگذاری آن در همه صفحات، رندر سایت را متوقف می‌کرد. */
    var fontLoaded = false;
    function ensureFont() {
        if (fontLoaded || !CFG.fontUrl) {
            return;
        }
        fontLoaded = true;
        var link = document.createElement("link");
        link.rel = "stylesheet";
        link.href = CFG.fontUrl;
        link.media = "all";
        document.head.appendChild(link);
    }

    function openModal() {
        var box = modal();
        if (!box) {
            if (CFG.loginUrl) {
                window.location.href = CFG.loginUrl;
            }
            return false;
        }
        ensureFont();
        box.hidden = false;
        box.removeAttribute("aria-hidden");
        document.body.classList.add("griffin-modal-open");
        var input = qs("input:not([type=hidden])", box);
        if (input) {
            window.setTimeout(function () {
                input.focus({ preventScroll: true });
            }, 60);
        }
        return true;
    }

    function closeModal() {
        var box = modal();
        if (!box) {
            return;
        }
        box.hidden = true;
        box.setAttribute("aria-hidden", "true");
        document.body.classList.remove("griffin-modal-open");
    }

    function bindModal() {
        document.addEventListener("click", function (event) {
            var opener = event.target.closest ? event.target.closest("[data-gl-open]") : null;
            if (opener) {
                if ("popup" === (CFG.linkMode || "popup") && modal()) {
                    event.preventDefault();
                    openModal();
                }
                return;
            }
            var closer = event.target.closest ? event.target.closest("[data-gl-close]") : null;
            if (closer) {
                event.preventDefault();
                closeModal();
            }
        });
        document.addEventListener("keydown", function (event) {
            if ("Escape" === event.key) {
                closeModal();
            }
        });
    }

    /* ------------------------------------------------------------------
     * اتصال خودکار دکمه‌های ورود قالب
     * --------------------------------------------------------------- */
    var LOGIN_TEXT = /(^|[\s\-_>»])(ورود|ثبت[\u200c\s]?نام|ثبت‌نام|عضویت|حساب\s*کاربری|حساب\s*من|ناحیه\s*کاربری|پنل\s*کاربری|پروفایل|ورود\s*\/\s*ثبت|login|log[\s-]?in|sign[\s-]?in|sign[\s-]?up|signup|register|my\s*account|account)([\s\-_<«\/]|$)/i;
    var SKIP_TEXT = /(خروج|logout|log-out|recover|بازیابی|فراموشی|lostpassword|resetpass|سبد خرید|cart|checkout|تسویه|پرداخت|مقایسه|compare)/i;
    var LOGIN_HREF = /(wp-login\.php|wp-register\.php|\/(login|signin|sign-in|signup|sign-up|register|otp|auth|account|my-account|myaccount|dashboard|panel|member|profile)([-_]?[0-9]{1,4})?(\/|$|\?)|action=(login|register))/i;
    var LOGIN_ATTR = /(login|signin|sign-in|signup|sign-up|register|account|user|profile|auth)/i;
    var SKIP_ATTR = /(logout|sign-?out|cart|checkout|wishlist|compare|search|lostpass|resetpass)/i;

    function isOurLink(el) {
        if (el.closest(".griffin-login-shell, .griffin-modal, .grd-app, #wpadminbar, .admin-bar, #wpadminbar *")) {
            return true;
        }
        var href = el.getAttribute("href") || "";
        if (CFG.loginUrl && href.indexOf(CFG.loginUrl) === 0) {
            return true;
        }
        if (CFG.dashUrl && href.indexOf(CFG.dashUrl) === 0) {
            return true;
        }
        return false;
    }

    function elText(el) {
        var parts = [
            el.textContent || "",
            el.getAttribute("aria-label") || "",
            el.getAttribute("title") || "",
            el.getAttribute("data-title") || "",
            el.getAttribute("data-tooltip") || "",
            el.tagName === "INPUT" ? (el.getAttribute("value") || "") : ""
        ];
        return parts.join(" ").replace(/\s+/g, " ").trim();
    }

    function attrTokens(el) {
        var cls = typeof el.className === "string" ? el.className : (el.getAttribute("class") || "");
        return (cls + " " + (el.id || "")).trim();
    }

    function looksLikeLogin(el) {
        var tag = el.tagName;
        if ("A" !== tag && "BUTTON" !== tag && "LI" !== tag && "SPAN" !== tag && "DIV" !== tag) {
            return false;
        }
        var href = (el.getAttribute("href") || el.getAttribute("data-href") || el.getAttribute("data-url") || "").toLowerCase();
        var text = elText(el);
        var tokens = attrTokens(el);
        var dataToggle = el.getAttribute("data-toggle") || el.getAttribute("data-bs-toggle") || el.getAttribute("data-target") || "";

        if (el.hasAttribute("data-griffin-login")) {
            return true;
        }
        if (el.classList.contains("griffin-popup-trigger")) {
            return true;
        }

        /* لینک خروج/سبد خرید/جست‌وجو هرگز دست‌کاری نمی‌شود. */
        if (SKIP_TEXT.test(text) || SKIP_TEXT.test(href) || SKIP_ATTR.test(href)) {
            return false;
        }
        /* داخل فرم‌های دیگر فقط لینک‌های قطعی ورود پذیرفته می‌شوند (دکمهٔ submit جست‌وجو/خبرنامه نه). */
        if (el.closest("form") && !el.closest(".griffin-login-shell")) {
            if ("A" !== tag || !LOGIN_HREF.test(href)) {
                return false;
            }
        }
        if (/^(submit|reset)$/i.test(el.getAttribute("type") || "")) {
            return false;
        }

        /* مسیرهایی که قطعاً صفحه ورود یا حساب‌اند — شامل login-2، my-account-2 و نام‌های مشابه قالب‌ها. */
        if (LOGIN_HREF.test(href)) {
            return true;
        }

        /* کلاس/شناسه‌هایی مثل login-link، header-account، btn-signin. */
        if (LOGIN_ATTR.test(tokens) && /(login|signin|signup|register|account)/i.test(tokens)) {
            if (!SKIP_ATTR.test(tokens)) {
                return true;
            }
        }

        /* مودال‌های بوت‌استرپ/المنتور که نامشان login است. */
        if (dataToggle && /login|signin|register|account/i.test(dataToggle)) {
            return true;
        }
        if (el.hasAttribute("data-elementor-open-lightbox") && /login|signin|register|ورود|ثبت/i.test(text)) {
            return true;
        }

        /* متن دکمه/لینک — شامل آیتم‌های منوی پایین موبایل با href="#" یا بدون href.
           برای DIV/SPAN سخت‌گیرانه‌تر هستیم: فقط داخل منو/نوار پایین یا با کلاس/شناسهٔ
           مرتبط با ورود، تا عنوان صفحات مثل «ورود به حساب» گروگان نشود. */
        if (LOGIN_TEXT.test(text) && text.length < 60) {
            if ("A" === tag || "BUTTON" === tag || "LI" === tag) {
                return true;
            }
            if (LOGIN_ATTR.test(tokens) && !SKIP_ATTR.test(tokens)) {
                return true;
            }
            if (el.closest('nav, menu, footer, header, .menu, [class*="bottom"], [class*="mobile"], [class*="nav"]')) {
                return true;
            }
        }

        return false;
    }

    function wireLink(el) {
        if (el.hasAttribute("data-gl-bound") || isOurLink(el)) {
            return;
        }
        el.setAttribute("data-gl-bound", "1");
        var mode = CFG.linkMode || "popup";
        var href = el.getAttribute("href");
        if (el.tagName === "A" && href && "popup" !== mode && CFG.loginUrl) {
            el.setAttribute("href", CFG.loginUrl);
        }
        /* فعال‌سازی مستقل از جاوااسکریپت قالب:
           خیلی از منوهای پایین موبایل با JS روی کلیک preventDefault می‌کنند یا
           href="#" می‌گذارند؛ پس فقط عوض‌کردن href کافی نیست. شنونده در فاز
           گرفتن (capture) ثبت می‌شود تا همیشه قبل از هندلر قالب اجرا شود و
           کاربر مهمان را به صفحهٔ ورود / پاپ‌آپ برساند. */
        function activate(event) {
            if (event) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
            if ("popup" === mode && modal()) {
                openModal();
                return;
            }
            if (CFG.loginUrl) {
                window.location.href = CFG.loginUrl;
            }
        }
        el.addEventListener("click", activate, true);
    }

    function scanLinks(root) {
        if (!CFG.detect || CFG.loggedIn) {
            return;
        }
        var scope = root || document;
        var nodes = [];
        try {
            /* منوهای پایین موبایل: کلاس‌های mobile-nav / bottom-nav / mnav / fixedbar
               و عناصر data-href که قالب‌ها به‌جای href واقعی استفاده می‌کنند. */
            nodes = qsa('a, button, li, [data-griffin-login], [data-href], [class*="login"], [class*="signin"], [class*="signup"], [class*="account"], [class*="mobile-nav"], [class*="bottom-nav"], [class*="mnav"], [class*="fixedbar"]', scope);
        } catch (e) {
            return;
        }
        if (nodes.length > 400) {
            nodes = nodes.slice(0, 400);
        }
        nodes.forEach(function (el) {
            if ("true" === el.getAttribute("data-gl-noscan") || el.closest("[data-gl-noscan]")) {
                return;
            }
            if (looksLikeLogin(el)) {
                wireLink(el);
            }
        });
        if (CFG.selectors) {
            try {
                qsa(CFG.selectors, scope).forEach(function (el) {
                    wireLink(el);
                });
            } catch (e) {
                /* سلکتور نامعتبر */
            }
        }
    }

    function watchLinks() {
        if (!CFG.detect) {
            return;
        }
        scanLinks(document);
        var timer = null;
        var pending = [];
        var observer = new MutationObserver(function (records) {
            /* فقط زیردرخت‌های تازه اسکن می‌شوند؛ اسکن کل صفحه در هر تغییر DOM
               روی صفحات اسلایدری و فروشگاه‌ها بیهوده پردازنده مصرف می‌کرد. */
            var added = false;
            records.forEach(function (record) {
                if (!record.addedNodes || !record.addedNodes.length) {
                    return;
                }
                for (var i = 0; i < record.addedNodes.length; i++) {
                    var node = record.addedNodes[i];
                    if (node.nodeType === 1) {
                        pending.push(node);
                        added = true;
                    }
                }
            });
            if (!added) {
                return;
            }
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                var batch = pending;
                pending = [];
                if (batch.length > 80) {
                    scanLinks(document);
                    return;
                }
                batch.forEach(function (node) {
                    if (node.isConnected === false || !node.querySelectorAll) {
                        return;
                    }
                    if (node.matches && node.matches("a[href], button")) {
                        if (!node.closest("[data-gl-noscan]") && looksLikeLogin(node)) {
                            wireLink(node);
                        }
                    }
                    scanLinks(node);
                });
            }, 220);
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    /* ------------------------------------------------------------------
     * علاقه‌مندی
     * --------------------------------------------------------------- */
    function bindWishlist() {
        document.addEventListener("click", function (event) {
            var btn = event.target.closest ? event.target.closest("[data-gl-wish]") : null;
            if (!btn) {
                return;
            }
            event.preventDefault();
            var product = btn.getAttribute("data-gl-wish");
            post("griffin_wishlist", { product: product, page: window.location.href }).then(function (res) {
                if (res && res.success && res.data) {
                    btn.setAttribute("aria-pressed", res.data.added ? "true" : "false");
                    var svg = qs("svg", btn);
                    if (svg) {
                        svg.setAttribute("fill", res.data.added ? "currentColor" : "none");
                    }
                } else if (res && res.data && res.data.redirect) {
                    window.location.href = res.data.redirect;
                }
            });
        });
    }

    /* ------------------------------------------------------------------
     * راه‌اندازی
     * --------------------------------------------------------------- */
    function init() {
        roots = qsa("[data-gl-root]");
        roots.forEach(function (root) {
            if (!root.closest(".griffin-modal")) {
                ensureFont();
            }
            paintTheme(root, resolveTheme(root));
            detectDevice(root);
            addThemeToggle(root);
            bindForm(root);
            bindStrength(root);
        });

        if (window.matchMedia) {
            var media = window.matchMedia("(prefers-color-scheme: dark)");
            var handler = function () {
                roots.forEach(function (root) {
                    if (!store(STORE_KEY) && root.getAttribute("data-forced-theme") !== "1") {
                        paintTheme(root, resolveTheme(root));
                    }
                });
            };
            if (media.addEventListener) {
                media.addEventListener("change", handler);
            } else if (media.addListener) {
                media.addListener(handler);
            }
        }

        bindModal();
        bindWishlist();
        watchLinks();

        window.addEventListener("resize", function () {
            roots.forEach(detectDevice);
        });
    }

    if ("loading" === document.readyState) {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
}());