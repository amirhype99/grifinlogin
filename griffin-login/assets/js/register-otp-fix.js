/**
 * Griffin Login — adds the missing OTP/password switch to the SIGN-UP form.
 *
 * This never edits the existing login switch (data-gl-method) or
 * frontend.js. It builds its own register-only switch (data-gl-reg-method)
 * scoped to just the register view's wrapper, so it cannot affect the login
 * forms the way a shell-wide selector would.
 */
(function () {
    "use strict";

    var CFG = window.GriffinRegOtpFix || {};
    var MSG = CFG.messages || {};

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

    function status(root, text, isError, isSuccess) {
        var box = qs(".gl-status", root);
        if (!box) {
            return;
        }
        box.textContent = text || "";
        box.classList.toggle("is-error", !!isError);
        box.classList.toggle("is-success", !!isSuccess);
    }

    function buildOtpForm() {
        var form = document.createElement("form");
        form.className = "gl-form gl-form-otp gl-reg-otp-form";
        form.setAttribute("data-gl-form", "register-otp");
        form.setAttribute("novalidate", "");
        form.hidden = true;
        form.innerHTML =
            '<label class="gl-field">' +
                '<span class="gl-field-body">' +
                    '<span class="gl-label">شماره موبایل</span>' +
                    '<input type="tel" name="phone" autocomplete="tel" required placeholder="09121234567" />' +
                "</span>" +
            "</label>" +
            '<div class="gl-field gl-field-btn">' +
                '<button type="button" class="gl-send gl-submit-secondary">' + (MSG.sendCode || "ارسال کد تأیید") + "</button>" +
            "</div>" +
            '<label class="gl-field">' +
                '<span class="gl-field-body">' +
                    '<span class="gl-label">' + (MSG.code || "کد تأیید") + "</span>" +
                    '<input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required placeholder="------" />' +
                "</span>" +
            "</label>" +
            '<button class="gl-submit" type="submit"><span>' + (MSG.submit || "تأیید و ثبت‌نام") + "</span></button>";
        return form;
    }

    function buildSwitch() {
        var wrap = document.createElement("div");
        wrap.className = "gl-methods gl-reg-methods";
        wrap.setAttribute("role", "tablist");
        wrap.innerHTML =
            '<button type="button" class="gl-method is-active" data-gl-reg-method="password">رمز عبور</button>' +
            '<button type="button" class="gl-method" data-gl-reg-method="otp">کد پیامکی</button>';
        return wrap;
    }

    function wireOtpForm(root, otpForm) {
        var sendBtn = qs(".gl-send", otpForm);
        if (sendBtn) {
            sendBtn.addEventListener("click", function () {
                var phone = (qs('[name="phone"]', otpForm) || {}).value || "";
                sendBtn.disabled = true;
                status(root, MSG.sent || "در حال ارسال...");
                post("griffin_send_otp", { phone: phone }).then(function (res) {
                    if (res && res.success && res.data) {
                        status(root, res.data.message || MSG.sent, false, true);
                        var wait = parseInt(res.data.resend, 10) || 60;
                        var timer = window.setInterval(function () {
                            wait--;
                            sendBtn.textContent = (MSG.resend || "ارسال مجدد") + " (" + wait + ")";
                            if (wait <= 0) {
                                window.clearInterval(timer);
                                sendBtn.disabled = false;
                                sendBtn.textContent = MSG.sendCode || "ارسال کد تأیید";
                            }
                        }, 1000);
                    } else {
                        sendBtn.disabled = false;
                        status(root, (res && res.data && res.data.message) || MSG.error, true);
                    }
                }).catch(function () {
                    sendBtn.disabled = false;
                    status(root, MSG.error, true);
                });
            });
        }

        otpForm.addEventListener("submit", function (event) {
            event.preventDefault();
            var data = new FormData(otpForm);
            var btn = qs(".gl-submit", otpForm);
            if (btn) {
                btn.disabled = true;
            }
            post("griffin_verify_otp", {
                phone: data.get("phone") || "",
                code: data.get("code") || "",
                redirect_to: (qs('[name="redirect_to"]', root) || {}).value || ""
            }).then(function (res) {
                if (btn) {
                    btn.disabled = false;
                }
                if (res && res.success && res.data) {
                    window.location.href = res.data.redirect || (window.GriffinLogin && window.GriffinLogin.dashUrl) || "/";
                } else {
                    status(root, (res && res.data && res.data.message) || MSG.error, true);
                }
            }).catch(function () {
                if (btn) {
                    btn.disabled = false;
                }
                status(root, MSG.error, true);
            });
        });
    }

    function enhance(root) {
        if (root.hasAttribute("data-gl-regotp-done")) {
            return;
        }
        var view = qs('.gl-view[data-view="register"]', root);
        if (!view) {
            return;
        }
        var pwForm = qs('[data-gl-form="register"]', view);
        if (!pwForm) {
            return;
        }
        root.setAttribute("data-gl-regotp-done", "1");

        var otpForm = buildOtpForm();
        wireOtpForm(root, otpForm);

        if (CFG.hasOtp && CFG.hasPassword) {
            var sw = buildSwitch();
            pwForm.parentNode.insertBefore(sw, pwForm);
            pwForm.parentNode.insertBefore(otpForm, pwForm.nextSibling);
            qsa("[data-gl-reg-method]", sw).forEach(function (btn) {
                btn.addEventListener("click", function () {
                    var method = btn.getAttribute("data-gl-reg-method");
                    qsa("[data-gl-reg-method]", sw).forEach(function (item) {
                        item.classList.toggle("is-active", item === btn);
                    });
                    pwForm.hidden = "password" !== method;
                    otpForm.hidden = "otp" !== method;
                    status(root, "");
                });
            });
        } else if (CFG.hasOtp && !CFG.hasPassword) {
            pwForm.hidden = true;
            otpForm.hidden = false;
            pwForm.parentNode.insertBefore(otpForm, pwForm.nextSibling);
        }
    }

    function scan() {
        qsa('.griffin-login-shell[data-register="1"]').forEach(enhance);
    }

    if ("loading" === document.readyState) {
        document.addEventListener("DOMContentLoaded", scan);
    } else {
        scan();
    }

    // Popups and AJAX-swapped dashboard forms add the shell to the DOM later.
    new MutationObserver(function () {
        scan();
    }).observe(document.documentElement, { childList: true, subtree: true });
})();
