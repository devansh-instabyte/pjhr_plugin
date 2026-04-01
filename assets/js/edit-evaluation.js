(function(){
  function markSelectedChoices() {
    document.querySelectorAll('.question-array .radio-options').forEach(opts => {
      opts.querySelectorAll('.choicediv').forEach(div => {
        div.classList.remove('employee-selected');
        const oldLabel = div.querySelector('label');
        if (oldLabel) oldLabel.removeAttribute('data-tooltip');
      });
      const checked = opts.querySelector('input[type="radio"]:checked');
      if (!checked) return;
      const wrapper = checked.closest('.choicediv');
      wrapper.classList.add('employee-selected');
      const label = wrapper.querySelector('label');
      if (label) {
        label.setAttribute('data-tooltip', "Employee's original answer");
      }
    });
  }
  document.addEventListener('DOMContentLoaded', markSelectedChoices);
})();



