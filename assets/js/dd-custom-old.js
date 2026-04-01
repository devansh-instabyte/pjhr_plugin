let current = 1;
let editcurrent = 1;
jQuery(document).ready(function ($) {
  $("#file-upload-form").on("submit", function (e) {
    e.preventDefault();
    $(".loadingdiv").css("display", "block");

    var formData = new FormData(this);
    formData.append("action", "handle_file_upload");
    formData.append("nonce", ajax_object.nonce);
    $.ajax({
      url: ajax_object.ajax_url,
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
      success: function (response) {
        if (response.success) {
          location.reload();
        } else {
          alert(response.data.message || "Error occurred.");
        }
      },
      error: function (xhr, status, error) {
        console.error("AJAX error:", xhr.responseText);
        alert("An error occurred while uploading the file.");
      },
    });
  });
});

//Dynamic Entry Level Text and Showing All Posts
jQuery(document).ready(function ($) {
  const containers = {
    entry: $("#entry-level"),
    knowledge: $("#questions-knowledge"),
    leadership: $("#questions-leadership"),
    next: $("#questions-next"),
  };

  //Dynamic Text (entry,l1,l2,l3) values of the field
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
    const isTestingOut = $("#test_out_yes").is(":checked") ? "1" : "0"; //  NEW

    if (entryContent[level]) {
      containers.entry.html(entryContent[level]);
    } else {
      containers.entry.html("<p>Invalid level selected.</p>");
    }

    $.ajax({
      url: ajax_object.ajax_url,
      type: "POST",
      data: {
        action: "filter_posts_by_level",
        level: level,
        test_out: isTestingOut, // PASS THIS TO PHP
      },
      success: function (response) {
        const data = JSON.parse(response.data);

        containers.knowledge.html(
          data.knowledge ||
            "<p>No posts found for Knowledge-Based Evaluation.</p>"
        );
        containers.leadership.html(
          data.leadership ||
            "<p>No posts found for Leadership-Based Evaluation.</p>"
        );
        containers.next.html(
          data.next || "<p>No posts found for Next Level Development.</p>"
        );
      },
      error: function (xhr) {
        console.error("AJAX error:", xhr.responseText);
        alert("An error occurred while loading the posts.");
      },
    });
  }

  // On change of level
  $('input[name="employee_level"]').on("change", function () {
    const level = $(this).val();
    filterPostsByLevel(level);
  });

  // On initial load
  const defaultRadio = $('input[name="employee_level"]:checked').val();
  if (defaultRadio) {
    filterPostsByLevel(defaultRadio);
  }

  // NEW: Re-filter when user chooses “Yes” for Test Out
  $("#test_out_yes, #test_out_no").on("change", function () {
    const selectedLevel = $('input[name="employee_level"]:checked').val();
    if (selectedLevel) {
      filterPostsByLevel(selectedLevel);
    }
  });
});
jQuery(document).ready(function ($) {
  function calculateScore(formid, inputPrefix, optionsArray) {
    let score = 0;
    let totalPossibleScore = 0;
    let totalCheckedOptions = 0;
    $(`#${formid}`)
      .find(`input[name^='${inputPrefix}']:checked`)
      .each(function () {
        var dataTitle = $(this).data("title");
        var dataLabel = $(this).data("label");
        var value = parseInt($(this).val(), 10);

        if (value) {
          score += value;
          totalCheckedOptions++;
          var groupName = $(this).attr("name");
          var maxGroupValue = Math.max(
            ...$(`input[name='${groupName}']`)
              .map(function () {
                return parseInt($(this).val(), 10);
              })
              .get()
          );
          totalPossibleScore += maxGroupValue;
        }
        if (dataTitle) {
          optionsArray.push({
            name: dataTitle,
            label: dataLabel,
          });
        }
      });

    if (totalPossibleScore > 0 && totalCheckedOptions > 0) {
      let averageScore = (score / totalPossibleScore) * 100;
      return Math.round(averageScore);
    } else {
      return 0;
    }
  }

  // savle the value of merchent notes
  let edit_form = $("#updateevaluation-form");

  if (edit_form.length) {
    let options = edit_form.find(".radio-main");

    options.each(function () {
      let textbox = $(this).find("input[type='text']");

      if (textbox.length) {
      }

      // Attach event listener correctly
      textbox.each(function () {
        $(this).on("input", function () {
          $(this).attr("value", $(this).val());
        });
      });
    });
  }

  $("#evaluation-form").on("submit", function (e) {
    e.preventDefault();
    $(".loadingdiv").css("display", "block");
    var formData = new FormData(this);
    formData.append("action", "save_evaluation_data");

    let formStep2 = $(".form-step2");
    formStep2.find('input[type="radio"]').each(function () {
      if ($(this).is(":checked")) {
        $(this).attr("checked", "checked");
      } else {
        $(this).removeAttr("checked");
      }
    });

    let questionStepsHtml = formStep2.html();
    let encodedHtml = encodeURIComponent(questionStepsHtml);
    var optionsArray = [];

    // Calculate scores
    let skillscore = calculateScore(
      "evaluation-form",
      "knowledge",
      optionsArray
    );
    let leadershipscore = calculateScore(
      "evaluation-form",
      "leadership",
      optionsArray
    );
    let combinedscore = skillscore + leadershipscore;
    let overallscore = (combinedscore / 200) * 100;
    overallscore = Math.round(overallscore);
    let date = $("input#date").val();
    let supervisor_id = $("select#supervisor_id").val();

    formData.append("optionsArray", JSON.stringify(optionsArray));
    formData.append("skillscore", skillscore);
    formData.append("leadershipscore", leadershipscore);
    formData.append("stepTwoHtml", encodedHtml);
    formData.append("overallscore", overallscore);
    formData.append("date", date);
    formData.append("supervisor_id", supervisor_id);

    $.ajax({
      url: ajax_object.ajax_url,
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
      success: function (response) {
        $(".loadingdiv").css("display", "none");
        if (response.success) {
          $(".steps").hide();
          current = current + 1;
          $(".formbtn").css("display", "none");
          $(".form-step4").show();
        } else {
          alert("Error: " + (response.data.message || "Unknown error"));
        }
      },
      error: function (xhr, status, error) {
        $(".loadingdiv").css("display", "none");
        console.error("AJAX Error: ", xhr.responseText);
        alert("An error occurred while saving data.");
      },
    });
  });

  $("#updateevaluation-form").on("submit", function (e) {
    e.preventDefault();
    $(".loadingdiv").css("display", "block");
    var ev_sig = $("#evaluator_signature_input").val();
    if ($("#evaluator_signature_input").length && !ev_sig) {
      $(this).parent().find(".error-mesage").show();
      $(this)
        .parent()
        .find("canvas#evaluator_signature")
        .addClass("highlight-border");
      $(".loadingdiv").css("display", "none");
      return;
    }

    var formData = new FormData(this);
    // formData.append("action", "edit_evaluation_data");
    formData.append("action", "new_evaluation_data");

    let formStep2 = $(".form-step2");
    formStep2.find('input[type="radio"]').each(function () {
      if ($(this).is(":checked")) {
        $(this).attr("checked", "checked");
      } else {
        $(this).removeAttr("checked");
      }
    });

    let questionStepsHtml = formStep2.html();
    let encodedHtml = encodeURIComponent(questionStepsHtml);
    var optionsArray = [];

    let skillscore = calculateScore(
      "updateevaluation-form",
      "knowledge",
      optionsArray
    );
    let leadershipscore = calculateScore(
      "updateevaluation-form",
      "leadership",
      optionsArray
    );
    let combinedscore = skillscore + leadershipscore;
    let overallscore = (combinedscore / 200) * 100;
    overallscore = Math.round(overallscore);

    let supervisor_id = $("select#supervisor_id").val();
    let date = $("input#date").val();

    formData.append("optionsArray", JSON.stringify(optionsArray));
    formData.append("skillscore", skillscore);
    formData.append("leadershipscore", leadershipscore);
    formData.append("stepTwoHtml", encodedHtml);
    formData.append("overallscore", overallscore);
    formData.append("supervisor_id", supervisor_id);
    formData.append("date", date);

    $.ajax({
      url: ajax_object.ajax_url,
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
      success: function (response) {
        if (response.success) {
          $(".stepsedit").hide();
          editcurrent = editcurrent + 1;
          $(".formbtn").css("display", "none");
          $(".loadingdiv").css("display", "none");
          $(".editform-step4").show();
        } else {
          alert("Error: " + (response.data.message || "Unknown error"));
        }
      },
      error: function (xhr, status, error) {
        $(".loadingdiv").css("display", "none");
        console.error("AJAX Error: ", xhr.responseText);
        alert("An error occurred while saving data.");
      },
    });
  });
});

