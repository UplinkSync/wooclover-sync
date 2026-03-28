(function($){
    $(function(){
        // Ensure the plugin submenu is visible on hover for convenience
        var selector = '#toplevel_page_wcs-overview';
        $(document).on('mouseenter', selector, function(){
            $(this).addClass('wp-has-current-submenu wp-menu-open');
            $(this).find('.wp-submenu').show();
        });
        $(document).on('mouseleave', selector, function(){
            $(this).removeClass('wp-has-current-submenu wp-menu-open');
            $(this).find('.wp-submenu').hide();
        });
    });
})(jQuery);
