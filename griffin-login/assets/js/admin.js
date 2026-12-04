/**
 * Griffin Login — اسکریپت پیشخوان
 */
(function ($) {
    "use strict";

    $(function () {
        if ($.fn.wpColorPicker) {
            $(".griffin-color").wpColorPicker();
        }

        $(document).on("change", ".griffin-tpl input[type=radio]", function () {
            $(".griffin-tpl").removeClass("is-active");
            $(this).closest(".griffin-tpl").addClass("is-active");
            var field = $(this).closest(".griffin-card").next("form").find("#griffin-form_style");
            if (field.length) {
                field.val($(this).val());
            }
        });

        $(".griffin-copy").on("click", function () {
            var text = $(this).text();
            var node = this;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text);
            } else {
                var area = document.createElement("textarea");
                area.value = text;
                document.body.appendChild(area);
                area.select();
                document.execCommand("copy");
                document.body.removeChild(area);
            }
            $(node).addClass("is-copied");
            window.setTimeout(function () {
                $(node).removeClass("is-copied");
            }, 1500);
        });

        /* پنل موبایل: باز و بسته کردن کشوی سایدبار */
        var $panel = $(".griffin-panel");
        if ($panel.length) {
            var $scrim = $('<div class="griffin-scrim"></div>').appendTo($panel);
            var closeDrawer = function () {
                $panel.removeClass("is-open");
                $(".griffin-burger").attr("aria-expanded", "false");
            };
            $(".griffin-burger").on("click", function (event) {
                event.preventDefault();
                var open = $panel.toggleClass("is-open").hasClass("is-open");
                $(this).attr("aria-expanded", open ? "true" : "false");
            });
            $scrim.on("click", closeDrawer);
            $(".griffin-nav-item").on("click", closeDrawer);
            $(document).on("keydown", function (event) {
                if (27 === event.keyCode && $panel.hasClass("is-open")) {
                    closeDrawer();
                }
            });
        }
    });
}(jQuery));

/* =====================================================================
 * 1.3.4.4-beta — سازندهٔ فیلدها، رادیوهای روش ورود و شبکهٔ شبکه‌های اجتماعی
 * ================================================================== */