jQuery(document).ready(function ($) {
  // function initializeCanvas(canvasId, hiddenInputName) {
  //   var $canvas = $("#" + canvasId);
  //   var canvas = $canvas[0];
  //   var ctx = canvas.getContext("2d");
  //   var drawing = false;
  //   var prevX = null,
  //     prevY = null;
  //   var $hiddenInput = $("input[name='" + hiddenInputName + "']");
  //   $canvas.on("mousedown", function (e) {
  //     drawing = true;
  //     prevX = e.offsetX;
  //     prevY = e.offsetY;
  //   });
  //   $canvas.on("mouseup", function () {
  //     drawing = false;
  //     prevX = prevY = null;
  //     $hiddenInput.val(canvas.toDataURL());
  //   });
  //   $canvas.on("mousemove", function (e) {
  //     if (!drawing) return;
  //     var currX = e.offsetX;
  //     var currY = e.offsetY;
  //     ctx.beginPath();
  //     ctx.moveTo(prevX, prevY);
  //     ctx.lineTo(currX, currY);
  //     ctx.strokeStyle = "black";
  //     ctx.lineWidth = 2;
  //     ctx.stroke();
  //     ctx.closePath();
  //     prevX = currX;
  //     prevY = currY;
  //   });
  // }

  function initializeCanvas(canvasId, hiddenInputName) {
    var $canvas = $("#" + canvasId);
    var canvas = $canvas[0];
    var ctx = canvas.getContext("2d");
    var drawing = false;
    var prevX = null,
      prevY = null;
    var $hiddenInput = $("input[name='" + hiddenInputName + "']");

    // Mouse event
    $canvas.on("mousedown", function (e) {
      drawing = true;
      var offset = getOffset(e);
      prevX = offset.x;
      prevY = offset.y;
    });

    // Touch event
    $canvas.on("touchstart", function (e) {
      drawing = true;
      var offset = getOffset(e);
      prevX = offset.x;
      prevY = offset.y;
    });

    // Mouse event end
    $canvas.on("mouseup", function () {
      drawing = false;
      prevX = prevY = null;
      $hiddenInput.val(canvas.toDataURL());
    });

    // Touch event end
    $canvas.on("touchend", function () {
      drawing = false;
      prevX = prevY = null;
      $hiddenInput.val(canvas.toDataURL());
    });

    // Mouse move event
    $canvas.on("mousemove", function (e) {
      if (!drawing) return;
      var offset = getOffset(e);
      var currX = offset.x;
      var currY = offset.y;
      ctx.beginPath();
      ctx.moveTo(prevX, prevY);
      ctx.lineTo(currX, currY);
      ctx.strokeStyle = "black";
      ctx.lineWidth = 2;
      ctx.stroke();
      ctx.closePath();
      prevX = currX;
      prevY = currY;
    });

    // Touch move event
    $canvas.on("touchmove", function (e) {
      if (!drawing) return;
      var offset = getOffset(e);
      var currX = offset.x;
      var currY = offset.y;
      ctx.beginPath();
      ctx.moveTo(prevX, prevY);
      ctx.lineTo(currX, currY);
      ctx.strokeStyle = "black";
      ctx.lineWidth = 2;
      ctx.stroke();
      ctx.closePath();
      prevX = currX;
      prevY = currY;
      e.preventDefault(); // Prevent scrolling while drawing
    });

    // Helper function to get the offset position for both touch and mouse events
    function getOffset(e) {
      var rect = canvas.getBoundingClientRect();
      var x = 0;
      var y = 0;
      if (e.type.includes("touch")) {
        x = e.originalEvent.touches[0].clientX;
        y = e.originalEvent.touches[0].clientY;
      } else {
        x = e.clientX;
        y = e.clientY;
      }
      return {
        x: x - rect.left,
        y: y - rect.top,
      };
    }
  }
  if ($("#employee_signature").length) {
    initializeCanvas("employee_signature", "employee_signature");
  }
  if ($("#evaluator_signature").length) {
    initializeCanvas("evaluator_signature", "evaluator_signature");
  }
  const steps = $(".steps").length;
  function updateSteps() {
    $(".steps").hide();
    $(`.form-step${current}`).show();
    $("input#prev_button").toggle(current > 1);
    if (current === 4) {
      $("input#next_button").hide();
      // $("input#submit").hide().addClass("formbtn");

      $(".formbtn").hide();
    } else if (current === 3) {
      $("input#next_button").hide();
      $("input#submit").show();
    } else {
      $(".formbtn").show();
      $("input#next_button").show();
      // $("input#submit").hide().addClass("formbtn");
    }
  }
  function validateStep(step) {
    let isValid = true;
    let firstInvalid = null;
    $(`.form-step${step} [required]`).each(function () {
      if (
        ($(this).is(":radio") &&
          !$(`input[name="${$(this).attr("name")}"]:checked`).length) ||
        ($(this).is(":checkbox") && !$(this).is(":checked")) ||
        !$(this).val()
      ) {
        isValid = false;

        if ($(this).is(":radio")) {
          $(this).closest(".radio-main").addClass("error");
        } else {
          $(this).addClass("error");
        }

        if (!firstInvalid) {
          firstInvalid = $(this).is(":radio")
            ? $(this).closest(".radio-main")
            : $(this);
        }
      } else {
        if ($(this).is(":radio")) {
          $(this).closest(".radio-main").removeClass("error");
        } else {
          $(this).removeClass("error");
        }
      }
    });
    if (!isValid && firstInvalid) {
      $("html, body").animate(
        { scrollTop: firstInvalid.offset().top - 50 },
        500
      );
    }

    return isValid;
  }

  updateSteps();

  $("input#next_button").click(function () {
    if (current <= 2 && !validateStep(current)) {
      return;
    }

    if (current < steps) {
      current++;
      updateSteps();
    }
  });

  $("input#prev_button").click(function () {
    if (current > 1) {
      current--;
      updateSteps();
    }
  });

  // edit form steps
  const editsteps = $(".stepsedit").length;

  function updateStepsedit() {
    $(".stepsedit").hide();
    $(`.editform-step${editcurrent}`).show();

    $("input#editprev_button").toggle(editcurrent > 1);
    $("input#editnext_button").toggle(editcurrent < editsteps);
    $("input#update").toggle(editcurrent === editsteps);
  }

  function validateStepedit(editsteps) {
    let isValid = true;
    let firstInvalid = null;

    $(`.editform-step${editsteps} [required]`).each(function () {
      if (
        ($(this).is(":radio") &&
          !$(`input[name="${$(this).attr("name")}"]:checked`).length) ||
        ($(this).is(":checkbox") && !$(this).is(":checked")) ||
        !$(this).val()
      ) {
        isValid = false;

        if ($(this).is(":radio")) {
          $(this).closest(".radio-main").addClass("error");
        } else {
          $(this).addClass("error");
        }

        if (!firstInvalid) {
          firstInvalid = $(this).is(":radio")
            ? $(this).closest(".radio-main")
            : $(this);
        }
      } else {
        if ($(this).is(":radio")) {
          $(this).closest(".radio-main").removeClass("error");
        } else {
          $(this).removeClass("error");
        }
      }
    });
    if (!isValid && firstInvalid) {
      $("html, body").animate(
        { scrollTop: firstInvalid.offset().top - 50 },
        500
      );
    }

    return isValid;
  }

  updateStepsedit();

  $("input#editnext_button").click(function () {
    if (editcurrent <= 2 && !validateStepedit(editcurrent)) {
      return;
    }

    if (editcurrent < editsteps) {
      editcurrent++;
      updateStepsedit();
    }
  });

  $("input#editprev_button").click(function () {
    if (editcurrent > 1) {
      editcurrent--;
      updateStepsedit();
    }
  });

  // switch between grid and list view
  $(".gridview,.gridview i").on("click", function () {
    $("#user-grid-view").show();
    $("#user-list-view").hide();
  });
  $(".listview,.listview i").on("click", function () {
    $("#user-grid-view").hide();
    $("#user-list-view").show();
  });

  // gravity for js
  let gFormSelcteField = $("select#input_11_33");
  let gFormFullNameField = $("input#input_11_35_3");
  if (gFormSelcteField.length && gFormFullNameField.length) {
    gFormSelcteField.on("change", function () {
      gFormFullNameField.val($(this).find("option:selected").text());
    });
  }
});

