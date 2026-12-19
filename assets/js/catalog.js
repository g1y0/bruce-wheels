// filter model/variant dropdowns and auto-submit sort
document.addEventListener("DOMContentLoaded", function () {
  var makeSelect = document.getElementById("filter-make");
  var modelSelect = document.getElementById("filter-model");
  var variantSelect = document.getElementById("filter-variant");
  var sortSelect = document.getElementById("sort");
  var form = document.getElementById("filter-form");

  if (!makeSelect || !modelSelect || !variantSelect) {
    return;
  }

  // hide options that don't match parent selection
  function filterOptions(select, attrName, parentValue) {
    for (var i = 0; i < select.options.length; i++) {
      var option = select.options[i];
      if (!option.value) {
        continue; // always keep the "Any ..." option
      }

      var matches =
        !parentValue || option.getAttribute("data-" + attrName) === parentValue;
      option.hidden = !matches;
      option.disabled = !matches;
    }

    // reset selection if hidden
    var chosen = select.options[select.selectedIndex];
    if (chosen && chosen.disabled) {
      select.value = "";
    }
  }

  function updateDropdowns() {
    filterOptions(modelSelect, "make", makeSelect.value);

    if (modelSelect.value) {
      filterOptions(variantSelect, "model", modelSelect.value);
    } else {
      filterOptions(variantSelect, "make", makeSelect.value);
    }
  }

  makeSelect.addEventListener("change", updateDropdowns);
  modelSelect.addEventListener("change", updateDropdowns);
  updateDropdowns();

  if (sortSelect && form) {
    sortSelect.addEventListener("change", function () {
      form.submit();
    });
  }
});