(function ($) {
    "use strict";

    var STORE = "x";
    var PRESETS = null;
    var dragEl = null;

    /* ---------- ساخت یک ردیف ---------- */

    function esc(value) {
        return $("<div>").text(value == null ? "" : String(value)).html();
    }

    function rowTemplate(key, type, label, placeholder, width, custom) {
        var html = '' +
            '<div class="griffin-brow" data-gl-brow draggable="true"' +
            ' data-key="' + esc(key) + '" data-type="' + esc(type) + '"' +
            ' data-custom="' + (custom ? "1" : "0") + '">' +
            '<span class="griffin-bgrip" title="\u06a9\u0634\u06cc\u062f\u0646 \u0628\u0631\u0627\u06cc \u062c\u0627\u0628\u0647\u200c\u062c\u0627\u06cc\u06cc" aria-hidden="true">\u28ff</span>' +
            '<input class="griffin-blabel" type="text" data-gl-blabel value="' + esc(label) + '" placeholder="\u0628\u0631\u0686\u0633\u0628 \u0641\u06cc\u0644\u062f" />' +
            '<input class="griffin-bph" type="text" data-gl-bph value="' + esc(placeholder) + '" placeholder="\u0645\u062a\u0646 \u062f\u0627\u062e\u0644 \u0641\u06cc\u0644\u062f" />' +
            '<label class="griffin-bchk"><input type="checkbox" data-gl-breq value="1" /><span class="griffin-bstat">\u0627\u062e\u062a\u06cc\u0627\u0631\u06cc</span></label>' +
            '<button type="button" class="griffin-bdel" data-gl-bdel title="\u062d\u0630\u0641 \u0641\u06cc\u0644\u062f" aria-label="\u062d\u0630\u0641">\u2715</button>' +
            '<input type="hidden" data-gl-bwidth value="' + esc(width || "full") + '" />';

        if (custom) {
            var types = [
                ["text", "\u0645\u062a\u0646"], ["email", "\u0627\u06cc\u0645\u06cc\u0644"],
                ["tel", "\u062a\u0644\u0641\u0646"], ["number", "\u0639\u062f\u062f"],
                ["textarea", "\u0686\u0646\u062f\u062e\u0637\u06cc"], ["select", "\u0627\u0646\u062a\u062e\u0627\u0628\u06cc"],
                ["checkbox", "\u0686\u06a9\u200c\u0628\u0627\u06a9\u0633"], ["jalali", "\u062a\u0627\u0631\u06cc\u062e \u0634\u0645\u0633\u06cc"]
            ];
            html += '<div class="griffin-bextra"><select data-gl-bctype>';
            types.forEach(function (t) {
                html += '<option value="' + t[0] + '"' + (t[0] === type ? " selected" : "") + ">" + t[1] + "</option>";
            });
            html += '</select><input class="griffin-bopts" type="text" data-gl-bopts value="" placeholder="\u06af\u0632\u06cc\u0646\u0647\u200c\u0647\u0627 (\u0647\u0631 \u062e\u0637 \u06cc\u06a9\u06cc)" /></div>';
        }

        return html + "</div>";
    }

    /* ---------- سریال‌سازی به ورودی‌های پنهان ---------- */

    function serialize() {
        var cfg = {};
        var custom = [];
        var map = { login: "login_fields", register: "register_fields" };

        $("[data-gl-blist]").each(function () {
            var form = String($(this).data("gl-blist"));
            var keys = [];

            $(this).find("[data-gl-brow]").each(function () {
                var $r = $(this);
                var key = String($r.data("key") || "");
                if (!key) { return; }
                keys.push(key);

                var isCustom = "1" === String($r.data("custom"));
                var label = $r.find("[data-gl-blabel]").val() || "";
                var ph = $r.find("[data-gl-bph]").val() || "";
                var req = $r.find("[data-gl-breq]").is(":checked") ? 1 : 0;
                var width = $r.find("[data-gl-bwidth]").val() || "full";

                cfg[key] = { label: label, placeholder: ph, required: req, width: width };

                if (isCustom) {
                    custom.push({
                        key: key,
                        type: $r.find("[data-gl-bctype]").val() || $r.data("type") || "text",
                        label: label,
                        placeholder: ph,
                        required: req,
                        width: width,
                        options: $r.find("[data-gl-bopts]").val() || "",
                        forms: [form]
                    });
                }
            });

            var field = map[form] || (form + "_fields");
            $('[data-gl-bstore="' + field + '"]').val(keys.join(","));
        });

        $('[data-gl-bstore="field_config"]').val(JSON.stringify(cfg));
        $('[data-gl-bstore="custom_fields"]').val(JSON.stringify(custom));
    }

    /* ---------- تب ورود / ثبت‌نام ---------- */

    $(document).on("click", "[data-gl-btab]", function () {
        var tab = String($(this).data("gl-btab"));
        $("[data-gl-btab]").removeClass("is-active");
        $(this).addClass("is-active");
        $("[data-gl-bpane]").removeClass("is-active")
            .filter('[data-gl-bpane="' + tab + '"]').addClass("is-active");
    });

    function paneOf(el) {
        return String($(el).closest("[data-gl-bpane]").data("gl-bpane"));
    }

    function listOf(pane) {
        return $('[data-gl-blist="' + pane + '"]');
    }

    /* ---------- افزودن فیلد ---------- */

    $(document).on("click", "[data-gl-badd]", function (event) {
        event.preventDefault();
        var $pane = $(this).closest("[data-gl-bpane]");
        var pane = String($pane.data("gl-bpane"));
        var $sel = $pane.find("[data-gl-bavail]");
        var key = $sel.val() || "";
        var type = $pane.find("[data-gl-bnewtype]").val() || "text";

        if (key) {
            var label = $sel.find("option:selected").text();
            var exists = listOf(pane).find('[data-key="' + key + '"]').length > 0;
            if (!exists) {
                listOf(pane).append(rowTemplate(key, type, label, label, "full", false));
                $sel.find('option[value="' + key + '"]').remove();
            }
            $sel.val("");
        } else {
            /* بدون انتخاب فیلد → یک فیلد دلخواه با نوع انتخاب‌شده */
            var ckey = "cf_" + Date.now().toString(36);
            listOf(pane).append(rowTemplate(
                ckey, type, "\u0641\u06cc\u0644\u062f \u062c\u062f\u06cc\u062f", "", "full", true
            ));
        }
        serialize();
    });

    /* فیلد دلخواه با دکمهٔ جداگانه */
    $(document).on("click", "[data-gl-bcustom]", function (event) {
        event.preventDefault();
        var pane = paneOf(this);
        var ckey = "cf_" + Date.now().toString(36);
        listOf(pane).append(rowTemplate(
            ckey, "text", "\u0641\u06cc\u0644\u062f \u062c\u062f\u06cc\u062f", "", "full", true
        ));
        serialize();
    });

    /* ---------- حذف فیلد ---------- */

    $(document).on("click", "[data-gl-bdel]", function (event) {
        event.preventDefault();
        var $row = $(this).closest("[data-gl-brow]");
        var key = String($row.data("key") || "");
        var pane = paneOf($row);
        var isCustom = "1" === String($row.data("custom"));
        var label = $row.find("[data-gl-blabel]").val() || key;

        $row.remove();
        serialize();

        /* فیلد حذف‌شدهٔ داخلی به فهرست افزودن برمی‌گردد */
        if (!isCustom && key) {
            var $sel = $('[data-gl-bpane="' + pane + '"] [data-gl-bavail]');
            if ($sel.length && !$sel.find('option[value="' + key + '"]').length) {
                $sel.append('<option value="' + key + '">' + esc(label) + "</option>");
            }
        }
    });

    /* ---------- ویرایش‌ها ---------- */

    $(document).on("change input", "[data-gl-brow] input, [data-gl-brow] select", function () {
        serialize();
    });

    $(document).on("change", "[data-gl-breq]", function () {
        $(this).closest(".griffin-bchk").find(".griffin-bstat")
            .text(this.checked ? "\u0627\u062c\u0628\u0627\u0631\u06cc" : "\u0627\u062e\u062a\u06cc\u0627\u0631\u06cc");
        serialize();
    });

    /* ---------- کشیدن و رها کردن ---------- */

    $(document).on("dragstart", "[data-gl-brow]", function (event) {
        dragEl = this;
        $(this).addClass("is-dragging");
        if (event.originalEvent && event.originalEvent.dataTransfer) {
            event.originalEvent.dataTransfer.effectAllowed = "move";
            try { event.originalEvent.dataTransfer.setData("text/plain", "row"); } catch (e) {}
        }
    });

    $(document).on("dragend", "[data-gl-brow]", function () {
        $(this).removeClass("is-dragging");
        $("[data-gl-brow]").removeClass("is-dropbefore is-dropafter");
        dragEl = null;
        serialize();
    });

    $(document).on("dragover", "[data-gl-blist]", function (event) {
        event.preventDefault();
        if (!dragEl) { return; }
        var target = null;
        var before = false;
        var y = event.originalEvent ? event.originalEvent.clientY : 0;

        $(this).find("[data-gl-brow]").not(".is-dragging").each(function () {
            var box = this.getBoundingClientRect();
            if (y < box.top + box.height / 2) {
                target = this;
                before = true;
                return false;
            }
            target = this;
            before = false;
        });

        $("[data-gl-brow]").removeClass("is-dropbefore is-dropafter");

        if (!target) { return; }
        if (before) {
            $(target).addClass("is-dropbefore");
            $(target).before(dragEl);
        } else {
            $(target).addClass("is-dropafter");
            $(target).after(dragEl);
        }
    });

    $(document).on("drop", "[data-gl-blist]", function (event) {
        event.preventDefault();
        $("[data-gl-brow]").removeClass("is-dropbefore is-dropafter");
        serialize();
    });

    /* ---------- رسانهٔ وردپرس + نمونهٔ رنگ + پیش‌نمایش ---------- */

    $(document).on("click", "[data-gl-media-pick]", function (event) {
        event.preventDefault();
        var $wrap = $(this).closest("[data-gl-media]");
        if (!window.wp || !wp.media) { return; }

        var frame = wp.media({
            title: "انتخاب تصویر",
            button: { text: "استفاده از این تصویر" },
            multiple: false
        });

        frame.on("select", function () {
            var att = frame.state().get("selection").first().toJSON();
            var url = att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url;
            $wrap.find("[data-gl-media-input]").val(url).trigger("change");
            $wrap.find("[data-gl-media-prev]").html('<img src="' + url + '" alt="" />');
            $wrap.find("[data-gl-media-clear]").prop("hidden", false);
        });

        frame.open();
    });

    $(document).on("click", "[data-gl-media-clear]", function (event) {
        event.preventDefault();
        var $wrap = $(this).closest("[data-gl-media]");
        $wrap.find("[data-gl-media-input]").val("").trigger("change");
        $wrap.find("[data-gl-media-prev]").empty();
        $(this).prop("hidden", true);
    });

    function paintSwatch(input) {
        var $i = $(input);
        var $sw = $i.closest(".griffin-color-row").find("[data-gl-swatch]");
        if ($sw.length && $i.val()) {
            $sw.css("background", $i.val());
        }
    }

    $(document).on("change input", ".griffin-color", function () { paintSwatch(this); });

    $(function () {
        $(".griffin-color").each(function () {
            var el = this;
            if ($.fn.wpColorPicker) {
                $(el).on("change", function () { paintSwatch(el); });
                var api = $(el).wpColorPicker();
            }
            paintSwatch(el);
        });
    });

    $(document).on("click", "[data-gl-bpreview-refresh]", function (event) {
        event.preventDefault();
        var $f = $("[data-gl-bpreview]");
        if (!$f.length) { return; }
        var base = ($f.attr("src") || "").split("?")[0];
        $f.attr("src", base + "?gl_preview=1&t=" + Date.now());
    });

    /* ---------- شبکه‌های اجتماعی ---------- */

    $(document).on("click", "[data-gl-sic]", function (event) {
        event.preventDefault();
        var key = String($(this).data("gl-sic"));

        $("[data-gl-sic]").removeClass("is-sel");
        $(this).addClass("is-sel");

        $("[data-gl-spane]").removeClass("is-on");
        var $pane = $('[data-gl-spane="' + key + '"]').addClass("is-on");

        if ($pane.length) {
            var top = $pane.offset().top - 60;
            $("html, body").animate({ scrollTop: top }, 220);
        }
    });

    /* ---------- آماده‌سازی ---------- */

    $(function () {
        if (!$("[data-gl-builder]").length) { return; }

        var $form = $("[data-gl-builder]").closest("form");
        if (!$form.length) { return; }

        var firstName = $("[data-gl-bstore]").first().attr("name") || "x";
        STORE = firstName.replace(/\[.*$/, "");
        PRESETS = window.GLB_PRESETS || null;

        $form.on("submit", serialize);
        serialize();

        /* اگر رادیویی انتخاب نشده بود، حالت فعلی کلیدها را نشان بده */
        if (!$("[data-gl-rmethod]:checked").length) {
            $("[data-gl-rmethod]").first().prop("checked", true);
        }
    });
}(jQuery));