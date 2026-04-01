jQuery(function ($) {
  // Prefer new localized object, fall back to old for safety
  const ajaxCfg = window.eepToggleAjax || window.testOutAjax;

  function handleToggle($checkbox, action) {
    const postId = $checkbox.data("id");
    const isChecked = $checkbox.is(":checked") ? "1" : "0";

    // Spinner next to checkbox
    const $loader = $(
      '<span class="eep-toggle-loader" style="display:inline-block; margin-left:6px; vertical-align:middle;">' +
        '<span class="spinner" style="visibility: visible; float: none; margin: 0;"></span>' +
      "</span>"
    );

    // Disable while saving
    $checkbox.prop("disabled", true).after($loader);

    $.post(
      ajaxCfg.ajax_url,
      {
        action: action,            // e.g. "update_test_out_checkbox" or "update_open_ended_checkbox"
        nonce: ajaxCfg.nonce,
        post_id: postId,
        checked: isChecked,
      }
    )
    .done(function (response) {
      if (!response || response.success !== true) {
        alert("Failed to update. Please try again.");
        // revert checkbox state on failure
        $checkbox.prop("checked", isChecked === "1" ? false : true);
      }
    })
    .fail(function () {
      alert("Network error. Please try again.");
      $checkbox.prop("checked", isChecked === "1" ? false : true);
    })
    .always(function () {
      $checkbox.prop("disabled", false);
      $loader.remove();
    });
  }

  // NEW: unified handler (supports both columns via data-action)
  $(document).on("change", ".eep-toggle", function () {
    const $el = $(this);
    const action = $el.data("action"); // must be set in PHP renderer
    if (!action) {
      console.error("Missing data-action on .eep-toggle");
      return;
    }
    handleToggle($el, action);
  });

  // BACKWARD-COMPAT: keep old selector working for Test Out column
  $(document).on("change", ".test-out-toggle", function () {
    handleToggle($(this), "update_test_out_checkbox");
  });
});
