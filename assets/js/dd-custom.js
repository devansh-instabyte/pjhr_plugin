/* ==== Evaluation JS (all-in-one) ==== */
(function ($, d, w) {
  "use strict";

  /* -------------------- STATE -------------------- */
  let current = 1;
  let editcurrent = 1;

  /* ---------------- Password Gate ---------------- */
  // function isTestingOutYes() {
  //   const el = d.getElementById("test_out_yes");
  //   console.log('test',test_out_yes);
    
  //   return !!(el && el.checked);
  // }

  function isTestingOutYes() {
  const el = document.querySelector('input[name="test_out"]:checked');
  return el && el.value === "1";
}

  function isVerified() {
    const el = d.getElementById("test_out_verified");
    return !!(el && el.value === "1");
  }
  function markVerified(v) {
    const el = d.getElementById("test_out_verified");
    if (el) el.value = v ? "1" : "0";
  }

  // Modal (display:block) + wrapper để căn giữa
  function ensureModalInBody() {
    const modal = d.getElementById("testOutModal");
    if (modal && modal.parentElement !== d.body) d.body.appendChild(modal);
  }
  function openPwdModal() {
    ensureModalInBody();
    const modal = d.getElementById("testOutModal");
    const pwd = d.getElementById("test_out_password");
    const err = d.getElementById("test_out_error");
    if (!modal) return;
    if (err) { err.style.display = "none"; err.textContent = ""; }
    if (pwd) pwd.value = "";
    modal.style.display = "block";
    d.body.classList.add("eep-modal-open");
    setTimeout(() => { if (pwd) pwd.focus(); }, 0);
  }
  function closePwdModal() {
    const modal = d.getElementById("testOutModal");
    if (!modal) return;
    modal.style.display = "none";
    d.body.classList.remove("eep-modal-open");
  }
  function verifyPasswordAjax(pwd) {
    const payload = { action: "eep_validate_test_out_pwd", password: pwd };
    if (w.ajax_object && w.ajax_object.nonce) payload.nonce = w.ajax_object.nonce;
    return $.post(w.ajax_object.ajax_url, payload);
  }

  /* --------------- Upload file form --------------- */
  $(function () {
    $("#file-upload-form").on("submit", function (e) {
      e.preventDefault();
      $(".loadingdiv").css("display", "block");

      const fd = new FormData(this);
      fd.append("action", "handle_file_upload");
      if (w.ajax_object && w.ajax_object.nonce) fd.append("nonce", w.ajax_object.nonce);

      $.ajax({
        url: w.ajax_object.ajax_url,
        type: "POST",
        data: fd,
        processData: false,
        contentType: false
      })
      .done(function (resp) {
        if (resp && resp.success) {
          w.location.reload();
        } else {
          alert((resp && resp.data && resp.data.message) || "Error occurred.");
        }
      })
      .fail(function (xhr) {
        console.error("AJAX error:", xhr.responseText);
        alert("An error occurred while uploading the file.");
      })
      .always(function () {
        $(".loadingdiv").css("display", "none");
      });
    });
  });

  /* ------ Dynamic Entry Level Text & Filter ------ */
  $(function () {
    const containers = {
      entry: $("#entry-level"),
      knowledge: $("#questions-knowledge"),
      leadership: $("#questions-leadership"),
      next: $("#questions-next"),
    };

    const entryContent = {
      entry: `
        <h3>Entry Level Eval (Completed Weekly)</h3>
        <p>Successful Knowledge / Demonstration of Skills & Standards (Self)</p>
      `,
      l1: `
        <h3>Level 1 Eval (Completed Biweekly)</h3>
        <p>Manages / Enforces / Executes / Trains Standards Consistently (Self & TM's)</p>
      `,
      l2: `
        <h3>Level 2 Eval (Completed Biweekly)</h3>
        <p>Manages / Enforces / Executes Skills & Standards at 100% (Self & TM's)</p>
      `,
      l3: `
        <h3>Level 3 Eval (Monthly)</h3>
        <p>Independently Manages / Enforces / Executes Skills & Standards at 100% (Self and TM's)</p>
      `,
    };

    function filterPostsByLevel(level) {
      const testOut = isTestingOutYes() ? "1" : "0";

      containers.entry.html(entryContent[level] || "<p>Invalid level selected.</p>");

      const data = {
        action: "filter_posts_by_level",
        level: level,
         test_out: testOut
      };
 
      
      if (w.ajax_object && w.ajax_object.nonce) data.nonce = w.ajax_object.nonce;

      $.ajax({
        url: w.ajax_object.ajax_url,
        type: "POST",
        data: data
      })
      .done(function (resp) {
        const dat = resp && resp.data ? resp.data : null;
        const parsed = (dat && typeof dat === "string") ? (function(){ try { return JSON.parse(dat); } catch(e){ return null; } })() : dat;

        const out = parsed || {};
        containers.knowledge.html(out.knowledge || "<p>No posts found for Knowledge-Based Evaluation.</p>");
        containers.leadership.html(out.leadership || "<p>No posts found for Leadership-Based Evaluation.</p>");
        containers.next.html(out.next || "<p>No posts found for Next Level Development.</p>");
      })
      .fail(function (xhr) {
        console.error("AJAX error:", xhr.responseText);
        alert("An error occurred while loading the posts.");
      });
    }

    $('input[name="employee_level"]').on("change", function () {
      filterPostsByLevel($(this).val());
    });

    const defaultRadio = $('input[name="employee_level"]:checked').val();
    if (defaultRadio) filterPostsByLevel(defaultRadio);

    $("#test_out_yes, #test_out_no").on("change", function () {
      if (this.id === "test_out_no") markVerified(false);
      const selectedLevel = $('input[name="employee_level"]:checked').val();
      if (selectedLevel) filterPostsByLevel(selectedLevel);
    });
  });

  /* ----------------- Score & Submit ---------------- */
  $(function () {

    // radios only → score percentage for the section
    function calculateScore(formId, inputPrefix) {
      let score = 0, totalPossible = 0, totalChecked = 0;

      $(`#${formId}`).find(`input[name^='${inputPrefix}']:radio:checked`).each(function () {
        const value = parseInt($(this).val(), 10);
        if (!isNaN(value)) {
          score += value;
          totalChecked++;
          const groupName = $(this).attr("name");
          const maxGroup = Math.max(
            ...$(`input[name='${groupName}']`).map(function () {
              return parseInt($(this).val(), 10);
            }).get()
          );
          if (!isNaN(maxGroup)) totalPossible += maxGroup;
        }
      });

      if (totalPossible > 0 && totalChecked > 0) {
        return Math.round((score / totalPossible) * 100);
      }
      return 0;
    }

    // preserve text inputs in edit form
    const edit_form = $("#updateevaluation-form");
    if (edit_form.length) {
      edit_form.find(".radio-main input[type='text']").on("input", function () {
        $(this).attr("value", $(this).val());
      });
    }

    $("#evaluation-form").on("submit", function (e) {
      e.preventDefault();
      $(".loadingdiv").css("display", "block");

      const fd = new FormData(this);
      fd.append("action", "save_evaluation_data");

      const $formStep2 = $(".form-step2");

      // persist checked state + values into DOM snapshot
      $formStep2.find('input[type="radio"]').each(function () {
        this.checked ? this.setAttribute("checked", "checked") : this.removeAttribute("checked");
      });
      persistValuesIntoDOM($formStep2);

      const optionsArray = collectAnswers($("#evaluation-form"));
      const encodedHtml = encodeURIComponent($formStep2.html());

      const skillscore = calculateScore("evaluation-form", "knowledge");
      const leadershipscore = calculateScore("evaluation-form", "leadership");
      const combinedscore = skillscore + leadershipscore;
      const overallscore = Math.round((combinedscore / 200) * 100);

      fd.append("optionsArray", JSON.stringify(optionsArray));
      fd.append("skillscore", skillscore);
      fd.append("leadershipscore", leadershipscore);
      fd.append("stepTwoHtml", encodedHtml);
      fd.append("overallscore", overallscore);
      fd.append("date", $("input#date").val());
      fd.append("supervisor_id", $("select#supervisor_id").val());

      $.ajax({
        url: w.ajax_object.ajax_url,
        type: "POST",
        data: fd,
        processData: false,
        contentType: false
      })
      .done(function (resp) {
        if (resp && resp.success) {
          $(".steps").hide();
          current += 1;
          $(".formbtn").hide();
          $(".form-step4").show();
        } else {
          alert("Error: " + (resp && resp.data && resp.data.message || "Unknown error"));
        }
      })
      .fail(function (xhr) {
        console.error("AJAX Error: ", xhr.responseText);
        alert("An error occurred while saving data.");
      })
      .always(function () {
        $(".loadingdiv").css("display", "none");
      });
    });

    $("#updateevaluation-form").on("submit", function (e) {
      e.preventDefault();
      $(".loadingdiv").css("display", "block");

      const ev_sig = $("#evaluator_signature_input").val();
      if ($("#evaluator_signature_input").length && !ev_sig) {
        $(this).parent().find(".error-mesage").show();
        $(this).parent().find("canvas#evaluator_signature").addClass("highlight-border");
        $(".loadingdiv").css("display", "none");
        return;
      }

      const fd = new FormData(this);
      fd.append("action", "new_evaluation_data");

      const $formStep2 = $(".form-step2");
      $formStep2.find('input[type="radio"]').each(function () {
        this.checked ? this.setAttribute("checked", "checked") : this.removeAttribute("checked");
      });
      persistValuesIntoDOM($formStep2);

      const optionsArray = collectAnswers($("#updateevaluation-form"));
      const encodedHtml = encodeURIComponent($formStep2.html());

      const skillscore = calculateScore("updateevaluation-form", "knowledge");
      const leadershipscore = calculateScore("updateevaluation-form", "leadership");
      const combinedscore = skillscore + leadershipscore;
      const overallscore = Math.round((combinedscore / 200) * 100);

      fd.append("optionsArray", JSON.stringify(optionsArray));
      fd.append("skillscore", skillscore);
      fd.append("leadershipscore", leadershipscore);
      fd.append("stepTwoHtml", encodedHtml);
      fd.append("overallscore", overallscore);
      fd.append("supervisor_id", $("select#supervisor_id").val());
      fd.append("date", $("input#date").val());

      $.ajax({
        url: w.ajax_object.ajax_url,
        type: "POST",
        data: fd,
        processData: false,
        contentType: false
      })
      .done(function (resp) {
        if (resp && resp.success) {
          $(".stepsedit").hide();
          editcurrent += 1;
          $(".formbtn").hide();
          $(".loadingdiv").hide();
          $(".editform-step4 .thanks_content h3").html(resp.data.message);
          if(resp.data.sub_title){
            $(".editform-step4 .thanks_content p").html(resp.data.sub_title);
          }
          $(".editform-step4").show();
        } else {
          alert("Error: " + (resp && resp.data && resp.data.message || "Unknown error"));
        }
      })
      .fail(function (xhr) {
        $(".loadingdiv").css("display", "none");
        console.error("AJAX Error: ", xhr.responseText);
        alert("An error occurred while saving data.");
      });
    });

    const approval_form = $("#approval-evaluation-form");
    if (approval_form.length) {
      approval_form.find(".radio-main input[type='text']").on("input", function () {
        $(this).attr("value", $(this).val());
      });
    }

    /*=====Approve=======*/
    $(".button_approve").on("click", function (e) {
      e.preventDefault();
      $(".loadingdiv").css("display", "block");
      const $form = $("#approval-evaluation-form");
      // const value = $(this).val();
       const fd = new FormData($form[0]);
      const value = $(this).val().trim();
      console.log('value' , value);
fd.append("submited", value);




      const ev_sig = $("#evaluator_signature_input").val();
      if ($("#evaluator_signature_input").length && !ev_sig) {
        $form.parent().find(".error-mesage").show();
        $form.parent().find("canvas#evaluator_signature").addClass("highlight-border");
        $(".loadingdiv").css("display", "none");
        return;
      }

     
      fd.append("action", "approval_evaluation_data");
      fd.append("submited", value);


      const testOutVal = $('input[name="test_out"]:checked').val() || "1";
fd.append("test_out", testOutVal);

      const $formStep2 = $(".form-step2");
      $formStep2.find('input[type="radio"]').each(function () {
        this.checked ? this.setAttribute("checked", "checked") : this.removeAttribute("checked");
      });
      persistValuesIntoDOM($formStep2);

      const optionsArray = collectAnswers($("#approval-evaluation-form"));
      const encodedHtml = encodeURIComponent($formStep2.html());

      const skillscore = calculateScore("approval-evaluation-form", "knowledge");
      const leadershipscore = calculateScore("approval-evaluation-form", "leadership");
      const combinedscore = skillscore + leadershipscore;
      const overallscore = Math.round((combinedscore / 200) * 100);

      fd.append("optionsArray", JSON.stringify(optionsArray));
      fd.append("skillscore", skillscore);
      fd.append("leadershipscore", leadershipscore);
      fd.append("stepTwoHtml", encodedHtml);
      fd.append("overallscore", overallscore);
      fd.append("supervisor_id", $("select#supervisor_id").val());
      fd.append("date", $("input#date").val());

      $.ajax({
        url: w.ajax_object.ajax_url,
        type: "POST",
        data: fd,
        processData: false,
        contentType: false
      })
      .done(function (resp) {
        if (resp && resp.success) {
          $(".stepsedit").hide();
          editcurrent += 1;
          $(".formbtn").hide();
          $(".loadingdiv").hide();
          $(".editform-step4 .thanks_content h3").html(resp.data.message);
          if(resp.data.sub_title){
            $(".editform-step4 .thanks_content p").html(resp.data.sub_title);
          }
          $(".editform-step4").show();
        } else {
          alert("Error: " + (resp && resp.data && resp.data.message || "Unknown error"));
        }
      })
      .fail(function (xhr) {
        $(".loadingdiv").css("display", "none");
        console.error("AJAX Error: ", xhr.responseText);
        alert("An error occurred while saving data.");
      });
    });
  });

  /* ---------------- Signature Canvas ---------------- */
  $(function () {
    function initializeCanvas(canvasId, hiddenName) {
      const $canvas = $("#" + canvasId);
      if (!$canvas.length) return;
      const canvas = $canvas[0];
      const ctx = canvas.getContext("2d");
      let drawing = false, prevX = null, prevY = null;
      const $hidden = $(`input[name='${hiddenName}']`);

      function getOffset(e) {
        const rect = canvas.getBoundingClientRect();
        const touch = e.type.includes("touch") ? e.originalEvent.touches[0] : e;
        return { x: touch.clientX - rect.left, y: touch.clientY - rect.top };
      }

      $canvas.on("mousedown touchstart", function (e) {
        drawing = true; const o = getOffset(e); prevX = o.x; prevY = o.y;
      });
      $canvas.on("mouseup touchend", function () {
        drawing = false; prevX = prevY = null; if ($hidden.length) $hidden.val(canvas.toDataURL());
      });
      $canvas.on("mousemove touchmove", function (e) {
        if (!drawing) return;
        const o = getOffset(e);
        ctx.beginPath(); ctx.moveTo(prevX, prevY); ctx.lineTo(o.x, o.y);
        ctx.strokeStyle = "black"; ctx.lineWidth = 2; ctx.stroke(); ctx.closePath();
        prevX = o.x; prevY = o.y;
        if (e.type === "touchmove") e.preventDefault();
      });
    }
    if ($("#employee_signature").length) initializeCanvas("employee_signature", "employee_signature");
    if ($("#evaluator_signature").length) initializeCanvas("evaluator_signature", "evaluator_signature");
  });

  /* ---------------------- Stepper ---------------------- */
  $(function () {
    const steps = $(".steps").length;

    function updateSteps() {
      $(".steps").hide();
      $(`.form-step${current}`).show();
      $("input#prev_button").toggle(current > 1);
      if (current === 4) {
        $("input#next_button").hide();
        $(".formbtn").hide();
      } else if (current === 3) {
        $("input#next_button").hide();
        $("input#submit").show();
      } else {
        $(".formbtn").show();
        $("input#next_button").show();
      }
    }
    function validateStep(step) {
      let isValid = true, firstInvalid = null;
      $(`.form-step${step} [required]`).each(function () {
        const bad = (
          ($(this).is(":radio") && !$(`input[name="${$(this).attr("name")}"]:checked`).length) ||
          ($(this).is(":checkbox") && !$(this).is(":checked")) ||
          !$(this).val()
        );
        if (bad) {
          isValid = false;
          ($(this).is(":radio") ? $(this).closest(".radio-main") : $(this)).addClass("error");
          if (!firstInvalid) firstInvalid = $(this).is(":radio") ? $(this).closest(".radio-main") : $(this);
        } else {
          ($(this).is(":radio") ? $(this).closest(".radio-main") : $(this)).removeClass("error");
        }
      });
      if (!isValid && firstInvalid) $("html, body").animate({ scrollTop: firstInvalid.offset().top - 50 }, 500);
      return isValid;
    }

    updateSteps();

    $("input#next_button").on("click", function () {
      const modal = d.getElementById("testOutModal");
      if (modal && modal.style.display !== "none") return;

      if (current <= 2 && !validateStep(current)) return;

      if (current === 1 && isTestingOutYes() && !isVerified()) {
        openPwdModal();
        return;
      }

      if (current < steps) {
        current++;
        updateSteps();
      }
    });

    $("input#prev_button").on("click", function () {
      if (current > 1) { current--; updateSteps(); }
    });

    // Modal buttons
    $(d).on("click", "#cancelTestOutBtn", closePwdModal);
    $(d).on("click", "#verifyTestOutBtn", function () {
      const err = $("#test_out_error");
      const pwd = ($("#test_out_password").val() || "").trim();
      if (!pwd) { err.text("Please enter a password.").show(); return; }
      verifyPasswordAjax(pwd)
        .done(function (resp) {
          if (resp && resp.success) {
            markVerified(true);
            closePwdModal();
            current = Math.min(current + 1, steps);
            updateSteps();
          } else {
            err.text("Incorrect password. Please try again.").show();
          }
        })
        .fail(function () { err.text("System error. Please try again.").show(); });
    });

    // Enter = verify, ESC = close, backdrop click = close
    $(d).on("keydown", function (e) {
      const modal = d.getElementById("testOutModal");
      const open = modal && modal.style.display !== "none";
      if (!open) return;
      if (e.key === "Escape") closePwdModal();
      if (e.key === "Enter" && d.activeElement && d.activeElement.id === "test_out_password") {
        e.preventDefault(); $("#verifyTestOutBtn").trigger("click");
      }
    });
    $(d).on("click", ".eep-modal__backdrop[data-dismiss='eep']", closePwdModal);
  });

  // edit form steps
  const editsteps = $(".stepsedit").length;

  function updateStepsedit() {
    $(".stepsedit").hide();
    $(`.editform-step${editcurrent}`).show();

    $("input#editprev_button").toggle(editcurrent > 1);
    $("input#editnext_button").toggle(editcurrent < editsteps);
    $("input#fail").toggle(editcurrent === editsteps);
    $("input#pass").toggle(editcurrent === editsteps);
    $("input#update").toggle(editcurrent === editsteps);
  }

  function validateStepedit(editsteps) {
    let isValid = true;
    let firstInvalid = null;

    $(`.editform-step${editsteps} [required]`).each(function () {
      if (
        ($(this).is(":radio") && !$(`input[name="${$(this).attr("name")}"]:checked`).length) ||
        ($(this).is(":checkbox") && !$(this).is(":checked")) ||
        !$(this).val()
      ) {
        isValid = false;
        ($(this).is(":radio") ? $(this).closest(".radio-main") : $(this)).addClass("error");
        if (!firstInvalid) {
          firstInvalid = $(this).is(":radio") ? $(this).closest(".radio-main") : $(this);
        }
      } else {
        ($(this).is(":radio") ? $(this).closest(".radio-main") : $(this)).removeClass("error");
      }
    });

    if (!isValid && firstInvalid) {
      $("html, body").animate({ scrollTop: firstInvalid.offset().top - 50 }, 500);
    }
    return isValid;
  }

  updateStepsedit();

  $("input#editnext_button").click(function () {
    if (editcurrent <= 2 && !validateStepedit(editcurrent)) return;
    if (editcurrent < editsteps) { editcurrent++; updateStepsedit(); }
  });

  $("input#editprev_button").click(function () {
    if (editcurrent > 1) { editcurrent--; updateStepsedit(); }
  });

  /* ------------ Filters (user/position/date) ------------ */
  d.addEventListener("DOMContentLoaded", function () {
    const userFilter = d.getElementById("filter-user");
    const positionFilter = d.getElementById("filter-position");
    const dateRangeInput = d.getElementById("filter-date-range");
    const filterForm = dateRangeInput && dateRangeInput.form;
    const pageLoader = d.getElementById("page-loader");
    function showLoader() { if (pageLoader) pageLoader.style.display = "block"; }

    if (w.flatpickr) {
      w.flatpickr("#filter-date-range", {
        mode: "range",
        dateFormat: "Y-m-d",
        allowInput: false,
        defaultDate: (function () {
          const urlParams = new URLSearchParams(w.location.search);
          const range = urlParams.get("filter-date-range");
          return (range && range.includes("to")) ? range.split(" to ") : [];
        })(),
        onClose: function () { if (filterForm) { showLoader(); filterForm.submit(); } },
      });
    }

    if (userFilter) userFilter.addEventListener("change", function () { if (filterForm) { showLoader(); filterForm.submit(); } });
    if (positionFilter) positionFilter.addEventListener("change", function () { if (filterForm) { showLoader(); filterForm.submit(); } });

    const resetBtn = d.getElementById("reset-filters");
    if (resetBtn) resetBtn.addEventListener("click", function () {
      showLoader();
      w.location.href = w.location.origin + w.location.pathname;
    });
  });

  /* ------------ Gravity Forms auto-fill ------------ */
  d.addEventListener("DOMContentLoaded", function () {
    const userSelect_18_25 = d.getElementById("input_18_25");
    if (!userSelect_18_25) return;

    $("#input_18_25").on("change", function () {
      const formId = "18";
      const storeSelect = d.getElementById(`input_${formId}_26`);
      const jobTitleInput = d.getElementById(`input_${formId}_7`);
      const userId = this.value;
      if (!userId) return;

      fetch(`/wp-admin/admin-ajax.php?action=get_user_info&user_id=${userId}`)
        .then(res => res.json())
        .then(data => {
          if (!data.success) return;
          const { store, job_title } = data.data;
          if (storeSelect) {
            for (let o of storeSelect.options) { if (o.value === store) { o.selected = true; break; } }
            storeSelect.dispatchEvent(new Event("change"));
          }
          if (jobTitleInput) jobTitleInput.value = job_title;
        });
    });
  });

  // Collects all Q&A into one array for the backend table
  function collectAnswers($root) {
    const out = [];

    // 1) Radios (only the checked per group)
    $root.find("input[type='radio']:checked").each(function () {
      const $i = $(this);
      out.push({
        name: $i.data("title") || $i.attr("name") || "Question",
        label: $i.data("label") || String($i.val())
      });
    });

    // 2) Open-ended textareas (data-type="open-ended")
    $root.find("textarea[data-type='open-ended']").each(function () {
      const $t = $(this);
      out.push({
        name: $t.data("title") || $t.attr("name") || "Open-ended",
        label: ($t.val() || "").trim()
      });
    });

    // 3) Per-question Note inputs
    $root.find("input[type='text'][name*='_notes_']").each(function () {
      const $n = $(this);
      const v = ($n.val() || "").trim();
      if (v !== "") {
        const $wrap = $n.closest(".question-item");
        const title = $wrap.find("legend").first().text().trim() || $n.attr("name");
        out.push({ name: `${title} — Note`, label: v });
      }
    });

    return out;
  }

  // Make sure current values are baked into the Step-2 HTML we send to PHP
  function persistValuesIntoDOM($root) {
    $root.find("input[type='text'], input[type='number'], input[type='hidden']").each(function () {
      this.setAttribute("value", this.value);
    });
    $root.find("textarea").each(function () {
      this.textContent = this.value;
    });
  }

})(jQuery, document, window);