document.addEventListener("DOMContentLoaded", function () {
  const userFilter = document.getElementById("filter-user");
  const positionFilter = document.getElementById("filter-position");
  const dateRangeInput = document.getElementById("filter-date-range");
  const filterForm = dateRangeInput?.form;
  const pageLoader = document.getElementById("page-loader");

  function showLoader() {
    if (pageLoader) pageLoader.style.display = "block";
  }

  // Init Flatpickr on the date input
  flatpickr("#filter-date-range", {
    mode: "range",
    dateFormat: "Y-m-d",
    allowInput: false,
    defaultDate: (function () {
      const urlParams = new URLSearchParams(window.location.search);
      const range = urlParams.get("filter-date-range");
      if (range && range.includes("to")) {
        return range.split(" to ");
      }
      return [];
    })(),
    onClose: function () {
      if (filterForm) {
        showLoader();
        filterForm.submit(); // Auto-submit on date select
      }
    },
  });

  // Auto-submit form on user filter change
  if (userFilter) {
    userFilter.addEventListener("change", function () {
      if (filterForm) {
        showLoader();
        filterForm.submit();
      }
    });
  }

  // Auto-submit form on user filter change
  if (positionFilter) {
    positionFilter.addEventListener("change", function () {
      if (filterForm) {
        showLoader();
        filterForm.submit();
      }
    });
  }

  // Optional: Reset button
  const resetBtn = document.getElementById("reset-filters");
  if (resetBtn) {
    resetBtn.addEventListener("click", function () {
      showLoader();
      window.location.href = window.location.origin + window.location.pathname;
    });
  }
});

document.addEventListener('DOMContentLoaded', function () {
    const userSelect_18_25 = document.getElementById(`input_18_25`);
    if (userSelect_18_25){
        jQuery(`#input_18_25`).on('change', function () {
            const formId = '18';
            const storeSelect_18_26 = document.getElementById(`input_${formId}_26`);
            const jobTitleInput_18_7 = document.getElementById(`input_${formId}_7`);
            const userId = this.value;
            if (!userId) return;
    
            fetch(`/wp-admin/admin-ajax.php?action=get_user_info&user_id=${userId}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) return;
                const { store, job_title } = data.data;
    
                // Set Store Number
                if (storeSelect_18_26) {
                    for (let option of storeSelect_18_26.options) {
                        if (option.value === store) {
                            option.selected = true;
                            break;
                        }
                    }
                    storeSelect_18_26.dispatchEvent(new Event('change'));
                }
                if (jobTitleInput_18_7) {
                    jobTitleInput_18_7.value = job_title;
                }
                
            });
        });
    }
});
