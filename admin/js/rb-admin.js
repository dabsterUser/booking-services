/* Booking Services – Admin JS */
(function($){
    // Dismiss notices
    $(document).on('click', '.notice-dismiss', function(){
        $(this).closest('.notice').fadeOut(200);
    });

    // Confirm dangerous actions
    $(document).on('click', '[data-confirm]', function(e){
        if (!confirm($(this).data('confirm'))) e.preventDefault();
    });
})(jQuery);
