jQuery(document).ready(function ($) {

    function resetTimeSlots() {
        $('#psb-form select[name="time_slot"] option').prop('disabled', false).show();
    }

    function loadBookedSlots(date) {
        resetTimeSlots();

        $.ajax({
            url: psb_ajax.ajax_url,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'psb_get_booked_slots',
                security: psb_ajax.nonce,
                date: date
            },
            success: function (res) {
                if (res.success && res.data.length) {
                    res.data.forEach(function (slot) {
                        $('#psb-form select[name="time_slot"] option[value="' + slot + '"]')
                            .prop('disabled', true)
                            .hide();
                    });
                }
            }
        });
    }

    // When date changes → reload available slots
    $('#psb-form input[name="date"]').on('change', function () {
        var date = $(this).val();
        if (date) {
            loadBookedSlots(date);
        }
    });

    // Submit form
    $('#psb-form').on('submit', function (e) {
        e.preventDefault();

        var form = $(this);
        var responseBox = $('#psb-response');

        $.ajax({
            url: psb_ajax.ajax_url,
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function (res) {
                responseBox.show();

                if (res.success) {
                    responseBox.css('color', 'green').text(psb_ajax.msg_success);
                    form[0].reset();
                    resetTimeSlots();
                } else {
                    responseBox.css('color', 'red').text(res.data.message || psb_ajax.msg_error);
                }
            },
            error: function () {
                responseBox.show().css('color', 'red').text(psb_ajax.msg_network);
            }
        });
    });

});
