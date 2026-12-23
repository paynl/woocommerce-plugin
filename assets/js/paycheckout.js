jQuery(document).ready(function () {
    jQuery(".woocommerce-billing-fields__field-wrapper").find('input[name*="company"]').on("blur", function (event) {
        jQuery(document.body).trigger('update_checkout');
    });
});