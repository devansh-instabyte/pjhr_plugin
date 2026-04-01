/* assets/js/eep-eval-form.js
 * Evaluation form stepper with password gate for "Testing Out = Yes"
 * Requires: jQuery, eep_vars.ajax_url, eep_vars.nonce
 */
(function ($) {
  'use strict';

  // ====== STATE ======
  let currentStep = 1;

  // ====== HELPERS ======
  function setStep(n) {
    // Hide all steps, show requested one
    $('.steps').removeClass('active').hide();
    $('.form-step' + n).addClass('active').show();
    currentStep = n;
    updateNavButtons();
  }

  function updateNavButtons() {
    // Default: only Step 1 shows Next
    if (currentStep === 1) {
      $('#prev_button').hide();
      $('#next_button').show();
      $('#submit').hide();
    } else if (currentStep === 2) {
      $('#prev_button').show();
      $('#next_button').show();
      $('#submit').hide();
    } else if (currentStep === 3) {
      $('#prev_button').show();
      $('#next_button').hide();
      $('#submit').show();
    } else {
      // Step 4 (thank you) — thường không cần nút
      $('#prev_button').hide();
      $('#next_button').hide();
      $('#submit').hide();
    }
  }

  function openPwdModal() {
    $('#test_out_error').hide().text('');
    $('#test_out_password').val('');
    $('#testOutModal').show();
    // Autofocus sau 1 tick để chắc chắn DOM đã hiển thị
    setTimeout(() => $('#test_out_password').trigger('focus'), 0);
  }

  function closePwdModal() {
    $('#testOutModal').hide();
  }

  function isTestingOutYes() {
    return $('input[name="test_out"]:checked').val() === '1';
  }

  function isVerified() {
    return $('#test_out_verified').val() === '1';
  }

  function markVerified(v) {
    $('#test_out_verified').val(v ? '1' : '0');
  }

  function verifyPassword(pwd) {
    return $.post(eep_vars.ajax_url, {
      action: 'eep_validate_test_out_pwd',
      nonce: eep_vars.nonce,
      password: pwd
    });
  }

  // ====== INIT ======
  $(function () {
    // Ép layout về trạng thái chuẩn để không phụ thuộc CSS/Elementor
    $('.steps').hide();
    $('.form-step1').show().addClass('active');
    currentStep = 1;
    updateNavButtons();

    // Ngăn Enter ở Step 1/2 gây submit sớm (tuỳ chọn)
    $('#evaluation-form').on('keydown', function (e) {
      if ((currentStep === 1 || currentStep === 2) && e.key === 'Enter') {
        // Nếu bạn muốn cho Enter hoạt động bình thường, bỏ return false
        return false;
      }
    });

    // ====== NEXT ======
    $('#next_button').on('click', function () {
      if (currentStep === 1) {
        // Nếu chọn Testing Out = Yes mà chưa verify → mở modal
        if (isTestingOutYes() && !isVerified()) {
          openPwdModal();
          return; // chặn chuyển step
        }
        // Không cần mật khẩu hoặc đã verified
        setStep(2);
        return;
      }

      if (currentStep === 2) {
        setStep(3);
        return;
      }
    });

    // ====== PREV ======
    $('#prev_button').on('click', function () {
      if (currentStep === 3) {
        setStep(2);
        return;
      }
      if (currentStep === 2) {
        setStep(1);
        return;
      }
    });

    // ====== MODAL BTNS ======
    $('#cancelTestOutBtn').on('click', function () {
      closePwdModal();
    });

    $('#verifyTestOutBtn').on('click', function () {
      const pwd = ($('#test_out_password').val() || '').trim();
      if (!pwd) {
        $('#test_out_error').text('Please enter a password.').show();
        return;
      }

      // Gọi AJAX xác thực
      verifyPassword(pwd)
        .done(function (resp) {
          if (resp && resp.success) {
            markVerified(true);
            closePwdModal();
            // Sau khi verify → vào Step 2
            setStep(2);
          } else {
            $('#test_out_error').text('Incorrect password. Please try again.').show();
          }
        })
        .fail(function () {
          $('#test_out_error').text('System error. Please try again.').show();
        });
    });

    // Cho phép Enter trong ô password = click Verify
    $('#test_out_password').on('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        $('#verifyTestOutBtn').trigger('click');
      }
    });

    // Đóng modal bằng phím ESC
    $(document).on('keydown', function (e) {
      if (e.key === 'Escape' && $('#testOutModal').is(':visible')) {
        closePwdModal();
      }
    });

    // Khi đổi từ Yes → No thì reset verified để không “trôi” trạng thái
    $('input[name="test_out"]').on('change', function () {
      if ($(this).val() === '0') {
        markVerified(false);
      }
    });

    // ====== (Tuỳ chọn) Bảo vệ phía client khi submit ======
    // Nếu bạn cũng muốn chặn submit khi chưa verify (phòng bypass bằng DevTools):
    $('#evaluation-form').on('submit', function (e) {
      if (currentStep < 3) {
        // Người dùng chưa đi hết step, ngăn submit
        e.preventDefault();
        return false;
      }
      if (isTestingOutYes() && !isVerified()) {
        e.preventDefault();
        alert('You must verify the password before submitting.');
        return false;
      }
      // Cho submit
      return true;
    });
  });
})(jQuery);