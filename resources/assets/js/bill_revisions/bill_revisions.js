// Reason window of a change to an issued bill (reopen a hospital bill): posted here, the page reloads on success.
listenSubmit(".bill-revision-form", function (e) {
    e.preventDefault();
    let form = $(this);
    let button = form.find("button[type=submit]").prop("disabled", true);
    $.ajax({
        url: form.attr("action"),
        type: "POST",
        data: form.serialize(),
        success: function (result) {
            displaySuccessMessage(result.message);
            setTimeout(() => window.location.reload(), 600);
        },
        error: function (result) {
            displayErrorMessage(result.responseJSON?.message ?? result.statusText);
            button.prop("disabled", false);
        },
    });
});
